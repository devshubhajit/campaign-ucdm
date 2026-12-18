@extends('layouts.app')

@section('title', 'Login')

@section('body')
<div class="login-page">
    @include('partials.login-hero')

    <div class="login-panel">
        <div class="login-panel__inner">
            <div class="login-panel__header">
                <div class="login-panel__badge">
                    <span class="login-panel__badge-dot"></span>
                    Official Admin Portal
                </div>
                <h2>Welcome back</h2>
                <p class="login-panel__subtitle">
                    Sign in to manage campaigns, booth locations, and WhatsApp services.
                </p>
            </div>

            <form class="login-form" method="POST" action="{{ route('login') }}">
                @csrf
                <div class="login-field">
                    <label for="login">Email or Username<span class="required-mark" aria-hidden="true">*</span></label>
                    <div class="login-field__input-wrap">
                        <svg class="login-field__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                            <circle cx="12" cy="7" r="4" />
                        </svg>
                        <input
                            id="login"
                            type="text"
                            name="login"
                            value="{{ old('login') }}"
                            placeholder="Enter email or username"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>
                    @error('login')
                        <span class="field-error field-error--active">{{ $message }}</span>
                    @enderror
                </div>

                <div class="login-field">
                    <label for="password">Password<span class="required-mark" aria-hidden="true">*</span></label>
                    <div class="login-field__input-wrap login-field__input-wrap--password">
                        <svg class="login-field__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                        </svg>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >
                        <button
                            type="button"
                            class="login-field__toggle"
                            data-password-toggle="password"
                            aria-label="Show password"
                        >
                            <svg data-eye="show" class="login-field__eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                            <svg data-eye="hide" class="login-field__eye is-hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94" />
                                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19" />
                                <path d="M1 1l22 22" />
                                <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24" />
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="login-submit" data-login-submit>
                    <span class="login-submit__spinner" hidden aria-hidden="true"></span>
                    <span class="login-submit__label">Sign In to Dashboard</span>
                </button>
            </form>

            <p class="login-panel__footer">
                Campaign Location Finder &mdash; Government Campaign Management System
            </p>
        </div>
    </div>
</div>
@endsection
