<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('admin');
$session = getSession();

$orders = readCSV(ORDERS_CSV);
$orderItems = readCSV(ORDER_ITEMS_CSV);
$inventory = readCSV(INVENTORY_CSV);
$dealers = readCSV(DEALERS_CSV);
$users = readCSV(USERS_CSV);
$inquiries = readCSV(INQUIRIES_CSV);

$filterFromDate = $_GET['from_date'] ?? '';
$filterToDate = $_GET['to_date'] ?? '';
$filterEmployee = $_GET['employee'] ?? '';
$filterDealer = $_GET['dealer'] ?? '';
$filterFertilizer = $_GET['fertilizer'] ?? '';

$employees = array_filter($users, fn($u) => $u['role'] === 'employee');
$fertilizerList = $inventory;

$filteredOrders = $orders;
if (!empty($filterFromDate)) {
    $filteredOrders = array_filter($filteredOrders, fn($o) => $o['created_at'] >= $filterFromDate);
}
if (!empty($filterToDate)) {
    $filteredOrders = array_filter($filteredOrders, fn($o) => substr($o['created_at'], 0, 10) <= $filterToDate);
}
if (!empty($filterEmployee)) {
    $filteredOrders = array_filter($filteredOrders, fn($o) => $o['employee_id'] == $filterEmployee);
}
if (!empty($filterDealer)) {
    $filteredOrders = array_filter($filteredOrders, fn($o) => $o['dealer_id'] == $filterDealer);
}
$filteredOrders = array_values($filteredOrders);

$filteredOrderIds = array_column($filteredOrders, 'order_id');
$filteredItems = array_filter($orderItems, fn($item) => in_array($item['order_id'], $filteredOrderIds));
if (!empty($filterFertilizer)) {
    $filteredItems = array_filter($filteredItems, fn($item) => $item['fertilizer_id'] == $filterFertilizer);
}
$filteredItems = array_values($filteredItems);

if (!empty($filterFertilizer)) {
    $orderIdsWithFertilizer = array_unique(array_column($filteredItems, 'order_id'));
    $filteredOrders = array_filter($filteredOrders, fn($o) => in_array($o['order_id'], $orderIdsWithFertilizer));
    $filteredOrders = array_values($filteredOrders);
}

$totalOrders = count($filteredOrders);
$pendingOrders = count(array_filter($filteredOrders, fn($o) => $o['status'] === 'Pending'));
$approvedOrders = count(array_filter($filteredOrders, fn($o) => $o['status'] === 'Approved'));
$dispatchedOrders = count(array_filter($filteredOrders, fn($o) => $o['status'] === 'Dispatched'));
$rejectedOrders = count(array_filter($filteredOrders, fn($o) => $o['status'] === 'Rejected'));

$totalBags = 0;
foreach ($filteredItems as $item) {
    $totalBags += intval($item['quantity_bags']);
}

$employeeStats = [];
foreach ($filteredOrders as $o) {
    $eid = $o['employee_id'];
    if (!isset($employeeStats[$eid])) {
        $employeeStats[$eid] = ['name' => $o['employee_name'], 'orders' => 0, 'bags' => 0, 'dealers' => []];
    }
    $employeeStats[$eid]['orders']++;
    $employeeStats[$eid]['dealers'][$o['dealer_id']] = true;
}
foreach ($filteredItems as $item) {
    $orderId = $item['order_id'];
    foreach ($filteredOrders as $o) {
        if ($o['order_id'] == $orderId) {
            $eid = $o['employee_id'];
            if (isset($employeeStats[$eid])) {
                $employeeStats[$eid]['bags'] += intval($item['quantity_bags']);
            }
            break;
        }
    }
}

$dealerStats = [];
foreach ($filteredOrders as $o) {
    $did = $o['dealer_id'];
    if (!isset($dealerStats[$did])) {
        $dealerStats[$did] = ['name' => $o['dealer_name'], 'orders' => 0, 'bags' => 0, 'fertilizers' => []];
    }
    $dealerStats[$did]['orders']++;
}
foreach ($filteredItems as $item) {
    $orderId = $item['order_id'];
    foreach ($filteredOrders as $o) {
        if ($o['order_id'] == $orderId) {
            $did = $o['dealer_id'];
            if (isset($dealerStats[$did])) {
                $dealerStats[$did]['bags'] += intval($item['quantity_bags']);
                $dealerStats[$did]['fertilizers'][$item['fertilizer_name']] = true;
            }
            break;
        }
    }
}

$fertilizerStats = [];
foreach ($filteredItems as $item) {
    $fid = $item['fertilizer_id'];
    if (!isset($fertilizerStats[$fid])) {
        $fertilizerStats[$fid] = ['name' => $item['fertilizer_name'], 'bags' => 0];
    }
    $fertilizerStats[$fid]['bags'] += intval($item['quantity_bags']);
}

$monthlyTrend = [];
foreach ($filteredOrders as $o) {
    $month = substr($o['created_at'], 0, 7);
    if (!empty($month)) {
        if (!isset($monthlyTrend[$month])) $monthlyTrend[$month] = 0;
        $monthlyTrend[$month]++;
    }
}
ksort($monthlyTrend);

$token = getToken();
$pageTitle = 'Reports';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-bar-chart-fill" style="color:var(--primary);"></i> Reports & Analytics</h4>
</div>

<div class="card mb-4">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filters</h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            <div class="col-md-2">
                <label class="form-label fw-semibold">From Date</label>
                <input type="date" class="form-control" name="from_date" value="<?php echo htmlspecialchars($filterFromDate); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">To Date</label>
                <input type="date" class="form-control" name="to_date" value="<?php echo htmlspecialchars($filterToDate); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Employee</label>
                <select class="form-select" name="employee">
                    <option value="">All Employees</option>
                    <?php foreach ($employees as $emp): ?>
                    <option value="<?php echo $emp['user_id']; ?>" <?php echo $filterEmployee == $emp['user_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($emp['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Dealer</label>
                <select class="form-select" name="dealer">
                    <option value="">All Dealers</option>
                    <?php foreach ($dealers as $d): ?>
                    <option value="<?php echo $d['dealer_id']; ?>" <?php echo $filterDealer == $d['dealer_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['dealer_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Fertilizer</label>
                <select class="form-select" name="fertilizer">
                    <option value="">All Fertilizers</option>
                    <?php foreach ($fertilizerList as $f): ?>
                    <option value="<?php echo $f['fertilizer_id']; ?>" <?php echo $filterFertilizer == $f['fertilizer_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($f['fertilizer_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-success"><i class="bi bi-search"></i> Filter</button>
                <a href="<?php echo tokenUrl('/admin/reports.php'); ?>" class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i> Clear</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-2 col-md-4 col-6">
        <div class="card stat-card"><div class="card-body text-center">
            <div class="stat-value text-dark"><?php echo $totalOrders; ?></div>
            <div class="stat-label">Total Orders</div>
        </div></div>
    </div>
    <div class="col-lg-2 col-md-4 col-6">
        <div class="card stat-card"><div class="card-body text-center">
            <div class="stat-value text-warning"><?php echo $pendingOrders; ?></div>
            <div class="stat-label">Pending</div>
        </div></div>
    </div>
    <div class="col-lg-2 col-md-4 col-6">
        <div class="card stat-card"><div class="card-body text-center">
            <div class="stat-value text-success"><?php echo $approvedOrders; ?></div>
            <div class="stat-label">Approved</div>
        </div></div>
    </div>
    <div class="col-lg-2 col-md-4 col-6">
        <div class="card stat-card"><div class="card-body text-center">
            <div class="stat-value text-primary"><?php echo $dispatchedOrders; ?></div>
            <div class="stat-label">Dispatched</div>
        </div></div>
    </div>
    <div class="col-lg-2 col-md-4 col-6">
        <div class="card stat-card"><div class="card-body text-center">
            <div class="stat-value text-danger"><?php echo $rejectedOrders; ?></div>
            <div class="stat-label">Rejected</div>
        </div></div>
    </div>
    <div class="col-lg-2 col-md-4 col-6">
        <div class="card stat-card"><div class="card-body text-center">
            <div class="stat-value text-info"><?php echo $totalBags; ?></div>
            <div class="stat-label">Total Bags</div>
        </div></div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-person"></i> Employee-wise Sales</h5></div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Employee</th><th>Orders</th><th>Bags Sold</th><th>Dealers Served</th></tr></thead>
                    <tbody>
                        <?php foreach ($employeeStats as $stat): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($stat['name']); ?></td>
                            <td><?php echo $stat['orders']; ?></td>
                            <td><?php echo $stat['bags']; ?></td>
                            <td><?php echo count($stat['dealers']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($employeeStats)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No data</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-shop"></i> Dealer-wise Purchases</h5></div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Dealer</th><th>Orders</th><th>Bags Purchased</th><th>Fertilizers</th></tr></thead>
                    <tbody>
                        <?php foreach ($dealerStats as $stat): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($stat['name']); ?></td>
                            <td><?php echo $stat['orders']; ?></td>
                            <td><?php echo $stat['bags']; ?></td>
                            <td><?php echo implode(', ', array_keys($stat['fertilizers'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($dealerStats)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No data</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-basket"></i> Fertilizer-wise Sales</h5></div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Fertilizer</th><th>Total Bags Sold</th></tr></thead>
                    <tbody>
                        <?php foreach ($fertilizerStats as $stat): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($stat['name']); ?></td>
                            <td><?php echo $stat['bags']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($fertilizerStats)): ?>
                        <tr><td colspan="2" class="text-center text-muted py-3">No data</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-calendar3"></i> Monthly Trend</h5></div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Month</th><th>Orders</th></tr></thead>
                    <tbody>
                        <?php foreach ($monthlyTrend as $month => $count): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($month); ?></td>
                            <td><?php echo $count; ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($monthlyTrend)): ?>
                        <tr><td colspan="2" class="text-center text-muted py-3">No data</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
