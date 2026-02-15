<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('admin');
$session = getSession();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $fertilizerId = $_POST['fertilizer_id'];
    $newStockMt = $_POST['stock_mt'];
    $newStockBags = $_POST['stock_bags'];
    updateCSVRow(INVENTORY_CSV, 'fertilizer_id', $fertilizerId, [
        'stock_mt' => $newStockMt,
        'stock_bags' => $newStockBags,
        'last_updated' => date('Y-m-d')
    ]);
    header('Location: ' . tokenUrl('/admin/inventory.php?updated=1'));
    exit;
}

$inventory = readCSV(INVENTORY_CSV);
$pageTitle = 'Inventory';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h4 class="fw-bold"><i class="bi bi-box-seam"></i> Inventory Management</h4>
    </div>
</div>

<?php if (isset($_GET['updated'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-circle"></i> Stock updated successfully!
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4">
    <?php foreach ($inventory as $item): ?>
    <div class="col-lg-4 col-md-6">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h6 class="mb-0"><?php echo htmlspecialchars($item['fertilizer_name']); ?></h6>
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
                    <div class="mb-3">
                        <small class="text-muted">Last Updated: <?php echo $item['last_updated']; ?></small>
                    </div>
                    <button type="submit" class="btn btn-success w-100"><i class="bi bi-save"></i> Update Stock</button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
