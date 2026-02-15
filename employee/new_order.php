<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
require_once __DIR__ . '/../includes/notifications.php';
requireRole('employee');
$session = getSession();

$dealers = readCSV(DEALERS_CSV);
$inventory = readCSV(INVENTORY_CSV);

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dealer_id'])) {
    $dealerId = $_POST['dealer_id'] ?? '';
    $fertilizerId = $_POST['fertilizer_id'] ?? '';
    $quantityMt = $_POST['quantity_mt'] ?? '';
    $quantityBags = $_POST['quantity_bags'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    if (empty($dealerId) || empty($fertilizerId) || (empty($quantityMt) && empty($quantityBags))) {
        $error = 'Please fill in all required fields.';
    } else {
        $dealer = null;
        foreach ($dealers as $d) { if ($d['dealer_id'] == $dealerId) { $dealer = $d; break; } }
        $fertilizer = null;
        foreach ($inventory as $f) { if ($f['fertilizer_id'] == $fertilizerId) { $fertilizer = $f; break; } }

        if (!$dealer || !$fertilizer) {
            $error = 'Invalid dealer or fertilizer selection.';
        } else {
            $nextId = getNextId(ORDERS_CSV, 'order_id');
            $order = [
                'order_id' => $nextId,
                'employee_id' => $session['user_id'],
                'employee_name' => $session['name'],
                'dealer_name' => $dealer['dealer_name'],
                'dealer_location' => $dealer['location'],
                'fertilizer_type' => $fertilizer['fertilizer_name'],
                'quantity_mt' => $quantityMt ?: '0',
                'quantity_bags' => $quantityBags ?: '0',
                'unit' => 'MT',
                'status' => 'Pending',
                'created_at' => date('Y-m-d H:i:s'),
                'approved_at' => '', 'dispatched_at' => '',
                'driver_name' => '', 'driver_mobile' => '',
                'vehicle_no' => '', 'route' => '', 'notes' => $notes
            ];
            if (appendCSV(ORDERS_CSV, $order)) {
                notifyNewOrder($nextId, $session['name'], $dealer['dealer_name'], $fertilizer['fertilizer_name'], $quantityMt ?: '0');
                $success = 'Order #' . $nextId . ' placed successfully! Waiting for MD approval.';
            } else {
                $error = 'Failed to place order. Please try again.';
            }
        }
    }
}

$pageTitle = 'New Order';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h4 class="fw-bold"><i class="bi bi-plus-circle"></i> Place New Order</h4>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body p-4">
                <?php if ($success): ?>
                <div class="alert alert-success"><i class="bi bi-check-circle"></i> <?php echo $success; ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <?php echo tokenInput(); ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Select Dealer *</label>
                        <select class="form-select" name="dealer_id" required>
                            <option value="">-- Choose Dealer --</option>
                            <?php foreach ($dealers as $dealer): ?>
                            <option value="<?php echo $dealer['dealer_id']; ?>">
                                <?php echo htmlspecialchars($dealer['dealer_name']); ?> (<?php echo htmlspecialchars($dealer['location']); ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Select Fertilizer *</label>
                        <select class="form-select" name="fertilizer_id" required id="fertilizerSelect" onchange="updateStock()">
                            <option value="">-- Choose Fertilizer --</option>
                            <?php foreach ($inventory as $item): ?>
                            <option value="<?php echo $item['fertilizer_id']; ?>" data-stock-mt="<?php echo $item['stock_mt']; ?>" data-stock-bags="<?php echo $item['stock_bags']; ?>">
                                <?php echo htmlspecialchars($item['fertilizer_name']); ?> (Stock: <?php echo $item['stock_mt']; ?> MT)
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="stockInfo" class="form-text"></div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Quantity (Metric Tons)</label>
                            <input type="number" class="form-control" name="quantity_mt" step="0.01" min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Quantity (Bags)</label>
                            <input type="number" class="form-control" name="quantity_bags" min="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Notes</label>
                        <textarea class="form-control" name="notes" rows="2" placeholder="Any special instructions..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-success btn-lg w-100">
                        <i class="bi bi-send"></i> Submit Order
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<'SCRIPT'
<script>
function updateStock() {
    let sel = document.getElementById('fertilizerSelect');
    let opt = sel.options[sel.selectedIndex];
    let info = document.getElementById('stockInfo');
    if (opt.value) {
        info.innerHTML = 'Available: ' + opt.dataset.stockMt + ' MT / ' + opt.dataset.stockBags + ' Bags';
        info.className = 'form-text text-success';
    } else { info.innerHTML = ''; }
}
</script>
SCRIPT;
include __DIR__ . '/../includes/footer.php';
?>
