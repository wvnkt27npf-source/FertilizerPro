<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('admin');
$session = getSession();

$users = readCSV(USERS_CSV);
$employees = array_filter($users, fn($u) => $u['role'] === 'employee');
$filterEmployee = $_GET['history_employee'] ?? '';

$locationHistory = readCSV(LOCATION_HISTORY_CSV);
if (!empty($filterEmployee)) {
    $locationHistory = array_filter($locationHistory, fn($h) => $h['employee_id'] == $filterEmployee);
    $locationHistory = array_values($locationHistory);
}

$employeeDistances = [];
$historyByEmployee = [];
foreach (readCSV(LOCATION_HISTORY_CSV) as $h) {
    $eid = $h['employee_id'];
    if (!isset($historyByEmployee[$eid])) {
        $historyByEmployee[$eid] = ['name' => $h['employee_name'], 'points' => []];
    }
    $historyByEmployee[$eid]['points'][] = $h;
}

function haversineDistance($lat1, $lon1, $lat2, $lon2) {
    $R = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    return $R * $c;
}

foreach ($historyByEmployee as $eid => $data) {
    $totalDist = 0;
    $points = $data['points'];
    for ($i = 1; $i < count($points); $i++) {
        $lat1 = floatval($points[$i-1]['latitude']);
        $lon1 = floatval($points[$i-1]['longitude']);
        $lat2 = floatval($points[$i]['latitude']);
        $lon2 = floatval($points[$i]['longitude']);
        if ($lat1 != 0 && $lon1 != 0 && $lat2 != 0 && $lon2 != 0) {
            $totalDist += haversineDistance($lat1, $lon1, $lat2, $lon2);
        }
    }
    $employeeDistances[$eid] = ['name' => $data['name'], 'distance' => round($totalDist, 2), 'points' => count($points)];
}

$token = getToken();
$pageTitle = 'Live Tracking';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <h4 class="mb-0"><i class="bi bi-geo-alt-fill" style="color:var(--primary);"></i> Live Employee Tracking</h4>
    <button id="refreshBtn" class="btn btn-success" onclick="loadLocations()">
        <i class="bi bi-arrow-clockwise"></i> Refresh
    </button>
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

<div class="row g-4 mt-2">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-signpost-2"></i> Total Distance Traveled</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Employee</th><th>Points Logged</th><th>Distance (km)</th></tr></thead>
                    <tbody>
                        <?php foreach ($employeeDistances as $stat): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($stat['name']); ?></td>
                            <td><?php echo $stat['points']; ?></td>
                            <td><?php echo $stat['distance']; ?> km</td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($employeeDistances)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No history data</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Travel Log</h5>
                <form method="GET" class="d-flex gap-2">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    <select class="form-select form-select-sm" name="history_employee" onchange="this.form.submit()" style="width:auto;">
                        <option value="">All Employees</option>
                        <?php foreach ($employees as $emp): ?>
                        <option value="<?php echo $emp['user_id']; ?>" <?php echo $filterEmployee == $emp['user_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($emp['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <div class="card-body p-0" style="max-height:400px;overflow-y:auto;">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Employee</th><th>Latitude</th><th>Longitude</th><th>Timestamp</th></tr></thead>
                    <tbody>
                        <?php
                        $historyToShow = array_slice(array_reverse($locationHistory), 0, 100);
                        foreach ($historyToShow as $h): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($h['employee_name']); ?></td>
                            <td><?php echo htmlspecialchars($h['latitude']); ?></td>
                            <td><?php echo htmlspecialchars($h['longitude']); ?></td>
                            <td><?php echo htmlspecialchars($h['timestamp']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($locationHistory)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No history data</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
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
