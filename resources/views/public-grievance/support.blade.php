@extends('layouts.app')

@section('title', 'Public Grievance Support')
@section('inline_errors', '1')

@section('body')
<div class="pg-page">
    <div class="pg-page__glow pg-page__glow--1" aria-hidden="true"></div>
    <div class="pg-page__glow pg-page__glow--2" aria-hidden="true"></div>
    <div class="pg-page__grid" aria-hidden="true"></div>

    <header class="pg-topbar">
        <div class="pg-topbar__brand">
            <span class="pg-topbar__mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                </svg>
            </span>
            <div>
                <p class="pg-topbar__title">Public Grievance</p>
                <p class="pg-topbar__subtitle">Support Ticket Desk</p>
            </div>
        </div>
        <a href="{{ route('public-grievance.track') }}" class="pg-topbar__link">
            Track ticket
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14"/>
                <path d="m12 5 7 7-7 7"/>
            </svg>
        </a>
    </header>

    <main class="pg-shell">
        <section class="pg-intro">
            <p class="pg-intro__eyebrow">Citizen support desk</p>
            <h1 class="pg-intro__title">Your voice matters — raise issues with ease</h1>
            <p class="pg-intro__text">
                This Public Grievance service is provided so every citizen can
                report problems related to any department in a simple, transparent way —
                without visiting offices or waiting in queues.
            </p>

            <div class="pg-why">
                <h2 class="pg-why__title">Why we offer this service</h2>
                <ul class="pg-why__list">
                    <li>
                        <span class="pg-why__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            </svg>
                        </span>
                        <div>
                            <strong>Open &amp; accessible</strong>
                            <p class="pg-why__text">Anyone can file a complaint online, anytime, from any device.</p>
                        </div>
                    </li>
                    <li>
                        <span class="pg-why__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 21h18"/>
                                <path d="M5 21V7l8-4v18"/>
                                <path d="M19 21V11l-6-4"/>
                                <path d="M9 9h.01"/>
                                <path d="M9 12h.01"/>
                                <path d="M9 15h.01"/>
                                <path d="M9 18h.01"/>
                            </svg>
                        </span>
                        <div>
                            <strong>Routed to the right department</strong>
                            <p class="pg-why__text">Your ticket goes directly to the assigned department officer for action.</p>
                        </div>
                    </li>
                    <li>
                        <span class="pg-why__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <path d="M12 6v6l4 2"/>
                            </svg>
                        </span>
                        <div>
                            <strong>Trackable with a ticket ID</strong>
                            <p class="pg-why__text">You get a unique <em>TKT-XXXXXXXX</em> ID to check status whenever you want.</p>
                        </div>
                    </li>
                    <li>
                        <span class="pg-why__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                <polyline points="22 4 12 14.01 9 11.01"/>
                            </svg>
                        </span>
                        <div>
                            <strong>Faster resolution</strong>
                            <p class="pg-why__text">Clear records help departments respond quicker and keep you informed.</p>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        <section class="pg-card">
            <div class="pg-card__head">
                <h2>Support ticket form</h2>
                <p>All fields marked with <span class="required-mark">*</span> are required.</p>
            </div>

            <form class="pg-form" method="POST" action="{{ route('public-grievance.store') }}" data-pg-form novalidate>
                @csrf

                <div class="pg-form__grid">
                    <label class="pg-field">
                        <span class="pg-field__label">Full name<span class="required-mark" aria-hidden="true">*</span></span>
                        <span class="pg-field__control">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                            <input
                                id="citizen_name"
                                name="citizen_name"
                                value="{{ old('citizen_name') }}"
                                placeholder="Enter your full name"
                                class="{{ $errors->has('citizen_name') ? 'is-invalid' : '' }}"
                                autocomplete="name"
                                autofocus
                            >
                        </span>
                        <span class="field-error{{ $errors->has('citizen_name') ? ' field-error--active' : '' }}" data-error-for="citizen_name">@error('citizen_name'){{ $message }}@enderror</span>
                    </label>

                    <label class="pg-field">
                        <span class="pg-field__label">Email</span>
                        <span class="pg-field__control">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                <polyline points="22,6 12,13 2,6"/>
                            </svg>
                            <input
                                id="citizen_email"
                                type="email"
                                name="citizen_email"
                                value="{{ old('citizen_email') }}"
                                placeholder="name@example.com (optional)"
                                class="{{ $errors->has('citizen_email') ? 'is-invalid' : '' }}"
                                autocomplete="email"
                            >
                        </span>
                        <span class="field-error{{ $errors->has('citizen_email') ? ' field-error--active' : '' }}" data-error-for="citizen_email">@error('citizen_email'){{ $message }}@enderror</span>
                    </label>

                    <label class="pg-field">
                        <span class="pg-field__label">Phone / WhatsApp no.<span class="required-mark" aria-hidden="true">*</span></span>
                        <span class="pg-field__control">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.81.36 1.6.68 2.35a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.75.32 1.54.55 2.35.68A2 2 0 0 1 22 16.92z"/>
                            </svg>
                            <input
                                id="citizen_phone"
                                type="tel"
                                name="citizen_phone"
                                value="{{ old('citizen_phone') }}"
                                placeholder="10-digit mobile / WhatsApp number"
                                class="{{ $errors->has('citizen_phone') ? 'is-invalid' : '' }}"
                                autocomplete="tel"
                                inputmode="tel"
                            >
                        </span>
                        <span class="field-error{{ $errors->has('citizen_phone') ? ' field-error--active' : '' }}" data-error-for="citizen_phone">@error('citizen_phone'){{ $message }}@enderror</span>
                    </label>

                    <label class="pg-field">
                        <span class="pg-field__label">Department<span class="required-mark" aria-hidden="true">*</span></span>
                        <span class="pg-field__control pg-field__control--select">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M3 21h18"/>
                                <path d="M5 21V7l8-4v18"/>
                                <path d="M19 21V11l-6-4"/>
                            </svg>
                            <select
                                id="department_id"
                                name="department_id"
                                class="{{ $errors->has('department_id') ? 'is-invalid' : '' }}"
                            >
                                <option value="">Select related department</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>
                                        {{ $department->name }}
                                    </option>
                                @endforeach
                            </select>
                        </span>
                        <span class="field-error{{ $errors->has('department_id') ? ' field-error--active' : '' }}" data-error-for="department_id">@error('department_id'){{ $message }}@enderror</span>
                    </label>

                    <label class="pg-field pg-field--full">
                        <span class="pg-field__label">Subject<span class="required-mark" aria-hidden="true">*</span></span>
                        <span class="pg-field__control">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M4 7h16"/>
                                <path d="M4 12h10"/>
                                <path d="M4 17h7"/>
                            </svg>
                            <input
                                id="subject"
                                name="subject"
                                value="{{ old('subject') }}"
                                placeholder="Short summary of your complaint"
                                class="{{ $errors->has('subject') ? 'is-invalid' : '' }}"
                            >
                        </span>
                        <span class="field-error{{ $errors->has('subject') ? ' field-error--active' : '' }}" data-error-for="subject">@error('subject'){{ $message }}@enderror</span>
                    </label>

                    <label class="pg-field pg-field--full">
                        <span class="pg-field__label">Complaint details<span class="required-mark" aria-hidden="true">*</span></span>
                        <textarea
                            id="description"
                            name="description"
                            rows="6"
                            placeholder="Explain what happened, when it happened, and what resolution you expect…"
                            class="{{ $errors->has('description') ? 'is-invalid' : '' }}"
                        >{{ old('description') }}</textarea>
                        <span class="field-error{{ $errors->has('description') ? ' field-error--active' : '' }}" data-error-for="description">@error('description'){{ $message }}@enderror</span>
                    </label>
                </div>

                <div class="pg-form__footer">
                    <p class="pg-form__note">
                        Your ticket will be routed to the selected department’s assigned officer.
                    </p>
                    <button type="submit" class="pg-submit" data-pg-submit>
                        <span class="pg-submit__spinner" data-btn-spinner hidden aria-hidden="true"></span>
                        <span class="pg-submit__label" data-btn-label>Submit support ticket</span>
                        <svg class="pg-submit__arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14"/>
                            <path d="m12 5 7 7-7 7"/>
                        </svg>
                    </button>
                </div>
            </form>
        </section>
    </main>

    <footer class="pg-footer">
        Already submitted a complaint?
        <a href="{{ route('public-grievance.track') }}">Track with your ticket ID</a>
    </footer>
</div>
@endsection
