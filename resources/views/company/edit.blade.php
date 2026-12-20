@extends('layouts.main')

@section('title', 'Settings')

@section('content')
<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-gear me-2"></i> Settings</h5>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <ul class="nav nav-tabs mb-4" id="companySettingsTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ !request('tab') || request('tab') == 'general' ? 'active' : '' }}" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">General</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ request('tab') == 'attendance' ? 'active' : '' }}" id="attendance-tab" data-bs-toggle="tab" data-bs-target="#attendance" type="button" role="tab">Attendance</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ request('tab') == 'holidays' ? 'active' : '' }}" id="holidays-tab" data-bs-toggle="tab" data-bs-target="#holidays" type="button" role="tab">Holidays</button>
                        </li>
                    </ul>

                    <div class="tab-content" id="companySettingsTabsContent">
                        {{-- General Tab --}}
                        <div class="tab-pane fade {{ !request('tab') || request('tab') == 'general' ? 'show active' : '' }}" id="general" role="tabpanel">
                            <form action="{{ route('company.update') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="active_tab" value="general">

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="name" class="form-label">Company Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $company->name) }}" required>
                                        @error('name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="contact_person" class="form-label">Contact Person</label>
                                        <input type="text" class="form-control @error('contact_person') is-invalid @enderror" id="contact_person" name="contact_person" value="{{ old('contact_person', $company->contact_person) }}">
                                        @error('contact_person')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="address" class="form-label">Address</label>
                                    <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="3">{{ old('address', $company->address) }}</textarea>
                                    @error('address')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Company Location for Attendance Restriction --}}
                                <div class="bg-light p-3 rounded mb-4 border">
                                    <h6 class="fw-bold mb-3 border-bottom pb-2">Company Location (Attendance Restriction)</h6>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label small fw-bold">Map Provider</label>
                                            <select name="map_provider" class="form-select form-control-sm" id="map_provider" onchange="toggleMapProvider()">
                                                <option value="openstreetmap" {{ old('map_provider', $company->map_provider ?? 'openstreetmap') == 'openstreetmap' ? 'selected' : '' }}>OpenStreetMap (Free)</option>
                                                <option value="google" {{ old('map_provider', $company->map_provider ?? 'openstreetmap') == 'google' ? 'selected' : '' }}>Google Maps</option>
                                            </select>
                                            <div class="form-text text-muted small">Choose map engine for location picker.</div>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small fw-bold">Google Maps API Key</label>
                                            <input type="text" name="google_maps_api_key" class="form-control form-control-sm" id="google_maps_api_key" value="{{ old('google_maps_api_key', $company->google_maps_api_key ?? '') }}" placeholder="AIza...">
                                            <div class="form-text text-muted small">Required only if Google Maps is selected.</div>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small fw-bold">Latitude</label>
                                            <input type="text" name="company_latitude" class="form-control form-control-sm" id="company_latitude" value="{{ old('company_latitude', $company->company_latitude ?? '') }}" readonly>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small fw-bold">Longitude</label>
                                            <input type="text" name="company_longitude" class="form-control form-control-sm" id="company_longitude" value="{{ old('company_longitude', $company->company_longitude ?? '') }}" readonly>
                                        </div>
                                    </div>
                                    <div class="row g-3 mt-2">
                                        <div class="col-md-4 d-flex align-items-end gap-2">
                                            <button type="button" class="btn btn-outline-primary flex-1" onclick="pickLocation()">
                                                <i class="fas fa-map-marker-alt me-1"></i> Pick on Map
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary" onclick="useCurrentLocation()" title="Use my current location">
                                                <i class="fas fa-crosshairs"></i>
                                            </button>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="input-group">
                                                <input type="text" id="placeSearch" class="form-control form-control-sm" placeholder="Search place...">
                                                <button class="btn btn-outline-secondary" type="button" onclick="searchPlace()">
                                                    <i class="fas fa-search"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-bold">Allowed Radius (meters)</label>
                                            <input type="number" name="company_location_radius" class="form-control form-control-sm" value="{{ old('company_location_radius', $company->company_location_radius ?? 100) }}" min="10" max="5000">
                                            <div class="form-text text-muted small">Staff must be within this radius to mark attendance.</div>
                                        </div>
                                    </div>
                                    <div id="map" style="height: 200px; border: 1px solid #ddd; border-radius: 6px; margin-top: 10px;"></div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="phone" class="form-label">Phone</label>
                                        <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone', $company->phone) }}">
                                        @error('phone')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="email" class="form-label">Email</label>
                                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $company->email) }}" readonly style="background-color: #e9ecef;">
                                        <div class="form-text text-muted">Company email cannot be changed.</div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="website" class="form-label">Website</label>
                                        <input type="url" class="form-control @error('website') is-invalid @enderror" id="website" name="website" value="{{ old('website', $company->website) }}">
                                        @error('website')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="tax_id" class="form-label">Tax ID / GSTIN</label>
                                        <input type="text" class="form-control @error('tax_id') is-invalid @enderror" id="tax_id" name="tax_id" value="{{ old('tax_id', $company->tax_id) }}">
                                        @error('tax_id')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="logo" class="form-label">Company Logo</label>
                                    @php
                                        $companyLogo = $company->logo ? asset($company->logo) : asset('images/logo.png');
                                    @endphp
                                    <div class="mb-2">
                                        <img src="{{ $companyLogo }}" alt="Current Logo" style="max-height: 100px;" onerror="this.style.display='none';">
                                    </div>
                                    <input type="file" class="form-control @error('logo') is-invalid @enderror" id="logo" name="logo" accept="image/*">
                                    <div class="form-text">Accepted formats: jpeg, png, jpg, gif, svg. Max size: 2MB.</div>
                                </div>

                                <div class="d-flex justify-content-end gap-2">
                                    <button type="submit" class="btn btn-primary">Save Company Settings</button>
                                </div>
                            </form>
                        </div>

                        {{-- Attendance Settings Tab --}}
                        <div class="tab-pane fade {{ request('tab') == 'attendance' ? 'show active' : '' }}" id="attendance" role="tabpanel">
                            <form action="{{ route('company.update') }}" method="POST">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="active_tab" value="attendance">

                                <div class="bg-light p-3 rounded mb-4 border">
                                    <h6 class="fw-bold mb-3 border-bottom pb-2">Default Company Timings</h6>
                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <label class="form-label small fw-bold">Company Check-In</label>
                                            <input type="time" name="attendance_check_in" class="form-control form-control-sm" value="{{ old('attendance_check_in', \Carbon\Carbon::parse($company->attendance_check_in)->format('H:i')) }}">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small fw-bold">Company Check-Out</label>
                                            <input type="time" name="attendance_check_out" class="form-control form-control-sm" value="{{ old('attendance_check_out', \Carbon\Carbon::parse($company->attendance_check_out)->format('H:i')) }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold">Company Weekends (Global)</label>
                                            <div class="d-flex flex-wrap gap-2">
                                                @php $selectedWeekends = explode(',', $company->weekends); @endphp
                                                @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dayAbbr)
                                                    @php $dayFull = ['Mon'=>'Monday', 'Tue'=>'Tuesday', 'Wed'=>'Wednesday', 'Thu'=>'Thursday', 'Fri'=>'Friday', 'Sat'=>'Saturday', 'Sun'=>'Sunday'][$dayAbbr]; @endphp
                                                    <div class="form-check form-check-inline me-0">
                                                        <input class="form-check-input" type="checkbox" name="weekends[]" value="{{ $dayFull }}" id="global_weekend_{{ $dayAbbr }}" {{ in_array($dayFull, $selectedWeekends) ? 'checked' : '' }}>
                                                        <label class="form-check-label small" for="global_weekend_{{ $dayAbbr }}">{{ $dayAbbr }}</label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold">Overtime Multiplier</label>
                                            <select name="overtime_multiplier" class="form-select form-control-sm">
                                                <option value="1.00" {{ old('overtime_multiplier', $company->overtime_multiplier ?? 1.50) == 1.00 ? 'selected' : '' }}>1x (Normal Rate)</option>
                                                <option value="1.25" {{ old('overtime_multiplier', $company->overtime_multiplier ?? 1.50) == 1.25 ? 'selected' : '' }}>1.25x</option>
                                                <option value="1.50" {{ old('overtime_multiplier', $company->overtime_multiplier ?? 1.50) == 1.50 ? 'selected' : '' }}>1.5x (Time and a Half)</option>
                                                <option value="2.00" {{ old('overtime_multiplier', $company->overtime_multiplier ?? 1.50) == 2.00 ? 'selected' : '' }}>2x (Double Time)</option>
                                            </select>
                                            <div class="form-text text-muted small">Multiplier applied to hourly rate for overtime minutes worked.</div>
                                        </div>
                                    </div>
                                </div>

                                <h6 class="fw-bold mb-3 border-bottom pb-2">Staff-Specific Attendance Settings</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle border">
                                        <thead class="bg-light">
                                            <tr>
                                                <th class="ps-3">Staff Name</th>
                                                <th style="width: 150px;">Check-In</th>
                                                <th style="width: 150px;">Check-Out</th>
                                                <th>Specific Weekends (Optional)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($staff as $user)
                                                <tr>
                                                    <td class="ps-3">
                                                        <div class="fw-bold small">{{ $user->name }}</div>
                                                        <div class="text-muted" style="font-size: 0.75rem;">{{ ucfirst($user->role) }}</div>
                                                    </td>
                                                    <td>
                                                        <input type="time" name="staff[{{ $user->id }}][check_in]" class="form-control form-control-sm" value="{{ $user->attendance_check_in ? \Carbon\Carbon::parse($user->attendance_check_in)->format('H:i') : '' }}">
                                                    </td>
                                                    <td>
                                                        <input type="time" name="staff[{{ $user->id }}][check_out]" class="form-control form-control-sm" value="{{ $user->attendance_check_out ? \Carbon\Carbon::parse($user->attendance_check_out)->format('H:i') : '' }}">
                                                    </td>
                                                    <td>
                                                        <div class="d-flex flex-wrap gap-1">
                                                            @php $userWeekends = $user->weekends ? explode(',', $user->weekends) : []; @endphp
                                                            @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dayAbbr)
                                                                @php $dayFull = ['Mon'=>'Monday', 'Tue'=>'Tuesday', 'Wed'=>'Wednesday', 'Thu'=>'Thursday', 'Fri'=>'Friday', 'Sat'=>'Saturday', 'Sun'=>'Sunday'][$dayAbbr]; @endphp
                                                                <div class="form-check form-check-inline me-1 mb-0" style="min-width: 45px;">
                                                                    <input class="form-check-input" style="scale: 0.8;" type="checkbox" name="staff[{{ $user->id }}][weekends][]" value="{{ $dayFull }}" id="staff_{{ $user->id }}_weekend_{{ $dayAbbr }}" {{ in_array($dayFull, $userWeekends) ? 'checked' : '' }}>
                                                                    <label class="form-check-label ps-0" style="font-size: 0.7rem; cursor: pointer;" for="staff_{{ $user->id }}_weekend_{{ $dayAbbr }}">{{ $dayAbbr }}</label>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                                    <button type="submit" class="btn btn-primary">Save All Attendance Settings</button>
                                </div>
                            </form>
                        </div>

                        {{-- Holidays Tab --}}
                        <div class="tab-pane fade {{ request('tab') == 'holidays' ? 'show active' : '' }}" id="holidays" role="tabpanel">
                            <form action="{{ route('company.update') }}" method="POST">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="active_tab" value="holidays">

                                <h6 class="fw-bold mb-3 border-bottom pb-2 mt-2">Annual Holidays</h6>
                                <div class="mb-4">
                                    <div class="table-responsive mb-3">
                                        <table class="table table-sm table-bordered">
                                            <thead class="bg-light">
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Holiday Name</th>
                                                    <th class="text-center" style="width: 50px;">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($company->holidays()->orderBy('date')->get() as $holiday)
                                                    <tr>
                                                        <td>{{ \Carbon\Carbon::parse($holiday->date)->format('d M Y') }}</td>
                                                        <td>{{ $holiday->name }}</td>
                                                        <td class="text-center">
                                                            <button type="submit" name="delete_holiday" value="{{ $holiday->id }}" class="btn btn-sm btn-link text-danger p-0" onclick="return confirm('Delete this holiday?')">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="3" class="text-center text-muted small">No holidays added.</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <div class="p-3 bg-light border rounded">
                                        <p class="small fw-bold mb-2">Add New Holiday</p>
                                        <div class="row g-2">
                                            <div class="col-md-5">
                                                <input type="date" name="holiday_date" class="form-control form-control-sm" placeholder="Holiday Date">
                                            </div>
                                            <div class="col-md-5">
                                                <input type="text" name="holiday_name" class="form-control form-control-sm" placeholder="Holiday Name (e.g. Eid, Diwali)">
                                            </div>
                                            <div class="col-md-2">
                                                <button type="submit" class="btn btn-sm btn-outline-primary w-100">Add</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let map, marker, searchMarker, mapProvider = '{{ old('map_provider', $company->map_provider ?? 'openstreetmap') }}';
    let googleMap, googleMarker, googlePlacesService, googleAutocomplete;

    function initMap() {
        const savedLat = parseFloat(document.getElementById('company_latitude').value);
        const savedLng = parseFloat(document.getElementById('company_longitude').value);

        let startLat = 28.6139, startLng = 77.2090;
        if (savedLat && savedLng) {
            startLat = savedLat;
            startLng = savedLng;
        }

        if (mapProvider === 'google') {
            initGoogleMap(startLat, startLng);
        } else {
            initOpenStreetMap(startLat, startLng);
        }
    }

    function initOpenStreetMap(lat, lng) {
        if (map) {
            map.remove();
        }
        map = L.map('map').setView([lat, lng], 16);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        marker = L.marker([lat, lng]).addTo(map);

        map.on('click', function(e) {
            marker.setLatLng(e.latlng);
            document.getElementById('company_latitude').value = e.latlng.lat.toFixed(7);
            document.getElementById('company_longitude').value = e.latlng.lng.toFixed(7);
        });
    }

    function initGoogleMap(lat, lng) {
        const apiKey = document.getElementById('google_maps_api_key').value;
        if (!apiKey) {
            document.getElementById('map').innerHTML = '<div class="text-center p-3 text-warning">Please enter Google Maps API Key</div>';
            return;
        }

        // Load Google Maps script WITHOUT legacy places library (using Places API New via REST instead)
        if (!window.google || !window.google.maps) {
            const script = document.createElement('script');
            script.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}&callback=initGoogleMapCallback`;
            script.async = true;
            script.defer = true;
            script.onerror = () => {
                document.getElementById('map').innerHTML = '<div class="text-center p-3 text-danger">Failed to load Google Maps. Check your API key.</div>';
            };
            document.head.appendChild(script);
            window.initGoogleMapCallback = function() {
                createGoogleMap(lat, lng);
            };
        } else {
            createGoogleMap(lat, lng);
        }
    }

    function createGoogleMap(lat, lng) {
        const center = new google.maps.LatLng(lat, lng);
        googleMap = new google.maps.Map(document.getElementById('map'), {
            center: center,
            zoom: 16
        });

        googleMarker = new google.maps.Marker({
            position: center,
            map: googleMap,
            draggable: true
        });

        google.maps.event.addListener(googleMarker, 'dragend', function() {
            const pos = googleMarker.getPosition();
            document.getElementById('company_latitude').value = pos.lat().toFixed(7);
            document.getElementById('company_longitude').value = pos.lng().toFixed(7);
        });

        google.maps.event.addListener(googleMap, 'click', function(e) {
            googleMarker.setPosition(e.latLng);
            document.getElementById('company_latitude').value = e.latLng.lat().toFixed(7);
            document.getElementById('company_longitude').value = e.latLng.lng().toFixed(7);
        });
    }

    function toggleMapProvider() {
        const select = document.getElementById('map_provider');
        mapProvider = select.value;
        const apiKeyInput = document.getElementById('google_maps_api_key');
        if (mapProvider === 'google') {
            apiKeyInput.classList.remove('d-none');
        } else {
            apiKeyInput.classList.add('d-none');
        }
        initMap();
    }

    // Use browser's current location
    function useCurrentLocation() {
        if (!navigator.geolocation) {
            alert('Geolocation is not supported by your browser.');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                document.getElementById('company_latitude').value = lat.toFixed(7);
                document.getElementById('company_longitude').value = lng.toFixed(7);
                if (mapProvider === 'google' && googleMap) {
                    googleMap.setCenter(new google.maps.LatLng(lat, lng));
                    googleMap.setZoom(16);
                    googleMarker.setPosition(new google.maps.LatLng(lat, lng));
                } else if (map) {
                    map.setView([lat, lng], 16);
                    marker.setLatLng([lat, lng]);
                } else {
                    initMap();
                }
            },
            (err) => {
                alert('Unable to get your current location: ' + err.message);
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    }

    // Search places using Places API (New) for Google Maps, Nominatim for OpenStreetMap
    async function searchPlace() {
        const query = document.getElementById('placeSearch').value.trim();
        if (!query) return;

        if (mapProvider === 'google') {
            const apiKey = document.getElementById('google_maps_api_key').value;
            if (!apiKey) {
                alert('Please enter Google Maps API Key first.');
                return;
            }

            try {
                const response = await fetch('https://places.googleapis.com/v1/places:searchText', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Goog-Api-Key': apiKey,
                        'X-Goog-FieldMask': 'places.displayName,places.location,places.formattedAddress'
                    },
                    body: JSON.stringify({
                        textQuery: query,
                        maxResultCount: 5,
                        languageCode: 'en'
                    })
                });

                if (!response.ok) {
                    const errorData = await response.json();
                    throw new Error(errorData.error?.message || 'Search failed');
                }

                const data = await response.json();
                const places = data.places || [];

                if (!places || places.length === 0) {
                    alert('No places found.');
                    return;
                }

                const place = places[0];
                const lat = place.location.latitude;
                const lng = place.location.longitude;
                document.getElementById('company_latitude').value = lat.toFixed(7);
                document.getElementById('company_longitude').value = lng.toFixed(7);

                if (googleMap) {
                    googleMap.setCenter(new google.maps.LatLng(lat, lng));
                    googleMap.setZoom(16);
                    googleMarker.setPosition(new google.maps.LatLng(lat, lng));
                }
            } catch (err) {
                let msg = 'Search failed: ' + err.message;
                if (err.message.includes('403')) {
                    msg = 'Places API (New) is not enabled for your API key. Please enable it in Google Cloud Console and ensure billing is active.';
                }
                alert(msg);
            }
        } else {
            // OpenStreetMap Nominatim search
            try {
                const response = await fetch(
                    `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}&limit=5`,
                    { headers: { 'Accept-Language': 'en' } }
                );
                const results = await response.json();

                if (!results || results.length === 0) {
                    alert('No places found.');
                    return;
                }

                const place = results[0];
                const lat = parseFloat(place.lat);
                const lng = parseFloat(place.lon);
                document.getElementById('company_latitude').value = lat.toFixed(7);
                document.getElementById('company_longitude').value = lng.toFixed(7);

                if (map) {
                    map.setView([lat, lng], 16);
                    marker.setLatLng([lat, lng]);
                }
            } catch (err) {
                alert('Search failed: ' + err.message);
            }
        }
    }

    function pickLocation() {
        initMap();
    }

    // Initialize map on page load
    document.addEventListener('DOMContentLoaded', function() {
        const lat = document.getElementById('company_latitude').value;
        const lng = document.getElementById('company_longitude').value;
        if (lat && lng) {
            initMap();
        } else {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        const lat = pos.coords.latitude;
                        const lng = pos.coords.longitude;
                        document.getElementById('company_latitude').value = lat.toFixed(7);
                        document.getElementById('company_longitude').value = lng.toFixed(7);
                        initMap();
                    },
                    () => initMap(),
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            } else {
                initMap();
            }
        }
    });
</script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endsection
