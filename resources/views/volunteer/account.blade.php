@extends('layouts.volunteer-app')

@section('title', 'Account Settings - OneHelp')
@section('page-title', 'Account Settings')

@section('content')
@if($errors->any())
    <div class="alert alert-danger mb-4" role="alert">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="va-head">
    <h2 class="va-head__title">Account &amp; security</h2>
    <p class="va-head__sub">Manage your login credentials and account status.</p>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <section class="card mb-4" aria-labelledby="loginInfoHeading">
            <div class="card-header">
                <h2 id="loginInfoHeading">Sign-in credentials</h2>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="accountEmail" class="form-label">Email address</label>
                    <input type="email" id="accountEmail" class="form-control" value="{{ $user->email }}" disabled>
                </div>
                <div class="mb-0">
                    <label for="accountSince" class="form-label">Member since</label>
                    <input type="text" id="accountSince" class="form-control" value="{{ $user->created_at ? $user->created_at->format('F j, Y') : '—' }}" disabled>
                </div>
            </div>
        </section>

        <section class="card mb-0" aria-labelledby="securityHeading">
            <div class="card-header">
                <h2 id="securityHeading">Password</h2>
            </div>
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <div class="fw-bold text-dark">Account password</div>
                    <div class="small text-muted">Use a strong password of at least 8 characters.</div>
                </div>
                <button type="button" class="btn btn-primary vol-btn" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                    Change password
                </button>
            </div>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="card va-danger mb-0" aria-labelledby="dangerHeading">
            <div class="card-header">
                <h2 id="dangerHeading">Deactivate account</h2>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3">Deactivating your account signs you out and hides your volunteer profile. Contact support if you ever need to restore access.</p>
                <button type="button" class="btn btn-outline-danger vol-btn" data-bs-toggle="modal" data-bs-target="#deactivateModal">
                    Deactivate account
                </button>
            </div>
        </section>
    </div>
</div>

{{-- Change Password Modal --}}
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content vol-modal" method="POST" action="{{ route('volunteer.password.update') }}">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h2 class="modal-title" id="changePasswordTitle">Change password</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="currentPassword" class="form-label">Current password</label>
                    <input type="password" id="currentPassword" name="current_password" class="form-control" required autocomplete="current-password">
                </div>
                <div class="mb-3">
                    <label for="newPassword" class="form-label">New password</label>
                    <input type="password" id="newPassword" name="new_password" class="form-control" required minlength="8" autocomplete="new-password">
                </div>
                <div class="mb-0">
                    <label for="confirmPassword" class="form-label">Confirm new password</label>
                    <input type="password" id="confirmPassword" name="new_password_confirmation" class="form-control" required minlength="8" autocomplete="new-password">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary vol-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary vol-btn">Update password</button>
            </div>
        </form>
    </div>
</div>

{{-- Deactivate Account Modal --}}
<div class="modal fade" id="deactivateModal" tabindex="-1" aria-labelledby="deactivateTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content vol-modal" method="POST" action="{{ route('volunteer.account.deactivate') }}">
            @csrf
            @method('DELETE')
            <div class="modal-header">
                <h2 class="modal-title text-danger" id="deactivateTitle">Deactivate account</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">Are you sure you want to deactivate your account? Enter your password to confirm.</p>
                <label for="deactivatePassword" class="form-label">Password</label>
                <input type="password" id="deactivatePassword" name="password" class="form-control" required autocomplete="current-password">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary vol-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger vol-btn">Confirm deactivation</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    .va-head { margin-bottom: 1.5rem; }
    .va-head__title { font-size: 1.55rem; font-weight: 800; color: var(--vol-ink); margin: 0; }
    .va-head__sub { color: var(--vol-muted); margin: .2rem 0 0; font-size: .95rem; }
    .va-danger { border-color: #F2C7C0; }
    .form-label { font-size: .84rem; font-weight: 600; color: var(--vol-ink); }
</style>
@endpush
