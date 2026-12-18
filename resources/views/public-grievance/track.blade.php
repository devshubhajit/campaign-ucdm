@extends('layouts.app')

@section('title', 'Track Grievance')
@section('inline_errors', '1')

@section('body')
<div class="login-page grievance-page">
    @include('partials.login-hero')

    <div class="login-panel">
        <div class="login-panel__inner">
            <div class="login-panel__header">
                <div class="login-panel__badge">
                    <span class="login-panel__badge-dot"></span>
                    Track ticket
                </div>
                <h2>Check status</h2>
                <p class="login-panel__subtitle">
                    Enter your ticket ID (for example TKT-12345678) to view progress.
                </p>
            </div>

            <form
                class="login-form"
                method="POST"
                action="{{ route('public-grievance.track.submit') }}"
                data-pg-track-form
                novalidate
            >
                @csrf
                <div class="login-field">
                    <label for="ticket_number">Ticket ID<span class="required-mark" aria-hidden="true">*</span></label>
                    <input
                        id="ticket_number"
                        name="ticket_number"
                        value="{{ old('ticket_number') }}"
                        placeholder="TKT-00000000"
                        class="{{ $errors->has('ticket_number') ? 'is-invalid' : '' }}"
                        autofocus
                    >
                    <span class="field-error{{ $errors->has('ticket_number') ? ' field-error--active' : '' }}" data-error-for="ticket_number">@error('ticket_number'){{ $message }}@enderror</span>
                </div>

                <button type="submit" class="login-submit" data-pg-submit>
                    <span class="login-submit__spinner" data-btn-spinner hidden aria-hidden="true"></span>
                    <span class="login-submit__label" data-btn-label>Track Ticket</span>
                </button>
            </form>

            <p class="login-panel__footer">
                Need to file a new complaint?
                <a href="{{ route('public-grievance.support') }}">Submit grievance</a>
            </p>
        </div>
    </div>
</div>
@endsection
