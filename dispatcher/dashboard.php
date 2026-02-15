<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('dispatcher');

$orders = readCSV(ORDERS_CSV);
$approvedOrders = array_filter($orders, fn($o) => $o['status'] === 'Approved');
$dispatchedOrders = array_filter($orders, fn($o) => $o['status'] === 'Dispatched');
$pendingOrders = array_filter($orders, fn($o) => $o['status'] === 'Pending');

$pageTitle = 'Dispatcher Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h4 class="fw-bold"><i class="bi bi-speedometer2"></i> Dispatcher Dashboard</h4>
        <p class="text-muted">Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?></p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card stat-card">
            <div class="card-body text-center">
                <div class="stat-value text-warning"><?php echo count($pendingOrders); ?></div>
                <div class="stat-label">Pending Approval</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card">
            <div class="card-body text-center">
                <div class="stat-value text-success"><?php echo count($approvedOrders); ?></div>
                <div class="stat-label">Ready to Dispatch</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card">
            <div class="card-body text-center">
                <div class="stat-value text-primary"><?php echo count($dispatchedOrders); ?></div>
                <div class="stat-label">Dispatched</div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-truck"></i> Orders Ready for Dispatch</h5>
        <a href="/dispatcher/orders.php" class="btn btn-sm btn-outline-success">View All Orders</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>ID</th><th>Dealer</th><th>Fertilizer</th><th>Qty</th><th>Action</th></tr></thead>
                <tbody>
                    <?php
                    $recentApproved = array_slice(array_reverse(array_values($approvedOrders)), 0, 10);
                    foreach ($recentApproved as $order): ?>
                    <tr>
                        <td>#<?php echo $order['order_id']; ?></td>
                        <td><?php echo htmlspecialchars($order['dealer_name']); ?> (<?php echo htmlspecialchars($order['dealer_location']); ?>)</td>
                        <td><?php echo htmlspecialchars($order['fertilizer_type']); ?></td>
                        <td><?php echo $order['quantity_mt']; ?> MT</td>
                        <td><a href="/dispatcher/orders.php?dispatch=<?php echo $order['order_id']; ?>" class="btn btn-sm btn-success"><i class="bi bi-truck"></i> Dispatch</a></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($recentApproved)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">No orders ready for dispatch</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
