<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/csv_handler.php';

if (isLoggedIn()) {
    $session = getSession();
    header('Location: /' . $session['role'] . '/dashboard.php?token=' . urlencode(getToken()));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $users = readCSV(USERS_CSV);
        $found = false;
        foreach ($users as $user) {
            if ($user['username'] === $username && $user['password_hash'] === $password) {
                if ($user['status'] === 'blocked') {
                    $error = 'Your account has been blocked. Contact admin.';
                    $found = true;
                    break;
                }
                $token = createSession($user);
                $found = true;
                header('Location: /' . $user['role'] . '/dashboard.php?token=' . urlencode($token));
                exit;
            }
        }
        if (!$found) {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - FertilizerPro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body style="background: linear-gradient(135deg, #064e3b 0%, #059669 50%, #34d399 100%); min-height: 100vh;">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div style="width:60px; height:60px; background:rgba(255,255,255,0.15); border-radius:16px; display:flex; align-items:center; justify-content:center; margin:0 auto 16px; font-size:1.6rem;">
                    <i class="bi bi-flower1"></i>
                </div>
                <h3 class="mb-1">Welcome Back</h3>
                <p class="mb-0">Sign in to FertilizerPro</p>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle-fill"></i> <?php echo htmlspecialchars($error); ?>
                </div>
                <?php endif; ?>
                <form method="POST" action="/login.php">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person" style="color:var(--primary);"></i></span>
                            <input type="text" class="form-control" id="username" name="username" required autofocus autocomplete="username" placeholder="Enter your username">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock" style="color:var(--primary);"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success w-100 py-2 fw-semibold" style="font-size:1rem;">
                        <i class="bi bi-box-arrow-in-right"></i> Sign In
                    </button>
                </form>
                <div class="text-center mt-4 pt-3" style="border-top:1px solid var(--border);">
                    <a href="/" class="text-decoration-none fw-500" style="color:var(--primary); font-size:0.9rem;">
                        <i class="bi bi-arrow-left"></i> Back to Website
                    </a>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
