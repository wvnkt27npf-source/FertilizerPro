<?php
require_once __DIR__ . '/csv_handler.php';

function sendWhatsAppNotification($message) {
    $settingsFile = DATA_PATH . 'settings.csv';
    $rows = readCSV($settingsFile);
    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    if (($settings['notification_enabled'] ?? 'no') !== 'yes') return false;

    $instanceId = $settings['ultramsg_instance_id'] ?? '';
    $apiToken = $settings['ultramsg_token'] ?? '';
    $adminMobile = $settings['admin_mobile'] ?? '';

    if (empty($instanceId) || empty($apiToken) || empty($adminMobile)) return false;

    $url = "https://api.ultramsg.com/{$instanceId}/messages/chat";
    $body = [
        'token' => $apiToken,
        'to' => $adminMobile,
        'body' => $message
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($body));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_exec($ch);
    curl_close($ch);
    return true;
}

function notifyNewOrder($orderId, $employeeName, $dealerName, $fertilizerType, $quantityMt) {
    $message = "🔔 *New Order Alert - FertilizerPro*\n\n";
    $message .= "📋 Order #$orderId\n";
    $message .= "👤 Employee: $employeeName\n";
    $message .= "🏪 Dealer: $dealerName\n";
    $message .= "🧪 Fertilizer: $fertilizerType\n";
    $message .= "📦 Quantity: {$quantityMt} MT\n\n";
    $message .= "Please login to approve/reject this order.";
    return sendWhatsAppNotification($message);
}
