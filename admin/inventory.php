<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('admin');
$session = getSession();

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_stock'])) {
        $fertilizerId = $_POST['fertilizer_id'];
        updateCSVRow(INVENTORY_CSV, 'fertilizer_id', $fertilizerId, [
            'stock_mt' => $_POST['stock_mt'],
            'stock_bags' => $_POST['stock_bags'],
            'price_per_mt' => $_POST['price_per_mt'],
            'last_updated' => date('Y-m-d')
        ]);
        $msg = 'Stock updated successfully!';
        $msgType = 'success';
    } elseif (isset($_POST['add_fertilizer'])) {
        $name = trim($_POST['fertilizer_name'] ?? '');
        if (!empty($name)) {
            $nextId = getNextId(INVENTORY_CSV, 'fertilizer_id');
            appendCSV(INVENTORY_CSV, [
                'fertilizer_id' => $nextId,
                'fertilizer_name' => $name,
                'stock_mt' => $_POST['stock_mt'] ?? '0',
                'stock_bags' => $_POST['stock_bags'] ?? '0',
                'price_per_mt' => $_POST['price_per_mt'] ?? '0',
                'last_updated' => date('Y-m-d')
            ]);
            $msg = 'New fertilizer "' . htmlspecialchars($name) . '" added!';
            $msgType = 'success';
        }
    } elseif (isset($_POST['delete_fertilizer'])) {
        $fertilizerId = $_POST['fertilizer_id'];
        deleteCSVRow(INVENTORY_CSV, 'fertilizer_id', $fertilizerId);
        $msg = 'Fertilizer deleted successfully!';
        $msgType = 'success';
    }
}

$inventory = readCSV(INVENTORY_CSV);
$pageTitle = 'Inventory';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <h4 class="fw-bold mb-0"><i class="bi bi-box-seam"></i> Inventory Management</h4>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addFertilizerModal">
            <i class="bi bi-plus-circle"></i> Add Fertilizer
        </button>
    </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?php echo $msgType; ?> alert-dismissible fade show">
    <i class="bi bi-check-circle"></i> <?php echo $msg; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4">
    <?php foreach ($inventory as $item): ?>
    <div class="col-lg-4 col-md-6">
        <div class="card">
            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><?php echo htmlspecialchars($item['fertilizer_name']); ?></h6>
                <form method="POST" onsubmit="return confirm('Delete this fertilizer?');" style="display:inline">
                    <?php echo tokenInput(); ?>
                    <input type="hidden" name="delete_fertilizer" value="1">
                    <input type="hidden" name="fertilizer_id" value="<?php echo $item['fertilizer_id']; ?>">
                    <button type="submit" class="btn btn-sm btn-outline-light"><i class="bi bi-trash"></i></button>
                </form>
            </div>
            <div class="card-body">
                <form method="POST">
                    <?php echo tokenInput(); ?>
                    <input type="hidden" name="update_stock" value="1">
                    <input type="hidden" name="fertilizer_id" value="<?php echo $item['fertilizer_id']; ?>">
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Stock (Metric Tons)</label>
                        <input type="number" class="form-control" name="stock_mt" value="<?php echo $item['stock_mt']; ?>" step="0.01">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Stock (Bags)</label>
                        <input type="number" class="form-control" name="stock_bags" value="<?php echo $item['stock_bags']; ?>">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Price per MT (INR)</label>
                        <input type="number" class="form-control" name="price_per_mt" value="<?php echo $item['price_per_mt']; ?>" step="0.01">
                    </div>
                    <div class="mb-3">
                        <small class="text-muted">Last Updated: <?php echo $item['last_updated']; ?></small>
                    </div>
                    <button type="submit" class="btn btn-success w-100"><i class="bi bi-save"></i> Update</button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($inventory)): ?>
    <div class="col-12 text-center text-muted py-5">No fertilizers in inventory. Click "Add Fertilizer" to get started.</div>
    <?php endif; ?>
</div>

<div class="modal fade" id="addFertilizerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo tokenInput(); ?>
                <input type="hidden" name="add_fertilizer" value="1">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Add New Fertilizer</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Fertilizer Name *</label>
                        <input type="text" class="form-control" name="fertilizer_name" required placeholder="e.g., Zinc Sulphate (33%)">
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Stock (MT)</label>
                            <input type="number" class="form-control" name="stock_mt" value="0" step="0.01">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Stock (Bags)</label>
                            <input type="number" class="form-control" name="stock_bags" value="0">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label fw-semibold">Price per MT (INR)</label>
                        <input type="number" class="form-control" name="price_per_mt" value="0" step="0.01">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-plus-circle"></i> Add Fertilizer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
