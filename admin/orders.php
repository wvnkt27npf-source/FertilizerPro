<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('admin');
$session = getSession();

$orders = readCSV(ORDERS_CSV);
$orders = array_reverse($orders);

$orderItems = readCSV(ORDER_ITEMS_CSV);
$itemsByOrder = [];
foreach ($orderItems as $item) {
    $itemsByOrder[$item['order_id']][] = $item;
}

$statusFilter = $_GET['status'] ?? 'all';
if ($statusFilter !== 'all') {
    $orders = array_filter($orders, fn($o) => $o['status'] === $statusFilter);
}

$pageTitle = 'Manage Orders';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-cart-check-fill" style="color:var(--primary);"></i> Order Management</h4>
</div>

<div class="mb-3">
    <div class="btn-group" role="group">
        <a href="<?php echo tokenUrl('/admin/orders.php?status=all'); ?>" class="btn btn-<?php echo $statusFilter === 'all' ? 'success' : 'outline-success'; ?>">All</a>
        <a href="<?php echo tokenUrl('/admin/orders.php?status=Pending'); ?>" class="btn btn-<?php echo $statusFilter === 'Pending' ? 'warning' : 'outline-warning'; ?>">Pending</a>
        <a href="<?php echo tokenUrl('/admin/orders.php?status=Approved'); ?>" class="btn btn-<?php echo $statusFilter === 'Approved' ? 'success' : 'outline-success'; ?>">Approved</a>
        <a href="<?php echo tokenUrl('/admin/orders.php?status=Dispatched'); ?>" class="btn btn-<?php echo $statusFilter === 'Dispatched' ? 'primary' : 'outline-primary'; ?>">Dispatched</a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Order ID</th><th>Employee</th><th>Dealer</th><th>Fertilizer</th>
                        <th>Status</th><th>Date</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <?php
                    $items = $itemsByOrder[$order['order_id']] ?? [];
                    $itemsSummary = [];
                    foreach ($items as $item) {
                        $itemsSummary[] = htmlspecialchars($item['fertilizer_name']) . ' (' . $item['quantity_bags'] . ' bags)';
                    }
                    $itemsText = !empty($itemsSummary) ? implode(', ', $itemsSummary) : '-';
                    ?>
                    <tr>
                        <td>#<?php echo $order['order_id']; ?></td>
                        <td><?php echo htmlspecialchars($order['employee_name']); ?></td>
                        <td>
                            <?php echo htmlspecialchars($order['dealer_name']); ?>
                            <br><small class="text-muted"><?php echo htmlspecialchars($order['dealer_location']); ?></small>
                        </td>
                        <td><?php echo $itemsText; ?></td>
                        <td><span class="status-badge status-<?php echo strtolower($order['status']); ?>"><?php echo $order['status']; ?></span></td>
                        <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                        <td>
                            <?php if ($order['status'] === 'Pending'): ?>
                            <form method="POST" action="<?php echo tokenUrl('/api/orders.php'); ?>" style="display:inline">
                                <?php echo tokenInput(); ?>
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                <input type="hidden" name="redirect" value="<?php echo tokenUrl('/admin/orders.php?status=' . $statusFilter); ?>">
                                <button type="submit" class="btn btn-sm btn-success" title="Approve"><i class="bi bi-check-lg"></i> Approve</button>
                            </form>
                            <form method="POST" action="<?php echo tokenUrl('/api/orders.php'); ?>" style="display:inline">
                                <?php echo tokenInput(); ?>
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                <input type="hidden" name="redirect" value="<?php echo tokenUrl('/admin/orders.php?status=' . $statusFilter); ?>">
                                <button type="submit" class="btn btn-sm btn-danger" title="Reject"><i class="bi bi-x-lg"></i></button>
                            </form>
                            <?php elseif ($order['status'] === 'Dispatched'): ?>
                            <small class="text-muted">
                                <i class="bi bi-truck"></i> <?php echo htmlspecialchars($order['driver_name']); ?><br>
                                <?php echo htmlspecialchars($order['vehicle_no']); ?>
                            </small>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($orders)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No orders found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
