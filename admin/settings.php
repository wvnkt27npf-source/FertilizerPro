<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('admin');
$session = getSession();

$msg = '';
$msgType = '';

function getSettings() {
    $settings = [];
    $rows = readCSV(SETTINGS_CSV);
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}

function saveSettings($data) {
    $rows = [];
    foreach ($data as $key => $value) {
        $rows[] = ['setting_key' => $key, 'setting_value' => $value];
    }
    if (!empty($rows)) {
        return writeCSV(SETTINGS_CSV, $rows);
    }
    return false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $newSettings = [
        'ultramsg_instance_id' => trim($_POST['ultramsg_instance_id'] ?? ''),
        'ultramsg_token' => trim($_POST['ultramsg_token'] ?? ''),
        'notification_enabled' => isset($_POST['notification_enabled']) ? 'yes' : 'no',
        'admin_mobile' => trim($_POST['admin_mobile'] ?? ''),
        'group_orders' => trim($_POST['group_orders'] ?? ''),
        'group_inquiries' => trim($_POST['group_inquiries'] ?? ''),
        'group_dispatched' => trim($_POST['group_dispatched'] ?? '')
    ];
    if (saveSettings($newSettings)) {
        $msg = 'Settings saved successfully!';
        $msgType = 'success';
    } else {
        $msg = 'Failed to save settings.';
        $msgType = 'danger';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_whatsapp'])) {
    $settings = getSettings();
    $instanceId = $settings['ultramsg_instance_id'] ?? '';
    $apiToken = $settings['ultramsg_token'] ?? '';
    $adminMobile = $settings['admin_mobile'] ?? '';

    if (empty($instanceId) || empty($apiToken) || empty($adminMobile)) {
        $msg = 'Please fill in all UltraMsg settings first.';
        $msgType = 'warning';
    } else {
        $url = "https://api.ultramsg.com/{$instanceId}/messages/chat";
        $body = [
            'token' => $apiToken,
            'to' => $adminMobile,
            'body' => 'Test message from FertilizerPro. WhatsApp notifications are working!'
        ];
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($body));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode == 200) {
            $msg = 'Test message sent successfully! Check your WhatsApp.';
            $msgType = 'success';
        } else {
            $msg = 'Failed to send test message. Please check your API credentials. Response: ' . htmlspecialchars(substr($response, 0, 200));
            $msgType = 'danger';
        }
    }
}

$settings = getSettings();
$pageTitle = 'Settings';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-gear-fill" style="color:var(--primary);"></i> Settings</h4>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?php echo $msgType; ?> alert-dismissible fade show">
    <i class="bi bi-<?php echo $msgType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i> <?php echo $msg; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-whatsapp"></i> UltraMsg WhatsApp API Settings</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <?php echo tokenInput(); ?>
                    <input type="hidden" name="save_settings" value="1">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">UltraMsg Instance ID</label>
                        <input type="text" class="form-control" name="ultramsg_instance_id" value="<?php echo htmlspecialchars($settings['ultramsg_instance_id'] ?? ''); ?>" placeholder="e.g., instance12345">
                        <div class="form-text">Get this from your UltraMsg dashboard</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">UltraMsg API Token</label>
                        <input type="text" class="form-control" name="ultramsg_token" value="<?php echo htmlspecialchars($settings['ultramsg_token'] ?? ''); ?>" placeholder="Your API token">
                        <div class="form-text">Your UltraMsg API authentication token</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Admin/MD WhatsApp Number</label>
                        <input type="text" class="form-control" name="admin_mobile" value="<?php echo htmlspecialchars($settings['admin_mobile'] ?? ''); ?>" placeholder="e.g., 919876543210">
                        <div class="form-text">Include country code without + (e.g., 919876543210 for India)</div>
                    </div>
                    <div class="mb-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="notification_enabled" id="notifSwitch" <?php echo ($settings['notification_enabled'] ?? '') === 'yes' ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-semibold" for="notifSwitch">Enable WhatsApp Notifications</label>
                        </div>
                        <div class="form-text">When enabled, MD will receive WhatsApp alerts for new orders</div>
                    </div>
                    <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Save Settings</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-people-fill"></i> WhatsApp Group Notifications</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <?php echo tokenInput(); ?>
                    <input type="hidden" name="save_settings" value="1">
                    <input type="hidden" name="ultramsg_instance_id" value="<?php echo htmlspecialchars($settings['ultramsg_instance_id'] ?? ''); ?>">
                    <input type="hidden" name="ultramsg_token" value="<?php echo htmlspecialchars($settings['ultramsg_token'] ?? ''); ?>">
                    <input type="hidden" name="admin_mobile" value="<?php echo htmlspecialchars($settings['admin_mobile'] ?? ''); ?>">
                    <?php if (($settings['notification_enabled'] ?? '') === 'yes'): ?>
                    <input type="hidden" name="notification_enabled" value="1">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Group for Orders</label>
                        <input type="text" class="form-control" name="group_orders" value="<?php echo htmlspecialchars($settings['group_orders'] ?? ''); ?>" placeholder="e.g., 120363012345678901@g.us">
                        <div class="form-text">Enter WhatsApp group ID from UltraMsg</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Group for Inquiries</label>
                        <input type="text" class="form-control" name="group_inquiries" value="<?php echo htmlspecialchars($settings['group_inquiries'] ?? ''); ?>" placeholder="e.g., 120363012345678901@g.us">
                        <div class="form-text">Enter WhatsApp group ID from UltraMsg</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Group for Dispatched</label>
                        <input type="text" class="form-control" name="group_dispatched" value="<?php echo htmlspecialchars($settings['group_dispatched'] ?? ''); ?>" placeholder="e.g., 120363012345678901@g.us">
                        <div class="form-text">Enter WhatsApp group ID from UltraMsg</div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Save Group Settings</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-send"></i> Test Notification</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">Send a test WhatsApp message to verify your API configuration.</p>
                <form method="POST">
                    <?php echo tokenInput(); ?>
                    <input type="hidden" name="test_whatsapp" value="1">
                    <button type="submit" class="btn btn-outline-success w-100"><i class="bi bi-whatsapp"></i> Send Test Message</button>
                </form>
            </div>
        </div>
        <div class="card mt-3">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> How to Setup</h5>
            </div>
            <div class="card-body">
                <ol class="small text-muted">
                    <li class="mb-2">Go to <a href="https://ultramsg.com" target="_blank">ultramsg.com</a> and create an account</li>
                    <li class="mb-2">Create a new instance and scan the QR code with your WhatsApp</li>
                    <li class="mb-2">Copy the Instance ID and Token from your dashboard</li>
                    <li class="mb-2">Paste them here and enable notifications</li>
                    <li>Click "Send Test Message" to verify</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
