<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('dispatcher');
$session = getSession();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dispatch_order'])) {
    $orderId = $_POST['order_id'];
    $driverName = trim($_POST['driver_name'] ?? '');
    $driverMobile = trim($_POST['driver_mobile'] ?? '');
    $vehicleNo = trim($_POST['vehicle_no'] ?? '');
    $route = trim($_POST['route'] ?? '');

    if (empty($driverName) || empty($vehicleNo) || empty($route)) {
        $error = 'Please fill in all dispatch details.';
    } else {
        $updated = updateCSVRow(ORDERS_CSV, 'order_id', $orderId, [
            'status' => 'Dispatched',
            'dispatched_at' => date('Y-m-d H:i:s'),
            'driver_name' => $driverName,
            'driver_mobile' => $driverMobile,
            'vehicle_no' => $vehicleNo,
            'route' => $route
        ]);
        if ($updated) {
            $success = 'Order #' . $orderId . ' has been dispatched successfully!';
        } else {
            $error = 'Failed to update order. Please try again.';
        }
    }
}

$orders = readCSV(ORDERS_CSV);
$statusFilter = $_GET['status'] ?? 'Approved';
$dispatchOrderId = $_GET['dispatch'] ?? '';

$filteredOrders = $orders;
if ($statusFilter !== 'all') {
    $filteredOrders = array_filter($orders, fn($o) => $o['status'] === $statusFilter);
}
$filteredOrders = array_reverse(array_values($filteredOrders));

$dispatchOrder = null;
if ($dispatchOrderId) {
    foreach ($orders as $o) {
        if ($o['order_id'] == $dispatchOrderId && $o['status'] === 'Approved') {
            $dispatchOrder = $o;
            break;
        }
    }
}

$pageTitle = 'Dispatch Orders';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12"><h4 class="fw-bold"><i class="bi bi-truck"></i> Order Dispatch</h4></div>
</div>

<?php if ($success): ?>
<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle"></i> <?php echo $success; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<?php if ($dispatchOrder): ?>
<div class="row justify-content-center mb-4">
    <div class="col-lg-8">
        <div class="card border-success">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-truck"></i> Dispatch Order #<?php echo $dispatchOrder['order_id']; ?></h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p><strong>Dealer:</strong> <?php echo htmlspecialchars($dispatchOrder['dealer_name']); ?></p>
                        <p><strong>Location:</strong> <?php echo htmlspecialchars($dispatchOrder['dealer_location']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Fertilizer:</strong> <?php echo htmlspecialchars($dispatchOrder['fertilizer_type']); ?></p>
                        <p><strong>Quantity:</strong> <?php echo $dispatchOrder['quantity_mt']; ?> MT / <?php echo $dispatchOrder['quantity_bags']; ?> Bags</p>
                    </div>
                </div>
                <hr>
                <form method="POST">
                    <?php echo tokenInput(); ?>
                    <input type="hidden" name="dispatch_order" value="1">
                    <input type="hidden" name="order_id" value="<?php echo $dispatchOrder['order_id']; ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Driver Name *</label>
                            <input type="text" class="form-control" name="driver_name" required placeholder="Enter driver name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Driver Mobile *</label>
                            <input type="tel" class="form-control" name="driver_mobile" placeholder="10-digit mobile">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Vehicle Number *</label>
                            <input type="text" class="form-control" name="vehicle_no" required placeholder="e.g., RJ-14-AB-1234">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Route (Multi-stop) *</label>
                            <input type="text" class="form-control" name="route" required placeholder="e.g., Vashi -> Bhilwara -> Jaipur">
                        </div>
                        <div class="col-12 text-center mt-3">
                            <button type="submit" class="btn btn-success btn-lg px-5"><i class="bi bi-send"></i> Confirm Dispatch</button>
                            <a href="<?php echo tokenUrl('/dispatcher/orders.php'); ?>" class="btn btn-outline-secondary btn-lg ms-2">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="mb-3">
    <div class="btn-group" role="group">
        <a href="<?php echo tokenUrl('/dispatcher/orders.php?status=all'); ?>" class="btn btn-<?php echo $statusFilter === 'all' ? 'success' : 'outline-success'; ?>">All</a>
        <a href="<?php echo tokenUrl('/dispatcher/orders.php?status=Approved'); ?>" class="btn btn-<?php echo $statusFilter === 'Approved' ? 'success' : 'outline-success'; ?>">Ready to Dispatch</a>
        <a href="<?php echo tokenUrl('/dispatcher/orders.php?status=Dispatched'); ?>" class="btn btn-<?php echo $statusFilter === 'Dispatched' ? 'primary' : 'outline-primary'; ?>">Dispatched</a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>ID</th><th>Employee</th><th>Dealer</th><th>Fertilizer</th><th>Qty</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($filteredOrders as $order): ?>
                    <tr>
                        <td>#<?php echo $order['order_id']; ?></td>
                        <td><?php echo htmlspecialchars($order['employee_name']); ?></td>
                        <td><?php echo htmlspecialchars($order['dealer_name']); ?> (<?php echo htmlspecialchars($order['dealer_location']); ?>)</td>
                        <td><?php echo htmlspecialchars($order['fertilizer_type']); ?></td>
                        <td><?php echo $order['quantity_mt']; ?> MT</td>
                        <td><span class="status-badge status-<?php echo strtolower($order['status']); ?>"><?php echo $order['status']; ?></span></td>
                        <td>
                            <?php if ($order['status'] === 'Approved'): ?>
                            <a href="<?php echo tokenUrl('/dispatcher/orders.php?dispatch=' . $order['order_id']); ?>" class="btn btn-sm btn-success"><i class="bi bi-truck"></i> Dispatch</a>
                            <?php elseif ($order['status'] === 'Dispatched'): ?>
                            <small class="text-muted"><?php echo htmlspecialchars($order['driver_name']); ?> | <?php echo htmlspecialchars($order['vehicle_no']); ?></small>
                            <?php else: ?> -
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($filteredOrders)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No orders found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
