<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('admin');
$session = getSession();

$pageTitle = 'Live Tracking';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <h4 class="fw-bold mb-0"><i class="bi bi-geo-alt"></i> Live Employee Tracking</h4>
        <button id="refreshBtn" class="btn btn-success" onclick="loadLocations()">
            <i class="bi bi-arrow-clockwise"></i> Refresh
        </button>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body p-2">
                <div id="map"></div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-people"></i> Employee Status</h5>
            </div>
            <div class="card-body p-0">
                <div id="employeeList">
                    <div class="text-center py-4 text-muted">Loading...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$token = getToken();
$extraScripts = <<<SCRIPT
<script>
const AUTH_TOKEN = '{$token}';
let map, markers = {};

function initMap() {
    map = L.map('map').setView([20.5937, 78.9629], 5);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);
    loadLocations();
    setInterval(loadLocations, 30000);
}

function loadLocations() {
    fetch('/api/locations.php?action=get_all&token=' + AUTH_TOKEN)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                updateMap(data.locations);
                updateEmployeeList(data.locations);
            }
        })
        .catch(err => console.error('Error loading locations:', err));
}

function updateMap(locations) {
    Object.values(markers).forEach(m => map.removeLayer(m));
    markers = {};

    locations.forEach(loc => {
        if (loc.latitude && loc.longitude && loc.latitude !== '' && loc.longitude !== '') {
            let color = loc.duty_status === 'on' ? 'green' : 'gray';
            let icon = L.divIcon({
                className: 'custom-marker',
                html: '<div style="background:' + color + ';width:12px;height:12px;border-radius:50%;border:2px solid white;box-shadow:0 0 4px rgba(0,0,0,0.3);"></div>',
                iconSize: [12, 12]
            });
            let marker = L.marker([parseFloat(loc.latitude), parseFloat(loc.longitude)], {icon: icon})
                .addTo(map)
                .bindPopup('<strong>' + loc.employee_name + '</strong><br>Status: ' + (loc.duty_status === 'on' ? 'On Duty' : 'Off Duty') + '<br>Last Update: ' + loc.timestamp);
            markers[loc.employee_id] = marker;
        }
    });

    let activeCoords = locations
        .filter(l => l.latitude && l.longitude && l.latitude !== '' && l.longitude !== '')
        .map(l => [parseFloat(l.latitude), parseFloat(l.longitude)]);
    if (activeCoords.length > 0) {
        map.fitBounds(activeCoords, {padding: [50, 50]});
    }
}

function updateEmployeeList(locations) {
    let html = '<ul class="list-group list-group-flush">';
    if (locations.length === 0) {
        html += '<li class="list-group-item text-center text-muted">No employee data available</li>';
    }
    locations.forEach(loc => {
        let statusClass = loc.duty_status === 'on' ? 'success' : 'secondary';
        let statusText = loc.duty_status === 'on' ? 'On Duty' : 'Off Duty';
        html += '<li class="list-group-item d-flex justify-content-between align-items-center"><div><strong>' + loc.employee_name + '</strong><br><small class="text-muted">' + (loc.timestamp || 'No data') + '</small></div><span class="badge bg-' + statusClass + '">' + statusText + '</span></li>';
    });
    html += '</ul>';
    document.getElementById('employeeList').innerHTML = html;
}

document.addEventListener('DOMContentLoaded', function() {
    let link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
    document.head.appendChild(link);

    let script = document.createElement('script');
    script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
    script.onload = initMap;
    document.head.appendChild(script);
});
</script>
SCRIPT;
include __DIR__ . '/../includes/footer.php';
?>
