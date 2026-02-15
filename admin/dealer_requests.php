<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('admin');
$session = getSession();

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestId = $_POST['request_id'] ?? '';
    $action = $_POST['action'] ?? '';

    if ($action === 'approve' && $requestId) {
        $requests = readCSV(DEALER_REQUESTS_CSV);
        $request = null;
        foreach ($requests as $r) {
            if ($r['request_id'] == $requestId) {
                $request = $r;
                break;
            }
        }
        if ($request && $request['status'] === 'pending') {
            updateCSVRow(DEALER_REQUESTS_CSV, 'request_id', $requestId, [
                'status' => 'approved',
                'approved_at' => date('Y-m-d H:i:s')
            ]);
            $nextDealerId = getNextId(DEALERS_CSV, 'dealer_id');
            appendCSV(DEALERS_CSV, [
                'dealer_id' => $nextDealerId,
                'dealer_name' => $request['dealer_name'],
                'location' => $request['location'],
                'city' => $request['city'] ?? '',
                'state' => $request['state'] ?? '',
                'contact_person' => $request['contact_person'],
                'mobile' => $request['mobile'],
                'added_by' => $request['employee_name'],
                'status' => 'active'
            ]);
            $msg = 'Dealer request approved and dealer added successfully!';
            $msgType = 'success';
        }
    } elseif ($action === 'reject' && $requestId) {
        updateCSVRow(DEALER_REQUESTS_CSV, 'request_id', $requestId, [
            'status' => 'rejected'
        ]);
        $msg = 'Dealer request rejected.';
        $msgType = 'warning';
    }
}

$requests = readCSV(DEALER_REQUESTS_CSV);
$requests = array_reverse($requests);

$pageTitle = 'Dealer Requests';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-shop-window" style="color:var(--primary);"></i> Dealer Requests</h4>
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
                    <tr>
                        <th>ID</th><th>Employee</th><th>Dealer Name</th><th>Location</th><th>City</th><th>State</th>
                        <th>Contact</th><th>Mobile</th><th>Status</th><th>Date</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $req): ?>
                    <tr>
                        <td>#<?php echo $req['request_id']; ?></td>
                        <td><span class="badge bg-info"><?php echo htmlspecialchars($req['employee_name']); ?></span></td>
                        <td><strong><?php echo htmlspecialchars($req['dealer_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($req['location']); ?></td>
                        <td><?php echo htmlspecialchars($req['city'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($req['state'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($req['contact_person']); ?></td>
                        <td><?php echo htmlspecialchars($req['mobile']); ?></td>
                        <td>
                            <?php if ($req['status'] === 'approved'): ?>
                            <span class="status-badge status-approved">Approved</span>
                            <?php elseif ($req['status'] === 'rejected'): ?>
                            <span class="status-badge status-rejected">Rejected</span>
                            <?php else: ?>
                            <span class="status-badge status-pending">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d M Y', strtotime($req['created_at'])); ?></td>
                        <td>
                            <?php if ($req['status'] === 'pending'): ?>
                            <form method="POST" style="display:inline">
                                <?php echo tokenInput(); ?>
                                <input type="hidden" name="request_id" value="<?php echo $req['request_id']; ?>">
                                <input type="hidden" name="action" value="approve">
                                <button type="submit" class="btn btn-sm btn-success" title="Approve"><i class="bi bi-check-lg"></i> Approve</button>
                            </form>
                            <form method="POST" style="display:inline">
                                <?php echo tokenInput(); ?>
                                <input type="hidden" name="request_id" value="<?php echo $req['request_id']; ?>">
                                <input type="hidden" name="action" value="reject">
                                <button type="submit" class="btn btn-sm btn-danger" title="Reject"><i class="bi bi-x-lg"></i> Reject</button>
                            </form>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($requests)): ?>
                    <tr><td colspan="11" class="text-center text-muted py-4">No dealer requests found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
