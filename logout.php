<?php
require_once __DIR__ . '/includes/config.php';
$token = getToken();
if ($token) {
    destroySession($token);
}
header('Location: /login.php');
exit;
