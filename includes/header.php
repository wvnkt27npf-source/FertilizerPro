<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>FertilizerPro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php if (isLoggedIn()): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="/<?php echo $_SESSION['role']; ?>/dashboard.php">
            <i class="bi bi-flower1"></i> FertilizerPro
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <?php if ($_SESSION['role'] === 'admin'): ?>
                <li class="nav-item"><a class="nav-link" href="/admin/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="/admin/orders.php"><i class="bi bi-cart-check"></i> Orders</a></li>
                <li class="nav-item"><a class="nav-link" href="/admin/tracking.php"><i class="bi bi-geo-alt"></i> Live Tracking</a></li>
                <li class="nav-item"><a class="nav-link" href="/admin/inquiries.php"><i class="bi bi-envelope"></i> Inquiries</a></li>
                <li class="nav-item"><a class="nav-link" href="/admin/inventory.php"><i class="bi bi-box-seam"></i> Inventory</a></li>
                <?php elseif ($_SESSION['role'] === 'employee'): ?>
                <li class="nav-item"><a class="nav-link" href="/employee/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="/employee/new_order.php"><i class="bi bi-plus-circle"></i> New Order</a></li>
                <li class="nav-item"><a class="nav-link" href="/employee/my_orders.php"><i class="bi bi-list-check"></i> My Orders</a></li>
                <?php elseif ($_SESSION['role'] === 'dispatcher'): ?>
                <li class="nav-item"><a class="nav-link" href="/dispatcher/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="/dispatcher/orders.php"><i class="bi bi-truck"></i> Orders</a></li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item">
                    <span class="nav-link text-light"><i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION['name']); ?> (<?php echo ucfirst($_SESSION['role']); ?>)</span>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>
<?php endif; ?>
<div class="<?php echo isLoggedIn() ? 'container-fluid mt-3' : ''; ?>">
