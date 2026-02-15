<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('admin');
$session = getSession();

$orders = readCSV(ORDERS_CSV);
$inventory = readCSV(INVENTORY_CSV);
$dealers = readCSV(DEALERS_CSV);
$users = readCSV(USERS_CSV);
$inquiries = readCSV(INQUIRIES_CSV);

$totalOrders = count($orders);
$pendingOrders = count(array_filter($orders, fn($o) => $o['status'] === 'Pending'));
$approvedOrders = count(array_filter($orders, fn($o) => $o['status'] === 'Approved'));
$dispatchedOrders = count(array_filter($orders, fn($o) => $o['status'] === 'Dispatched'));
$rejectedOrders = count(array_filter($orders, fn($o) => $o['status'] === 'Rejected'));

$employeeOrders = [];
foreach ($orders as $o) {
    $name = $o['employee_name'];
    if (!isset($employeeOrders[$name])) $employeeOrders[$name] = 0;
    $employeeOrders[$name]++;
}
arsort($employeeOrders);

$fertilizerOrders = [];
foreach ($orders as $o) {
    $type = $o['fertilizer_type'];
    if (!isset($fertilizerOrders[$type])) $fertilizerOrders[$type] = ['count' => 0, 'total_mt' => 0];
    $fertilizerOrders[$type]['count']++;
    $fertilizerOrders[$type]['total_mt'] += floatval($o['quantity_mt']);
}

$dealerOrders = [];
foreach ($orders as $o) {
    $dealer = $o['dealer_name'];
    if (!isset($dealerOrders[$dealer])) $dealerOrders[$dealer] = 0;
    $dealerOrders[$dealer]++;
}
arsort($dealerOrders);

$totalStockMt = array_sum(array_column($inventory, 'stock_mt'));
$totalStockValue = 0;
foreach ($inventory as $item) {
    $totalStockValue += floatval($item['stock_mt']) * floatval($item['price_per_mt']);
}

$pageTitle = 'Reports';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h4 class="fw-bold"><i class="bi bi-bar-chart"></i> Reports & Analytics</h4>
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
            <div class="stat-value text-info"><?php echo count($inquiries); ?></div>
            <div class="stat-label">Inquiries</div>
        </div></div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-box-seam"></i> Inventory Summary</h5></div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Fertilizer</th><th>Stock (MT)</th><th>Stock (Bags)</th><th>Value (INR)</th></tr></thead>
                    <tbody>
                        <?php foreach ($inventory as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['fertilizer_name']); ?></td>
                            <td><?php echo $item['stock_mt']; ?></td>
                            <td><?php echo $item['stock_bags']; ?></td>
                            <td><?php echo number_format(floatval($item['stock_mt']) * floatval($item['price_per_mt']), 0); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="table-success fw-bold">
                            <td>Total</td>
                            <td><?php echo $totalStockMt; ?> MT</td>
                            <td><?php echo array_sum(array_column($inventory, 'stock_bags')); ?></td>
                            <td><?php echo number_format($totalStockValue, 0); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-person"></i> Orders by Employee</h5></div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Employee</th><th>Orders</th><th>Share</th></tr></thead>
                    <tbody>
                        <?php foreach (array_slice($employeeOrders, 0, 10) as $name => $count): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($name); ?></td>
                            <td><?php echo $count; ?></td>
                            <td>
                                <div class="progress" style="height:20px;">
                                    <div class="progress-bar bg-success" style="width:<?php echo $totalOrders > 0 ? round(($count/$totalOrders)*100) : 0; ?>%">
                                        <?php echo $totalOrders > 0 ? round(($count/$totalOrders)*100) : 0; ?>%
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($employeeOrders)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No data</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-basket"></i> Orders by Fertilizer</h5></div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Fertilizer</th><th>Orders</th><th>Total MT</th></tr></thead>
                    <tbody>
                        <?php foreach ($fertilizerOrders as $type => $data): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($type); ?></td>
                            <td><?php echo $data['count']; ?></td>
                            <td><?php echo number_format($data['total_mt'], 2); ?> MT</td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($fertilizerOrders)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No data</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-shop"></i> Orders by Dealer</h5></div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Dealer</th><th>Orders</th><th>Share</th></tr></thead>
                    <tbody>
                        <?php foreach (array_slice($dealerOrders, 0, 10) as $dealer => $count): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($dealer); ?></td>
                            <td><?php echo $count; ?></td>
                            <td>
                                <div class="progress" style="height:20px;">
                                    <div class="progress-bar bg-primary" style="width:<?php echo $totalOrders > 0 ? round(($count/$totalOrders)*100) : 0; ?>%">
                                        <?php echo $totalOrders > 0 ? round(($count/$totalOrders)*100) : 0; ?>%
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($dealerOrders)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No data</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
