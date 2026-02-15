<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('admin');
$session = getSession();

$inquiries = readCSV(INQUIRIES_CSV);
$inquiries = array_reverse($inquiries);

$pageTitle = 'Dealer Inquiries';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h4 class="fw-bold"><i class="bi bi-envelope"></i> Dealer Inquiries</h4>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>ID</th><th>Company</th><th>Contact</th><th>Mobile</th>
                        <th>City</th><th>Date</th><th>Status</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inquiries as $inq): ?>
                    <tr>
                        <td>#<?php echo $inq['inquiry_id']; ?></td>
                        <td><?php echo htmlspecialchars($inq['company_name']); ?></td>
                        <td><?php echo htmlspecialchars($inq['contact_person']); ?></td>
                        <td><?php echo htmlspecialchars($inq['mobile']); ?></td>
                        <td><?php echo htmlspecialchars($inq['city']); ?>, <?php echo htmlspecialchars($inq['state']); ?></td>
                        <td><?php echo date('d M Y', strtotime($inq['timestamp'])); ?></td>
                        <td><span class="status-badge status-<?php echo $inq['status'] === 'new' ? 'pending' : 'approved'; ?>"><?php echo ucfirst($inq['status']); ?></span></td>
                        <td>
                            <?php if ($inq['status'] === 'new'): ?>
                            <form method="POST" action="<?php echo tokenUrl('/api/inquiries.php'); ?>" style="display:inline">
                                <?php echo tokenInput(); ?>
                                <input type="hidden" name="action" value="contacted">
                                <input type="hidden" name="inquiry_id" value="<?php echo $inq['inquiry_id']; ?>">
                                <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check"></i> Mark Contacted</button>
                            </form>
                            <?php else: ?>
                            <span class="text-muted">Contacted</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($inquiries)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No inquiries found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
