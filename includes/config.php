<?php
ini_set('session.cookie_samesite', 'None');
ini_set('session.cookie_secure', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_path', '/');
session_start();

define('BASE_PATH', dirname(__DIR__) . '/');
define('DATA_PATH', BASE_PATH . 'data/');
define('USERS_CSV', DATA_PATH . 'users.csv');
define('ORDERS_CSV', DATA_PATH . 'orders.csv');
define('LOCATIONS_CSV', DATA_PATH . 'locations.csv');
define('INQUIRIES_CSV', DATA_PATH . 'inquiries.csv');
define('INVENTORY_CSV', DATA_PATH . 'inventory.csv');
define('DEALERS_CSV', DATA_PATH . 'dealers.csv');

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        header('Location: /login.php');
        exit;
    }
}

function getSessionUser() {
    if (!isLoggedIn()) return null;
    return [
        'user_id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'role' => $_SESSION['role'],
        'name' => $_SESSION['name']
    ];
}
