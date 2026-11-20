{{-- 1-Tap Emergency SOS Modal & Animated Radar Scanner Component --}}
<div id="sosModalBackdrop" class="sos-modal-backdrop" style="display: none;" aria-hidden="true">
    <div class="sos-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="sosModalTitle">
        <!-- Close Button -->
        <button type="button" class="sos-modal-close" id="closeSosModalBtn" aria-label="Close modal">&times;</button>

        <!-- Initial Setup / Geolocation Stage -->
        <div id="sosSetupStage" class="sos-stage">
            <div class="sos-header-banner">
                <div class="sos-icon-badge">
                    <span class="sos-siren-emoji">🚨</span>
                </div>
                <div>
                    <h2 id="sosModalTitle" class="sos-title">1-Tap Emergency SOS</h2>
                    <p class="sos-subtitle">Instant nearby ambulance cascade auto-dispatch</p>
                </div>
            </div>

            <!-- Geolocation Status Banner -->
            <div id="sosGeoBanner" class="sos-geo-banner sos-geo-detecting">
                <div class="sos-spinner-small" id="sosGeoSpinner"></div>
                <div id="sosGeoText">
                    <strong>Detecting GPS location...</strong>
                    <small>Please allow location permission for nearest ambulance matching.</small>
                </div>
            </div>

            <form id="sosDispatchForm" class="sos-form" onsubmit="return false;">
                <input type="hidden" id="sosLat" name="latitude" value="">
                <input type="hidden" id="sosLng" name="longitude" value="">

                <div class="sos-field-group">
                    <label for="sosEmergencyType">Emergency Nature *</label>
                    <select id="sosEmergencyType" name="emergency_type" required class="sos-input">
                        <option value="Cardiac / Heart Attack">Cardiac / Heart Attack</option>
                        <option value="Accident / Trauma">Accident / Road Trauma</option>
                        <option value="Pregnancy / Maternity">Pregnancy / Maternity</option>
                        <option value="Respiratory / Oxygen Critical">Respiratory / Oxygen Critical</option>
                        <option value="Critical Emergency">General Critical Emergency</option>
                    </select>
                </div>

                <div class="sos-form-row">
                    <div class="sos-field-group" style="flex: 2;">
                        <label for="sosContactPhone">Contact Phone *</label>
                        <input type="tel" id="sosContactPhone" name="contact_phone" required class="sos-input"
                            placeholder="e.g. 01712345678"
                            value="{{ auth()->check() ? (auth()->user()->phone ?? '') : '' }}">
                    </div>
                    <div class="sos-field-group" style="flex: 1;">
                        <label for="sosPatientCount">Patients</label>
                        <input type="number" id="sosPatientCount" name="patient_count" min="1" max="10" value="1" class="sos-input">
                    </div>
                </div>

                <div class="sos-field-group">
                    <label for="sosPickupAddress">Pickup Location / Address *</label>
                    <textarea id="sosPickupAddress" name="pickup_address" rows="2" required class="sos-input"
                        placeholder="Detecting GPS address... you can also type landmarks"></textarea>
                </div>

                <div class="sos-action-area">
                    <button type="button" id="triggerAutoDispatchBtn" class="sos-dispatch-btn">
                        <span class="sos-btn-pulse"></span>
                        <span class="sos-btn-text">⚡ DISPATCH NEAREST AMBULANCE NOW</span>
                    </button>
                    <small class="sos-guarantee-note">🔒 Cascades through nearest available drivers within 25s acceptance windows.</small>
                </div>
            </form>
        </div>

        <!-- Radar Scanner Stage (Active Cascade) -->
        <div id="sosRadarStage" class="sos-stage" style="display: none;">
            <div class="sos-radar-header">
                <span class="sos-badge-live">LIVE SOS CASCADE</span>
                <h3 id="sosRadarTitle">Searching for Nearest Ambulance</h3>
                <p id="sosRadarSubtitle" class="sos-radar-sub">Contacting closest verified driver within radius...</p>
            </div>

            <!-- Animated Radar Visual -->
            <div class="sos-radar-container">
                <div class="sos-radar-sweep"></div>
                <div class="sos-radar-circle circle-1"></div>
                <div class="sos-radar-circle circle-2"></div>
                <div class="sos-radar-circle circle-3"></div>
                <div class="sos-radar-crosshair-h"></div>
                <div class="sos-radar-crosshair-v"></div>
                <div class="sos-radar-center-dot"></div>
                <!-- Simulated Candidate Blips -->
                <div class="sos-radar-blip blip-1" id="radarBlip"></div>
            </div>

            <!-- Candidate Match Progress Card -->
            <div class="sos-candidate-card" id="sosCandidateCard">
                <div class="sos-candidate-row">
                    <div class="sos-candidate-avatar">🚑</div>
                    <div class="sos-candidate-info">
                        <h4 id="sosCandidateDriverName">Pinging Nearest Candidate...</h4>
                        <p id="sosCandidateVehicle">Vehicle: Locating...</p>
                        <p id="sosCandidateDistance" class="sos-distance-tag">Distance: Calculating...</p>
                    </div>
                    <div class="sos-countdown-box">
                        <span class="sos-countdown-num" id="sosCountdownNum">25</span>
                        <span class="sos-countdown-label">sec window</span>
                    </div>
                </div>

                <div class="sos-cascade-progress-bar-wrap">
                    <div class="sos-cascade-progress-bar" id="sosProgressBar" style="width: 100%;"></div>
                </div>

                <p id="sosStatusMsg" class="sos-status-msg">
                    Pinging driver phone. Waiting for response...
                </p>
            </div>

            <!-- Cancel / Fallback Action -->
            <div class="sos-radar-footer" id="sosRadarFooter">
                <a id="sosManualTrackingLink" href="#" class="sos-view-details-btn" style="display: none;">
                    View Live Request Status &rarr;
                </a>
            </div>
        </div>
    </div>
</div>

<style>
/* 1-Tap SOS & Radar Styles */
.sos-modal-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background: rgba(15, 23, 42, 0.75);
    backdrop-filter: blur(6px);
    z-index: 99999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    animation: sosFadeIn 0.25s ease-out;
}

@keyframes sosFadeIn {
    from { opacity: 0; transform: scale(0.96); }
    to { opacity: 1; transform: scale(1); }
}

.sos-modal-dialog {
    background: #ffffff;
    border-radius: 16px;
    max-width: 520px;
    width: 100%;
    overflow: hidden;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
    position: relative;
    border: 1px solid #e2e8f0;
}

.sos-modal-close {
    position: absolute;
    top: 14px;
    right: 16px;
    background: #f1f5f9;
    border: none;
    font-size: 24px;
    line-height: 1;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    cursor: pointer;
    color: #475569;
    z-index: 10;
    transition: all 0.2s;
}
.sos-modal-close:hover { background: #e2e8f0; color: #0f172a; }

.sos-header-banner {
    background: linear-gradient(135deg, #b91c1c 0%, #dc2626 50%, #ea580c 100%);
    color: #ffffff;
    padding: 22px 20px;
    display: flex;
    align-items: center;
    gap: 14px;
}

.sos-icon-badge {
    width: 52px;
    height: 52px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    flex-shrink: 0;
    box-shadow: 0 0 15px rgba(255, 255, 255, 0.4);
}

.sos-title {
    font-size: 20px;
    font-weight: 800;
    margin: 0;
    color: #ffffff;
    letter-spacing: -0.02em;
}

.sos-subtitle {
    margin: 2px 0 0 0;
    font-size: 13px;
    color: #fecaca;
}

.sos-geo-banner {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 18px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    font-size: 13px;
    color: #334155;
}

.sos-geo-banner.sos-geo-success {
    background: #f0fdf4;
    border-color: #bbf7d0;
    color: #166534;
}

.sos-geo-banner.sos-geo-error {
    background: #fef2f2;
    border-color: #fecaca;
    color: #991b1b;
}

.sos-spinner-small {
    width: 16px;
    height: 16px;
    border: 2px solid #cbd5e1;
    border-top-color: #dc2626;
    border-radius: 50%;
    animation: sosSpin 0.75s linear infinite;
    flex-shrink: 0;
}

@keyframes sosSpin {
    to { transform: rotate(360deg); }
}

.sos-form {
    padding: 20px;
}

.sos-form-row {
    display: flex;
    gap: 12px;
}

.sos-field-group {
    margin-bottom: 14px;
}

.sos-field-group label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 6px;
}

.sos-input {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 14px;
    color: #0f172a;
    background: #ffffff;
    box-sizing: border-box;
    font-family: inherit;
    transition: border-color 0.2s;
}

.sos-input:focus {
    outline: none;
    border-color: #dc2626;
    box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15);
}

.sos-action-area {
    margin-top: 18px;
    text-align: center;
}

.sos-dispatch-btn {
    width: 100%;
    background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
    color: #ffffff;
    border: none;
    padding: 14px 20px;
    font-size: 15px;
    font-weight: 800;
    border-radius: 10px;
    cursor: pointer;
    box-shadow: 0 4px 14px rgba(220, 38, 38, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: transform 0.15s, box-shadow 0.15s;
    letter-spacing: 0.5px;
}

.sos-dispatch-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 20px rgba(220, 38, 38, 0.6);
}

.sos-guarantee-note {
    display: block;
    margin-top: 8px;
    font-size: 11.5px;
    color: #64748b;
}

/* Radar Visual Styles */
.sos-radar-stage {
    padding: 24px 20px;
    text-align: center;
    background: #0f172a;
    color: #f8fafc;
}

#sosRadarStage {
    background: #090d16;
    color: #f8fafc;
    padding: 24px 20px;
    text-align: center;
}

.sos-badge-live {
    background: #dc2626;
    color: #ffffff;
    font-size: 10px;
    font-weight: 800;
    padding: 3px 8px;
    border-radius: 4px;
    letter-spacing: 1px;
    display: inline-block;
    margin-bottom: 6px;
    animation: sosPulseBadge 1.5s infinite;
}

@keyframes sosPulseBadge {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

.sos-radar-container {
    width: 190px;
    height: 190px;
    margin: 20px auto;
    border-radius: 50%;
    background: radial-gradient(circle, #064e3b 0%, #022c22 70%, #011b15 100%);
    border: 2px solid #059669;
    position: relative;
    overflow: hidden;
    box-shadow: 0 0 25px rgba(16, 185, 129, 0.25);
}

.sos-radar-sweep {
    position: absolute;
    top: 50%;
    left: 50%;
    width: 95px;
    height: 95px;
    transform-origin: 0% 0%;
    background: linear-gradient(45deg, rgba(16, 185, 129, 0.8) 0%, rgba(16, 185, 129, 0) 70%);
    animation: sosSweep 2s linear infinite;
    border-radius: 0 100% 0 0;
}

@keyframes sosSweep {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.sos-radar-circle {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    border: 1px solid rgba(16, 185, 129, 0.35);
    border-radius: 50%;
    pointer-events: none;
}
.circle-1 { width: 50px; height: 50px; }
.circle-2 { width: 110px; height: 110px; }
.circle-3 { width: 170px; height: 170px; }

.sos-radar-crosshair-h {
    position: absolute;
    top: 50%;
    left: 0;
    width: 100%;
    height: 1px;
    background: rgba(16, 185, 129, 0.3);
}
.sos-radar-crosshair-v {
    position: absolute;
    top: 0;
    left: 50%;
    width: 1px;
    height: 100%;
    background: rgba(16, 185, 129, 0.3);
}
.sos-radar-center-dot {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 7px;
    height: 7px;
    background: #34d399;
    border-radius: 50%;
    box-shadow: 0 0 8px #10b981;
}

.sos-radar-blip {
    position: absolute;
    top: 30%;
    left: 65%;
    width: 10px;
    height: 10px;
    background: #f87171;
    border-radius: 50%;
    box-shadow: 0 0 10px #ef4444;
    animation: sosBlipPulse 1.2s infinite;
}

@keyframes sosBlipPulse {
    0% { transform: scale(0.8); opacity: 1; }
    50% { transform: scale(1.6); opacity: 0.4; }
    100% { transform: scale(0.8); opacity: 1; }
}

.sos-candidate-card {
    background: #1e293b;
    border: 1px solid #334155;
    border-radius: 12px;
    padding: 14px;
    margin-top: 14px;
    text-align: left;
}

.sos-candidate-row {
    display: flex;
    align-items: center;
    gap: 12px;
}

.sos-candidate-avatar {
    font-size: 26px;
    background: #0f172a;
    padding: 8px;
    border-radius: 10px;
    line-height: 1;
}

.sos-candidate-info h4 {
    margin: 0;
    font-size: 14px;
    color: #f1f5f9;
}
.sos-candidate-info p {
    margin: 2px 0 0 0;
    font-size: 12px;
    color: #94a3b8;
}
.sos-distance-tag {
    color: #38bdf8 !important;
    font-weight: 700;
}

.sos-countdown-box {
    margin-left: auto;
    text-align: center;
    background: #0f172a;
    border: 1px solid #dc2626;
    padding: 6px 10px;
    border-radius: 8px;
    min-width: 58px;
}
.sos-countdown-num {
    display: block;
    font-size: 20px;
    font-weight: 800;
    color: #ef4444;
    line-height: 1;
}
.sos-countdown-label {
    font-size: 9px;
    text-transform: uppercase;
    color: #94a3b8;
}

.sos-cascade-progress-bar-wrap {
    height: 4px;
    background: #334155;
    border-radius: 2px;
    margin-top: 12px;
    overflow: hidden;
}

.sos-cascade-progress-bar {
    height: 100%;
    background: linear-gradient(90deg, #10b981, #ef4444);
    transition: width 1s linear;
}

.sos-status-msg {
    margin: 10px 0 0 0;
    font-size: 12.5px;
    color: #cbd5e1;
    text-align: center;
}

.sos-view-details-btn {
    display: inline-block;
    margin-top: 14px;
    padding: 10px 18px;
    background: #10b981;
    color: #ffffff;
    font-weight: 700;
    font-size: 13.5px;
    border-radius: 8px;
    text-decoration: none;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
}

/* Pulsing 1-Tap Trigger Button Component */
.emergency-sos-pulse-btn {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    background: linear-gradient(135deg, #b91c1c 0%, #dc2626 50%, #991b1b 100%);
    color: #ffffff;
    border: none;
    padding: 10px 18px;
    border-radius: 10px;
    cursor: pointer;
    box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.7), 0 4px 14px rgba(220, 38, 38, 0.5);
    animation: sosPulseRing 2s infinite;
    text-decoration: none;
    transition: transform 0.15s;
    font-family: inherit;
    text-align: left;
}

.emergency-sos-pulse-btn:hover {
    transform: scale(1.03);
}

@keyframes sosPulseRing {
    0% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.7), 0 4px 14px rgba(220, 38, 38, 0.5); }
    70% { box-shadow: 0 0 0 14px rgba(220, 38, 38, 0), 0 4px 14px rgba(220, 38, 38, 0.5); }
    100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0), 0 4px 14px rgba(220, 38, 38, 0.5); }
}

.sos-icon-pulse {
    font-size: 22px;
    line-height: 1;
    display: inline-block;
    animation: sosWiggle 1s ease-in-out infinite;
}

@keyframes sosWiggle {
    0%, 100% { transform: rotate(0deg); }
    25% { transform: rotate(-10deg); }
    75% { transform: rotate(10deg); }
}

.sos-text strong {
    display: block;
    font-size: 13.5px;
    font-weight: 800;
    letter-spacing: 0.5px;
    line-height: 1.2;
}

.sos-text small {
    display: block;
    font-size: 10.5px;
    opacity: 0.9;
    font-weight: 500;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const backdrop = document.getElementById('sosModalBackdrop');
    const closeBtn = document.getElementById('closeSosModalBtn');
    const setupStage = document.getElementById('sosSetupStage');
    const radarStage = document.getElementById('sosRadarStage');

    const latInput = document.getElementById('sosLat');
    const lngInput = document.getElementById('sosLng');
    const pickupInput = document.getElementById('sosPickupAddress');
    const geoBanner = document.getElementById('sosGeoBanner');
    const geoSpinner = document.getElementById('sosGeoSpinner');
    const geoText = document.getElementById('sosGeoText');

    const triggerBtn = document.getElementById('triggerAutoDispatchBtn');
    const radarTitle = document.getElementById('sosRadarTitle');
    const radarSubtitle = document.getElementById('sosRadarSubtitle');
    const candidateDriverName = document.getElementById('sosCandidateDriverName');
    const candidateVehicle = document.getElementById('sosCandidateVehicle');
    const candidateDistance = document.getElementById('sosCandidateDistance');
    const countdownNum = document.getElementById('sosCountdownNum');
    const progressBar = document.getElementById('sosProgressBar');
    const statusMsg = document.getElementById('sosStatusMsg');
    const manualTrackingLink = document.getElementById('sosManualTrackingLink');

    let activeEmergencyRequestId = null;
    let pollInterval = null;
    let countdownInterval = null;
    let currentSeconds = 25;

    // Open Modal Handlers
    window.openEmergencySosModal = function () {
        if (!backdrop) return;
        backdrop.style.display = 'flex';
        setupStage.style.display = 'block';
        radarStage.style.display = 'none';

        // Trigger Geolocation
        detectUserLocation();
    };

    // Close Modal Handler
    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            if (pollInterval) clearInterval(pollInterval);
            if (countdownInterval) clearInterval(countdownInterval);
            backdrop.style.display = 'none';
        });
    }

    // Attach to any SOS trigger button on page
    document.querySelectorAll('.js-open-emergency-sos-modal').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            window.openEmergencySosModal();
        });
    });

    // Geolocation detection
    function detectUserLocation() {
        if (!navigator.geolocation) {
            setGeoFallback('Geolocation is not supported by your browser. Please type your location.');
            return;
        }

        geoBanner.className = 'sos-geo-banner sos-geo-detecting';
        geoSpinner.style.display = 'inline-block';
        geoText.innerHTML = '<strong>Detecting exact GPS coordinates...</strong><small>Please allow permission</small>';

        navigator.geolocation.getCurrentPosition(
            function (position) {
                const lat = position.coords.latitude.toFixed(6);
                const lng = position.coords.longitude.toFixed(6);
                latInput.value = lat;
                lngInput.value = lng;

                geoBanner.className = 'sos-geo-banner sos-geo-success';
                geoSpinner.style.display = 'none';
                geoText.innerHTML = `<strong>📍 GPS Fixed: ${lat}, ${lng}</strong><small>Ready for straight-line Haversine ambulance matching</small>`;

                if (!pickupInput.value || pickupInput.value.startsWith('GPS Location')) {
                    pickupInput.value = `Current GPS Location (${lat}, ${lng})`;
                }
            },
            function (err) {
                console.warn('Geolocation error:', err);
                setGeoFallback('Could not auto-detect location. Defaulting to Dhaka Center (23.8103, 90.4125).');
                // Sensible default coordinates so request can still be submitted
                latInput.value = '23.8103';
                lngInput.value = '90.4125';
                if (!pickupInput.value) {
                    pickupInput.value = 'Dhaka, Bangladesh';
                }
            },
            { enableHighAccuracy: true, timeout: 8000 }
        );
    }

    function setGeoFallback(message) {
        geoBanner.className = 'sos-geo-banner sos-geo-error';
        geoSpinner.style.display = 'none';
        geoText.innerHTML = `<strong>Notice:</strong> <small>${message}</small>`;
    }

    // Dispatch Trigger
    if (triggerBtn) {
        triggerBtn.addEventListener('click', function () {
            const emergencyType = document.getElementById('sosEmergencyType').value;
            const phone = document.getElementById('sosContactPhone').value.trim();
            const patientCount = document.getElementById('sosPatientCount').value || 1;
            const pickupAddress = pickupInput.value.trim();
            let lat = latInput.value;
            let lng = lngInput.value;

            if (!phone) {
                alert('Please enter your contact phone number.');
                return;
            }
            if (!pickupAddress) {
                alert('Please enter your pickup location.');
                return;
            }
            if (!lat || !lng) {
                lat = '23.8103';
                lng = '90.4125';
            }

            // Switch to Radar Scanner Stage
            setupStage.style.display = 'none';
            radarStage.style.display = 'block';
            radarTitle.textContent = 'Contacting Nearest Ambulance...';
            statusMsg.textContent = 'Broadcasting SOS signal to closest available fleet drivers...';

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                || '{{ csrf_token() }}';

            fetch('{{ route("emergency-requests.auto-dispatch") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    latitude: parseFloat(lat),
                    longitude: parseFloat(lng),
                    emergency_type: emergencyType,
                    patient_count: parseInt(patientCount),
                    contact_phone: phone,
                    pickup_address: pickupAddress
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.emergency_request_id) {
                    activeEmergencyRequestId = data.emergency_request_id;
                    startCascadePolling(data.emergency_request_id, data.status_url, data.tracking_url);
                } else if (data.errors) {
                    alert('Could not start SOS: ' + Object.values(data.errors).flat().join('\n'));
                    setupStage.style.display = 'block';
                    radarStage.style.display = 'none';
                }
            })
            .catch(err => {
                console.error(err);
                statusMsg.textContent = 'Network error contacting dispatch server. Please try again.';
            });
        });
    }

    function startCascadePolling(requestId, statusUrl, trackingUrl) {
        manualTrackingLink.href = trackingUrl;
        manualTrackingLink.style.display = 'inline-block';

        // Local timer countdown for the 25s window
        currentSeconds = 25;
        if (countdownInterval) clearInterval(countdownInterval);
        countdownInterval = setInterval(function () {
            if (currentSeconds > 0) {
                currentSeconds--;
                countdownNum.textContent = currentSeconds;
                progressBar.style.width = ((currentSeconds / 25) * 100) + '%';
            }
        }, 1000);

        function checkStatus() {
            fetch(statusUrl, {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(status => {
                updateRadarUI(status, trackingUrl);
            })
            .catch(err => console.warn('Polling error:', err));
        }

        checkStatus();
        if (pollInterval) clearInterval(pollInterval);
        pollInterval = setInterval(checkStatus, 2500);
    }

    function updateRadarUI(status, trackingUrl) {
        if (status.remaining_seconds !== undefined) {
            currentSeconds = status.remaining_seconds;
            countdownNum.textContent = currentSeconds;
            progressBar.style.width = ((currentSeconds / 25) * 100) + '%';
        }

        const candidates = status.dispatched_candidates || [];
        const currentCandidate = candidates[candidates.length - 1];

        if (currentCandidate) {
            candidateDriverName.textContent = currentCandidate.driver_name || 'Assigned Driver';
            candidateVehicle.textContent = 'Ambulance: ' + (currentCandidate.vehicle_number || 'En Route');
            candidateDistance.textContent = 'Distance: ' + (currentCandidate.distance_km ? currentCandidate.distance_km + ' km' : 'Nearby');
        }

        if (status.is_matched) {
            // MATCHED SUCCESS!
            clearInterval(pollInterval);
            clearInterval(countdownInterval);
            radarTitle.innerHTML = '✅ AMBULANCE MATCHED!';
            radarTitle.style.color = '#34d399';
            radarSubtitle.textContent = 'Driver accepted your emergency request and is en route.';
            statusMsg.innerHTML = '<strong style="color: #34d399;">Success! Redirecting to live tracking...</strong>';
            progressBar.style.width = '100%';
            progressBar.style.background = '#10b981';

            setTimeout(function () {
                window.location.href = trackingUrl;
            }, 1500);
        } else if (status.is_timed_out) {
            // TIMED OUT
            clearInterval(pollInterval);
            clearInterval(countdownInterval);
            radarTitle.textContent = '⚠️ Dispatch Escalated';
            radarTitle.style.color = '#f87171';
            radarSubtitle.textContent = 'All nearest automated drivers are currently occupied.';
            statusMsg.innerHTML = '<span style="color: #fbbf24;">Your request has been escalated directly to emergency dispatch supervision.</span>';
            progressBar.style.width = '0%';
        } else {
            statusMsg.textContent = `Attempting Candidate #${candidates.length}. Driver response window active (${currentSeconds}s)...`;
        }
    }
});
</script>
