@extends('layouts.app')

@section('title', 'Grievance Submitted')

@section('body')
<div class="login-page grievance-page">
    @include('partials.login-hero')

    <div class="login-panel">
        <div class="login-panel__inner">
            <div class="login-panel__header">
                <div class="login-panel__badge">
                    <span class="login-panel__badge-dot"></span>
                    Ticket created
                </div>
                <h2>Complaint received</h2>
                <p class="login-panel__subtitle">
                    Save your ticket ID to track the status of your grievance.
                </p>
            </div>

            <div class="grievance-ticket-card">
                <p class="grievance-ticket-card__label">Your Ticket ID</p>
                <p class="grievance-ticket-card__id">{{ $ticket->ticket_number }}</p>
                <p class="grievance-ticket-card__meta">
                    Department: <strong>{{ $ticket->department?->name ?? '—' }}</strong><br>
                    Status: <strong>{{ $ticket->statusLabel() }}</strong>
                </p>
            </div>

            <div class="grievance-actions">
                <a href="{{ route('public-grievance.track') }}" class="login-submit" style="text-align:center;text-decoration:none">
                    Track this ticket
                </a>
                <a href="{{ route('public-grievance.support') }}" class="btn btn-secondary" style="width:100%;justify-content:center">
                    Submit another complaint
                </a>
            </div>

            <p class="login-panel__footer">
                Keep your ticket ID safe — you will need it to check progress.
            </p>
        </div>
    </div>
</div>
@endsection
