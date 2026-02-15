<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('employee');
$session = getSession();

$orders = readCSV(ORDERS_CSV);
$myOrders = array_filter($orders, fn($o) => $o['employee_id'] == $session['user_id']);
$orderItems = readCSV(ORDER_ITEMS_CSV);
$itemsByOrder = [];
foreach ($orderItems as $item) {
    $itemsByOrder[$item['order_id']][] = $item;
}
$locations = readCSV(LOCATIONS_CSV);
$myLocation = null;
foreach ($locations as $loc) {
    if ($loc['employee_id'] == $session['user_id']) {
        $myLocation = $loc;
        break;
    }
}
$dutyStatus = $myLocation ? $myLocation['duty_status'] : 'off';

$pendingCount = count(array_filter($myOrders, fn($o) => $o['status'] === 'Pending'));
$approvedCount = count(array_filter($myOrders, fn($o) => $o['status'] === 'Approved'));
$dispatchedCount = count(array_filter($myOrders, fn($o) => $o['status'] === 'Dispatched'));

$pageTitle = 'Employee Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-grid-1x2-fill" style="color:var(--primary);"></i> Dashboard</h4>
    <p>Welcome, <?php echo htmlspecialchars($session['name']); ?></p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body text-center py-4">
                <div style="width:48px; height:48px; border-radius:50%; background:<?php echo $dutyStatus === 'on' ? '#d1fae5' : '#f3f4f6'; ?>; display:flex; align-items:center; justify-content:center; margin:0 auto 12px;">
                    <i class="bi bi-geo-alt-fill" style="font-size:1.3rem; color:<?php echo $dutyStatus === 'on' ? '#059669' : '#9ca3af'; ?>;"></i>
                </div>
                <h6 class="text-muted mb-3" style="font-size:0.82rem; text-transform:uppercase; letter-spacing:0.5px; font-weight:600;">Duty Status</h6>
                <button id="dutyBtn" class="duty-toggle-btn <?php echo $dutyStatus === 'on' ? 'duty-on' : 'duty-off'; ?>" onclick="toggleDuty()">
                    <i class="bi bi-<?php echo $dutyStatus === 'on' ? 'stop-circle' : 'play-circle'; ?>" id="dutyIcon"></i>
                    <span id="dutyText"><?php echo $dutyStatus === 'on' ? 'Stop Duty' : 'Start Duty'; ?></span>
                </button>
                <p class="mt-3 mb-0" id="locationStatus">
                    <?php if ($dutyStatus === 'on'): ?>
                    <small style="color:var(--primary); font-weight:500;"><i class="bi bi-broadcast"></i> Location tracking active</small>
                    <?php else: ?>
                    <small class="text-muted"><i class="bi bi-geo-alt"></i> Location tracking off</small>
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="row g-3">
            <div class="col-4">
                <div class="stat-card border-warning">
                    <div class="card-body text-center">
                        <div class="stat-value" style="color:#d97706;"><?php echo $pendingCount; ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                </div>
            </div>
            <div class="col-4">
                <div class="stat-card border-success">
                    <div class="card-body text-center">
                        <div class="stat-value" style="color:var(--primary);"><?php echo $approvedCount; ?></div>
                        <div class="stat-label">Approved</div>
                    </div>
                </div>
            </div>
            <div class="col-4">
                <div class="stat-card border-primary">
                    <div class="card-body text-center">
                        <div class="stat-value" style="color:#3b82f6;"><?php echo $dispatchedCount; ?></div>
                        <div class="stat-label">Dispatched</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="mt-3">
            <a href="<?php echo tokenUrl('/employee/new_order.php'); ?>" class="btn btn-success btn-lg w-100">
                <i class="bi bi-plus-circle-fill"></i> Place New Order
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-list-check" style="color:var(--primary);"></i> Recent Orders</h6>
        <a href="<?php echo tokenUrl('/employee/my_orders.php'); ?>" class="btn btn-sm btn-outline-success">View All</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>ID</th><th>Dealer</th><th>Items</th><th>Status</th><th>Details</th></tr></thead>
                <tbody>
                    <?php
                    $recentOrders = array_slice(array_reverse(array_values($myOrders)), 0, 5);
                    foreach ($recentOrders as $order):
                        $oid = $order['order_id'];
                        $items = $itemsByOrder[$oid] ?? [];
                        $itemParts = [];
                        foreach ($items as $it) {
                            $itemParts[] = htmlspecialchars($it['fertilizer_name']) . ': ' . $it['quantity_bags'];
                        }
                        $itemsSummary = !empty($itemParts) ? implode(', ', $itemParts) . ' bags' : '-';
                    ?>
                    <tr>
                        <td><span class="fw-600">#<?php echo $order['order_id']; ?></span></td>
                        <td><?php echo htmlspecialchars($order['dealer_name']); ?></td>
                        <td><?php echo $itemsSummary; ?></td>
                        <td><span class="status-badge status-<?php echo strtolower($order['status']); ?>"><?php echo $order['status']; ?></span></td>
                        <td>
                            <?php if ($order['status'] === 'Dispatched' && !empty($order['driver_name'])): ?>
                            <small style="font-size:0.78rem;">
                                <i class="bi bi-truck"></i> <?php echo htmlspecialchars($order['driver_name']); ?><br>
                                <i class="bi bi-telephone"></i> <?php echo htmlspecialchars($order['driver_mobile']); ?><br>
                                <i class="bi bi-car-front"></i> <?php echo htmlspecialchars($order['vehicle_no']); ?>
                            </small>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($recentOrders)): ?>
                    <tr><td colspan="5" class="text-center py-4"><div class="empty-state"><i class="bi bi-inbox" style="font-size:1.5rem;"></i><br><span class="text-muted">No orders yet</span></div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$token = getToken();
$extraScripts = <<<SCRIPT
<script>
const AUTH_TOKEN = '{$token}';
let trackingInterval = null;
let isDutyOn = document.getElementById('dutyBtn').classList.contains('duty-on');

if (isDutyOn) { startTracking(); }

function toggleDuty() {
    if (isDutyOn) { stopDuty(); } else { startDuty(); }
}

function startDuty() {
    if (!navigator.geolocation) { alert('Geolocation is not supported.'); return; }
    navigator.geolocation.getCurrentPosition(function(pos) {
        sendDutyToggle('on', pos.coords.latitude, pos.coords.longitude);
        isDutyOn = true;
        updateDutyUI(true);
        startTracking();
    }, function(err) { alert('Please allow location access. Error: ' + err.message); }, { enableHighAccuracy: true });
}

function stopDuty() {
    navigator.geolocation.getCurrentPosition(function(pos) {
        sendDutyToggle('off', pos.coords.latitude, pos.coords.longitude);
    }, function() { sendDutyToggle('off', '', ''); });
    isDutyOn = false;
    updateDutyUI(false);
    stopTracking();
}

function startTracking() { sendLocation(); trackingInterval = setInterval(sendLocation, 120000); }
function stopTracking() { if (trackingInterval) { clearInterval(trackingInterval); trackingInterval = null; } }

function sendLocation() {
    if (!navigator.geolocation) return;
    navigator.geolocation.getCurrentPosition(function(pos) {
        fetch('/api/locations.php?token=' + AUTH_TOKEN, {
            method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ action: 'update_location', latitude: pos.coords.latitude, longitude: pos.coords.longitude })
        }).then(r => r.json()).then(d => console.log('Location updated')).catch(e => console.error('Location error:', e));
    }, function(e) { console.error('Geo error:', e.message); }, { enableHighAccuracy: true, timeout: 10000 });
}

function sendDutyToggle(status, lat, lng) {
    fetch('/api/locations.php?token=' + AUTH_TOKEN, {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ action: 'toggle_duty', status: status, latitude: lat, longitude: lng })
    }).then(r => r.json()).then(d => console.log('Duty updated')).catch(e => console.error('Duty error:', e));
}

function updateDutyUI(isOn) {
    const btn = document.getElementById('dutyBtn');
    const icon = document.getElementById('dutyIcon');
    const text = document.getElementById('dutyText');
    const status = document.getElementById('locationStatus');
    if (isOn) {
        btn.classList.remove('duty-off'); btn.classList.add('duty-on');
        icon.className = 'bi bi-stop-circle'; text.textContent = 'Stop Duty';
        status.innerHTML = '<small style="color:var(--primary); font-weight:500;"><i class="bi bi-broadcast"></i> Location tracking active</small>';
    } else {
        btn.classList.remove('duty-on'); btn.classList.add('duty-off');
        icon.className = 'bi bi-play-circle'; text.textContent = 'Start Duty';
        status.innerHTML = '<small class="text-muted"><i class="bi bi-geo-alt"></i> Location tracking off</small>';
    }
}
</script>
SCRIPT;
include __DIR__ . '/../includes/footer.php';
?>
