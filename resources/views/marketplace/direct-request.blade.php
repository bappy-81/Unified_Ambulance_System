@extends('layouts.app')

@section('title')
{{ __('Request Ambulance') }} · {{ $ambulance->vehicle_number }} | UEAS
@endsection

@section('content')
<main class="management-page">
    <a class="back-link" href="{{ route('live-map') }}">← {{ __('Back to Live Map') }}</a>

    <div class="page-heading">
        <div>
            <p class="tagline">{{ __('DIRECT AMBULANCE REQUEST') }}</p>
            <h1>{{ __('Request') }} {{ $ambulance->driver?->name }}'s {{ __('Ambulance') }}</h1>
        </div>
        <span class="badge" style="background: #e0f2fe; color: #0369a1; padding: 6px 14px; border-radius: 20px; font-weight: 600;">
            {{ $ambulance->type }}
        </span>
    </div>

    @if (! $ambulance->is_active || $ambulance->status !== 'available' || ! $ambulance->driver_user_id)
        <div class="validation-errors" role="alert" style="background: #fef2f2; border-color: #fca5a5; color: #991b1b;">
            <p><strong>{{ __('This ambulance is currently not available for new requests.') }}</strong> {{ __('It may have been booked or gone offline.') }}</p>
            <p style="margin-top: 8px;"><a class="btn" href="{{ route('live-map') }}">{{ __('Find another available ambulance on Live Map') }}</a></p>
        </div>
    @else
        {{-- Driver & Vehicle Summary Card --}}
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 24px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
            <div style="display: flex; align-items: center; gap: 16px;">
                <div style="width: 52px; height: 52px; border-radius: 50%; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; font-size: 24px;">
                    🚑
                </div>
                <div>
                    <h3 style="margin: 0 0 4px 0; font-size: 18px; color: #0f172a;">{{ $ambulance->driver?->name }}</h3>
                    <p style="margin: 0; color: #64748b; font-size: 13px;">
                        {{ __('Vehicle') }}: <strong>{{ $ambulance->vehicle_number }}</strong>
                        @if ($ambulance->hospital)
                            · {{ __('Hospital') }}: <strong>{{ $ambulance->hospital->name }}</strong>
                        @endif
                    </p>
                </div>
            </div>
            <div style="text-align: right;">
                <span style="display: inline-block; padding: 4px 10px; background: #ecfdf5; color: #059669; font-size: 12px; font-weight: 600; border-radius: 6px;">
                    ✓ {{ __('Status: Ready to Respond') }}
                </span>
                <p style="margin: 4px 0 0 0; font-size: 12px; color: #64748b;">
                    {{ __('Driver will be notified instantly when you send this request') }}
                </p>
            </div>
        </div>

        @if ($errors->any())
            <div class="validation-errors" role="alert">
                <ul>
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Direct Booking Form --}}
        <form class="management-form" method="POST" action="{{ route('marketplace.book', $ambulance) }}">
            @csrf
            <input type="hidden" name="ambulance_type" value="{{ $ambulance->type }}">

            <div style="margin-bottom: 20px;">
                <label for="contact_phone"><strong>{{ __('Your contact phone number *') }}</strong></label>
                <input id="contact_phone" name="contact_phone" type="tel" value="{{ old('contact_phone', $initialPhone) }}" maxlength="30" required placeholder="017xxxxxxxx">
                <span style="font-size: 12px; color: #64748b;">{{ __('The driver will call you on this number to confirm pickup.') }}</span>
            </div>

            <fieldset style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 18px; margin-bottom: 20px;">
                <legend style="padding: 0 8px; font-weight: 700; color: #0f172a;">📍 {{ __('Pickup Details') }}</legend>
                <div class="form-grid">
                    <div>
                        <label for="pickup_district_id">{{ __('Pickup District *') }}</label>
                        <select id="pickup_district_id" name="pickup_district_id" required>
                            <option value="">{{ __('Select district') }}</option>
                            @foreach ($districts as $district)
                                <option value="{{ $district['id'] }}" @selected(old('pickup_district_id', $pickupDistrictId) == $district['id'])>
                                    {{ $district['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="pickup_upazila_id">{{ __('Pickup Upazila *') }}</label>
                        <select id="pickup_upazila_id" name="pickup_upazila_id" required>
                            <option value="">{{ __('Select upazila') }}</option>
                        </select>
                    </div>
                </div>
                <label for="pickup_address" style="margin-top: 12px;">{{ __('Specific Pickup Address / Landmark *') }}</label>
                <input id="pickup_address" name="pickup_address" type="text" value="{{ old('pickup_address') }}" maxlength="500" required placeholder="House, Road, Landmark or Area Name">
            </fieldset>

            <fieldset style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 18px; margin-bottom: 20px;">
                <legend style="padding: 0 8px; font-weight: 700; color: #0f172a;">🏥 {{ __('Destination / Hospital Dropoff') }}</legend>
                <div class="form-grid">
                    <div>
                        <label for="dropoff_district_id">{{ __('Destination District *') }}</label>
                        <select id="dropoff_district_id" name="dropoff_district_id" required>
                            <option value="">{{ __('Select district') }}</option>
                            @foreach ($districts as $district)
                                <option value="{{ $district['id'] }}" @selected(old('dropoff_district_id', $pickupDistrictId) == $district['id'])>
                                    {{ $district['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="dropoff_upazila_id">{{ __('Destination Upazila *') }}</label>
                        <select id="dropoff_upazila_id" name="dropoff_upazila_id" required>
                            <option value="">{{ __('Select upazila') }}</option>
                        </select>
                    </div>
                </div>
                <label for="dropoff_address" style="margin-top: 12px;">{{ __('Hospital / Dropoff Address *') }}</label>
                <input id="dropoff_address" name="dropoff_address" type="text" value="{{ old('dropoff_address') }}" maxlength="500" required placeholder="Hospital name, Ward, Clinic or specific location">
            </fieldset>

            <div class="form-grid">
                <div>
                    <label for="emergency_type">{{ __('Emergency Nature (optional)') }}</label>
                    <input id="emergency_type" name="emergency_type" type="text" value="{{ old('emergency_type') }}" maxlength="80" placeholder="e.g. Heart Attack, Road Accident, Pregnancy">
                </div>
                <div>
                    <label for="notes">{{ __('Additional Instructions for Driver (optional)') }}</label>
                    <input id="notes" name="notes" type="text" value="{{ old('notes') }}" maxlength="2000" placeholder="e.g. Oxygen needed, 2nd floor, patient cannot walk">
                </div>
            </div>

            <button class="btn" type="submit" style="background: #dc2626; border-color: #dc2626; font-size: 16px; padding: 12px 24px; margin-top: 16px;">
                🚀 {{ __('Send Request to Driver') }}
            </button>
        </form>
    @endif
</main>

<script>
    const upazilasByDistrict = @json($upazilasByDistrict ?? []);
    
    function setupCascade(districtSelectId, upazilaSelectId, selectedUpazilaValue) {
        const distEl = document.getElementById(districtSelectId);
        const upaEl = document.getElementById(upazilaSelectId);
        if (!distEl || !upaEl) return;

        function update() {
            const list = upazilasByDistrict[distEl.value] || [];
            upaEl.replaceChildren(new Option(list.length ? @json(__('Select upazila')) : @json(__('Select district first')), ''));
            list.forEach(item => {
                const opt = new Option(item.name, item.id);
                if (String(item.id) === String(selectedUpazilaValue)) {
                    opt.selected = true;
                }
                upaEl.appendChild(opt);
            });
        }

        distEl.addEventListener('change', () => {
            selectedUpazilaValue = '';
            update();
        });
        update();
    }

    document.addEventListener('DOMContentLoaded', () => {
        setupCascade('pickup_district_id', 'pickup_upazila_id', @json(old('pickup_upazila_id', $pickupUpazilaId)));
        setupCascade('dropoff_district_id', 'dropoff_upazila_id', @json(old('dropoff_upazila_id', $pickupUpazilaId)));
    });
</script>
@endsection
