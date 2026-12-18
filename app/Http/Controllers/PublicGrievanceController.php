<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\PublicGrievance;
use App\Support\TicketNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicGrievanceController extends Controller
{
    public function create(): View
    {
        return view('public-grievance.support', [
            'departments' => Department::query()
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'citizen_name' => ['required', 'string', 'max:255'],
            'citizen_email' => ['nullable', 'email', 'max:255'],
            'citizen_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'department_id' => ['required', 'exists:departments,id'],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
        ], [
            'citizen_phone.required' => 'Please enter your phone or WhatsApp number.',
            'citizen_phone.regex' => 'Please enter a valid phone or WhatsApp number.',
            'department_id.required' => 'Please select a department for your complaint.',
            'department_id.exists' => 'Please select a valid department.',
        ]);

        $departmentActive = Department::query()
            ->whereKey($validated['department_id'])
            ->where('status', 'active')
            ->exists();

        if (! $departmentActive) {
            return back()
                ->withInput()
                ->withErrors(['department_id' => 'Please select an active department.']);
        }

        $ticket = PublicGrievance::create([
            'ticket_number' => TicketNumber::generate(),
            'department_id' => $validated['department_id'],
            'assigned_to' => TicketNumber::resolveAssignee((int) $validated['department_id']),
            'citizen_name' => $validated['citizen_name'],
            'citizen_email' => $validated['citizen_email'] ?? null,
            'citizen_phone' => $validated['citizen_phone'] ?? null,
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'status' => PublicGrievance::STATUS_OPEN,
        ]);

        return redirect()
            ->route('public-grievance.success', $ticket->ticket_number)
            ->with('success', 'Your grievance has been submitted successfully.');
    }

    public function success(string $ticketNumber): View|RedirectResponse
    {
        $ticket = PublicGrievance::query()
            ->with('department')
            ->where('ticket_number', strtoupper($ticketNumber))
            ->first();

        if (! $ticket) {
            return redirect()
                ->route('public-grievance.support')
                ->with('error', 'Ticket not found.');
        }

        return view('public-grievance.success', compact('ticket'));
    }

    public function trackForm(): View
    {
        return view('public-grievance.track');
    }

    public function track(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'ticket_number' => ['required', 'string', 'max:20'],
        ]);

        $ticketNumber = strtoupper(trim($validated['ticket_number']));

        $ticket = PublicGrievance::query()
            ->with('department')
            ->where('ticket_number', $ticketNumber)
            ->first();

        if (! $ticket) {
            return back()
                ->withInput()
                ->withErrors(['ticket_number' => 'No ticket found with this ID. Please check and try again.']);
        }

        return view('public-grievance.track-result', compact('ticket'));
    }
}
