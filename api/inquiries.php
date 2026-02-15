<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    header('Location: /login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $inquiryId = $_POST['inquiry_id'] ?? '';

    if ($action === 'contacted' && !empty($inquiryId)) {
        updateCSVRow(INQUIRIES_CSV, 'inquiry_id', $inquiryId, [
            'status' => 'contacted'
        ]);
    }
}

header('Location: /admin/inquiries.php');
exit;
