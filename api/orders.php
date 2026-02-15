<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';

$session = getSession();
if (!$session) {
    header('Location: /login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $orderId = $_POST['order_id'] ?? '';
    $redirect = $_POST['redirect'] ?? '';
    $token = getToken();

    if ($action === 'approve' && $session['role'] === 'admin') {
        updateCSVRow(ORDERS_CSV, 'order_id', $orderId, [
            'status' => 'Approved',
            'approved_at' => date('Y-m-d H:i:s')
        ]);
        $redirect = $redirect ?: '/admin/orders.php?token=' . urlencode($token);
    } elseif ($action === 'reject' && $session['role'] === 'admin') {
        updateCSVRow(ORDERS_CSV, 'order_id', $orderId, [
            'status' => 'Rejected',
            'approved_at' => date('Y-m-d H:i:s')
        ]);
        $redirect = $redirect ?: '/admin/orders.php?token=' . urlencode($token);
    }

    if (strpos($redirect, 'token=') === false) {
        $separator = (strpos($redirect, '?') !== false) ? '&' : '?';
        $redirect .= $separator . 'token=' . urlencode($token);
    }

    header('Location: ' . $redirect);
    exit;
}

header('Location: /');
exit;
