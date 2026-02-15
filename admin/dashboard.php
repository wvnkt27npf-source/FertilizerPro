<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('admin');
$session = getSession();

$orders = readCSV(ORDERS_CSV);
$orderItems = readCSV(ORDER_ITEMS_CSV);
$itemsByOrder = [];
foreach ($orderItems as $item) {
    $itemsByOrder[$item['order_id']][] = $item;
}
$locations = readCSV(LOCATIONS_CSV);
$inquiries = readCSV(INQUIRIES_CSV);
$inventory = readCSV(INVENTORY_CSV);
$dealers = readCSV(DEALERS_CSV);
$users = readCSV(USERS_CSV);

$pendingOrders = array_filter($orders, fn($o) => $o['status'] === 'Pending');
$approvedOrders = array_filter($orders, fn($o) => $o['status'] === 'Approved');
$dispatchedOrders = array_filter($orders, fn($o) => $o['status'] === 'Dispatched');
$activeEmployees = array_filter($locations, fn($l) => $l['duty_status'] === 'on');
$newInquiries = array_filter($inquiries, fn($i) => $i['status'] === 'new');

$pageTitle = 'Admin Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-grid-1x2-fill" style="color:var(--primary);"></i> Dashboard</h4>
    <p>Welcome back, <?php echo htmlspecialchars($session['name']); ?></p>
</div>

<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card border-warning">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon me-3" style="background:#fef3c7; color:#d97706;"><i class="bi bi-clock-fill"></i></div>
                    <div>
                        <div class="stat-value" style="color:#d97706;"><?php echo count($pendingOrders); ?></div>
                        <div class="stat-label">Pending Orders</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card border-success">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon me-3" style="background:#d1fae5; color:#059669;"><i class="bi bi-check-circle-fill"></i></div>
                    <div>
                        <div class="stat-value" style="color:#059669;"><?php echo count($approvedOrders); ?></div>
                        <div class="stat-label">Approved</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card border-primary">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon me-3" style="background:#dbeafe; color:#3b82f6;"><i class="bi bi-truck"></i></div>
                    <div>
                        <div class="stat-value" style="color:#3b82f6;"><?php echo count($dispatchedOrders); ?></div>
                        <div class="stat-label">Dispatched</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card border-info">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon me-3" style="background:#cffafe; color:#0891b2;"><i class="bi bi-geo-alt-fill"></i></div>
                    <div>
                        <div class="stat-value" style="color:#0891b2;"><?php echo count($activeEmployees); ?></div>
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
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-cart-check-fill" style="color:var(--primary);"></i> Recent Pending Orders</h6>
                <a href="<?php echo tokenUrl('/admin/orders.php'); ?>" class="btn btn-sm btn-outline-success">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr><th>ID</th><th>Employee</th><th>Dealer</th><th>Items</th><th>Date</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php
                            $recentPending = array_slice(array_reverse(array_values($pendingOrders)), 0, 5);
                            foreach ($recentPending as $order):
                            $items = $itemsByOrder[$order['order_id']] ?? [];
                            $itemsSummary = [];
                            foreach ($items as $itm) {
                                $itemsSummary[] = htmlspecialchars($itm['fertilizer_name']) . ' (' . $itm['quantity_bags'] . ' bags)';
                            }
                            $itemsText = !empty($itemsSummary) ? implode(', ', $itemsSummary) : '-';
                            ?>
                            <tr>
                                <td><span class="fw-600">#<?php echo $order['order_id']; ?></span></td>
                                <td><?php echo htmlspecialchars($order['employee_name']); ?></td>
                                <td><?php echo htmlspecialchars($order['dealer_name']); ?></td>
                                <td><?php echo $itemsText; ?></td>
                                <td><?php echo date('d M', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <form method="POST" action="<?php echo tokenUrl('/api/orders.php'); ?>">
                                            <?php echo tokenInput(); ?>
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i></button>
                                        </form>
                                        <form method="POST" action="<?php echo tokenUrl('/api/orders.php'); ?>">
                                            <?php echo tokenInput(); ?>
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-x-lg"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recentPending)): ?>
                            <tr><td colspan="6" class="text-center py-4"><div class="empty-state"><i class="bi bi-inbox" style="font-size:1.5rem;"></i><br><span class="text-muted">No pending orders</span></div></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-envelope-fill" style="color:var(--accent);"></i> New Inquiries</h6>
                <span class="badge bg-danger"><?php echo count($newInquiries); ?></span>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php
                    $recentInquiries = array_slice(array_reverse(array_values($newInquiries)), 0, 4);
                    foreach ($recentInquiries as $inq): ?>
                    <li class="list-group-item">
                        <div class="fw-600" style="font-size:0.85rem;"><?php echo htmlspecialchars($inq['company_name']); ?></div>
                        <small class="text-muted"><?php echo htmlspecialchars($inq['contact_person']); ?> &middot; <?php echo htmlspecialchars($inq['mobile']); ?></small>
                    </li>
                    <?php endforeach; ?>
                    <?php if (empty($recentInquiries)): ?>
                    <li class="list-group-item text-center text-muted py-3" style="font-size:0.85rem;">No new inquiries</li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="card-footer text-center py-2">
                <a href="<?php echo tokenUrl('/admin/inquiries.php'); ?>" class="btn btn-sm btn-outline-success">View All</a>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-box-seam-fill" style="color:var(--primary);"></i> Stock Overview</h6>
                <a href="<?php echo tokenUrl('/admin/inventory.php'); ?>" class="btn btn-sm btn-outline-success">Manage</a>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach (array_slice($inventory, 0, 5) as $item): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span style="font-size:0.85rem;"><?php echo htmlspecialchars($item['fertilizer_name']); ?></span>
                        <span class="badge" style="background:var(--primary-light); color:var(--primary-dark); font-size:0.75rem;"><?php echo $item['stock_bags']; ?> Bags</span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
