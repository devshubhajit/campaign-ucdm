@extends('layouts.admin')

@section('title', 'Profile')
@section('inline_errors', '1')

@section('content')
<div>
    <div class="page-header">
        <div>
            <h2>Profile</h2>
            <p class="muted">Update your account details and password.</p>
        </div>
    </div>

    <form
        class="card form-grid profile-card"
        method="POST"
        action="{{ route('profile.update') }}"
        enctype="multipart/form-data"
        novalidate
    >
        @csrf
        @method('PUT')

        <h3 class="full-width profile-card__title">Account details</h3>

        <div class="full-width profile-image-field">
            <div class="profile-image-field__preview" aria-hidden="true">
                @if ($user->hasProfileImage())
                    <img src="{{ $user->profileImageUrl() }}" alt="" id="profile-image-preview">
                @else
                    <span id="profile-image-fallback">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    <img src="" alt="" id="profile-image-preview" hidden>
                @endif
            </div>
            <div class="profile-image-field__controls">
                <label class="profile-image-field__label">
                    Profile image
                    <input
                        type="file"
                        name="profile_image"
                        id="profile_image_input"
                        accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp"
                        class="{{ $errors->has('profile_image') ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $errors->has('profile_image') ? 'true' : 'false' }}"
                        aria-describedby="error-profile_image profile-image-hint"
                    >
                </label>
                <span id="profile-image-hint" class="muted small">PNG, JPG, JPEG or WEBP. Max size 2 MB.</span>
                <span id="error-profile_image" class="field-error{{ $errors->has('profile_image') ? ' field-error--active' : '' }}" data-error-for="profile_image">@error('profile_image'){{ $message }}@enderror</span>
                @if ($user->hasProfileImage())
                    <label class="checkbox-inline" style="margin-top:0.45rem">
                        <input type="checkbox" name="remove_profile_image" value="1" @checked(old('remove_profile_image'))>
                        <span>Remove current image</span>
                    </label>
                @endif
            </div>
        </div>

        <label>
            Name<span class="required-mark" aria-hidden="true">*</span>
            <input
                name="name"
                value="{{ old('name', $user->name) }}"
                required
                autocomplete="name"
                class="{{ $errors->has('name') ? 'is-invalid' : '' }}"
                aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                aria-describedby="error-name"
            >
            <span id="error-name" class="field-error{{ $errors->has('name') ? ' field-error--active' : '' }}" data-error-for="name">@error('name'){{ $message }}@enderror</span>
        </label>
        <label>
            Email
            <input type="email" value="{{ $user->email }}" readonly tabindex="-1" autocomplete="email">
        </label>

        <div class="form-actions full-width">
            <button type="submit" class="btn btn-primary">Save profile</button>
        </div>
    </form>

    <form
        class="card form-grid profile-card"
        method="POST"
        action="{{ route('profile.password') }}"
    >
        @csrf
        @method('PUT')

        <h3 class="full-width profile-card__title">Change password</h3>
        <p class="full-width muted profile-card__hint">Use a strong password you do not use elsewhere.</p>

        <label class="full-width">
            Current password<span class="required-mark" aria-hidden="true">*</span>
            <input type="password" name="current_password" required autocomplete="current-password">
        </label>
        <label>
            New password<span class="required-mark" aria-hidden="true">*</span>
            <input type="password" name="password" required autocomplete="new-password">
        </label>
        <label>
            Confirm new password<span class="required-mark" aria-hidden="true">*</span>
            <input type="password" name="password_confirmation" required autocomplete="new-password">
        </label>

        <div class="form-actions full-width">
            <button type="submit" class="btn btn-primary">Update password</button>
        </div>
    </form>
</div>

<script>
(() => {
    const input = document.getElementById('profile_image_input');
    const preview = document.getElementById('profile-image-preview');
    const fallback = document.getElementById('profile-image-fallback');
    if (!input || !preview) return;

    input.addEventListener('change', () => {
        const file = input.files?.[0];
        if (!file) return;

        const url = URL.createObjectURL(file);
        preview.src = url;
        preview.hidden = false;
        if (fallback) fallback.hidden = true;
    });
})();
</script>
@endsection
