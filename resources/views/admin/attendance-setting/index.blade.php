@extends('layouts.admin')

@section('content')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <!-- Geocoder CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css" />

    <style>
        #map {
            height: 400px;
            width: 100%;
            border-radius: 0.475rem;
            border: 1px solid #EFF2F5;
            z-index: 1;
        }
    </style>

    <div class="d-flex flex-column flex-column-fluid">
        <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
            <div id="kt_app_toolbar_container" class="app-container container-fluid d-flex flex-stack">
                <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                    <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                        Attendance Settings</h1>
                    <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                        <li class="breadcrumb-item text-muted">
                            <a href="{{ route('admin.dashboard') }}" class="text-muted text-hover-primary">Dashboard</a>
                        </li>
                        <li class="breadcrumb-item">
                            <span class="bullet bg-gray-500 w-5px h-2px"></span>
                        </li>
                        <li class="breadcrumb-item text-muted">Master Organization</li>
                        <li class="breadcrumb-item">
                            <span class="bullet bg-gray-500 w-5px h-2px"></span>
                        </li>
                        <li class="breadcrumb-item text-muted">Attendance Settings</li>
                    </ul>
                </div>
            </div>
        </div>
        <div id="kt_app_content" class="app-content flex-column-fluid">
            <div id="kt_app_content_container" class="app-container container-fluid">
                <div class="card card-flush h-lg-100">
                    <div class="card-header pt-7">
                        <div class="card-title">
                            <span class="svg-icon svg-icon-1 me-2">
                                <i class="ki-duotone ki-setting-2 fs-2"></i>
                            </span>
                            <h2>Edit Attendance Parameters</h2>
                        </div>
                    </div>
                    <div class="card-body pt-5">
                        @if (session('success'))
                            <div class="alert alert-success d-flex align-items-center p-5 mb-10">
                                <i class="ki-duotone ki-shield-tick fs-2hx text-success me-4"><span
                                        class="path1"></span><span class="path2"></span></i>
                                <div class="d-flex flex-column">
                                    <h4 class="mb-1 text-success">Success</h4>
                                    <span>{{ session('success') }}</span>
                                </div>
                            </div>
                        @endif

                        <form action="{{ route('admin.attendance.settings.update') }}" method="POST">
                            @csrf

                            <!-- Map Container -->
                            <div class="row mb-6">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <label class="form-label fs-6 fw-bold mb-0">Select Office Location</label>
                                        <a href="https://www.google.com/maps" target="_blank"
                                            class="btn btn-sm btn-light-primary">
                                            <i class="ki-duotone ki-map fs-2 me-1"><span class="path1"></span><span
                                                    class="path2"></span><span class="path3"></span></i>
                                            Open Google Maps
                                        </a>
                                    </div>
                                    <div id="map"></div>
                                    <div class="form-text mt-2">
                                        Search location using the magnifier icon or drag the marker. <br>
                                        If not found, you can find it on Google Maps, right-click the location, copy the
                                        coordinates, and paste them into the fields below.
                                    </div>
                                </div>
                            </div>

                            <div class="row mb-6">
                                <div class="col-lg-6 mb-4 mb-lg-0">
                                    <label class="required form-label fs-6 fw-bold mb-3">Office Location (Latitude)</label>
                                    <input type="text" name="latitude" id="latitude"
                                        class="form-control form-control-lg form-control-solid" placeholder="e.g. -6.200000"
                                        value="{{ old('latitude', $setting->latitude) }}" required />
                                </div>
                                <div class="col-lg-6">
                                    <label class="required form-label fs-6 fw-bold mb-3">Office Location (Longitude)</label>
                                    <input type="text" name="longitude" id="longitude"
                                        class="form-control form-control-lg form-control-solid"
                                        placeholder="e.g. 106.816666" value="{{ old('longitude', $setting->longitude) }}"
                                        required />
                                </div>
                            </div>

                            <div class="row mb-6">
                                <div class="col-lg-6 mb-4 mb-lg-0">
                                    <label class="required form-label fs-6 fw-bold mb-3">Allowed Radius (Meters)</label>
                                    <input type="number" name="radius" id="radius"
                                        class="form-control form-control-lg form-control-solid" placeholder="e.g. 100"
                                        value="{{ old('radius', $setting->radius) }}" required />
                                    <div class="form-text">Maximum distance from office location to allow check-in.</div>
                                </div>
                                <div class="col-lg-6">
                                    <label class="required form-label fs-6 fw-bold mb-3">Late Arrival Threshold (Jam
                                        Telat)</label>
                                    <input type="time" name="late_start_time"
                                        class="form-control form-control-lg form-control-solid"
                                        value="{{ old('late_start_time', $setting->late_start_time) }}" required />
                                    <div class="form-text">Time after which attendance is considered "Late".</div>
                                </div>
                            </div>

                            <div class="row mb-6">
                                <div class="col-lg-6 mb-4 mb-lg-0">
                                    <label class="required form-label fs-6 fw-bold mb-3">Late Penalty Per Hour (Potongan per
                                        Jam)</label>
                                    <div class="input-group input-group-solid input-group-lg">
                                        <span class="input-group-text">Rp</span>
                                        <input type="text" id="penalty_per_hour_display"
                                            class="form-control form-control-solid amount-display-input" placeholder="0"
                                            data-target="penalty_per_hour"
                                            value="{{ number_format(old('penalty_per_hour', $setting->penalty_per_hour), 0, ',', '.') }}"
                                            required />
                                        <input type="hidden" name="penalty_per_hour" id="penalty_per_hour"
                                            value="{{ old('penalty_per_hour', $setting->penalty_per_hour) }}" />
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <label class="required form-label fs-6 fw-bold mb-3">Penalty Start Time (Kapan
                                        dipotong)</label>
                                    <input type="time" name="penalty_cutoff_value"
                                        class="form-control form-control-lg form-control-solid"
                                        value="{{ old('penalty_cutoff_value', $setting->penalty_cutoff_value) }}"
                                        required />
                                    <div class="form-text">The specific time when the penalty calculation starts or applies.
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary">
                                    <span class="indicator-label">Save Changes</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var latInput = document.getElementById('latitude');
            var lngInput = document.getElementById('longitude');
            var radiusInput = document.getElementById('radius');

            // Default to Jakarta if no value
            var lat = parseFloat(latInput.value) || -6.200000;
            var lng = parseFloat(lngInput.value) || 106.816666;
            var radius = parseInt(radiusInput.value) || 100;

            var map = L.map('map').setView([lat, lng], 15);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            var marker = L.marker([lat, lng], {
                draggable: true
            }).addTo(map);

            var circle = L.circle([lat, lng], {
                color: 'blue',
                fillColor: '#30a6e6',
                fillOpacity: 0.1,
                radius: radius
            }).addTo(map);

            function updateInputs(lat, lng) {
                latInput.value = lat;
                lngInput.value = lng;
            }

            function updateRadius(r) {
                circle.setRadius(r);
            }

            // Sync marker and inputs
            function updateMarkerAndCircle(lat, lng, pan = true) {
                var newLatLng = new L.LatLng(lat, lng);
                marker.setLatLng(newLatLng);
                circle.setLatLng(newLatLng);
                if (pan) map.panTo(newLatLng);
                updateInputs(lat, lng);
            }

            marker.on('dragend', function(e) {
                var position = marker.getLatLng();
                updateInputs(position.lat, position.lng);
                circle.setLatLng(position);
            });

            map.on('click', function(e) {
                updateMarkerAndCircle(e.latlng.lat, e.latlng.lng, false); // Don't pan on click to avoid jitter
            });

            // Update map when inputs change manually
            function onManualInputChange() {
                var lat = parseFloat(latInput.value);
                var lng = parseFloat(lngInput.value);
                if (!isNaN(lat) && !isNaN(lng)) {
                    var newLatLng = new L.LatLng(lat, lng);
                    marker.setLatLng(newLatLng);
                    circle.setLatLng(newLatLng);
                    map.panTo(newLatLng);
                }
            }

            latInput.addEventListener('change', onManualInputChange);
            lngInput.addEventListener('change', onManualInputChange);

            radiusInput.addEventListener('input', function() {
                var r = this.value;
                if (r) {
                    updateRadius(r);
                }
            });

            // Use ArcGIS provider for better business/location search (closer to Google Maps)
            var geocoder = L.Control.geocoder({
                    defaultMarkGeocode: false,
                    geocoder: L.Control.Geocoder.arcgis()
                })
                .on('markgeocode', function(e) {
                    var bbox = e.geocode.bbox;
                    var poly = L.polygon([
                        bbox.getSouthEast(),
                        bbox.getNorthEast(),
                        bbox.getNorthWest(),
                        bbox.getSouthWest()
                    ]);
                    map.fitBounds(poly.getBounds());

                    var center = e.geocode.center;
                    updateMarkerAndCircle(center.lat, center.lng);
                })
                .addTo(map);

            // Resize map on load just in case of layout shifts
            setTimeout(function() {
                map.invalidateSize()
            }, 400);
        });
    </script>
@endpush