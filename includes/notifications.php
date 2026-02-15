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

function sendGroupNotification($groupId, $message) {
    $settingsFile = DATA_PATH . 'settings.csv';
    $rows = readCSV($settingsFile);
    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    if (($settings['notification_enabled'] ?? 'no') !== 'yes') return false;

    $instanceId = $settings['ultramsg_instance_id'] ?? '';
    $apiToken = $settings['ultramsg_token'] ?? '';

    if (empty($instanceId) || empty($apiToken) || empty($groupId)) return false;

    $url = "https://api.ultramsg.com/{$instanceId}/messages/chat";
    $body = [
        'token' => $apiToken,
        'to' => $groupId,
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

function notifyOrderGroup($orderId, $employeeName, $dealerName, $items) {
    $settingsFile = DATA_PATH . 'settings.csv';
    $rows = readCSV($settingsFile);
    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    $groupId = $settings['group_orders'] ?? '';
    if (empty($groupId)) return false;

    $message = "🔔 *New Order - FertilizerPro*\n\n";
    $message .= "📋 Order #$orderId\n";
    $message .= "👤 Employee: $employeeName\n";
    $message .= "🏪 Dealer: $dealerName\n";
    $message .= "📦 Items:\n";
    foreach ($items as $item) {
        $message .= "   • " . $item['fertilizer_name'] . ": " . $item['quantity_bags'] . " Bags\n";
    }
    return sendGroupNotification($groupId, $message);
}

function notifyInquiryGroup($companyName, $contactPerson, $mobile) {
    $settingsFile = DATA_PATH . 'settings.csv';
    $rows = readCSV($settingsFile);
    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    $groupId = $settings['group_inquiries'] ?? '';
    if (empty($groupId)) return false;

    $message = "📩 *New Inquiry - FertilizerPro*\n\n";
    $message .= "🏢 Company: $companyName\n";
    $message .= "👤 Contact: $contactPerson\n";
    $message .= "📱 Mobile: $mobile\n";
    return sendGroupNotification($groupId, $message);
}

function notifyDispatchGroup($orderId, $dealerName, $driverName, $vehicleNo, $route) {
    $settingsFile = DATA_PATH . 'settings.csv';
    $rows = readCSV($settingsFile);
    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    $groupId = $settings['group_dispatched'] ?? '';
    if (empty($groupId)) return false;

    $message = "🚚 *Order Dispatched - FertilizerPro*\n\n";
    $message .= "📋 Order #$orderId\n";
    $message .= "🏪 Dealer: $dealerName\n";
    $message .= "👤 Driver: $driverName\n";
    $message .= "🚗 Vehicle: $vehicleNo\n";
    $message .= "🛣️ Route: $route\n";
    return sendGroupNotification($groupId, $message);
}

function notifyLowBagsStock($currentStock, $threshold) {
    $message = "⚠️ *Low Bags Stock Alert - FertilizerPro*\n\n";
    $message .= "📦 Current Bags Stock: " . number_format($currentStock) . "\n";
    $message .= "🔴 Threshold: " . number_format($threshold) . "\n";
    $message .= "⏰ Time: " . date('d M Y, h:i A') . "\n\n";
    $message .= "Please arrange immediate procurement of packing bags.";
    return sendWhatsAppNotification($message);
}

function notifyNewOrder($orderId, $employeeName, $dealerName, $items) {
    $message = "🔔 *New Order Alert - FertilizerPro*\n\n";
    $message .= "📋 Order #$orderId\n";
    $message .= "👤 Employee: $employeeName\n";
    $message .= "🏪 Dealer: $dealerName\n";
    $message .= "📦 Items:\n";
    foreach ($items as $item) {
        $message .= "   • " . $item['fertilizer_name'] . ": " . $item['quantity_bags'] . " Bags\n";
    }
    $message .= "\nPlease login to approve/reject this order.";
    return sendWhatsAppNotification($message);
}
