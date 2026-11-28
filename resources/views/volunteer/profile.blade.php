@extends('layouts.volunteer-app')

@section('title', 'Profile & Skills - OneHelp')
@section('page-title', 'Profile & Skills')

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

<div class="vp-head">
    <div>
        <h2 class="vp-head__title">Your volunteer profile</h2>
        <p class="vp-head__sub">Keep your contact info and skills up to date so organizers know how you can help.</p>
    </div>
    <div class="vp-progress">
        <span class="vp-progress__label">Profile completeness <strong>{{ $profileChecklist['percent'] }}%</strong></span>
        <div class="vp-meter" role="progressbar" aria-label="Profile completeness" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $profileChecklist['percent'] }}">
            <span class="vp-meter__bar" style="width: {{ $profileChecklist['percent'] }}%"></span>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <section class="card h-100 mb-0" aria-labelledby="personalInfoHeading">
            <div class="card-header">
                <h2 id="personalInfoHeading">Personal information</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('volunteer.profile.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="vp-photo">
                        <div class="vp-photo__avatar">
                            @if($volunteer->profile_image)
                                <img src="{{ asset('storage/' . $volunteer->profile_image) }}" alt="{{ $volunteer->full_name }}">
                            @else
                                <i class="fas fa-user" aria-hidden="true"></i>
                            @endif
                        </div>
                        <div>
                            <label for="profile_image" class="btn btn-outline-secondary vol-btn vol-btn--icon">
                                <i class="fas fa-camera" aria-hidden="true"></i> Change photo
                            </label>
                            <input type="file" id="profile_image" name="profile_image" accept="image/*" class="visually-hidden">
                            <div class="vp-photo__hint" id="photoFileName">JPEG, PNG or GIF up to 2 MB</div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="firstName" class="form-label">First name</label>
                            <input type="text" id="firstName" name="first_name" class="form-control" value="{{ old('first_name', $volunteer->first_name) }}" required>
                        </div>
                        <div class="col-sm-6">
                            <label for="lastName" class="form-label">Last name</label>
                            <input type="text" id="lastName" name="last_name" class="form-control" value="{{ old('last_name', $volunteer->last_name) }}">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="age" class="form-label">Age</label>
                            <input type="number" id="age" name="age" min="1" max="120" class="form-control" value="{{ old('age', $volunteer->age ?? '') }}">
                        </div>
                        <div class="col-sm-6">
                            <label for="dob" class="form-label">Birthday</label>
                            <input type="date" id="dob" name="date_of_birth" class="form-control" value="{{ old('date_of_birth', $volunteer->date_of_birth) }}">
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <label for="phone" class="form-label">Phone number</label>
                            <input type="text" id="phone" name="phone" class="form-control" value="{{ old('phone', $volunteer->phone) }}" placeholder="+63 9XX XXX XXXX">
                        </div>
                        <div class="col-sm-6">
                            <label for="emailReadonly" class="form-label">Email address</label>
                            <input type="email" id="emailReadonly" class="form-control" value="{{ auth()->user()->email }}" disabled>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary vol-btn w-100">Save personal info</button>
                </form>
            </div>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="card h-100 mb-0" aria-labelledby="volInfoHeading">
            <div class="card-header">
                <h2 id="volInfoHeading">Skills &amp; availability</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('volunteer.info.update') }}" class="d-flex flex-column h-100">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="skillsInput" class="form-label">Skills</label>
                        <input type="text" id="skillsInput" name="skills" class="form-control" value="{{ old('skills', $skillsText) }}" placeholder="e.g., Teaching, Cooking, First Aid">
                    </div>

                    <div class="mb-3">
                        <label for="interestsInput" class="form-label">Interests</label>
                        <input type="text" id="interestsInput" name="interests" class="form-control" value="{{ old('interests', $volunteer->interests) }}" placeholder="e.g., Environment, Education, Health">
                    </div>

                    <div class="mb-3">
                        <label for="locationInput" class="form-label">Location</label>
                        <input type="text" id="locationInput" name="location" class="form-control" value="{{ old('location', $volunteer->location) }}" placeholder="e.g., Quezon City, Metro Manila">
                    </div>

                    <div class="mb-4">
                        <label for="availabilityInput" class="form-label">Availability</label>
                        <input type="text" id="availabilityInput" name="availability" class="form-control" value="{{ old('availability', $volunteer->availability) }}" placeholder="e.g., Weekends, Weekdays after 5pm">
                    </div>

                    <button type="submit" class="btn btn-primary vol-btn w-100 mt-auto">Save skills &amp; preferences</button>
                </form>
            </div>
        </section>
    </div>
</div>
@endsection

@push('styles')
<style>
    .vp-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem 1.5rem; margin-bottom: 1.5rem; }
    .vp-head__title { font-size: 1.55rem; font-weight: 800; color: var(--vol-ink); margin: 0; }
    .vp-head__sub { color: var(--vol-muted); margin: .2rem 0 0; font-size: .95rem; }
    .vp-progress { min-width: 220px; }
    .vp-progress__label { display: flex; justify-content: space-between; gap: 1rem; font-size: .84rem; color: var(--vol-muted); margin-bottom: .4rem; font-variant-numeric: tabular-nums; }
    .vp-progress__label strong { color: var(--vol-ink); }
    .vp-meter { height: 7px; background: #DCE6EA; border-radius: 999px; overflow: hidden; }
    .vp-meter__bar { display: block; height: 100%; border-radius: inherit; background: var(--vol-teal); }

    .vp-photo { display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem; padding-bottom: 1.25rem; border-bottom: 1px solid var(--vol-line); }
    .vp-photo__avatar {
        width: 76px; height: 76px; border-radius: 50%; flex: none; overflow: hidden;
        background: var(--vol-accent); color: var(--vol-ink);
        display: grid; place-items: center; font-size: 1.8rem;
    }
    .vp-photo__avatar img { width: 100%; height: 100%; object-fit: cover; outline: 1px solid oklch(0 0 0 / 0.1); outline-offset: -1px; border-radius: inherit; }
    .vp-photo__hint { font-size: .8rem; color: var(--vol-muted); margin-top: .4rem; }

    .form-label { font-size: .84rem; font-weight: 600; color: var(--vol-ink); }
</style>
@endpush

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    var input = document.getElementById('profile_image');
    var label = document.getElementById('photoFileName');
    if (input && label) {
        input.addEventListener('change', function () {
            if (input.files && input.files.length > 0) {
                label.textContent = 'Selected: ' + input.files[0].name;
            }
        });
    }
})();
</script>
@endpush
