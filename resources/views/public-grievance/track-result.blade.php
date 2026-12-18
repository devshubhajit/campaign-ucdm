@extends('layouts.app')

@section('title', 'Ticket Status')

@section('body')
<div class="login-page grievance-page">
    @include('partials.login-hero')

    <div class="login-panel">
        <div class="login-panel__inner">
            <div class="login-panel__header">
                <div class="login-panel__badge">
                    <span class="login-panel__badge-dot"></span>
                    Ticket status
                </div>
                <h2>{{ $ticket->ticket_number }}</h2>
                <p class="login-panel__subtitle">{{ $ticket->subject }}</p>
            </div>

            <div class="grievance-ticket-card">
                <p class="grievance-ticket-card__meta" style="margin:0">
                    Status:
                    <span class="badge badge-{{ $ticket->status === 'open' ? 'inactive' : 'active' }}">
                        {{ $ticket->statusLabel() }}
                    </span>
                </p>
                <p class="grievance-ticket-card__meta">
                    Department: <strong>{{ $ticket->department?->name ?? '—' }}</strong><br>
                    Submitted: <strong>{{ \App\Support\DateFormat::dateTime($ticket->created_at) }}</strong>
                    @if ($ticket->resolved_at)
                        <br>Resolved: <strong>{{ \App\Support\DateFormat::dateTime($ticket->resolved_at) }}</strong>
                    @endif
                </p>
                @if ($ticket->admin_remarks)
                    <p class="grievance-ticket-card__meta" style="margin-top:0.75rem">
                        Update from office:<br>
                        <strong>{{ $ticket->admin_remarks }}</strong>
                    </p>
                @endif
            </div>

            <div class="grievance-actions">
                <a href="{{ route('public-grievance.track') }}" class="btn btn-secondary" style="width:100%;justify-content:center">
                    Track another ticket
                </a>
                <a href="{{ route('public-grievance.support') }}" class="btn btn-secondary" style="width:100%;justify-content:center">
                    Submit a new complaint
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
