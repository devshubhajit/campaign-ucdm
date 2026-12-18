<?php

namespace App\Http\Controllers;

use App\Models\CaaOperation;
use App\Models\PublicGrievance;
use App\Models\WhatsappBroadcast;
use App\Models\WhatsappMessage;
use App\Models\WhatsappSetting;
use App\Models\WhatsappUserSession;
use App\Services\WhatsAppMessageLogger;
use App\Services\WhatsAppService;
use App\Support\WhatsAppPhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class WhatsappBroadcastController extends Controller
{
    public function index(): View
    {
        $broadcasts = WhatsappBroadcast::query()
            ->with('creator:id,name')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('whatsapp.broadcast', [
            'broadcasts' => $broadcasts,
            'contactSections' => $this->contactSections(),
            'caaOfficerOptions' => $this->caaOfficerOptions(),
            'underProcessStatuses' => CaaOperation::underProcessStatusOptions(),
            'freshApplicationStatuses' => CaaOperation::freshApplicationStatusOptions(),
            'whatsappReady' => WhatsappSetting::active() !== null,
        ]);
    }

    public function store(
        Request $request,
        WhatsAppService $whatsApp,
        WhatsAppMessageLogger $logger,
    ): RedirectResponse {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4096'],
            'phone_numbers' => ['nullable', 'string', 'max:20000'],
            'contacts' => ['nullable', 'array'],
            'contacts.*' => ['nullable', 'string', 'max:30'],
        ]);

        if (! $whatsApp->isReady()) {
            return back()
                ->withInput()
                ->with('error', 'WhatsApp is not configured or inactive. Save active credentials in WhatsApp Settings.');
        }

        $phones = $this->parsePhoneNumbers((string) ($validated['phone_numbers'] ?? ''));

        foreach ($validated['contacts'] ?? [] as $contactPhone) {
            $normalized = $this->normalizeBroadcastPhone((string) $contactPhone);
            if ($normalized !== null) {
                $phones[] = $normalized;
            }
        }

        $phones = array_values(array_unique($phones));

        if ($phones === []) {
            return back()
                ->withInput()
                ->with('error', 'Select at least one contact from any section.');
        }

        if (count($phones) > 200) {
            return back()
                ->withInput()
                ->with('error', 'You can broadcast to a maximum of 200 numbers at a time.');
        }

        $message = trim($validated['message']);
        $results = [];
        $sent = 0;
        $failed = 0;

        foreach ($phones as $phone) {
            $log = $logger->logOutgoing($phone, 'broadcast', $message);

            try {
                $whatsApp->sendTextMessage($phone, $message);
                $logger->markSent($log);
                $results[] = [
                    'phone' => $phone,
                    'status' => 'sent',
                    'error' => null,
                ];
                $sent++;
            } catch (\Throwable $e) {
                $logger->markFailed($log, $e->getMessage());
                $results[] = [
                    'phone' => $phone,
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                ];
                $failed++;
            }
        }

        WhatsappBroadcast::create([
            'message' => $message,
            'total_count' => count($phones),
            'sent_count' => $sent,
            'failed_count' => $failed,
            'results' => $results,
            'created_by' => $request->user()?->id,
        ]);

        $flashType = $failed === 0 ? 'success' : ($sent === 0 ? 'error' : 'warning');
        $flashText = "Broadcast finished: {$sent} sent, {$failed} failed out of ".count($phones).' recipient'.(count($phones) === 1 ? '' : 's').'.';

        return redirect()
            ->route('whatsapp-broadcast.index')
            ->with($flashType, $flashText)
            ->with($flashType.'_title', 'Broadcast Complete');
    }

    /**
     * @return array<string, array{label: string, hint: string, items: list<array{key: string, name: string, phone: string, meta: string}>}>
     */
    private function contactSections(): array
    {
        return [
            'whatsapp' => [
                'label' => 'WhatsApp Contacts',
                'hint' => 'Numbers from chats and bot sessions',
                'items' => $this->whatsappContacts(),
            ],
            'caa' => [
                'label' => 'CAA Applicants',
                'hint' => 'All CAA Form applications with mobile numbers',
                'items' => $this->caaContacts(),
            ],
            'grievance' => [
                'label' => 'Public Grievance',
                'hint' => 'Citizen phone numbers from grievance tickets',
                'items' => $this->grievanceContacts(),
            ],
        ];
    }

    /**
     * @return list<array{key: string, name: string, phone: string, meta: string}>
     */
    private function whatsappContacts(): array
    {
        $phones = WhatsappMessage::query()
            ->whereNotNull('phone_number')
            ->where('phone_number', '!=', '')
            ->select('phone_number')
            ->distinct()
            ->orderBy('phone_number')
            ->limit(1000)
            ->pluck('phone_number')
            ->merge(
                WhatsappUserSession::query()
                    ->whereNotNull('phone_number')
                    ->where('phone_number', '!=', '')
                    ->pluck('phone_number')
            );

        return $this->uniqueContacts($phones->map(fn ($phone) => [
            'name' => (string) $phone,
            'phone' => (string) $phone,
            'meta' => 'WhatsApp',
        ]));
    }

    /**
     * @return list<array{key: string, name: string, phone: string, meta: string}>
     */
    private function caaContacts(): array
    {
        $rows = CaaOperation::query()
            ->whereNotNull('mobile_number')
            ->where('mobile_number', '!=', '')
            ->orderBy('applicant_name')
            ->orderBy('file_no')
            ->get([
                'id',
                'applicant_name',
                'mobile_number',
                'file_no',
                'process_status',
                'status_group',
                'allotted_userid',
                'allotted_username',
            ]);

        $items = [];

        foreach ($rows as $row) {
            $phone = $this->normalizeBroadcastPhone((string) $row->mobile_number);
            if ($phone === null) {
                continue;
            }

            $status = filled($row->process_status) ? (string) $row->process_status : 'not_set';
            $statusLabel = $row->displayStatusLabel();
            $officerId = filled($row->allotted_userid) ? (string) $row->allotted_userid : '';
            $officerLabel = filled($row->allotted_username)
                ? (string) $row->allotted_username
                : ($officerId !== '' ? $officerId : 'Unallocated');

            $items[] = [
                'key' => 'caa-'.$row->id,
                'name' => filled($row->applicant_name) ? (string) $row->applicant_name : $phone,
                'phone' => $phone,
                'meta' => filled($row->file_no) ? 'File '.$row->file_no : 'CAA Form',
                'status' => $status,
                'status_group' => (string) $row->status_group,
                'status_label' => $statusLabel,
                'status_class' => $row->statusPillClass(),
                'status_icon' => $row->statusPillIconSvg(),
                'officer' => $officerId,
                'officer_label' => $officerLabel,
            ];
        }

        return $items;
    }

    /**
     * @return \Illuminate\Support\Collection<int, object{allotted_userid: string, allotted_username: string|null}>
     */
    private function caaOfficerOptions()
    {
        return CaaOperation::query()
            ->select('allotted_userid', 'allotted_username')
            ->whereNotNull('allotted_userid')
            ->where('allotted_userid', '!=', '')
            ->groupBy('allotted_userid', 'allotted_username')
            ->orderBy('allotted_username')
            ->get()
            ->unique('allotted_userid')
            ->values();
    }

    /**
     * @return list<array{key: string, name: string, phone: string, meta: string}>
     */
    private function grievanceContacts(): array
    {
        $rows = PublicGrievance::query()
            ->whereNotNull('citizen_phone')
            ->where('citizen_phone', '!=', '')
            ->orderBy('citizen_name')
            ->limit(1000)
            ->get(['citizen_name', 'citizen_phone', 'ticket_number']);

        return $this->uniqueContacts($rows->map(fn (PublicGrievance $row) => [
            'name' => filled($row->citizen_name) ? (string) $row->citizen_name : (string) $row->citizen_phone,
            'phone' => (string) $row->citizen_phone,
            'meta' => filled($row->ticket_number) ? 'Ticket '.$row->ticket_number : 'Grievance',
        ]));
    }

    /**
     * @param  Collection<int, array{name: string, phone: string, meta: string}>  $rows
     * @return list<array{key: string, name: string, phone: string, meta: string}>
     */
    private function uniqueContacts(Collection $rows): array
    {
        $unique = [];

        foreach ($rows as $row) {
            $phone = $this->normalizeBroadcastPhone($row['phone']);
            if ($phone === null || isset($unique[$phone])) {
                continue;
            }

            $unique[$phone] = [
                'key' => $phone,
                'name' => $row['name'],
                'phone' => $phone,
                'meta' => $row['meta'],
            ];
        }

        return array_values($unique);
    }

    /**
     * @return list<string>
     */
    private function parsePhoneNumbers(string $raw): array
    {
        $parts = preg_split('/[\s,;]+/', $raw) ?: [];
        $phones = [];

        foreach ($parts as $part) {
            $normalized = $this->normalizeBroadcastPhone($part);
            if ($normalized !== null) {
                $phones[] = $normalized;
            }
        }

        return array_values(array_unique($phones));
    }

    private function normalizeBroadcastPhone(string $phone): ?string
    {
        $digits = WhatsAppPhoneNumber::normalize($phone);

        if ($digits === '') {
            return null;
        }

        if (strlen($digits) === 10) {
            $digits = '91'.$digits;
        }

        if (! preg_match('/^\d{10,15}$/', $digits)) {
            return null;
        }

        return $digits;
    }
}
