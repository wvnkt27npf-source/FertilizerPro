<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
require_once __DIR__ . '/../includes/notifications.php';
requireRole('dispatcher');
$session = getSession();

$success = '';
$error = '';
$dispatchedOrderDetails = null;

$allOrderItems = readCSV(ORDER_ITEMS_CSV);

function getOrderItems($orderId, $allItems) {
    return array_filter($allItems, fn($item) => $item['order_id'] == $orderId);
}

function getItemsSummary($orderId, $allItems) {
    $items = getOrderItems($orderId, $allItems);
    $parts = [];
    foreach ($items as $item) {
        $parts[] = htmlspecialchars($item['fertilizer_name']) . ': ' . $item['quantity_bags'];
    }
    return implode(', ', $parts);
}

function getItemsSummaryPlain($orderId, $allItems) {
    $items = getOrderItems($orderId, $allItems);
    $parts = [];
    foreach ($items as $item) {
        $parts[] = $item['fertilizer_name'] . ': ' . $item['quantity_bags'] . ' Bags';
    }
    return implode(', ', $parts);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dispatch_order'])) {
    $orderId = $_POST['order_id'];
    $driverName = trim($_POST['driver_name'] ?? '');
    $driverMobile = trim($_POST['driver_mobile'] ?? '');
    $vehicleNo = trim($_POST['vehicle_no'] ?? '');
    $route = trim($_POST['route'] ?? '');
    $freightCost = trim($_POST['freight_cost'] ?? '0');

    if (empty($driverName) || empty($vehicleNo) || empty($route)) {
        $error = 'Please fill in all dispatch details.';
    } else {
        $totalBagsNeeded = 0;
        $preCheckItems = getOrderItems($orderId, $allOrderItems);
        foreach ($preCheckItems as $pci) {
            $totalBagsNeeded += intval($pci['quantity_bags']);
        }
        $preCheckStock = readCSV(BAGS_STOCK_CSV);
        $availableBags = !empty($preCheckStock) ? intval($preCheckStock[0]['current_stock']) : 0;
        if ($availableBags <= 0) {
            $error = 'Dispatch blocked! Bags (packing material) stock is 0. Please add bags inward before dispatching.';
        } elseif ($totalBagsNeeded > $availableBags) {
            $error = 'Dispatch blocked! This order needs ' . number_format($totalBagsNeeded) . ' bags but only ' . number_format($availableBags) . ' bags are available. Please add more bags stock.';
        }
    }

    if (empty($error)) {
        $ordersBefore = readCSV(ORDERS_CSV);
        $targetOrder = null;
        foreach ($ordersBefore as $ob) {
            if ($ob['order_id'] == $orderId) {
                $targetOrder = $ob;
                break;
            }
        }

        $updated = updateCSVRow(ORDERS_CSV, 'order_id', $orderId, [
            'status' => 'Dispatched',
            'dispatched_at' => date('Y-m-d H:i:s'),
            'driver_name' => $driverName,
            'driver_mobile' => $driverMobile,
            'vehicle_no' => $vehicleNo,
            'route' => $route,
            'freight_cost' => $freightCost
        ]);
        if ($updated && $targetOrder) {
            $success = 'Order #' . $orderId . ' has been dispatched successfully!';
            $dispatchedOrderDetails = $targetOrder;
            $dispatchedOrderDetails['driver_name'] = $driverName;
            $dispatchedOrderDetails['driver_mobile'] = $driverMobile;
            $dispatchedOrderDetails['vehicle_no'] = $vehicleNo;
            $dispatchedOrderDetails['route'] = $route;
            $dispatchedOrderDetails['freight_cost'] = $freightCost;
            $dispatchedOrderDetails['dispatched_at'] = date('Y-m-d H:i:s');
            $dispatchedOrderDetails['status'] = 'Dispatched';

            $totalBagsUsed = 0;
            $dispItems = getOrderItems($orderId, $allOrderItems);
            foreach ($dispItems as $di) {
                $totalBagsUsed += intval($di['quantity_bags']);
            }
            if ($totalBagsUsed > 0) {
                $bagsStockRows = readCSV(BAGS_STOCK_CSV);
                if (!empty($bagsStockRows)) {
                    $currentBags = intval($bagsStockRows[0]['current_stock']);
                    $newBags = max(0, $currentBags - $totalBagsUsed);
                    $bagsThreshold = intval($bagsStockRows[0]['low_stock_threshold']);
                    updateCSVRow(BAGS_STOCK_CSV, 'id', '1', [
                        'current_stock' => $newBags,
                        'last_updated' => date('Y-m-d H:i:s')
                    ]);
                    if ($bagsThreshold > 0 && $newBags <= $bagsThreshold) {
                        notifyLowBagsStock($newBags, $bagsThreshold);
                    }
                }
            }

            notifyDispatchGroup($orderId, $targetOrder['dealer_name'], $driverName, $vehicleNo, $route);
        } elseif (!$updated) {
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

<div class="page-header">
    <h4><i class="bi bi-truck" style="color:var(--primary);"></i> Order Dispatch</h4>
</div>

<?php if ($success && $dispatchedOrderDetails): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-circle"></i> <?php echo $success; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<div class="row justify-content-center mb-4">
    <div class="col-lg-8">
        <div class="card border-success">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-check-circle"></i> Dispatch Confirmed - Order #<?php echo htmlspecialchars($dispatchedOrderDetails['order_id']); ?></h5>
            </div>
            <div class="card-body text-center">
                <?php
                    $itemsSummary = getItemsSummaryPlain($dispatchedOrderDetails['order_id'], $allOrderItems);
                    $waMsg = "🚚 *Dispatch Details*\n";
                    $waMsg .= "Order: #" . $dispatchedOrderDetails['order_id'] . "\n";
                    $waMsg .= "Dealer: " . $dispatchedOrderDetails['dealer_name'] . "\n";
                    $waMsg .= "Location: " . $dispatchedOrderDetails['dealer_location'] . "\n";
                    $waMsg .= "Items: " . $itemsSummary . "\n";
                    $waMsg .= "Vehicle: " . $dispatchedOrderDetails['vehicle_no'] . "\n";
                    $waMsg .= "Route: " . $dispatchedOrderDetails['route'] . "\n";
                    $waMsg .= "Freight Cost: ₹" . $dispatchedOrderDetails['freight_cost'] . "\n";
                    $waMsg .= "Date: " . $dispatchedOrderDetails['dispatched_at'];
                    $driverMobileClean = preg_replace('/[^0-9]/', '', $dispatchedOrderDetails['driver_mobile']);
                    if (strlen($driverMobileClean) === 10) {
                        $driverMobileClean = '91' . $driverMobileClean;
                    }
                    $waUrl = 'https://wa.me/' . $driverMobileClean . '?text=' . urlencode($waMsg);
                ?>
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <a href="<?php echo $waUrl; ?>" target="_blank" class="btn btn-success btn-lg">
                        <i class="bi bi-whatsapp"></i> Send to Driver via WhatsApp
                    </a>
                    <button type="button" class="btn btn-primary btn-lg" onclick="printReceipt()">
                        <i class="bi bi-printer"></i> Print Receipt
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="printReceiptArea" style="display:none;">
    <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="text-align:center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 15px;">
            <h2 style="margin:0;">Dispatch Receipt</h2>
            <p style="margin:5px 0; color:#666;">Order #<?php echo htmlspecialchars($dispatchedOrderDetails['order_id']); ?></p>
        </div>
        <table style="width:100%; border-collapse:collapse; margin-bottom:15px;">
            <tr><td style="padding:8px; border-bottom:1px solid #ddd; font-weight:bold; width:40%;">Dealer</td><td style="padding:8px; border-bottom:1px solid #ddd;"><?php echo htmlspecialchars($dispatchedOrderDetails['dealer_name']); ?></td></tr>
            <tr><td style="padding:8px; border-bottom:1px solid #ddd; font-weight:bold;">Location</td><td style="padding:8px; border-bottom:1px solid #ddd;"><?php echo htmlspecialchars($dispatchedOrderDetails['dealer_location']); ?></td></tr>
            <tr><td style="padding:8px; border-bottom:1px solid #ddd; font-weight:bold;">Items</td><td style="padding:8px; border-bottom:1px solid #ddd;"><?php echo htmlspecialchars($itemsSummary); ?></td></tr>
            <tr><td style="padding:8px; border-bottom:1px solid #ddd; font-weight:bold;">Driver</td><td style="padding:8px; border-bottom:1px solid #ddd;"><?php echo htmlspecialchars($dispatchedOrderDetails['driver_name']); ?></td></tr>
            <tr><td style="padding:8px; border-bottom:1px solid #ddd; font-weight:bold;">Driver Mobile</td><td style="padding:8px; border-bottom:1px solid #ddd;"><?php echo htmlspecialchars($dispatchedOrderDetails['driver_mobile']); ?></td></tr>
            <tr><td style="padding:8px; border-bottom:1px solid #ddd; font-weight:bold;">Vehicle No.</td><td style="padding:8px; border-bottom:1px solid #ddd;"><?php echo htmlspecialchars($dispatchedOrderDetails['vehicle_no']); ?></td></tr>
            <tr><td style="padding:8px; border-bottom:1px solid #ddd; font-weight:bold;">Route</td><td style="padding:8px; border-bottom:1px solid #ddd;"><?php echo htmlspecialchars($dispatchedOrderDetails['route']); ?></td></tr>
            <tr><td style="padding:8px; border-bottom:1px solid #ddd; font-weight:bold;">Freight Cost (Bhada)</td><td style="padding:8px; border-bottom:1px solid #ddd;">₹<?php echo htmlspecialchars($dispatchedOrderDetails['freight_cost']); ?></td></tr>
            <tr><td style="padding:8px; border-bottom:1px solid #ddd; font-weight:bold;">Dispatched At</td><td style="padding:8px; border-bottom:1px solid #ddd;"><?php echo htmlspecialchars($dispatchedOrderDetails['dispatched_at']); ?></td></tr>
        </table>
        <div style="text-align:center; margin-top:20px; padding-top:10px; border-top:2px solid #333;">
            <p style="color:#666; font-size:12px;">Generated on <?php echo date('d M Y, h:i A'); ?></p>
        </div>
    </div>
</div>

<script>
function printReceipt() {
    var content = document.getElementById('printReceiptArea').innerHTML;
    var win = window.open('', '_blank', 'width=700,height=600');
    win.document.write('<html><head><title>Dispatch Receipt</title>');
    win.document.write('<style>body{font-family:Arial,sans-serif;} @media print{body{margin:0;}}</style>');
    win.document.write('</head><body>');
    win.document.write(content);
    win.document.write('</body></html>');
    win.document.close();
    win.focus();
    win.print();
}
</script>
<?php elseif ($success): ?>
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
                        <?php
                            $dispatchItems = getOrderItems($dispatchOrder['order_id'], $allOrderItems);
                            if (!empty($dispatchItems)): ?>
                            <p><strong>Items:</strong></p>
                            <ul class="mb-0">
                                <?php foreach ($dispatchItems as $di): ?>
                                <li><?php echo htmlspecialchars($di['fertilizer_name']); ?>: <?php echo $di['quantity_bags']; ?> Bags</li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p><strong>Items:</strong> <span class="text-muted">No items</span></p>
                        <?php endif; ?>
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
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Freight Cost / Bhada (₹)</label>
                            <input type="number" class="form-control" name="freight_cost" min="0" step="1" placeholder="Enter freight cost in INR" value="0">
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
                <thead><tr><th>ID</th><th>Employee</th><th>Dealer</th><th>Items</th><th>Qty (Bags)</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($filteredOrders as $order): ?>
                    <tr>
                        <td>#<?php echo $order['order_id']; ?></td>
                        <td><?php echo htmlspecialchars($order['employee_name']); ?></td>
                        <td><?php echo htmlspecialchars($order['dealer_name']); ?> (<?php echo htmlspecialchars($order['dealer_location']); ?>)</td>
                        <td><?php
                            $orderItems = getOrderItems($order['order_id'], $allOrderItems);
                            $names = [];
                            foreach ($orderItems as $oi) { $names[] = htmlspecialchars($oi['fertilizer_name']); }
                            echo !empty($names) ? implode(', ', $names) : '-';
                        ?></td>
                        <td><?php echo !empty($orderItems) ? getItemsSummary($order['order_id'], $allOrderItems) : '-'; ?></td>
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
