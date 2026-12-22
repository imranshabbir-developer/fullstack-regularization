@extends('layouts.app')

@section('title', __('The property'))
@section('heading', __('Step 2 of 5 — The property'))

@section('content')

@php
    $pr = $draft['property'] ?? [];
    $typeOptions = [
        'RESIDENTIAL' => __('Residential'),
        'COMMERCIAL' => __('Commercial'),
        'RESIDENTIAL_CUM_COMMERCIAL' => __('Residential-cum-commercial'),
        'OTHER' => __('Others'),
    ];
@endphp

<div class="container-narrow">
    @include('partials.wizard-steps')

    <div class="page-head">
        <h1>{{ __('The property') }}</h1>
        <p class="lede">{{ __('Only the essentials are required now. Everything else can wait for the office.') }}</p>
    </div>

    <form method="POST" action="{{ route('apply.property.store') }}" id="propertyForm" novalidate>
        @csrf

        <div class="essentials-banner">
            <span aria-hidden="true">★</span>
            <div>
                <strong>{{ __('Required on this step:') }}</strong> {{ __('property address, district, and geo coordinates.') }}
                {{ __('Open the sections below only if you already know the rest.') }}
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h3>{{ __('Where is the property?') }}</h3></div>
            <div class="card-body">
                <div class="field">
                    <label for="property_address">{{ __('Property address') }} <span class="req">*</span></label>
                    <textarea id="property_address" name="property_address"
                              class="textarea @error('property_address') is-invalid @enderror"
                              required maxlength="500"
                              placeholder="{{ __('Street / mohalla / landmark') }}">{{ old('property_address', $pr['property_address'] ?? '') }}</textarea>
                    @error('property_address')<p class="error-text">{{ $message }}</p>@enderror
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label for="district_id">{{ __('District') }} <span class="req">*</span></label>
                        <select id="district_id" name="district_id"
                                class="select @error('district_id') is-invalid @enderror" required>
                            <option value="">{{ __('Select a district') }}</option>
                            @foreach ($districts as $d)
                                <option value="{{ $d->id }}"
                                    @selected((int) old('district_id', $pr['district_id'] ?? $draft['applicant']['property_district_id'] ?? 0) === $d->id)>
                                    {{ __($d->name) }} — {{ __($d->province?->name ?? '') }}
                                </option>
                            @endforeach
                        </select>
                        @error('district_id')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label>{{ __('Province') }}</label>
                        <input type="text" id="provinceEcho" class="input" readonly
                               value="{{ __('Choose a district') }}" tabindex="-1">
                    </div>
                </div>

                <fieldset class="group">
                    <legend>{{ __('Geo coordinates') }} <span class="req">*</span></legend>
                    <p class="hint mt-0">
                        {{ __('Stand at the property if you can, then tap the button — your phone fills these in.') }}
                    </p>
                    <div class="grid-2">
                        <div class="field">
                            <label for="latitude">{{ __('Latitude') }} <span class="req">*</span></label>
                            <input type="text" id="latitude" name="latitude"
                                   class="input @error('latitude') is-invalid @enderror"
                                   value="{{ old('latitude', $pr['latitude'] ?? '') }}"
                                   inputmode="decimal" placeholder="31.5204" required>
                            @error('latitude')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                        <div class="field">
                            <label for="longitude">{{ __('Longitude') }} <span class="req">*</span></label>
                            <input type="text" id="longitude" name="longitude"
                                   class="input @error('longitude') is-invalid @enderror"
                                   value="{{ old('longitude', $pr['longitude'] ?? '') }}"
                                   inputmode="decimal" placeholder="74.3587" required>
                            @error('longitude')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline btn-sm" id="geoBtn">
                        @include('partials.icon', ['name' => 'map']) {{ __('Use my current location') }}
                    </button>
                    <input type="hidden" id="geo_source" name="geo_source" value="{{ old('geo_source', $pr['geo_source'] ?? 'MANUAL') }}">
                    <span id="geoMsg" class="hint ms-2" role="status" aria-live="polite"></span>
                </fieldset>
            </div>
        </div>

        <details class="optional-panel">
            <summary>
                {{ __('More property details') }}
                <span class="badge badge-neutral">{{ __('Optional — office can fill later') }}</span>
            </summary>
            <div class="optional-body">
                <div class="grid-2">
                    <div class="field">
                        <label for="property_no">{{ __('Property number') }}</label>
                        <input type="text" id="property_no" name="property_no" class="input"
                               value="{{ old('property_no', $pr['property_no'] ?? '') }}" maxlength="60">
                    </div>
                    <div class="field">
                        <label for="sub_unit_no">{{ __('Sub-unit number') }}</label>
                        <input type="text" id="sub_unit_no" name="sub_unit_no" class="input"
                               value="{{ old('sub_unit_no', $pr['sub_unit_no'] ?? '') }}" maxlength="60">
                    </div>
                    <div class="field">
                        <label for="property_type">{{ __('What kind of property?') }}</label>
                        <select id="property_type" name="property_type" class="select">
                            <option value="">{{ __('Not sure yet') }}</option>
                            @foreach ($typeOptions as $v => $l)
                                <option value="{{ $v }}" @selected(old('property_type', $pr['property_type'] ?? '') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="usage_type">{{ __('How is it used?') }}</label>
                        <select id="usage_type" name="usage_type" class="select">
                            <option value="">{{ __('Not sure yet') }}</option>
                            @foreach ($typeOptions as $v => $l)
                                <option value="{{ $v }}" @selected(old('usage_type', $pr['usage_type'] ?? '') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="city">{{ __('City or town') }}</label>
                        <input type="text" id="city" name="city" class="input"
                               value="{{ old('city', $pr['city'] ?? '') }}" maxlength="120">
                    </div>
                    <div class="field">
                        <label for="tehsil_id">{{ __('Tehsil') }}</label>
                        <select id="tehsil_id" name="tehsil_id" class="select">
                            <option value="">{{ __('Choose a district first') }}</option>
                        </select>
                        <p class="hint" id="tehsilHint">{{ __('Filled in once you pick a district.') }}</p>
                    </div>
                    <div class="field">
                        <label for="mouza_name">{{ __('Mouza') }}</label>
                        <input type="text" id="mouza_name" name="mouza_name" class="input"
                               value="{{ old('mouza_name', $pr['mouza_name'] ?? '') }}"
                               maxlength="150" list="mouzaList">
                        <datalist id="mouzaList"></datalist>
                    </div>
                </div>
            </div>
        </details>

        <details class="optional-panel">
            <summary>
                {{ __('Area of the Property / Land') }}
                <span class="badge badge-neutral">{{ __('Optional') }}</span>
            </summary>
            <div class="optional-body">
                <p class="muted text-[.9rem] mb-3">
                    {!! __('Default standard is <strong>1 Marla = 225 sqft</strong> unless you choose another.') !!}
                </p>
                <div class="grid-2">
                    <div class="field">
                        <label for="area_mode">{{ __('How would you like to enter it?') }}</label>
                        <select id="area_mode" name="area_mode" class="select">
                            <option value="SINGLE" @selected(old('area_mode', $pr['area_mode'] ?? 'SINGLE') === 'SINGLE')>
                                {{ __('One figure in one unit') }}
                            </option>
                            <option value="COMPOUND" @selected(old('area_mode', $pr['area_mode'] ?? '') === 'COMPOUND')>
                                {{ __('Kanal, Marla and Sarsai together') }}
                            </option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="unit_profile_id">{{ __('Measurement standard') }}</label>
                        <select id="unit_profile_id" name="unit_profile_id" class="select">
                            @foreach ($profiles as $p)
                                <option value="{{ $p->id }}"
                                    @selected((int) old('unit_profile_id', $pr['unit_profile_id'] ?? $profileId) === (int) $p->id)>
                                    {{ __($p->name ?? '') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div id="areaSingle" class="grid-2">
                    <div class="field">
                        <label for="area_value">{{ __('Area') }}</label>
                        <input type="text" id="area_value" name="area_value" class="input"
                               value="{{ old('area_value', $pr['area_value'] ?? '') }}" inputmode="decimal">
                    </div>
                    <div class="field">
                        <label for="area_unit">{{ __('Unit') }}</label>
                        <select id="area_unit" name="area_unit" class="select">
                            @foreach ($units as $u)
                                <option value="{{ $u->unit_code }}"
                                    @selected(old('area_unit', $pr['area_unit'] ?? '') === $u->unit_code)>
                                    {{ __($u->unit_name ?? '') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div id="areaCompound" class="grid-4" hidden>
                    @foreach (['acres' => __('Acres'), 'kanals' => __('Kanals'), 'marlas' => __('Marlas'), 'sarsais' => __('Sarsais')] as $f => $l)
                        <div class="field">
                            <label for="{{ $f }}">{{ $l }}</label>
                            <input type="text" id="{{ $f }}" name="{{ $f }}" class="input"
                                   value="{{ old($f, $pr[$f] ?? '') }}" inputmode="decimal">
                        </div>
                    @endforeach
                </div>

                <div id="areaPreview" class="alert alert-good" hidden>
                    @include('partials.icon', ['name' => 'check'])
                    <div class="min-w-0">
                        <strong id="areaTotal"></strong>
                        <div id="areaCompoundLabel" class="faint text-[.82rem]"></div>
                        <div id="areaTrace" class="faint text-[.78rem] mt-1"></div>
                    </div>
                </div>

                <div class="grid-3 mt-3">
                    <div class="field">
                        <label for="total_area_sqft">{{ __('Total Area (sqft)') }}</label>
                        <input type="text" id="total_area_sqft" name="total_area_sqft" class="input"
                               value="{{ old('total_area_sqft', $pr['total_area_sqft'] ?? '') }}" inputmode="decimal">
                        <p class="hint">{{ __('Filled in automatically from the area entered above. You can also type it yourself.') }}</p>
                    </div>
                    <div class="field">
                        <label for="covered_area_sqft">{{ __('Covered Area (sqft)') }}</label>
                        <input type="text" id="covered_area_sqft" name="covered_area_sqft" class="input"
                               value="{{ old('covered_area_sqft', $pr['covered_area_sqft'] ?? '') }}" inputmode="decimal">
                    </div>
                    <div class="field">
                        <label for="open_area_sqft">{{ __('Open Area (sqft)') }}</label>
                        <input type="text" id="open_area_sqft" name="open_area_sqft" class="input"
                               value="{{ old('open_area_sqft', $pr['open_area_sqft'] ?? '') }}" inputmode="decimal">
                    </div>
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label for="number_of_floors">{{ __('Number of floors') }}</label>
                        <input type="number" id="number_of_floors" name="number_of_floors" class="input"
                               value="{{ old('number_of_floors', $pr['number_of_floors'] ?? '') }}"
                               min="0" max="100" inputmode="numeric">
                    </div>
                    <div class="field">
                        <label>{{ __('Floor-wise covered area (sqft)') }}</label>
                        @php
                            $floorCount = (int) old('number_of_floors', $pr['number_of_floors'] ?? 0);
                            $floorCount = max(0, min(100, $floorCount));
                            $floorValues = old('floor_wise_covered_area', $pr['floor_wise_covered_area'] ?? []);
                            $floorValues = is_array($floorValues) ? array_values($floorValues) : [];
                        @endphp
                        <div class="grid-2" id="floorWiseFields" data-placeholder="{{ __('Floor :n') }}">
                            @for ($i = 1; $i <= $floorCount; $i++)
                                <input type="text" name="floor_wise_covered_area[]" class="input"
                                       placeholder="{{ __('Floor :n', ['n' => $i]) }}"
                                       aria-label="{{ __('Floor :n', ['n' => $i]) }}"
                                       value="{{ $floorValues[$i - 1] ?? '' }}"
                                       inputmode="decimal">
                            @endfor
                        </div>
                        <p class="hint" id="floorWiseHint" @if ($floorCount > 0) hidden @endif>{{ __('Enter the number of floors to add one covered-area field for each floor.') }}</p>
                    </div>
                </div>
            </div>
        </details>

        <details class="optional-panel">
            <summary>
                {{ __('Revenue record numbers') }}
                <span class="badge badge-neutral">{{ __('Optional') }}</span>
            </summary>
            <div class="optional-body">
                <div class="grid-2">
                    @foreach (['khewat_no' => __('Khewat no.'), 'khatooni_no' => __('Khatooni no.')] as $f => $l)
                        <div class="field">
                            <label for="{{ $f }}">{{ $l }}</label>
                            <input type="text" id="{{ $f }}" name="{{ $f }}" class="input"
                                   value="{{ old($f, $pr[$f] ?? '') }}" maxlength="40">
                        </div>
                    @endforeach
                    <div class="field">
                        <label for="khasra_no">{{ __('Khasra / Survey No.') }}</label>
                        <input type="text" id="khasra_no" name="khasra_no" class="input"
                               value="{{ old('khasra_no', $pr['khasra_no'] ?? '') }}" maxlength="40">
                    </div>
                    <div class="field">
                        <label for="survey_no">{{ __('Property Number') }}</label>
                        <input type="text" id="survey_no" name="survey_no" class="input"
                               value="{{ old('survey_no', $pr['survey_no'] ?? '') }}" maxlength="60">
                    </div>
                    <div class="field">
                        <label for="street_no">{{ __('Street No.') }}</label>
                        <input type="text" id="street_no" name="street_no" class="input"
                               value="{{ old('street_no', $pr['street_no'] ?? '') }}" maxlength="60">
                    </div>
                    <div class="field">
                        <label for="block_no">{{ __('Block No.') }}</label>
                        <input type="text" id="block_no" name="block_no" class="input"
                               value="{{ old('block_no', $pr['block_no'] ?? '') }}" maxlength="60">
                    </div>
                </div>
            </div>
        </details>

        <div class="wizard-actions">
            <a href="{{ auth()->user()->hasPermission('applications.create') ? route('apply.applicant') : route('queue.requests') }}" class="btn btn-ghost">{{ __('Back') }}</a>
            <span class="spacer"></span>
            <button type="submit" class="btn btn-primary btn-lg">
                {{ __('Continue') }} @include('partials.icon', ['name' => 'arrow-right'])
            </button>
        </div>
    </form>
</div>

@endsection

@push('scripts')
<script>
(function () {
    var T = {
        sqft:                @json(__('That is :sqft square feet')),
        chooseDistrict:      @json(__('Choose a district')),
        chooseDistrictFirst: @json(__('Choose a district first')),
        notListed:           @json(__('Not sure / not listed')),
        tehsilCount:         @json(__(':count tehsil(s) in this district.')),
        noTehsils:           @json(__('No tehsil list loaded for this district yet — you can leave this blank.')),
        tehsilsFailed:       @json(__('Could not load tehsils.')),
        locating:            @json(__('Finding your location… Please allow location access if your browser asks.')),
        located:             @json(__('Location filled in.')),
        locateFailed:        @json(__('Could not get your location. You can type it in instead.')),
        locateDenied:        @json(__('Location access was not allowed. Allow location for this site in your browser settings, then try again, or type the coordinates.')),
        locateUnavailable:   @json(__('Your current location is unavailable. Check that location services are turned on for this device, then try again, or type the coordinates.')),
        locateTimeout:       @json(__('Finding your location took too long. Try again, or type the coordinates.')),
        locateInsecure:      @json(__('Location can only be read on a secure connection (HTTPS, or localhost). Open the site over HTTPS, or type the coordinates.')),
        noGeo:               @json(__('Your browser cannot provide a location.'))
    };

    function optionHtml(text) {
        var o = document.createElement('option');
        o.value = '';
        o.textContent = text;
        return o.outerHTML;
    }

    var mode     = document.getElementById('area_mode');
    var single   = document.getElementById('areaSingle');
    var compound = document.getElementById('areaCompound');
    var preview  = document.getElementById('areaPreview');
    var total    = document.getElementById('areaTotal');
    var cLabel   = document.getElementById('areaCompoundLabel');
    var trace    = document.getElementById('areaTrace');
    var profile  = document.getElementById('unit_profile_id');
    var token    = document.querySelector('meta[name="csrf-token"]').content;
    var url      = @json(route('tools.area-preview'));
    var timer;
    var requestNo = 0;
    var totalInput = document.getElementById('total_area_sqft');
    var totalManual = !!(totalInput && totalInput.value.trim() !== '');
    var lastAutoTotal = '';

    function formatSqft(value) {
        var n = Number(value);
        if (!isFinite(n)) return '';
        return String(Math.round(n * 10000) / 10000);
    }

    function applyAutoTotal(sqft) {
        if (!totalInput) return;
        var next = formatSqft(sqft);
        if (next === '') return;
        if (totalManual && totalInput.value.trim() !== '' && totalInput.value.trim() !== lastAutoTotal) return;
        totalInput.value = next;
        lastAutoTotal = next;
        totalManual = false;
    }

    if (totalInput) {
        totalInput.addEventListener('input', function () {
            totalManual = totalInput.value.trim() !== '';
            if (!totalManual && lastAutoTotal !== '') {
                totalInput.value = lastAutoTotal;
                totalManual = false;
            }
        });
    }

    function sync() {
        if (!mode || !single || !compound) return;
        var isSingle = mode.value === 'SINGLE';
        single.hidden = !isSingle;
        compound.hidden = isSingle;
        recalc();
    }

    function components() {
        if (!mode) return null;
        if (mode.value === 'SINGLE') {
            var v = document.getElementById('area_value').value;
            if (!v) return null;
            var o = {}; o[document.getElementById('area_unit').value] = v; return o;
        }
        var map = { ACRE: 'acres', KANAL: 'kanals', MARLA: 'marlas', SARSAI: 'sarsais' };
        var out = {}, any = false;
        Object.keys(map).forEach(function (code) {
            var el = document.getElementById(map[code]);
            if (el && el.value) { out[code] = el.value; any = true; }
        });
        return any ? out : null;
    }

    function recalc() {
        clearTimeout(timer);
        if (!preview || !profile) return;
        var comp = components();
        if (!comp) {
            preview.hidden = true;
            requestNo++;
            if (totalInput && !totalManual) {
                totalInput.value = '';
                lastAutoTotal = '';
            }
            return;
        }

        var thisRequest = ++requestNo;
        timer = setTimeout(function () {
            fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: JSON.stringify({ unit_profile_id: profile.value, components: comp })
            })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (thisRequest !== requestNo) return;
                if (!d.ok) { preview.hidden = true; return; }
                total.textContent = T.sqft.replace(':sqft', d.sqft_human);
                cLabel.textContent = d.compound + '  ·  ' + d.profile;
                trace.textContent = d.trace.map(function (t) { return t.expression; }).join('   +   ');
                preview.hidden = false;
                if (totalInput && totalManual && lastAutoTotal === '' && Number(totalInput.value) === Number(d.sqft)) {
                    totalManual = false;
                    lastAutoTotal = formatSqft(d.sqft);
                }
                applyAutoTotal(d.sqft);
            })
            .catch(function () { if (thisRequest === requestNo) preview.hidden = true; });
        }, 300);
    }

    if (mode) mode.addEventListener('change', sync);
    if (profile) profile.addEventListener('change', recalc);
    ['area_value', 'area_unit', 'acres', 'kanals', 'marlas', 'sarsais'].forEach(function (id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('input', recalc);
        el.addEventListener('change', recalc);
    });

    var districtSel = document.getElementById('district_id');
    var tehsilSel   = document.getElementById('tehsil_id');
    var provinceBox = document.getElementById('provinceEcho');
    var tehsilHint  = document.getElementById('tehsilHint');
    var mouzaList   = document.getElementById('mouzaList');
    var tehsilUrl   = @json(route('lookup.tehsils'));
    var mouzaUrl    = @json(route('lookup.mouzas'));
    var savedTehsil = @json(old('tehsil_id', $pr['tehsil_id'] ?? null));

    function loadTehsils() {
        if (!districtSel || !tehsilSel) return;
        var id = districtSel.value;
        tehsilSel.innerHTML = optionHtml(T.chooseDistrictFirst);
        if (mouzaList) mouzaList.innerHTML = '';
        if (!id) { if (provinceBox) provinceBox.value = T.chooseDistrict; return; }

        fetch(tehsilUrl + '?district=' + encodeURIComponent(id), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (provinceBox) provinceBox.value = d.province || '';
                tehsilSel.innerHTML = optionHtml(T.notListed);
                (d.tehsils || []).forEach(function (t) {
                    var o = document.createElement('option');
                    o.value = t.id; o.textContent = t.name;
                    if (String(savedTehsil) === String(t.id)) o.selected = true;
                    tehsilSel.appendChild(o);
                });
                if (tehsilHint) {
                    tehsilHint.textContent = d.tehsils && d.tehsils.length
                        ? T.tehsilCount.replace(':count', d.tehsils.length)
                        : T.noTehsils;
                }
                loadMouzas();
            })
            .catch(function () { if (tehsilHint) tehsilHint.textContent = T.tehsilsFailed; });
    }

    function loadMouzas() {
        if (!mouzaList || !tehsilSel) return;
        mouzaList.innerHTML = '';
        if (!tehsilSel.value) return;
        fetch(mouzaUrl + '?tehsil=' + encodeURIComponent(tehsilSel.value), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                (d.mouzas || []).forEach(function (m) {
                    var o = document.createElement('option');
                    o.value = m.name;
                    mouzaList.appendChild(o);
                });
            })
            .catch(function () {});
    }

    if (districtSel) {
        districtSel.addEventListener('change', loadTehsils);
        if (districtSel.value) loadTehsils();
    }
    if (tehsilSel) tehsilSel.addEventListener('change', loadMouzas);

    var floorCountInput = document.getElementById('number_of_floors');
    var floorFields = document.getElementById('floorWiseFields');
    var floorHint = document.getElementById('floorWiseHint');

    function renderFloors() {
        if (!floorCountInput || !floorFields) return;
        var raw = floorCountInput.value.trim();
        var count = raw === '' ? 0 : parseInt(raw, 10);
        if (!isFinite(count) || count < 0) count = 0;
        if (count > 100) count = 100;

        var previous = Array.prototype.map.call(
            floorFields.querySelectorAll('input[name="floor_wise_covered_area[]"]'),
            function (input) { return input.value; }
        );
        var template = floorFields.getAttribute('data-placeholder') || 'Floor :n';

        floorFields.innerHTML = '';
        for (var i = 1; i <= count; i++) {
            var input = document.createElement('input');
            input.type = 'text';
            input.name = 'floor_wise_covered_area[]';
            input.className = 'input';
            input.inputMode = 'decimal';
            input.placeholder = template.replace(':n', String(i));
            input.setAttribute('aria-label', input.placeholder);
            input.value = previous[i - 1] !== undefined ? previous[i - 1] : '';
            floorFields.appendChild(input);
        }
        if (floorHint) floorHint.hidden = count > 0;
    }

    if (floorCountInput) {
        floorCountInput.addEventListener('input', renderFloors);
        floorCountInput.addEventListener('change', renderFloors);
    }

    var geoBtn = document.getElementById('geoBtn');
    var geoMsg = document.getElementById('geoMsg');
    var geoSource = document.getElementById('geo_source');
    var latitude = document.getElementById('latitude');
    var longitude = document.getElementById('longitude');

    function markManualLocation() {
        if (geoSource) geoSource.value = 'MANUAL';
    }
    if (latitude) latitude.addEventListener('input', markManualLocation);
    if (longitude) longitude.addEventListener('input', markManualLocation);

    function locationErrorMessage(error) {
        if (!error) return T.locateFailed;
        if (error.code === 1) return T.locateDenied;
        if (error.code === 2) return T.locateUnavailable;
        if (error.code === 3) return T.locateTimeout;
        return T.locateFailed;
    }

    function fillLocation(pos) {
        latitude.value = pos.coords.latitude.toFixed(7);
        longitude.value = pos.coords.longitude.toFixed(7);
        if (geoSource) {
            geoSource.value = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent) ? 'MOBILE' : 'GPS_DEVICE';
        }
        var accuracy = pos.coords.accuracy ? ' (±' + Math.round(pos.coords.accuracy) + ' m)' : '';
        geoMsg.textContent = T.located + accuracy;
        geoBtn.disabled = false;
    }

    if (geoBtn && navigator.geolocation) {
        geoBtn.addEventListener('click', function () {
            if (window.isSecureContext === false) {
                geoMsg.textContent = T.locateInsecure;
                return;
            }
            geoBtn.disabled = true;
            geoMsg.textContent = T.locating;

            navigator.geolocation.getCurrentPosition(fillLocation, function (error) {
                // High-accuracy GPS can time out on a laptop. Ask again using the
                // network or Wi-Fi position before giving up.
                if (error && (error.code === 2 || error.code === 3)) {
                    navigator.geolocation.getCurrentPosition(fillLocation, function (retryError) {
                        geoMsg.textContent = locationErrorMessage(retryError);
                        geoBtn.disabled = false;
                    }, { enableHighAccuracy: false, timeout: 20000, maximumAge: 0 });
                    return;
                }
                geoMsg.textContent = locationErrorMessage(error);
                geoBtn.disabled = false;
            }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
        });
    } else if (geoBtn) {
        geoBtn.disabled = true;
        if (geoMsg) geoMsg.textContent = window.isSecureContext === false ? T.locateInsecure : T.noGeo;
    }

    sync();
})();
</script>
@endpush
