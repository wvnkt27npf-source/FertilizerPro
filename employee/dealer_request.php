<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('employee');
$session = getSession();

$allRequests = readCSV(DEALER_REQUESTS_CSV);
$myRequests = array_filter($allRequests, fn($r) => $r['employee_id'] == $session['user_id']);
$myRequests = array_reverse(array_values($myRequests));

$pageTitle = 'My Dealer Requests';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-shop-window" style="color:var(--primary);"></i> My Dealer Requests</h4>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>ID</th><th>Dealer Name</th><th>Location</th><th>City</th><th>State</th>
                        <th>Contact</th><th>Mobile</th><th>Status</th><th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($myRequests as $req): ?>
                    <tr>
                        <td>#<?php echo $req['request_id']; ?></td>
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
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($myRequests)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">No dealer requests found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
