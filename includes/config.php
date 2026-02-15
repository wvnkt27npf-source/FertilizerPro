<?php
define('BASE_PATH', dirname(__DIR__) . '/');
define('DATA_PATH', BASE_PATH . 'data/');
define('SESSIONS_PATH', DATA_PATH . 'sessions/');
define('USERS_CSV', DATA_PATH . 'users.csv');
define('ORDERS_CSV', DATA_PATH . 'orders.csv');
define('LOCATIONS_CSV', DATA_PATH . 'locations.csv');
define('INQUIRIES_CSV', DATA_PATH . 'inquiries.csv');
define('INVENTORY_CSV', DATA_PATH . 'inventory.csv');
define('DEALERS_CSV', DATA_PATH . 'dealers.csv');
define('SETTINGS_CSV', DATA_PATH . 'settings.csv');
define('ORDER_ITEMS_CSV', DATA_PATH . 'order_items.csv');
define('DEALER_REQUESTS_CSV', DATA_PATH . 'dealer_requests.csv');
define('LOCATION_HISTORY_CSV', DATA_PATH . 'location_history.csv');
define('BAGS_STOCK_CSV', DATA_PATH . 'bags_stock.csv');
define('BAGS_INWARD_CSV', DATA_PATH . 'bags_inward.csv');
define('PRODUCTION_CSV', DATA_PATH . 'production.csv');

if (!is_dir(SESSIONS_PATH)) {
    mkdir(SESSIONS_PATH, 0700, true);
}

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

function generateToken() {
    return bin2hex(random_bytes(32));
}

function createSession($userData) {
    $token = generateToken();
    $sessionData = [
        'user_id' => $userData['user_id'],
        'username' => $userData['username'],
        'role' => $userData['role'],
        'name' => $userData['name'],
        'mobile' => $userData['mobile'],
        'created_at' => time()
    ];
    file_put_contents(SESSIONS_PATH . $token . '.json', json_encode($sessionData));
    return $token;
}

function getSession() {
    $token = $_GET['token'] ?? $_POST['token'] ?? '';
    if (empty($token)) return null;
    $file = SESSIONS_PATH . $token . '.json';
    if (!file_exists($file)) return null;
    $data = json_decode(file_get_contents($file), true);
    if (!$data) return null;
    if (time() - $data['created_at'] > 86400) {
        @unlink($file);
        return null;
    }
    return $data;
}

function destroySession($token) {
    $file = SESSIONS_PATH . $token . '.json';
    if (file_exists($file)) @unlink($file);
}

function getToken() {
    return $_GET['token'] ?? $_POST['token'] ?? '';
}

function isLoggedIn() {
    return getSession() !== null;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
}

function requireRole($role) {
    $session = getSession();
    if (!$session) {
        header('Location: /login.php');
        exit;
    }
    if (is_array($role)) {
        if (!in_array($session['role'], $role)) {
            header('Location: /login.php');
            exit;
        }
    } else {
        if ($session['role'] !== $role) {
            header('Location: /login.php');
            exit;
        }
    }
}

function getSessionUser() {
    return getSession();
}

function tokenUrl($path) {
    $token = getToken();
    $separator = (strpos($path, '?') !== false) ? '&' : '?';
    return $path . $separator . 'token=' . urlencode($token);
}

function tokenInput() {
    $token = getToken();
    return '<input type="hidden" name="token" value="' . htmlspecialchars($token) . '">';
}
