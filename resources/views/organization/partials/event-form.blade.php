@php
    $isEdit = isset($event) && $event !== null;
    $existingImg = $isEdit
        ? (optional($event->primaryImage)->image_url ?? optional($event->images->first())->image_url)
        : null;
    $startTimeVal = old('start_time', $isEdit && $event->start_time ? substr((string) $event->start_time, 0, 5) : '');
    $endTimeVal = old('end_time', $isEdit && $event->end_time ? substr((string) $event->end_time, 0, 5) : '');
    $categories = ['Education', 'Environment', 'Health', 'Community', 'Animals', 'Disaster Relief', 'Other'];
    $selectedCategory = old('category', $isEdit ? $event->category : '');
@endphp

@if($errors->any())
    <div class="org-alert org-alert--danger" role="alert">
        <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
        <div>
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-1 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if(strtoupper($method ?? 'POST') === 'PUT')
        @method('PUT')
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="org-card" aria-labelledby="eventDetailsHeading">
                <div class="org-card__head">
                    <h2 class="org-card__title" id="eventDetailsHeading">Event Details</h2>
                </div>
                <div class="org-card__body d-grid gap-3">
                    <div>
                        <label for="event_name" class="form-label fw-semibold">
                            Event Name <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="event_name"
                               name="event_name"
                               value="{{ old('event_name', $isEdit ? $event->event_name : '') }}"
                               required
                               placeholder="e.g. Coastal Cleanup Drive"
                               class="form-control @error('event_name') is-invalid @enderror">
                        @error('event_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                            <label for="descriptionField" class="form-label fw-semibold mb-0">
                                Summary Description
                            </label>
                            <button type="button" id="generateDescriptionBtn" class="org-btn org-btn--teal org-btn--sm org-btn--icon">
                                <i id="generateBtnIcon" class="fas fa-wand-magic-sparkles" aria-hidden="true"></i>
                                <span id="generateBtnText">Generate with AI</span>
                            </button>
                        </div>
                        <textarea id="descriptionField"
                                  name="description"
                                  rows="4"
                                  placeholder="Summarize the opportunity and what volunteers will accomplish."
                                  class="form-control @error('description') is-invalid @enderror">{{ old('description', $isEdit ? $event->description : '') }}</textarea>
                        <div class="form-text">
                            Fill in the event name, category, and location first to generate a tailored summary with AI.
                        </div>
                        <div id="aiStatusBanner" class="org-alert mt-2 mb-0 d-none" role="status" aria-live="polite">
                            <i id="aiStatusIcon" class="fas fa-circle-info" aria-hidden="true"></i>
                            <span id="aiStatusText"></span>
                        </div>
                        @error('description')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <label for="long_description" class="form-label fw-semibold">
                            Full Schedule &amp; What to Bring <span class="text-muted fw-normal">(optional)</span>
                        </label>
                        <textarea id="long_description"
                                  name="long_description"
                                  rows="4"
                                  placeholder="Share detailed shift expectations, meeting instructions, or gear volunteers should bring."
                                  class="form-control @error('long_description') is-invalid @enderror">{{ old('long_description', $isEdit ? $event->long_description : '') }}</textarea>
                        @error('long_description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="event_date" class="form-label fw-semibold">
                                Event Date <span class="text-danger">*</span>
                            </label>
                            <input type="date"
                                   id="event_date"
                                   name="event_date"
                                   value="{{ old('event_date', $isEdit ? \Carbon\Carbon::parse($event->event_date)->toDateString() : '') }}"
                                   required
                                   @if(!$isEdit) min="{{ date('Y-m-d') }}" @endif
                                   class="form-control @error('event_date') is-invalid @enderror">
                            @error('event_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-sm-6 col-md-4">
                            <label for="start_time" class="form-label fw-semibold">
                                Start Time <span class="text-danger">*</span>
                            </label>
                            <input type="time"
                                   id="start_time"
                                   name="start_time"
                                   value="{{ $startTimeVal }}"
                                   required
                                   class="form-control @error('start_time') is-invalid @enderror">
                            @error('start_time')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-sm-6 col-md-4">
                            <label for="end_time" class="form-label fw-semibold">
                                End Time <span class="text-danger">*</span>
                            </label>
                            <input type="time"
                                   id="end_time"
                                   name="end_time"
                                   value="{{ $endTimeVal }}"
                                   required
                                   class="form-control @error('end_time') is-invalid @enderror">
                            @error('end_time')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="location" class="form-label fw-semibold">
                            Location / Address <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="location"
                               name="location"
                               value="{{ old('location', $isEdit ? $event->location : '') }}"
                               required
                               placeholder="Venue name, street address, or city"
                               class="form-control @error('location') is-invalid @enderror">
                        @error('location')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="category" class="form-label fw-semibold">Category</label>
                            <select id="category" name="category" class="form-select @error('category') is-invalid @enderror">
                                <option value="">Select category…</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category }}" @selected($selectedCategory === $category)>{{ $category }}</option>
                                @endforeach
                                @if(filled($selectedCategory) && !in_array($selectedCategory, $categories, true))
                                    <option value="{{ $selectedCategory }}" selected>{{ $selectedCategory }}</option>
                                @endif
                            </select>
                            @error('category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-sm-6 col-md-4">
                            <label for="max_volunteers" class="form-label fw-semibold">
                                Max Volunteers <span class="text-danger">*</span>
                            </label>
                            <input type="number"
                                   id="max_volunteers"
                                   name="max_volunteers"
                                   value="{{ old('max_volunteers', $isEdit ? $event->max_volunteers : 10) }}"
                                   min="1"
                                   required
                                   class="form-control @error('max_volunteers') is-invalid @enderror">
                            @error('max_volunteers')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-sm-6 col-md-4">
                            <label for="status" class="form-label fw-semibold">Registration Status</label>
                            @php $selectedStatus = old('status', $isEdit ? $event->status : 'open'); @endphp
                            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                                <option value="open" @selected($selectedStatus === 'open')>Open for Registration</option>
                                <option value="closed" @selected($selectedStatus === 'closed')>Closed</option>
                                <option value="cancelled" @selected($selectedStatus === 'cancelled')>Cancelled</option>
                            </select>
                            @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-lg-4 d-flex flex-column gap-4">
            <section class="org-card" aria-labelledby="eventCoverHeading">
                <div class="org-card__head">
                    <h2 class="org-card__title" id="eventCoverHeading">
                        Cover Photo @if(!$isEdit)<span class="text-danger">*</span>@endif
                    </h2>
                </div>
                <div class="org-card__body">
                    <div class="mb-3"
                         style="aspect-ratio: 16 / 9; border-radius: 12px; overflow: hidden; background: #EEF4F6; display: grid; place-items: center; outline: 1px solid oklch(0 0 0 / 0.1); outline-offset: -1px;">
                        @if($existingImg)
                            <img id="eventImagePreview"
                                 src="{{ asset($existingImg) }}"
                                 alt="Event cover preview"
                                 style="width: 100%; height: 100%; object-fit: cover;">
                            <div id="eventImagePlaceholder" class="d-none text-center text-muted p-3">
                                <i class="far fa-image fa-2x mb-2 d-block" aria-hidden="true"></i>
                                <span class="small">Cover preview appears here</span>
                            </div>
                        @else
                            <img id="eventImagePreview"
                                 src=""
                                 alt="Event cover preview"
                                 class="d-none"
                                 style="width: 100%; height: 100%; object-fit: cover;">
                            <div id="eventImagePlaceholder" class="text-center text-muted p-3">
                                <i class="far fa-image fa-2x mb-2 d-block" aria-hidden="true"></i>
                                <span class="small">Cover preview appears here</span>
                            </div>
                        @endif
                    </div>

                    <label for="event_image" class="form-label fw-semibold">
                        {{ $isEdit ? 'Replace Cover Image' : 'Upload Cover Image' }}
                    </label>
                    <input type="file"
                           id="event_image"
                           name="event_image"
                           accept="image/jpeg,image/jpg,image/png"
                           @if(!$isEdit) required @endif
                           class="form-control @error('event_image') is-invalid @enderror">
                    <div class="form-text">Accepted formats: JPG, JPEG, PNG. Max size: 2 MB.</div>
                    @error('event_image')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            </section>

            <section class="org-card">
                <div class="org-card__body d-grid gap-2">
                    <button type="submit" class="org-btn org-btn--primary org-btn--icon">
                        <i class="fas {{ $isEdit ? 'fa-check' : 'fa-paper-plane' }}" aria-hidden="true"></i>
                        <span>{{ $submitLabel }}</span>
                    </button>
                    <a href="{{ $cancelUrl }}" class="org-btn org-btn--secondary">Cancel</a>
                </div>
            </section>
        </div>
    </div>
</form>

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
document.addEventListener('DOMContentLoaded', function () {
    var imgInput = document.getElementById('event_image');
    var imgPreview = document.getElementById('eventImagePreview');
    var imgPlaceholder = document.getElementById('eventImagePlaceholder');

    if (imgInput && imgPreview) {
        imgInput.addEventListener('change', function () {
            var file = imgInput.files && imgInput.files[0];
            if (!file) return;
            imgPreview.src = URL.createObjectURL(file);
            imgPreview.classList.remove('d-none');
            if (imgPlaceholder) imgPlaceholder.classList.add('d-none');
        });
    }

    var generateBtn = document.getElementById('generateDescriptionBtn');
    var btnIcon = document.getElementById('generateBtnIcon');
    var btnText = document.getElementById('generateBtnText');
    var descriptionField = document.getElementById('descriptionField');
    var banner = document.getElementById('aiStatusBanner');
    var bannerIcon = document.getElementById('aiStatusIcon');
    var bannerText = document.getElementById('aiStatusText');

    function setBanner(message, tone) {
        if (!banner) return;
        banner.className = 'org-alert mt-2 mb-0 org-alert--' + tone;
        bannerIcon.className = tone === 'success'
            ? 'fas fa-circle-check'
            : (tone === 'warning' ? 'fas fa-triangle-exclamation' : 'fas fa-circle-exclamation');
        bannerText.textContent = message;
    }

    if (generateBtn) {
        generateBtn.addEventListener('click', async function () {
            var nameInput = document.getElementById('event_name');
            var categoryInput = document.getElementById('category');
            var locationInput = document.getElementById('location');

            var eventName = nameInput ? nameInput.value.trim() : '';
            if (!eventName) {
                setBanner('Enter an event name first so AI can draft a matching description.', 'warning');
                if (nameInput) nameInput.focus();
                return;
            }

            generateBtn.disabled = true;
            btnIcon.className = 'fas fa-circle-notch fa-spin';
            btnText.textContent = 'Generating…';

            try {
                var csrfMeta = document.querySelector('meta[name="csrf-token"]');
                var csrfField = document.querySelector('input[name="_token"]');
                var csrf = csrfMeta ? csrfMeta.content : (csrfField ? csrfField.value : '');

                var response = await fetch('/api/ai/generate-event-description', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    body: JSON.stringify({
                        event_name: eventName,
                        category: categoryInput ? categoryInput.value : '',
                        location: locationInput ? locationInput.value : ''
                    })
                });

                var data = await response.json();
                if (data.success) {
                    descriptionField.value = data.description;
                    setBanner('Description generated. Feel free to customize it before publishing.', 'success');
                } else {
                    setBanner(data.message || 'Could not generate description.', 'danger');
                }
            } catch (err) {
                setBanner('Network error while generating description. Please try again.', 'danger');
            } finally {
                generateBtn.disabled = false;
                btnIcon.className = 'fas fa-wand-magic-sparkles';
                btnText.textContent = 'Generate with AI';
            }
        });
    }
});
</script>
@endpush
