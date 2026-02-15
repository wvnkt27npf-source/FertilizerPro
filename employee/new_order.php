<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
require_once __DIR__ . '/../includes/notifications.php';
requireRole('employee');
$session = getSession();

$dealers = readCSV(DEALERS_CSV);
$allInventory = readCSV(INVENTORY_CSV);
$inventory = array_filter($allInventory, fn($item) => intval($item['stock_bags']) > 0);
$inventory = array_values($inventory);

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dealer_request'])) {
    $drName = trim($_POST['dr_dealer_name'] ?? '');
    $drLocation = trim($_POST['dr_location'] ?? '');
    $drContact = trim($_POST['dr_contact_person'] ?? '');
    $drMobile = trim($_POST['dr_mobile'] ?? '');

    $drCity = trim($_POST['dr_city'] ?? '');
    $drState = trim($_POST['dr_state'] ?? '');

    if (empty($drName) || empty($drLocation) || empty($drContact) || empty($drMobile)) {
        $error = 'Please fill in all dealer request fields.';
    } else {
        $reqId = getNextId(DEALER_REQUESTS_CSV, 'request_id');
        $request = [
            'request_id' => $reqId,
            'employee_id' => $session['user_id'],
            'employee_name' => $session['name'],
            'dealer_name' => $drName,
            'location' => $drLocation,
            'city' => $drCity,
            'state' => $drState,
            'contact_person' => $drContact,
            'mobile' => $drMobile,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
            'approved_at' => ''
        ];
        if (appendCSV(DEALER_REQUESTS_CSV, $request)) {
            $success = 'Dealer request submitted successfully! Waiting for admin approval.';
        } else {
            $error = 'Failed to submit dealer request. Please try again.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dealer_id']) && !isset($_POST['dealer_request'])) {
    $dealerId = $_POST['dealer_id'] ?? '';
    $fertilizerIds = $_POST['fertilizer_id'] ?? [];
    $quantityBags = $_POST['quantity_bags'] ?? [];
    $notes = trim($_POST['notes'] ?? '');

    if (empty($dealerId) || empty($fertilizerIds) || !is_array($fertilizerIds)) {
        $error = 'Please fill in all required fields.';
    } else {
        $validItems = [];
        $latestInventory = readCSV(INVENTORY_CSV);
        $stockError = false;
        foreach ($fertilizerIds as $idx => $fId) {
            $qty = (int)($quantityBags[$idx] ?? 0);
            if (!empty($fId) && $qty > 0) {
                $found = false;
                foreach ($latestInventory as $inv) {
                    if ($inv['fertilizer_id'] == $fId) {
                        $found = true;
                        if (intval($inv['stock_bags']) <= 0) {
                            $stockError = true;
                            $error = htmlspecialchars($inv['fertilizer_name']) . ' is currently out of stock. Please refresh and try again.';
                        }
                        break;
                    }
                }
                if (!$found) {
                    $stockError = true;
                    $error = 'Invalid fertilizer selected. Please refresh and try again.';
                }
                if (!$stockError) {
                    $validItems[] = ['fertilizer_id' => $fId, 'quantity_bags' => $qty];
                }
            }
        }

        if ($stockError) {
        } elseif (empty($validItems)) {
            $error = 'Please add at least one fertilizer with a valid quantity.';
        } else {
            $dealer = null;
            foreach ($dealers as $d) { if ($d['dealer_id'] == $dealerId) { $dealer = $d; break; } }

            if (!$dealer) {
                $error = 'Invalid dealer selection.';
            } else {
                $orderId = getNextId(ORDERS_CSV, 'order_id');
                $order = [
                    'order_id' => $orderId,
                    'employee_id' => $session['user_id'],
                    'employee_name' => $session['name'],
                    'dealer_id' => $dealerId,
                    'dealer_name' => $dealer['dealer_name'],
                    'dealer_location' => $dealer['location'],
                    'status' => 'Pending',
                    'created_at' => date('Y-m-d H:i:s'),
                    'approved_at' => '',
                    'dispatched_at' => '',
                    'driver_name' => '',
                    'driver_mobile' => '',
                    'vehicle_no' => '',
                    'route' => '',
                    'freight_cost' => '',
                    'notes' => $notes
                ];

                if (appendCSV(ORDERS_CSV, $order)) {
                    $itemId = getNextId(ORDER_ITEMS_CSV, 'item_id');
                    $fertilizerNames = [];
                    foreach ($validItems as $vi) {
                        $fertName = '';
                        foreach ($latestInventory as $f) {
                            if ($f['fertilizer_id'] == $vi['fertilizer_id']) {
                                $fertName = $f['fertilizer_name'];
                                break;
                            }
                        }
                        $item = [
                            'item_id' => $itemId,
                            'order_id' => $orderId,
                            'fertilizer_id' => $vi['fertilizer_id'],
                            'fertilizer_name' => $fertName,
                            'quantity_bags' => $vi['quantity_bags']
                        ];
                        appendCSV(ORDER_ITEMS_CSV, $item);
                        $fertilizerNames[] = $fertName . ' (' . $vi['quantity_bags'] . ' bags)';
                        $itemId++;
                    }
                    $itemsSummary = implode(', ', $fertilizerNames);
                    $notifyItems = [];
                    foreach ($validItems as $vi) {
                        $fn = '';
                        foreach ($latestInventory as $f) {
                            if ($f['fertilizer_id'] == $vi['fertilizer_id']) { $fn = $f['fertilizer_name']; break; }
                        }
                        $notifyItems[] = ['fertilizer_name' => $fn, 'quantity_bags' => $vi['quantity_bags']];
                    }
                    notifyNewOrder($orderId, $session['name'], $dealer['dealer_name'], $notifyItems);
                    $success = 'Order #' . $orderId . ' placed successfully with ' . count($validItems) . ' item(s)! Waiting for MD approval.';
                } else {
                    $error = 'Failed to place order. Please try again.';
                }
            }
        }
    }
}

$pageTitle = 'New Order';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-plus-circle-fill" style="color:var(--primary);"></i> Place New Order</h4>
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

                <form method="POST" id="orderForm">
                    <?php echo tokenInput(); ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Select Dealer *</label>
                        <div class="d-flex gap-2">
                            <select class="form-select" name="dealer_id" required>
                                <option value="">-- Choose Dealer --</option>
                                <?php foreach ($dealers as $dealer): ?>
                                <option value="<?php echo $dealer['dealer_id']; ?>">
                                    <?php echo htmlspecialchars($dealer['dealer_name']); ?> (<?php echo htmlspecialchars($dealer['location']); ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="btn btn-outline-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#dealerRequestModal">
                                <i class="bi bi-plus-lg"></i> Request New Dealer
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Fertilizer Items *</label>
                        <div id="fertilizerItems">
                            <div class="fertilizer-row border rounded p-3 mb-2" data-index="0">
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-6">
                                        <label class="form-label">Fertilizer</label>
                                        <select class="form-select fertilizer-select" name="fertilizer_id[]" required>
                                            <option value="">-- Choose Fertilizer --</option>
                                            <?php foreach ($inventory as $item): ?>
                                            <option value="<?php echo $item['fertilizer_id']; ?>">
                                                <?php echo htmlspecialchars($item['fertilizer_name']); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Quantity (Bags)</label>
                                        <input type="number" class="form-control" name="quantity_bags[]" min="1" required placeholder="Enter bags">
                                    </div>
                                    <div class="col-md-2 text-end">
                                        <button type="button" class="btn btn-outline-danger btn-sm remove-row-btn" onclick="removeRow(this)" style="display:none;" title="Remove item">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline-success btn-sm mt-1" onclick="addFertilizerRow()">
                            <i class="bi bi-plus-circle"></i> Add Another Fertilizer
                        </button>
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

<div class="modal fade" id="dealerRequestModal" tabindex="-1" aria-labelledby="dealerRequestModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo tokenInput(); ?>
                <input type="hidden" name="dealer_request" value="1">
                <div class="modal-header">
                    <h5 class="modal-title" id="dealerRequestModalLabel"><i class="bi bi-shop" style="color:var(--primary);"></i> Request New Dealer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Dealer Name *</label>
                        <input type="text" class="form-control" name="dr_dealer_name" required placeholder="Enter dealer name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Location / Address *</label>
                        <input type="text" class="form-control" name="dr_location" required placeholder="Full address / area">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">City</label>
                            <input type="text" class="form-control" name="dr_city" placeholder="e.g., Jaipur">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">State</label>
                            <input type="text" class="form-control" name="dr_state" placeholder="e.g., Rajasthan">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Contact Person *</label>
                        <input type="text" class="form-control" name="dr_contact_person" required placeholder="Full name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mobile Number *</label>
                        <input type="tel" class="form-control" name="dr_mobile" required placeholder="10-digit mobile" pattern="[0-9]{10}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-send"></i> Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$inventoryJson = json_encode($inventory);
$extraScripts = <<<SCRIPT
<script>
var inventoryData = {$inventoryJson};

function addFertilizerRow() {
    var container = document.getElementById('fertilizerItems');
    var rows = container.querySelectorAll('.fertilizer-row');
    var idx = rows.length;
    var optionsHtml = '<option value="">-- Choose Fertilizer --</option>';
    inventoryData.forEach(function(item) {
        optionsHtml += '<option value="' + item.fertilizer_id + '">' + escapeHtml(item.fertilizer_name) + '</option>';
    });
    var html = '<div class="fertilizer-row border rounded p-3 mb-2" data-index="' + idx + '">' +
        '<div class="row g-2 align-items-end">' +
        '<div class="col-md-6">' +
        '<label class="form-label">Fertilizer</label>' +
        '<select class="form-select fertilizer-select" name="fertilizer_id[]" required>' + optionsHtml + '</select>' +
        '</div>' +
        '<div class="col-md-4">' +
        '<label class="form-label">Quantity (Bags)</label>' +
        '<input type="number" class="form-control" name="quantity_bags[]" min="1" required placeholder="Enter bags">' +
        '</div>' +
        '<div class="col-md-2 text-end">' +
        '<button type="button" class="btn btn-outline-danger btn-sm remove-row-btn" onclick="removeRow(this)" title="Remove item"><i class="bi bi-trash"></i></button>' +
        '</div>' +
        '</div>' +
        '</div>';
    container.insertAdjacentHTML('beforeend', html);
    updateRemoveButtons();
}

function removeRow(btn) {
    var row = btn.closest('.fertilizer-row');
    row.remove();
    updateRemoveButtons();
}

function updateRemoveButtons() {
    var rows = document.querySelectorAll('#fertilizerItems .fertilizer-row');
    rows.forEach(function(row) {
        var btn = row.querySelector('.remove-row-btn');
        if (btn) btn.style.display = rows.length > 1 ? '' : 'none';
    });
}

function escapeHtml(text) {
    var d = document.createElement('div');
    d.textContent = text;
    return d.innerHTML;
}

updateRemoveButtons();
</script>
SCRIPT;
include __DIR__ . '/../includes/footer.php';
?>
