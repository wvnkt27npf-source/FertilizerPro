<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';

if (!isLoggedIn()) {
    header('Location: /login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $orderId = $_POST['order_id'] ?? '';
    $redirect = $_POST['redirect'] ?? '';

    if ($action === 'approve' && $_SESSION['role'] === 'admin') {
        updateCSVRow(ORDERS_CSV, 'order_id', $orderId, [
            'status' => 'Approved',
            'approved_at' => date('Y-m-d H:i:s')
        ]);
        $redirect = $redirect ?: '/admin/orders.php';
    } elseif ($action === 'reject' && $_SESSION['role'] === 'admin') {
        updateCSVRow(ORDERS_CSV, 'order_id', $orderId, [
            'status' => 'Rejected',
            'approved_at' => date('Y-m-d H:i:s')
        ]);
        $redirect = $redirect ?: '/admin/orders.php';
    }

    header('Location: ' . $redirect);
    exit;
}

header('Location: /');
exit;
