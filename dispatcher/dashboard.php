<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('dispatcher');
$session = getSession();

$orders = readCSV(ORDERS_CSV);
$orderItems = readCSV(ORDER_ITEMS_CSV);
$itemsByOrder = [];
foreach ($orderItems as $item) {
    $itemsByOrder[$item['order_id']][] = $item;
}
$approvedOrders = array_filter($orders, fn($o) => $o['status'] === 'Approved');
$dispatchedOrders = array_filter($orders, fn($o) => $o['status'] === 'Dispatched');
$pendingOrders = array_filter($orders, fn($o) => $o['status'] === 'Pending');

$pageTitle = 'Dispatcher Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-grid-1x2-fill" style="color:var(--primary);"></i> Dispatcher Dashboard</h4>
    <p>Welcome, <?php echo htmlspecialchars($session['name']); ?></p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card border-warning">
            <div class="card-body text-center">
                <div class="stat-value" style="color:#d97706;"><?php echo count($pendingOrders); ?></div>
                <div class="stat-label">Pending Approval</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card border-success">
            <div class="card-body text-center">
                <div class="stat-value" style="color:var(--primary);"><?php echo count($approvedOrders); ?></div>
                <div class="stat-label">Ready to Dispatch</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card border-primary">
            <div class="card-body text-center">
                <div class="stat-value" style="color:#3b82f6;"><?php echo count($dispatchedOrders); ?></div>
                <div class="stat-label">Dispatched</div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-truck" style="color:var(--primary);"></i> Orders Ready for Dispatch</h6>
        <a href="<?php echo tokenUrl('/dispatcher/orders.php'); ?>" class="btn btn-sm btn-outline-success">View All Orders</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>ID</th><th>Dealer</th><th>Items</th><th>Action</th></tr></thead>
                <tbody>
                    <?php
                    $recentApproved = array_slice(array_reverse(array_values($approvedOrders)), 0, 10);
                    foreach ($recentApproved as $order):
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
                        <td><?php echo htmlspecialchars($order['dealer_name']); ?> <small class="text-muted">(<?php echo htmlspecialchars($order['dealer_location']); ?>)</small></td>
                        <td><?php echo $itemsSummary; ?></td>
                        <td><a href="<?php echo tokenUrl('/dispatcher/orders.php?dispatch=' . $order['order_id']); ?>" class="btn btn-sm btn-success"><i class="bi bi-truck"></i> Dispatch</a></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($recentApproved)): ?>
                    <tr><td colspan="4" class="text-center py-4"><div class="empty-state"><i class="bi bi-inbox" style="font-size:1.5rem;"></i><br><span class="text-muted">No orders ready for dispatch</span></div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
