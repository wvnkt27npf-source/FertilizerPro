<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole(['admin', 'dispatcher']);
$session = getSession();

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_production'])) {
    $fertilizerId = trim($_POST['fertilizer_id'] ?? '');
    $quantity = intval($_POST['quantity_bags'] ?? 0);
    $productionDate = trim($_POST['production_date'] ?? date('Y-m-d'));
    $batchNo = trim($_POST['batch_no'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if (empty($fertilizerId) || $quantity <= 0) {
        $msg = 'Please select a fertilizer and enter a valid quantity.';
        $msgType = 'danger';
    } else {
        $inventory = readCSV(INVENTORY_CSV);
        $fertName = '';
        $currentStock = 0;
        foreach ($inventory as $item) {
            if ($item['fertilizer_id'] == $fertilizerId) {
                $fertName = $item['fertilizer_name'];
                $currentStock = intval($item['stock_bags']);
                break;
            }
        }

        if (empty($fertName)) {
            $msg = 'Invalid fertilizer selected.';
            $msgType = 'danger';
        } else {
            $nextId = getNextId(PRODUCTION_CSV, 'production_id');
            $entry = [
                'production_id' => $nextId,
                'fertilizer_id' => $fertilizerId,
                'fertilizer_name' => $fertName,
                'quantity_bags' => $quantity,
                'production_date' => $productionDate,
                'batch_no' => $batchNo,
                'notes' => $notes,
                'added_by' => $session['name'],
                'created_at' => date('Y-m-d H:i:s')
            ];
            appendCSV(PRODUCTION_CSV, $entry);

            $newStock = $currentStock + $quantity;
            updateCSVRow(INVENTORY_CSV, 'fertilizer_id', $fertilizerId, [
                'stock_bags' => $newStock,
                'last_updated' => date('Y-m-d')
            ]);

            $msg = $quantity . ' bags of "' . htmlspecialchars($fertName) . '" added to stock. New stock: ' . number_format($newStock) . ' bags.';
            $msgType = 'success';
        }
    }
}

$inventory = readCSV(INVENTORY_CSV);
$production = readCSV(PRODUCTION_CSV);
$production = array_reverse($production);

$totalProduced = 0;
foreach (readCSV(PRODUCTION_CSV) as $p) {
    $totalProduced += intval($p['quantity_bags']);
}

$todayProduced = 0;
$today = date('Y-m-d');
foreach (readCSV(PRODUCTION_CSV) as $p) {
    if (($p['production_date'] ?? '') === $today) {
        $todayProduced += intval($p['quantity_bags']);
    }
}

$monthProduced = 0;
$thisMonth = date('Y-m');
foreach (readCSV(PRODUCTION_CSV) as $p) {
    if (substr($p['production_date'] ?? '', 0, 7) === $thisMonth) {
        $monthProduced += intval($p['quantity_bags']);
    }
}

$pageTitle = 'Manufacturing';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h4 class="mb-0"><i class="bi bi-gear-wide-connected" style="color:var(--primary);"></i> Manufacturing / Production</h4>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addProductionModal">
        <i class="bi bi-plus-circle-fill"></i> Add Production
    </button>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?php echo $msgType; ?> alert-dismissible fade show">
    <i class="bi bi-<?php echo $msgType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i> <?php echo $msg; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-4 col-6">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:#ecfdf5; color:#059669;"><i class="bi bi-calendar-check"></i></div>
            <div class="stat-card-info">
                <div class="stat-card-value"><?php echo number_format($todayProduced); ?></div>
                <div class="stat-card-label">Today's Production (Bags)</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-6">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:#eff6ff; color:#3b82f6;"><i class="bi bi-calendar-month"></i></div>
            <div class="stat-card-info">
                <div class="stat-card-value"><?php echo number_format($monthProduced); ?></div>
                <div class="stat-card-label">This Month (Bags)</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-6">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:#fef3c7; color:#d97706;"><i class="bi bi-box-seam-fill"></i></div>
            <div class="stat-card-info">
                <div class="stat-card-value"><?php echo number_format($totalProduced); ?></div>
                <div class="stat-card-label">Total Production (Bags)</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header" style="background:var(--primary); color:#fff;">
                <h6 class="mb-0"><i class="bi bi-box-seam-fill"></i> Current Inventory</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height:350px; overflow-y:auto;">
                    <table class="table table-sm table-hover mb-0">
                        <thead style="position:sticky; top:0; background:#fff; z-index:1;">
                            <tr><th>Fertilizer</th><th class="text-end">Stock (Bags)</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inventory as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['fertilizer_name']); ?></td>
                                <td class="text-end">
                                    <span class="badge bg-<?php echo intval($item['stock_bags']) > 0 ? 'success' : 'danger'; ?>">
                                        <?php echo number_format(intval($item['stock_bags'])); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($inventory)): ?>
                            <tr><td colspan="2" class="text-center text-muted py-3">No inventory items</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center" style="background:var(--primary); color:#fff;">
                <h6 class="mb-0"><i class="bi bi-clock-history"></i> Production History</h6>
                <span class="badge bg-light text-dark"><?php echo count($production); ?> entries</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height:400px; overflow-y:auto;">
                    <table class="table table-hover mb-0">
                        <thead style="position:sticky; top:0; background:#fff; z-index:1;">
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Fertilizer</th>
                                <th>Quantity</th>
                                <th>Batch No.</th>
                                <th>Notes</th>
                                <th>Added By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($production as $entry): ?>
                            <tr>
                                <td><?php echo $entry['production_id']; ?></td>
                                <td><?php echo htmlspecialchars($entry['production_date']); ?></td>
                                <td><strong><?php echo htmlspecialchars($entry['fertilizer_name']); ?></strong></td>
                                <td><span class="badge bg-success"><?php echo number_format(intval($entry['quantity_bags'])); ?> Bags</span></td>
                                <td><?php echo htmlspecialchars($entry['batch_no'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($entry['notes'] ?? '-'); ?></td>
                                <td><span class="badge bg-info"><?php echo htmlspecialchars($entry['added_by']); ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($production)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">No production entries yet. Click "Add Production" to add manufactured fertilizer.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addProductionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo tokenInput(); ?>
                <input type="hidden" name="add_production" value="1">
                <div class="modal-header" style="background:var(--primary); color:#fff;">
                    <h5 class="modal-title"><i class="bi bi-gear-wide-connected"></i> Add Production Entry</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Fertilizer *</label>
                        <select class="form-select" name="fertilizer_id" required>
                            <option value="">-- Select Fertilizer --</option>
                            <?php foreach ($inventory as $item): ?>
                            <option value="<?php echo $item['fertilizer_id']; ?>">
                                <?php echo htmlspecialchars($item['fertilizer_name']); ?> (Current: <?php echo number_format(intval($item['stock_bags'])); ?> bags)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Quantity Produced (Bags) *</label>
                        <input type="number" class="form-control" name="quantity_bags" required min="1" placeholder="Enter number of bags produced">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Production Date *</label>
                        <input type="date" class="form-control" name="production_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Batch Number</label>
                        <input type="text" class="form-control" name="batch_no" placeholder="e.g., BATCH-2026-001 (optional)">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Notes</label>
                        <textarea class="form-control" name="notes" rows="2" placeholder="Any additional remarks (optional)"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-plus-circle"></i> Add Production</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
