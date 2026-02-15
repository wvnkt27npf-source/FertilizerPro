<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('admin');
$session = getSession();

$orders = readCSV(ORDERS_CSV);
$locations = readCSV(LOCATIONS_CSV);
$inquiries = readCSV(INQUIRIES_CSV);
$inventory = readCSV(INVENTORY_CSV);

$pendingOrders = array_filter($orders, fn($o) => $o['status'] === 'Pending');
$approvedOrders = array_filter($orders, fn($o) => $o['status'] === 'Approved');
$dispatchedOrders = array_filter($orders, fn($o) => $o['status'] === 'Dispatched');
$activeEmployees = array_filter($locations, fn($l) => $l['duty_status'] === 'on');
$newInquiries = array_filter($inquiries, fn($i) => $i['status'] === 'new');

$pageTitle = 'Admin Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h4 class="fw-bold"><i class="bi bi-speedometer2"></i> Admin Dashboard</h4>
        <p class="text-muted">Welcome back, <?php echo htmlspecialchars($session['name']); ?></p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-3 col-md-6">
        <div class="card stat-card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning me-3"><i class="bi bi-clock"></i></div>
                    <div>
                        <div class="stat-value text-warning"><?php echo count($pendingOrders); ?></div>
                        <div class="stat-label">Pending Orders</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="card stat-card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-success bg-opacity-10 text-success me-3"><i class="bi bi-check-circle"></i></div>
                    <div>
                        <div class="stat-value text-success"><?php echo count($approvedOrders); ?></div>
                        <div class="stat-label">Approved</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="card stat-card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary me-3"><i class="bi bi-truck"></i></div>
                    <div>
                        <div class="stat-value text-primary"><?php echo count($dispatchedOrders); ?></div>
                        <div class="stat-label">Dispatched</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="card stat-card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-info bg-opacity-10 text-info me-3"><i class="bi bi-geo-alt"></i></div>
                    <div>
                        <div class="stat-value text-info"><?php echo count($activeEmployees); ?></div>
                        <div class="stat-label">On Duty</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-cart-check"></i> Recent Pending Orders</h5>
                <a href="<?php echo tokenUrl('/admin/orders.php'); ?>" class="btn btn-sm btn-outline-success">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr><th>ID</th><th>Employee</th><th>Dealer</th><th>Fertilizer</th><th>Qty</th><th>Date</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php
                            $recentPending = array_slice(array_reverse(array_values($pendingOrders)), 0, 5);
                            foreach ($recentPending as $order): ?>
                            <tr>
                                <td>#<?php echo $order['order_id']; ?></td>
                                <td><?php echo htmlspecialchars($order['employee_name']); ?></td>
                                <td><?php echo htmlspecialchars($order['dealer_name']); ?></td>
                                <td><?php echo htmlspecialchars($order['fertilizer_type']); ?></td>
                                <td><?php echo $order['quantity_mt']; ?> MT</td>
                                <td><?php echo date('d M', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <form method="POST" action="<?php echo tokenUrl('/api/orders.php'); ?>" style="display:inline">
                                        <?php echo tokenInput(); ?>
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check"></i></button>
                                    </form>
                                    <form method="POST" action="<?php echo tokenUrl('/api/orders.php'); ?>" style="display:inline">
                                        <?php echo tokenInput(); ?>
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-x"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recentPending)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-3">No pending orders</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-envelope"></i> New Inquiries (<?php echo count($newInquiries); ?>)</h5>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php
                    $recentInquiries = array_slice(array_reverse(array_values($newInquiries)), 0, 5);
                    foreach ($recentInquiries as $inq): ?>
                    <li class="list-group-item">
                        <strong><?php echo htmlspecialchars($inq['company_name']); ?></strong><br>
                        <small class="text-muted"><?php echo htmlspecialchars($inq['contact_person']); ?> - <?php echo htmlspecialchars($inq['mobile']); ?></small>
                    </li>
                    <?php endforeach; ?>
                    <?php if (empty($recentInquiries)): ?>
                    <li class="list-group-item text-center text-muted">No new inquiries</li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="card-footer bg-white text-center">
                <a href="<?php echo tokenUrl('/admin/inquiries.php'); ?>" class="btn btn-sm btn-outline-success">View All Inquiries</a>
            </div>
        </div>
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-box-seam"></i> Inventory</h5>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach (array_slice($inventory, 0, 5) as $item): ?>
                    <li class="list-group-item d-flex justify-content-between">
                        <span><?php echo htmlspecialchars($item['fertilizer_name']); ?></span>
                        <span class="badge bg-success"><?php echo $item['stock_mt']; ?> MT</span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="card-footer bg-white text-center">
                <a href="<?php echo tokenUrl('/admin/inventory.php'); ?>" class="btn btn-sm btn-outline-success">Manage Inventory</a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
