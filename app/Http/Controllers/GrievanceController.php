<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\PublicGrievance;
use App\Models\User;
use App\Support\DateFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GrievanceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $this->ensureCanAccess($user);

        $tickets = $this->filteredTickets($request, $user)
            ->latest()
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        return view('grievances.index', [
            'tickets' => $tickets,
            'departments' => $user->canViewAllGrievances()
                ? Department::query()->orderBy('name')->get(['id', 'name'])
                : collect(),
            'statuses' => PublicGrievance::STATUSES,
            'canManageAll' => $user->canViewAllGrievances(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $this->ensureCanAccess($user);

        $filename = 'public-grievances-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($request, $user) {
            $output = fopen('php://output', 'w');

            // UTF-8 BOM keeps names and special characters readable in Excel.
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Ticket ID',
                'Subject',
                'Description',
                'Department',
                'Citizen Name',
                'Citizen Email',
                'Citizen Phone',
                'Assigned To',
                'Status',
                'Admin Remarks',
                'Submitted At',
                'Resolved At',
            ]);

            $this->filteredTickets($request, $user)
                ->with(['department', 'assignee'])
                ->chunkById(500, function ($tickets) use ($output) {
                    foreach ($tickets as $ticket) {
                        /** @var PublicGrievance $ticket */
                        fputcsv($output, [
                            $this->csvValue($ticket->ticket_number),
                            $this->csvValue($ticket->subject),
                            $this->csvValue($ticket->description),
                            $this->csvValue($ticket->department?->name),
                            $this->csvValue($ticket->citizen_name),
                            $this->csvValue($ticket->citizen_email),
                            $this->csvValue($ticket->citizen_phone),
                            $this->csvValue($ticket->assignee?->name ?? 'Unassigned'),
                            $this->csvValue($ticket->statusLabel()),
                            $this->csvValue($ticket->admin_remarks),
                            $ticket->created_at ? DateFormat::dateTime($ticket->created_at) : '',
                            $ticket->resolved_at ? DateFormat::dateTime($ticket->resolved_at) : '',
                        ]);
                    }
                });

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function show(Request $request, PublicGrievance $grievance): View
    {
        $user = $request->user();
        $this->ensureCanAccess($user);
        $this->ensureCanView($user, $grievance);

        $grievance->load(['department', 'assignee', 'updater']);

        $assignees = User::query()
            ->where(function ($query) use ($grievance) {
                $query->where('department_id', $grievance->department_id)
                    ->where('role', User::ROLE_ADDITIONAL_ACCOUNT)
                    ->where('status', 'active');

                if ($grievance->assigned_to) {
                    $query->orWhere('id', $grievance->assigned_to);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'status']);

        return view('grievances.show', [
            'ticket' => $grievance,
            'statuses' => PublicGrievance::STATUSES,
            'assignees' => $assignees,
            'canManageAll' => $user->canViewAllGrievances(),
        ]);
    }

    public function update(Request $request, PublicGrievance $grievance): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanAccess($user);
        $this->ensureCanView($user, $grievance);

        $rules = [
            'status' => ['required', Rule::in(array_keys(PublicGrievance::STATUSES))],
            'admin_remarks' => ['nullable', 'string', 'max:5000'],
        ];

        if ($user->canViewAllGrievances()) {
            $request->merge([
                'assigned_to' => $request->filled('assigned_to') ? $request->input('assigned_to') : null,
            ]);

            $rules['assigned_to'] = [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) use ($grievance) {
                    $query->where('department_id', $grievance->department_id)
                        ->where('role', User::ROLE_ADDITIONAL_ACCOUNT);
                }),
            ];
        }

        $validated = $request->validate($rules);

        $payload = [
            'status' => $validated['status'],
            'admin_remarks' => $validated['admin_remarks'] ?? null,
            'updated_by' => $user->id,
        ];

        if ($user->canViewAllGrievances() && array_key_exists('assigned_to', $validated)) {
            $payload['assigned_to'] = $validated['assigned_to'] ?: null;
        }

        if (in_array($validated['status'], [PublicGrievance::STATUS_RESOLVED, PublicGrievance::STATUS_CLOSED], true)) {
            $payload['resolved_at'] = $grievance->resolved_at ?? now();
        } elseif (in_array($validated['status'], [PublicGrievance::STATUS_OPEN, PublicGrievance::STATUS_IN_PROGRESS], true)) {
            $payload['resolved_at'] = null;
        }

        $grievance->update($payload);

        return redirect()
            ->route('grievances.show', $grievance)
            ->with('success', 'Ticket updated successfully.')
            ->with('success_title', 'Ticket Updated');
    }

    private function ensureCanAccess(?User $user): void
    {
        abort_unless($user && $user->canAccessGrievances(), 403);
    }

    private function filteredTickets(Request $request, User $user): Builder
    {
        return PublicGrievance::query()
            ->with(['department', 'assignee'])
            ->visibleTo($user)
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where('status', $request->input('status'))
            )
            ->when(
                $request->filled('department_id') && $user->canViewAllGrievances(),
                fn ($query) => $query->where('department_id', $request->integer('department_id'))
            )
            ->when(
                $request->filled('q'),
                function ($query) use ($request) {
                    $q = '%'.$request->input('q').'%';
                    $query->where(function ($inner) use ($q) {
                        $inner->where('ticket_number', 'like', $q)
                            ->orWhere('citizen_name', 'like', $q)
                            ->orWhere('citizen_email', 'like', $q)
                            ->orWhere('subject', 'like', $q);
                    });
                }
            );
    }

    private function csvValue(mixed $value): string
    {
        $value = (string) ($value ?? '');

        // Prevent spreadsheet applications from evaluating user-entered formulas.
        if (preg_match('/^[=\-+@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    private function ensureCanView(User $user, PublicGrievance $ticket): void
    {
        if ($user->canViewAllGrievances()) {
            return;
        }

        abort_unless((int) $ticket->assigned_to === (int) $user->id, 403);
    }
}
