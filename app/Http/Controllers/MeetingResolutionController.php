<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\MeetingResolution;
use App\Models\MeetingResolutionAttendee;
use App\Models\MeetingResolutionPoint;
use App\Models\User;
use App\Support\DateFormat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MeetingResolutionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $this->ensureCanAccess($user);

        $canManage = $user->canManageMeetingResolutions();
        $isAdminViewer = $user->canViewAllMeetingResolutions();

        $meetings = MeetingResolution::query()
            ->with(['department', 'creator', 'updater'])
            ->withCount(['points', 'attendees'])
            ->when(
                ! $isAdminViewer && $user->isAdditionalAccount(),
                function ($query) use ($user) {
                    $query->where(function ($inner) use ($user) {
                        $inner->where('department_id', $user->department_id)
                            ->orWhereNull('department_id');
                    });
                }
            )
            ->when(
                $isAdminViewer && $request->filled('department_id'),
                fn ($query) => $query->where('department_id', $request->integer('department_id'))
            )
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where('status', $request->input('status'))
            )
            ->when(
                $request->filled('meeting_date_from'),
                fn ($query) => $query->whereDate('meeting_date', '>=', $request->input('meeting_date_from'))
            )
            ->when(
                $request->filled('meeting_date_to'),
                fn ($query) => $query->whereDate('meeting_date', '<=', $request->input('meeting_date_to'))
            )
            ->when(
                $request->filled('q'),
                function ($query) use ($request) {
                    $q = '%'.$request->input('q').'%';
                    $query->where(function ($inner) use ($q) {
                        $inner->where('title', 'like', $q)
                            ->orWhere('venue', 'like', $q)
                            ->orWhere('chairperson', 'like', $q)
                            ->orWhereHas('department', fn ($deptQuery) => $deptQuery->where('name', 'like', $q));
                    });
                }
            )
            ->latest('meeting_date')
            ->latest('id')
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        return view('meeting-resolutions.index', [
            'meetings' => $meetings,
            'canManage' => $canManage,
            'isAdminViewer' => $isAdminViewer,
            'departments' => $isAdminViewer
                ? Department::query()->orderBy('name')->get(['id', 'name'])
                : collect(),
            'statuses' => MeetingResolution::statusOptions(),
            'hasFilters' => $request->filled('q')
                || $request->filled('department_id')
                || $request->filled('status')
                || $request->filled('meeting_date_from')
                || $request->filled('meeting_date_to'),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $this->ensureCanManage($user);

        return view('meeting-resolutions.form', [
            'meeting' => new MeetingResolution([
                'meeting_date' => DateFormat::inputDate(today()),
                'status' => MeetingResolution::STATUS_DRAFT,
            ]),
            'isEdit' => false,
            'departments' => Department::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'officeUsers' => $this->officeUsers(),
            'points' => [''],
            'attendees' => [[
                'user_id' => '',
                'name' => '',
                'designation' => '',
                'attendance_status' => MeetingResolutionAttendee::STATUS_PRESENT,
            ]],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManage($user);

        $validated = $this->validateMeeting($request);

        $meeting = DB::transaction(function () use ($user, $validated, $request) {
            $meeting = MeetingResolution::create([
                'title' => $validated['title'],
                'meeting_date' => $validated['meeting_date'],
                'meeting_time' => $validated['meeting_time'] ?: null,
                'venue' => $validated['venue'] ?: null,
                'department_id' => $validated['department_id'] ?: null,
                'chairperson' => $validated['chairperson'] ?: null,
                'notes' => $validated['notes'] ?: null,
                'status' => $validated['status'],
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $this->syncPoints($meeting, $validated['points'] ?? []);
            $this->syncAttendees($meeting, $validated['attendees'] ?? []);
            $this->handlePdfUpload($meeting, $request);

            $meeting->update([
                'generated_resolution' => $this->buildResolutionText($meeting->fresh(['points', 'attendees', 'department'])),
                'generated_at' => now(),
                'updated_by' => $user->id,
            ]);

            return $meeting;
        });

        return redirect()
            ->route('meeting-resolutions.show', $meeting)
            ->with('success', 'Meeting resolution saved and generated successfully.')
            ->with('success_title', 'Meeting Resolution Added');
    }

    public function show(Request $request, MeetingResolution $meetingResolution): View
    {
        $user = $request->user();
        $this->ensureCanAccess($user);
        $this->ensureCanViewMeeting($user, $meetingResolution);

        $meetingResolution->load([
            'department',
            'creator',
            'updater',
            'points',
            'attendees.user',
        ]);

        return view('meeting-resolutions.show', [
            'meeting' => $meetingResolution,
            'canManage' => $user->canManageMeetingResolutions(),
        ]);
    }

    public function edit(Request $request, MeetingResolution $meetingResolution): View
    {
        $user = $request->user();
        $this->ensureCanManage($user);

        $meetingResolution->load(['points', 'attendees']);

        $points = $meetingResolution->points->pluck('point_text')->all();
        if ($points === []) {
            $points = [''];
        }

        $attendees = $meetingResolution->attendees
            ->map(fn (MeetingResolutionAttendee $attendee) => [
                'user_id' => $attendee->user_id,
                'name' => $attendee->name,
                'designation' => $attendee->designation,
                'attendance_status' => $attendee->attendance_status,
            ])
            ->all();

        if ($attendees === []) {
            $attendees = [[
                'user_id' => '',
                'name' => '',
                'designation' => '',
                'attendance_status' => MeetingResolutionAttendee::STATUS_PRESENT,
            ]];
        }

        return view('meeting-resolutions.form', [
            'meeting' => $meetingResolution,
            'isEdit' => true,
            'departments' => Department::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'officeUsers' => $this->officeUsers(),
            'points' => old('points', $points),
            'attendees' => old('attendees', $attendees),
        ]);
    }

    public function update(Request $request, MeetingResolution $meetingResolution): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManage($user);

        $validated = $this->validateMeeting($request, $meetingResolution);

        DB::transaction(function () use ($user, $meetingResolution, $validated, $request) {
            $meetingResolution->update([
                'title' => $validated['title'],
                'meeting_date' => $validated['meeting_date'],
                'meeting_time' => $validated['meeting_time'] ?: null,
                'venue' => $validated['venue'] ?: null,
                'department_id' => $validated['department_id'] ?: null,
                'chairperson' => $validated['chairperson'] ?: null,
                'notes' => $validated['notes'] ?: null,
                'status' => $validated['status'],
                'updated_by' => $user->id,
            ]);

            $this->syncPoints($meetingResolution, $validated['points'] ?? []);
            $this->syncAttendees($meetingResolution, $validated['attendees'] ?? []);
            $this->handlePdfUpload($meetingResolution, $request, (bool) $request->boolean('remove_pdf'));

            $meetingResolution->update([
                'generated_resolution' => $this->buildResolutionText($meetingResolution->fresh(['points', 'attendees', 'department'])),
                'generated_at' => now(),
                'updated_by' => $user->id,
            ]);
        });

        return redirect()
            ->route('meeting-resolutions.show', $meetingResolution)
            ->with('success', 'Meeting resolution updated and regenerated successfully.')
            ->with('success_title', 'Meeting Resolution Updated');
    }

    public function generate(Request $request, MeetingResolution $meetingResolution): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManage($user);

        $meetingResolution->load(['points', 'attendees', 'department']);

        if ($meetingResolution->points->isEmpty()) {
            return redirect()
                ->route('meeting-resolutions.edit', $meetingResolution)
                ->with('error', 'Add at least one main point before generating the resolution.');
        }

        $meetingResolution->update([
            'generated_resolution' => $this->buildResolutionText($meetingResolution),
            'generated_at' => now(),
            'updated_by' => $user->id,
        ]);

        return redirect()
            ->route('meeting-resolutions.show', $meetingResolution)
            ->with('success', 'Resolution generated from meeting points and attendance.')
            ->with('success_title', 'Resolution Generated');
    }

    public function destroy(Request $request, MeetingResolution $meetingResolution): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManage($user);

        DB::transaction(function () use ($user, $meetingResolution) {
            if ($meetingResolution->pdf_path) {
                Storage::disk('public')->delete($meetingResolution->pdf_path);
            }

            $meetingResolution->update([
                'deleted_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $meetingResolution->delete();
        });

        return redirect()
            ->route('meeting-resolutions.index')
            ->with('success', 'Meeting resolution deleted successfully.')
            ->with('success_title', 'Meeting Resolution Deleted');
    }

    private function ensureCanAccess(?User $user): void
    {
        abort_unless($user && $user->canAccessMeetingResolutions(), 403);
    }

    private function ensureCanManage(?User $user): void
    {
        abort_unless($user && $user->canManageMeetingResolutions(), 403);
    }

    private function ensureCanViewMeeting(User $user, MeetingResolution $meeting): void
    {
        if ($user->canViewAllMeetingResolutions()) {
            return;
        }

        abort_unless(
            $user->isAdditionalAccount()
            && (
                $meeting->department_id === null
                || (int) $meeting->department_id === (int) $user->department_id
            ),
            403
        );
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function officeUsers()
    {
        return User::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'department_id']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateMeeting(Request $request, ?MeetingResolution $meeting = null): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'meeting_date' => ['required', 'date'],
            'meeting_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'venue' => ['nullable', 'string', 'max:255'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'chairperson' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(array_keys(MeetingResolution::statusOptions()))],
            'points' => ['required', 'array', 'min:1'],
            'points.*' => ['nullable', 'string', 'max:5000'],
            'attendees' => ['nullable', 'array'],
            'attendees.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'attendees.*.name' => ['nullable', 'string', 'max:255'],
            'attendees.*.designation' => ['nullable', 'string', 'max:255'],
            'attendees.*.attendance_status' => ['nullable', Rule::in(array_keys(MeetingResolutionAttendee::attendanceOptions()))],
            'resolution_pdf' => [
                'nullable',
                'file',
                'mimes:pdf',
                'max:10240',
            ],
            'remove_pdf' => ['nullable', 'boolean'],
        ], [
            'points.required' => 'Add at least one main point for the meeting.',
            'resolution_pdf.mimes' => 'The uploaded resolution must be a PDF file.',
        ]);

        $filledPoints = collect($validated['points'] ?? [])
            ->map(fn ($point) => trim((string) $point))
            ->filter()
            ->values()
            ->all();

        if ($filledPoints === []) {
            throw ValidationException::withMessages([
                'points' => 'Add at least one main point for the meeting.',
            ]);
        }

        $validated['points'] = $filledPoints;

        if (! empty($validated['meeting_time'])) {
            $validated['meeting_time'] = substr((string) $validated['meeting_time'], 0, 5);
        }

        return $validated;
    }

    /**
     * @param  array<int, mixed>  $points
     */
    private function syncPoints(MeetingResolution $meeting, array $points): void
    {
        $meeting->points()->delete();

        $order = 0;
        foreach ($points as $pointText) {
            $text = trim((string) $pointText);
            if ($text === '') {
                continue;
            }

            MeetingResolutionPoint::create([
                'meeting_resolution_id' => $meeting->id,
                'point_text' => $text,
                'sort_order' => $order++,
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $attendees
     */
    private function syncAttendees(MeetingResolution $meeting, array $attendees): void
    {
        $meeting->attendees()->delete();

        $order = 0;
        foreach ($attendees as $row) {
            $userId = ! empty($row['user_id']) ? (int) $row['user_id'] : null;
            $name = trim((string) ($row['name'] ?? ''));

            if ($userId) {
                $linkedUser = User::query()->find($userId);
                if ($linkedUser && $name === '') {
                    $name = $linkedUser->name;
                }
            }

            if ($name === '') {
                continue;
            }

            MeetingResolutionAttendee::create([
                'meeting_resolution_id' => $meeting->id,
                'user_id' => $userId,
                'name' => $name,
                'designation' => filled($row['designation'] ?? null) ? trim((string) $row['designation']) : null,
                'attendance_status' => $row['attendance_status'] ?? MeetingResolutionAttendee::STATUS_PRESENT,
                'sort_order' => $order++,
            ]);
        }
    }

    private function handlePdfUpload(MeetingResolution $meeting, Request $request, bool $remove = false): void
    {
        if ($remove && $meeting->pdf_path) {
            Storage::disk('public')->delete($meeting->pdf_path);
            $meeting->update([
                'pdf_path' => null,
                'pdf_original_name' => null,
            ]);
        }

        if (! $request->hasFile('resolution_pdf')) {
            return;
        }

        if ($meeting->pdf_path) {
            Storage::disk('public')->delete($meeting->pdf_path);
        }

        $file = $request->file('resolution_pdf');
        $path = $file->store('meeting-resolutions/'.$meeting->id, 'public');

        $meeting->update([
            'pdf_path' => $path,
            'pdf_original_name' => $file->getClientOriginalName(),
        ]);
    }

    private function buildResolutionText(MeetingResolution $meeting): string
    {
        $meeting->loadMissing(['points', 'attendees', 'department']);

        $lines = [];
        $lines[] = 'MEETING RESOLUTION';
        $lines[] = str_repeat('=', 48);
        $lines[] = '';
        $lines[] = 'Title: '.$meeting->title;
        $lines[] = 'Date: '.DateFormat::date($meeting->meeting_date);
        if ($meeting->meeting_time) {
            $lines[] = 'Time: '.substr((string) $meeting->meeting_time, 0, 5);
        }
        if ($meeting->venue) {
            $lines[] = 'Venue: '.$meeting->venue;
        }
        if ($meeting->department) {
            $lines[] = 'Department: '.$meeting->department->name;
        }
        if ($meeting->chairperson) {
            $lines[] = 'Chairperson: '.$meeting->chairperson;
        }
        $lines[] = 'Status: '.$meeting->statusLabel();
        $lines[] = '';

        $present = $meeting->attendees->where('attendance_status', MeetingResolutionAttendee::STATUS_PRESENT)->values();
        $absent = $meeting->attendees->where('attendance_status', MeetingResolutionAttendee::STATUS_ABSENT)->values();

        $lines[] = 'ATTENDANCE';
        $lines[] = str_repeat('-', 48);
        if ($present->isEmpty() && $absent->isEmpty()) {
            $lines[] = 'No attendance recorded.';
        } else {
            $lines[] = 'Present ('.$present->count().'):';
            if ($present->isEmpty()) {
                $lines[] = '  — None —';
            } else {
                foreach ($present as $index => $attendee) {
                    $label = $attendee->name;
                    if ($attendee->designation) {
                        $label .= ' ('.$attendee->designation.')';
                    }
                    $lines[] = '  '.($index + 1).'. '.$label;
                }
            }

            $lines[] = '';
            $lines[] = 'Absent ('.$absent->count().'):';
            if ($absent->isEmpty()) {
                $lines[] = '  — None —';
            } else {
                foreach ($absent as $index => $attendee) {
                    $label = $attendee->name;
                    if ($attendee->designation) {
                        $label .= ' ('.$attendee->designation.')';
                    }
                    $lines[] = '  '.($index + 1).'. '.$label;
                }
            }
        }

        $lines[] = '';
        $lines[] = 'RESOLUTIONS / MAIN POINTS';
        $lines[] = str_repeat('-', 48);

        if ($meeting->points->isEmpty()) {
            $lines[] = 'No main points recorded.';
        } else {
            foreach ($meeting->points as $index => $point) {
                $lines[] = ($index + 1).'. '.$point->point_text;
                $lines[] = '';
            }
        }

        if (filled($meeting->notes)) {
            $lines[] = 'ADDITIONAL NOTES';
            $lines[] = str_repeat('-', 48);
            $lines[] = $meeting->notes;
            $lines[] = '';
        }

        $lines[] = 'Generated on: '.DateFormat::dateTime(now());
        $lines[] = 'This resolution was generated automatically by the system based on the recorded meeting points and attendance.';

        return implode("\n", $lines);
    }
}
