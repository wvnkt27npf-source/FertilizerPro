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
<?php $session = getSession(); if ($session): $t = getToken(); ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="<?php echo tokenUrl('/' . $session['role'] . '/dashboard.php'); ?>">
            <i class="bi bi-flower1"></i> FertilizerPro
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <?php if ($session['role'] === 'admin'): ?>
                <li class="nav-item"><a class="nav-link" href="<?php echo tokenUrl('/admin/dashboard.php'); ?>"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo tokenUrl('/admin/orders.php'); ?>"><i class="bi bi-cart-check"></i> Orders</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo tokenUrl('/admin/tracking.php'); ?>"><i class="bi bi-geo-alt"></i> Tracking</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo tokenUrl('/admin/inventory.php'); ?>"><i class="bi bi-box-seam"></i> Inventory</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo tokenUrl('/admin/dealers.php'); ?>"><i class="bi bi-shop"></i> Dealers</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo tokenUrl('/admin/users.php'); ?>"><i class="bi bi-people"></i> Users</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo tokenUrl('/admin/reports.php'); ?>"><i class="bi bi-bar-chart"></i> Reports</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i> More</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?php echo tokenUrl('/admin/inquiries.php'); ?>"><i class="bi bi-envelope"></i> Inquiries</a></li>
                        <li><a class="dropdown-item" href="<?php echo tokenUrl('/admin/settings.php'); ?>"><i class="bi bi-gear"></i> Settings</a></li>
                    </ul>
                </li>
                <?php elseif ($session['role'] === 'employee'): ?>
                <li class="nav-item"><a class="nav-link" href="<?php echo tokenUrl('/employee/dashboard.php'); ?>"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo tokenUrl('/employee/new_order.php'); ?>"><i class="bi bi-plus-circle"></i> New Order</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo tokenUrl('/employee/my_orders.php'); ?>"><i class="bi bi-list-check"></i> My Orders</a></li>
                <?php elseif ($session['role'] === 'dispatcher'): ?>
                <li class="nav-item"><a class="nav-link" href="<?php echo tokenUrl('/dispatcher/dashboard.php'); ?>"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo tokenUrl('/dispatcher/orders.php'); ?>"><i class="bi bi-truck"></i> Orders</a></li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item">
                    <span class="nav-link text-light"><i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($session['name']); ?> (<?php echo ucfirst($session['role']); ?>)</span>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo tokenUrl('/logout.php'); ?>"><i class="bi bi-box-arrow-right"></i> Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>
<?php endif; ?>
<div class="<?php echo $session ? 'container-fluid mt-3' : ''; ?>">
