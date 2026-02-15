<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('admin');
$session = getSession();

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_dealer'])) {
        $name = trim($_POST['dealer_name'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $contact = trim($_POST['contact_person'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');

        if (empty($name) || empty($location) || empty($contact)) {
            $msg = 'Please fill in all required fields.';
            $msgType = 'danger';
        } else {
            $nextId = getNextId(DEALERS_CSV, 'dealer_id');
            appendCSV(DEALERS_CSV, [
                'dealer_id' => $nextId,
                'dealer_name' => $name,
                'location' => $location,
                'city' => $city,
                'state' => $state,
                'contact_person' => $contact,
                'mobile' => $mobile,
                'added_by' => 'Admin',
                'status' => 'active'
            ]);
            $msg = 'Dealer "' . htmlspecialchars($name) . '" added successfully!';
            $msgType = 'success';
        }
    } elseif (isset($_POST['toggle_dealer'])) {
        $dealerId = $_POST['dealer_id'];
        $newStatus = $_POST['new_status'];
        updateCSVRow(DEALERS_CSV, 'dealer_id', $dealerId, ['status' => $newStatus]);
        $msg = 'Dealer ' . ($newStatus === 'active' ? 'activated' : 'deactivated') . '!';
        $msgType = 'success';
    } elseif (isset($_POST['delete_dealer'])) {
        deleteCSVRow(DEALERS_CSV, 'dealer_id', $_POST['dealer_id']);
        $msg = 'Dealer deleted successfully!';
        $msgType = 'success';
    } elseif (isset($_POST['edit_dealer'])) {
        $dealerId = $_POST['dealer_id'];
        updateCSVRow(DEALERS_CSV, 'dealer_id', $dealerId, [
            'dealer_name' => trim($_POST['dealer_name']),
            'location' => trim($_POST['location']),
            'city' => trim($_POST['city'] ?? ''),
            'state' => trim($_POST['state'] ?? ''),
            'contact_person' => trim($_POST['contact_person']),
            'mobile' => trim($_POST['mobile'])
        ]);
        $msg = 'Dealer updated successfully!';
        $msgType = 'success';
    }
}

$dealers = readCSV(DEALERS_CSV);
$pageTitle = 'Dealer Management';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <h4 class="mb-0"><i class="bi bi-shop" style="color:var(--primary);"></i> Dealer Management</h4>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addDealerModal">
        <i class="bi bi-plus-circle-fill"></i> Add Dealer
    </button>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?php echo $msgType; ?> alert-dismissible fade show">
    <i class="bi bi-<?php echo $msgType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i> <?php echo $msg; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>ID</th><th>Dealer Name</th><th>Location</th><th>City</th><th>State</th><th>Contact Person</th><th>Mobile</th><th>Added By</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($dealers as $dealer): ?>
                    <tr class="<?php echo ($dealer['status'] ?? 'active') !== 'active' ? 'table-secondary' : ''; ?>">
                        <td>#<?php echo $dealer['dealer_id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($dealer['dealer_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($dealer['location']); ?></td>
                        <td><?php echo htmlspecialchars($dealer['city'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($dealer['state'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($dealer['contact_person']); ?></td>
                        <td><?php echo htmlspecialchars($dealer['mobile']); ?></td>
                        <td><span class="badge bg-info"><?php echo htmlspecialchars($dealer['added_by'] ?? 'Admin'); ?></span></td>
                        <td>
                            <?php if (($dealer['status'] ?? 'active') === 'active'): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editDealer<?php echo $dealer['dealer_id']; ?>"><i class="bi bi-pencil"></i></button>
                            <form method="POST" style="display:inline">
                                <?php echo tokenInput(); ?>
                                <input type="hidden" name="toggle_dealer" value="1">
                                <input type="hidden" name="dealer_id" value="<?php echo $dealer['dealer_id']; ?>">
                                <input type="hidden" name="new_status" value="<?php echo ($dealer['status'] ?? 'active') === 'active' ? 'inactive' : 'active'; ?>">
                                <button type="submit" class="btn btn-sm btn-<?php echo ($dealer['status'] ?? 'active') === 'active' ? 'warning' : 'success'; ?>" title="<?php echo ($dealer['status'] ?? 'active') === 'active' ? 'Deactivate' : 'Activate'; ?>">
                                    <i class="bi bi-<?php echo ($dealer['status'] ?? 'active') === 'active' ? 'slash-circle' : 'check-circle'; ?>"></i>
                                </button>
                            </form>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this dealer?');">
                                <?php echo tokenInput(); ?>
                                <input type="hidden" name="delete_dealer" value="1">
                                <input type="hidden" name="dealer_id" value="<?php echo $dealer['dealer_id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>

                    <div class="modal fade" id="editDealer<?php echo $dealer['dealer_id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST">
                                    <?php echo tokenInput(); ?>
                                    <input type="hidden" name="edit_dealer" value="1">
                                    <input type="hidden" name="dealer_id" value="<?php echo $dealer['dealer_id']; ?>">
                                    <div class="modal-header bg-primary text-white">
                                        <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Dealer</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Dealer Name *</label>
                                            <input type="text" class="form-control" name="dealer_name" value="<?php echo htmlspecialchars($dealer['dealer_name']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Location *</label>
                                            <input type="text" class="form-control" name="location" value="<?php echo htmlspecialchars($dealer['location']); ?>" required>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-6">
                                                <label class="form-label fw-semibold">City</label>
                                                <input type="text" class="form-control" name="city" value="<?php echo htmlspecialchars($dealer['city'] ?? ''); ?>">
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label fw-semibold">State</label>
                                                <input type="text" class="form-control" name="state" value="<?php echo htmlspecialchars($dealer['state'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        <div class="mb-3 mt-3">
                                            <label class="form-label fw-semibold">Contact Person *</label>
                                            <input type="text" class="form-control" name="contact_person" value="<?php echo htmlspecialchars($dealer['contact_person']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Mobile</label>
                                            <input type="tel" class="form-control" name="mobile" value="<?php echo htmlspecialchars($dealer['mobile']); ?>">
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($dealers)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-4">No dealers found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addDealerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo tokenInput(); ?>
                <input type="hidden" name="add_dealer" value="1">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Add New Dealer</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Dealer / Company Name *</label>
                        <input type="text" class="form-control" name="dealer_name" required placeholder="e.g., ABC Agro Traders">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Location *</label>
                        <input type="text" class="form-control" name="location" required placeholder="e.g., Main Road, Jaipur">
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">City</label>
                            <input type="text" class="form-control" name="city" placeholder="e.g., Jaipur">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">State</label>
                            <input type="text" class="form-control" name="state" placeholder="e.g., Rajasthan">
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label fw-semibold">Contact Person *</label>
                        <input type="text" class="form-control" name="contact_person" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mobile Number</label>
                        <input type="tel" class="form-control" name="mobile" placeholder="10-digit number">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-plus-circle"></i> Add Dealer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
