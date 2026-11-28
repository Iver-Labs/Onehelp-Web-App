@extends('layouts.organization-app')

@section('title', 'Profile & Settings - OneHelp')
@section('page_title', 'Profile & Settings')

@section('content')
@php
    $initials = collect(preg_split('/\s+/', trim($organization->org_name)))->filter()->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'OG';
@endphp

<header class="org-page-head">
    <div>
        <h1 class="org-page-title">Profile &amp; Settings</h1>
        <p class="org-page-sub">Keep your organization bio, contact details, and logo accurate for prospective volunteers.</p>
    </div>
    <div class="org-page-actions">
        <a href="{{ route('organization.dashboard') }}" class="org-btn org-btn--secondary org-btn--icon">
            <i class="fas fa-arrow-left" aria-hidden="true"></i>
            <span>Back to dashboard</span>
        </a>
    </div>
</header>

@if(session('success'))
    <div class="org-alert org-alert--success" role="status">
        <i class="fas fa-circle-check" aria-hidden="true"></i>
        <div>{{ session('success') }}</div>
    </div>
@endif

@if($errors->any())
    <div class="org-alert org-alert--danger" role="alert">
        <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
        <div>
            <strong>Please review the highlighted fields:</strong>
            <ul class="mb-0 mt-1 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        <section class="org-card" aria-labelledby="orgProfileFormTitle">
            <div class="org-card__head">
                <h2 class="org-card__title" id="orgProfileFormTitle">Organization Details</h2>
            </div>
            <div class="org-card__body">
                <form method="POST" action="{{ route('organization.profile.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    {{-- Logo upload + preview --}}
                    <div class="d-flex flex-wrap align-items-center gap-3 pb-4 mb-4 border-bottom">
                        <div class="org-avatar" id="logoPreviewWrap" style="width: 72px; height: 72px; border-radius: 16px;">
                            @if($organization->logo_image)
                                <img id="logoPreviewImg" src="{{ asset('storage/' . $organization->logo_image) }}" alt="{{ $organization->org_name }} logo">
                            @else
                                <span id="logoPreviewInitials">{{ $initials }}</span>
                                <img id="logoPreviewImg" src="" alt="" class="d-none">
                            @endif
                        </div>
                        <div class="flex-grow-1" style="min-width: 220px;">
                            <label for="logo_image" class="form-label fw-semibold mb-1" style="color: var(--org-ink);">Organization Logo</label>
                            <input type="file"
                                   id="logo_image"
                                   name="logo_image"
                                   accept="image/jpeg,image/jpg,image/png,image/webp"
                                   class="form-control @error('logo_image') is-invalid @enderror">
                            <div class="form-text">JPG, PNG, or WebP up to 2 MB.</div>
                            @error('logo_image')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-7">
                            <label for="org_name" class="form-label fw-semibold">
                                Organization Name <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   id="org_name"
                                   name="org_name"
                                   value="{{ old('org_name', $organization->org_name) }}"
                                   required
                                   class="form-control @error('org_name') is-invalid @enderror">
                            @error('org_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-5">
                            <label for="org_type" class="form-label fw-semibold">Organization Type</label>
                            @php
                                $types = ['NGO', 'Nonprofit', 'Community Group', 'School / University', 'Foundation', 'Faith-Based', 'Government / Civic', 'Other'];
                                $selectedType = old('org_type', $organization->org_type);
                            @endphp
                            <select id="org_type" name="org_type" class="form-select @error('org_type') is-invalid @enderror">
                                <option value="">Select type…</option>
                                @foreach($types as $type)
                                    <option value="{{ $type }}" @selected($selectedType === $type)>{{ $type }}</option>
                                @endforeach
                                @if(filled($selectedType) && !in_array($selectedType, $types, true))
                                    <option value="{{ $selectedType }}" selected>{{ $selectedType }}</option>
                                @endif
                            </select>
                            @error('org_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="founded_year" class="form-label fw-semibold">Founded Year</label>
                            <input type="number"
                                   id="founded_year"
                                   name="founded_year"
                                   value="{{ old('founded_year', $organization->founded_year) }}"
                                   min="1800"
                                   max="{{ date('Y') }}"
                                   placeholder="e.g. 2018"
                                   class="form-control @error('founded_year') is-invalid @enderror">
                            @error('founded_year')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="registration_number" class="form-label fw-semibold">Registration Number</label>
                            <input type="text"
                                   id="registration_number"
                                   name="registration_number"
                                   value="{{ old('registration_number', $organization->registration_number) }}"
                                   placeholder="e.g. SEC-12345"
                                   class="form-control @error('registration_number') is-invalid @enderror">
                            @error('registration_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="phone" class="form-label fw-semibold">Contact Phone</label>
                            <input type="text"
                                   id="phone"
                                   name="phone"
                                   value="{{ old('phone', $organization->phone) }}"
                                   placeholder="e.g. +63 912 345 6789"
                                   class="form-control @error('phone') is-invalid @enderror">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="contact_person" class="form-label fw-semibold">Primary Contact Person</label>
                            <input type="text"
                                   id="contact_person"
                                   name="contact_person"
                                   value="{{ old('contact_person', $organization->contact_person) }}"
                                   class="form-control @error('contact_person') is-invalid @enderror">
                            @error('contact_person')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="address" class="form-label fw-semibold">Address / City</label>
                            <input type="text"
                                   id="address"
                                   name="address"
                                   value="{{ old('address', $organization->address) }}"
                                   class="form-control @error('address') is-invalid @enderror">
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="description" class="form-label fw-semibold">About Us / Mission</label>
                            <textarea id="description"
                                      name="description"
                                      rows="5"
                                      placeholder="Share your mission, focus areas, and how volunteers contribute."
                                      class="form-control @error('description') is-invalid @enderror">{{ old('description', $organization->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
                        <button type="submit" class="org-btn org-btn--primary org-btn--icon">
                            <i class="fas fa-check" aria-hidden="true"></i>
                            <span>Save changes</span>
                        </button>
                        <a href="{{ route('organization.dashboard') }}" class="org-btn org-btn--secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </section>
    </div>

    <div class="col-lg-4 d-flex flex-column gap-4">
        <section class="org-card" aria-labelledby="verificationTitle">
            <div class="org-card__head">
                <h2 class="org-card__title" id="verificationTitle">Verification Status</h2>
            </div>
            <div class="org-card__body">
                @if($organization->is_verified)
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="org-badge org-badge--success">
                            <i class="fas fa-circle-check" aria-hidden="true"></i> Verified
                        </span>
                        @if($organization->verified_at)
                            <span class="text-muted" style="font-size: 0.8rem;">
                                since {{ \Carbon\Carbon::parse($organization->verified_at)->format('M j, Y') }}
                            </span>
                        @endif
                    </div>
                    <p class="mb-0 text-muted" style="font-size: 0.86rem;">
                        Your organization displays a verified badge to volunteers across event listings.
                    </p>
                @else
                    <span class="org-badge org-badge--warning mb-2">
                        <i class="fas fa-clock" aria-hidden="true"></i> Pending review
                    </span>
                    <p class="mb-0 text-muted" style="font-size: 0.86rem;">
                        Keep your registration number, address, and contact details complete to speed up admin verification.
                    </p>
                @endif
            </div>
        </section>

        <section class="org-card" aria-labelledby="checklistTitle">
            <div class="org-card__head">
                <h2 class="org-card__title" id="checklistTitle">Profile Checklist</h2>
                <span class="org-badge org-badge--info">{{ $profileChecklist['percent'] }}%</span>
            </div>
            <div class="org-card__body">
                <ul class="list-unstyled mb-0 d-grid gap-2">
                    @foreach($profileChecklist['items'] as $item)
                        <li class="d-flex align-items-center gap-2" style="font-size: 0.88rem;">
                            @if($item['done'])
                                <i class="fas fa-circle-check text-success" aria-hidden="true"></i>
                                <span style="color: var(--org-ink);">{{ $item['label'] }}</span>
                            @else
                                <i class="far fa-circle text-muted" aria-hidden="true"></i>
                                <span class="text-muted">{{ $item['label'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('logo_image');
    var img = document.getElementById('logoPreviewImg');
    var initials = document.getElementById('logoPreviewInitials');
    if (!input || !img) return;

    input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        if (!file) return;
        img.src = URL.createObjectURL(file);
        img.classList.remove('d-none');
        if (initials) initials.classList.add('d-none');
    });
});
</script>
@endpush
