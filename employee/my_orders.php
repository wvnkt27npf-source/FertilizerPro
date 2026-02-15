<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('employee');
$session = getSession();

$orders = readCSV(ORDERS_CSV);
$myOrders = array_filter($orders, fn($o) => $o['employee_id'] == $session['user_id']);
$myOrders = array_reverse(array_values($myOrders));
$orderItems = readCSV(ORDER_ITEMS_CSV);
$itemsByOrder = [];
foreach ($orderItems as $item) {
    $itemsByOrder[$item['order_id']][] = $item;
}

$pageTitle = 'My Orders';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <h4 class="mb-0"><i class="bi bi-list-check" style="color:var(--primary);"></i> My Orders</h4>
    <a href="<?php echo tokenUrl('/employee/new_order.php'); ?>" class="btn btn-success"><i class="bi bi-plus-circle-fill"></i> New Order</a>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>ID</th><th>Dealer</th><th>Items</th><th>Status</th><th>Date</th><th>Dispatch Details</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($myOrders as $order):
                        $oid = $order['order_id'];
                        $items = $itemsByOrder[$oid] ?? [];
                        $itemParts = [];
                        foreach ($items as $it) {
                            $itemParts[] = htmlspecialchars($it['fertilizer_name']) . ': ' . $it['quantity_bags'];
                        }
                        $itemsSummary = !empty($itemParts) ? implode(', ', $itemParts) . ' bags' : '-';
                    ?>
                    <tr>
                        <td>#<?php echo $order['order_id']; ?></td>
                        <td>
                            <?php echo htmlspecialchars($order['dealer_name']); ?>
                            <br><small class="text-muted"><?php echo htmlspecialchars($order['dealer_location']); ?></small>
                        </td>
                        <td><?php echo $itemsSummary; ?></td>
                        <td><span class="status-badge status-<?php echo strtolower($order['status']); ?>"><?php echo $order['status']; ?></span></td>
                        <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                        <td>
                            <?php if ($order['status'] === 'Dispatched' && !empty($order['driver_name'])): ?>
                            <div class="card border-0 bg-light p-2">
                                <small>
                                    <strong><i class="bi bi-person"></i> Driver:</strong> <?php echo htmlspecialchars($order['driver_name']); ?><br>
                                    <strong><i class="bi bi-telephone"></i> Mobile:</strong> <?php echo htmlspecialchars($order['driver_mobile']); ?><br>
                                    <strong><i class="bi bi-car-front"></i> Vehicle:</strong> <?php echo htmlspecialchars($order['vehicle_no']); ?><br>
                                    <strong><i class="bi bi-signpost-2"></i> Route:</strong> <?php echo htmlspecialchars($order['route']); ?>
                                    <?php if (!empty($order['freight_cost'])): ?><br>
                                    <strong><i class="bi bi-currency-rupee"></i> Freight:</strong> ₹<?php echo htmlspecialchars($order['freight_cost']); ?>
                                    <?php endif; ?>
                                </small>
                            </div>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($myOrders)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No orders found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
