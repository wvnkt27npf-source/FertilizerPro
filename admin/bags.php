<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
require_once __DIR__ . '/../includes/notifications.php';
requireRole(['admin', 'dispatcher']);
$session = getSession();

$msg = '';
$msgType = '';

function getBagsStock() {
    $rows = readCSV(BAGS_STOCK_CSV);
    if (empty($rows)) {
        return ['id' => 1, 'current_stock' => 0, 'low_stock_threshold' => 500, 'last_updated' => date('Y-m-d')];
    }
    return $rows[0];
}

function updateBagsStock($stock, $threshold = null) {
    $rows = readCSV(BAGS_STOCK_CSV);
    if (empty($rows)) {
        $data = [
            'id' => 1,
            'current_stock' => $stock,
            'low_stock_threshold' => $threshold ?? 500,
            'last_updated' => date('Y-m-d H:i:s')
        ];
        return appendCSV(BAGS_STOCK_CSV, $data);
    }
    $updates = ['current_stock' => $stock, 'last_updated' => date('Y-m-d H:i:s')];
    if ($threshold !== null) {
        $updates['low_stock_threshold'] = $threshold;
    }
    return updateCSVRow(BAGS_STOCK_CSV, 'id', '1', $updates);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_inward'])) {
        $qty = intval($_POST['quantity'] ?? 0);
        $supplier = trim($_POST['supplier'] ?? '');
        $date = trim($_POST['inward_date'] ?? date('Y-m-d'));
        $notes = trim($_POST['notes'] ?? '');

        if ($qty <= 0) {
            $msg = 'Please enter a valid quantity.';
            $msgType = 'danger';
        } elseif (empty($supplier)) {
            $msg = 'Please enter supplier name.';
            $msgType = 'danger';
        } else {
            $nextId = getNextId(BAGS_INWARD_CSV, 'entry_id');
            $entry = [
                'entry_id' => $nextId,
                'quantity' => $qty,
                'supplier' => $supplier,
                'date' => $date,
                'notes' => $notes,
                'added_by' => $session['name'],
                'created_at' => date('Y-m-d H:i:s')
            ];
            appendCSV(BAGS_INWARD_CSV, $entry);

            $currentStock = getBagsStock();
            $newStock = intval($currentStock['current_stock']) + $qty;
            updateBagsStock($newStock);

            $msg = $qty . ' bags added to stock. New total: ' . number_format($newStock) . ' bags.';
            $msgType = 'success';
        }
    } elseif (isset($_POST['update_threshold'])) {
        $threshold = intval($_POST['threshold'] ?? 500);
        if ($threshold < 0) $threshold = 0;
        $currentStock = getBagsStock();
        updateBagsStock($currentStock['current_stock'], $threshold);
        $msg = 'Low stock threshold updated to ' . number_format($threshold) . ' bags.';
        $msgType = 'success';
    }
}

$bagsStock = getBagsStock();
$inwardHistory = readCSV(BAGS_INWARD_CSV);
$inwardHistory = array_reverse($inwardHistory);

$totalDispatched = 0;
$orders = readCSV(ORDERS_CSV);
$orderItems = readCSV(ORDER_ITEMS_CSV);
foreach ($orders as $order) {
    if ($order['status'] === 'Dispatched') {
        foreach ($orderItems as $item) {
            if ($item['order_id'] == $order['order_id']) {
                $totalDispatched += intval($item['quantity_bags']);
            }
        }
    }
}

$totalInward = 0;
foreach (readCSV(BAGS_INWARD_CSV) as $entry) {
    $totalInward += intval($entry['quantity']);
}

$stockLevel = intval($bagsStock['current_stock']);
$threshold = intval($bagsStock['low_stock_threshold']);
$isLowStock = $stockLevel <= $threshold && $threshold > 0;

$pageTitle = 'Bags Management';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h4 class="mb-0"><i class="bi bi-bag-fill" style="color:var(--primary);"></i> Bags (Packing Material) Management</h4>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addInwardModal">
        <i class="bi bi-plus-circle-fill"></i> Add Inward
    </button>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?php echo $msgType; ?> alert-dismissible fade show">
    <i class="bi bi-<?php echo $msgType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i> <?php echo $msg; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-3 col-6">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:#ecfdf5; color:#059669;"><i class="bi bi-bag-check-fill"></i></div>
            <div class="stat-card-info">
                <div class="stat-card-value"><?php echo number_format($stockLevel); ?></div>
                <div class="stat-card-label">Current Stock</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:#eff6ff; color:#3b82f6;"><i class="bi bi-box-arrow-in-down"></i></div>
            <div class="stat-card-info">
                <div class="stat-card-value"><?php echo number_format($totalInward); ?></div>
                <div class="stat-card-label">Total Inward</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:#fef3c7; color:#d97706;"><i class="bi bi-box-arrow-up"></i></div>
            <div class="stat-card-info">
                <div class="stat-card-value"><?php echo number_format($totalDispatched); ?></div>
                <div class="stat-card-label">Total Dispatched</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:<?php echo $isLowStock ? '#fef2f2' : '#f0fdf4'; ?>; color:<?php echo $isLowStock ? '#ef4444' : '#22c55e'; ?>;"><i class="bi bi-<?php echo $isLowStock ? 'exclamation-triangle-fill' : 'shield-check'; ?>"></i></div>
            <div class="stat-card-info">
                <div class="stat-card-value"><?php echo number_format($threshold); ?></div>
                <div class="stat-card-label">Low Stock Threshold</div>
            </div>
        </div>
    </div>
</div>

<?php if ($isLowStock): ?>
<div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
    <i class="bi bi-exclamation-triangle-fill fs-4"></i>
    <div>
        <strong>Low Stock Warning!</strong> Current bags stock (<?php echo number_format($stockLevel); ?>) is at or below the threshold (<?php echo number_format($threshold); ?>). Please add more bags inventory.
    </div>
</div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header" style="background:var(--primary); color:#fff;">
                <h6 class="mb-0"><i class="bi bi-speedometer2"></i> Stock Overview</h6>
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <div style="font-size:3rem; font-weight:900; color:<?php echo $isLowStock ? '#ef4444' : 'var(--primary)'; ?>;">
                        <?php echo number_format($stockLevel); ?>
                    </div>
                    <div class="text-muted">Bags Available</div>
                </div>
                <div class="progress mb-3" style="height:12px; border-radius:6px;">
                    <?php
                    $maxForBar = max($threshold * 3, $stockLevel, 1);
                    $percent = min(100, ($stockLevel / $maxForBar) * 100);
                    $barColor = $isLowStock ? '#ef4444' : '#059669';
                    ?>
                    <div class="progress-bar" style="width:<?php echo $percent; ?>%; background:<?php echo $barColor; ?>; border-radius:6px;"></div>
                </div>
                <div class="d-flex justify-content-between" style="font-size:0.8rem;">
                    <span class="text-danger"><i class="bi bi-flag-fill"></i> Threshold: <?php echo number_format($threshold); ?></span>
                    <span class="text-success"><i class="bi bi-bag-fill"></i> Stock: <?php echo number_format($stockLevel); ?></span>
                </div>
                <hr>
                <form method="POST">
                    <?php echo tokenInput(); ?>
                    <input type="hidden" name="update_threshold" value="1">
                    <label class="form-label fw-semibold"><i class="bi bi-bell"></i> Low Stock Alert Threshold</label>
                    <div class="input-group">
                        <input type="number" class="form-control" name="threshold" value="<?php echo $threshold; ?>" min="0" placeholder="e.g., 500">
                        <span class="input-group-text">Bags</span>
                    </div>
                    <small class="form-text text-muted">WhatsApp alert will be sent to Admin/MD when stock falls below this number.</small>
                    <button type="submit" class="btn btn-success w-100 mt-2"><i class="bi bi-save"></i> Update Threshold</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center" style="background:var(--primary); color:#fff;">
                <h6 class="mb-0"><i class="bi bi-clock-history"></i> Inward History</h6>
                <span class="badge bg-light text-dark"><?php echo count($inwardHistory); ?> entries</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height:400px; overflow-y:auto;">
                    <table class="table table-hover mb-0">
                        <thead style="position:sticky; top:0; background:#fff; z-index:1;">
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Quantity</th>
                                <th>Supplier</th>
                                <th>Notes</th>
                                <th>Added By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inwardHistory as $entry): ?>
                            <tr>
                                <td><?php echo $entry['entry_id']; ?></td>
                                <td><?php echo htmlspecialchars($entry['date']); ?></td>
                                <td><span class="badge bg-success"><?php echo number_format(intval($entry['quantity'])); ?> Bags</span></td>
                                <td><?php echo htmlspecialchars($entry['supplier']); ?></td>
                                <td><?php echo htmlspecialchars($entry['notes'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($entry['added_by']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($inwardHistory)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No inward entries yet. Click "Add Inward" to add bags stock.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addInwardModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo tokenInput(); ?>
                <input type="hidden" name="add_inward" value="1">
                <div class="modal-header" style="background:var(--primary); color:#fff;">
                    <h5 class="modal-title"><i class="bi bi-box-arrow-in-down"></i> Add Bags Inward</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Quantity (Bags) *</label>
                        <input type="number" class="form-control" name="quantity" required min="1" placeholder="Enter number of bags received">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Supplier Name *</label>
                        <input type="text" class="form-control" name="supplier" required placeholder="e.g., ABC Packaging Pvt Ltd">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Date *</label>
                        <input type="date" class="form-control" name="inward_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Notes</label>
                        <textarea class="form-control" name="notes" rows="2" placeholder="Any additional remarks (optional)"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-plus-circle"></i> Add Inward</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
