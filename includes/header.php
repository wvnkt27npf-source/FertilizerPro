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
<?php $session = getSession(); if ($session): $t = getToken(); $currentPage = basename($_SERVER['PHP_SELF']); $initials = strtoupper(substr($session['name'], 0, 1)); ?>

<div class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon"><i class="bi bi-flower1"></i></div>
        <div class="sidebar-brand-text">FertilizerPro<small>Management System</small></div>
    </div>
    <div class="sidebar-nav">
        <?php if ($session['role'] === 'admin'): ?>
        <div class="sidebar-section-label">Main</div>
        <a href="<?php echo tokenUrl('/admin/dashboard.php'); ?>" class="sidebar-link <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
        <a href="<?php echo tokenUrl('/admin/orders.php'); ?>" class="sidebar-link <?php echo $currentPage === 'orders.php' ? 'active' : ''; ?>"><i class="bi bi-cart-check-fill"></i> Orders</a>
        <a href="<?php echo tokenUrl('/admin/tracking.php'); ?>" class="sidebar-link <?php echo $currentPage === 'tracking.php' ? 'active' : ''; ?>"><i class="bi bi-geo-alt-fill"></i> Live Tracking</a>

        <div class="sidebar-section-label">Management</div>
        <a href="<?php echo tokenUrl('/admin/inventory.php'); ?>" class="sidebar-link <?php echo $currentPage === 'inventory.php' ? 'active' : ''; ?>"><i class="bi bi-box-seam-fill"></i> Inventory</a>
        <a href="<?php echo tokenUrl('/admin/bags.php'); ?>" class="sidebar-link <?php echo $currentPage === 'bags.php' ? 'active' : ''; ?>"><i class="bi bi-bag-fill"></i> Bags (Packing)</a>
        <a href="<?php echo tokenUrl('/admin/dealers.php'); ?>" class="sidebar-link <?php echo $currentPage === 'dealers.php' ? 'active' : ''; ?>"><i class="bi bi-shop"></i> Dealers</a>
        <a href="<?php echo tokenUrl('/admin/dealer_requests.php'); ?>" class="sidebar-link <?php echo $currentPage === 'dealer_requests.php' ? 'active' : ''; ?>"><i class="bi bi-shop-window"></i> Dealer Requests</a>
        <a href="<?php echo tokenUrl('/admin/users.php'); ?>" class="sidebar-link <?php echo $currentPage === 'users.php' ? 'active' : ''; ?>"><i class="bi bi-people-fill"></i> Users</a>
        <a href="<?php echo tokenUrl('/admin/inquiries.php'); ?>" class="sidebar-link <?php echo $currentPage === 'inquiries.php' ? 'active' : ''; ?>"><i class="bi bi-envelope-fill"></i> Inquiries</a>

        <a href="<?php echo tokenUrl('/admin/manufacturing.php'); ?>" class="sidebar-link <?php echo $currentPage === 'manufacturing.php' ? 'active' : ''; ?>"><i class="bi bi-gear-wide-connected"></i> Manufacturing</a>

        <div class="sidebar-section-label">Analytics</div>
        <a href="<?php echo tokenUrl('/admin/reports.php'); ?>" class="sidebar-link <?php echo $currentPage === 'reports.php' ? 'active' : ''; ?>"><i class="bi bi-bar-chart-fill"></i> Reports</a>
        <a href="<?php echo tokenUrl('/admin/settings.php'); ?>" class="sidebar-link <?php echo $currentPage === 'settings.php' ? 'active' : ''; ?>"><i class="bi bi-gear-fill"></i> Settings</a>

        <?php elseif ($session['role'] === 'employee'): ?>
        <div class="sidebar-section-label">Menu</div>
        <a href="<?php echo tokenUrl('/employee/dashboard.php'); ?>" class="sidebar-link <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
        <a href="<?php echo tokenUrl('/employee/new_order.php'); ?>" class="sidebar-link <?php echo $currentPage === 'new_order.php' ? 'active' : ''; ?>"><i class="bi bi-plus-circle-fill"></i> New Order</a>
        <a href="<?php echo tokenUrl('/employee/my_orders.php'); ?>" class="sidebar-link <?php echo $currentPage === 'my_orders.php' ? 'active' : ''; ?>"><i class="bi bi-list-check"></i> My Orders</a>
        <a href="<?php echo tokenUrl('/employee/dealer_request.php'); ?>" class="sidebar-link <?php echo $currentPage === 'dealer_request.php' ? 'active' : ''; ?>"><i class="bi bi-shop-window"></i> Dealer Requests</a>

        <?php elseif ($session['role'] === 'dispatcher'): ?>
        <div class="sidebar-section-label">Menu</div>
        <a href="<?php echo tokenUrl('/dispatcher/dashboard.php'); ?>" class="sidebar-link <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
        <a href="<?php echo tokenUrl('/dispatcher/orders.php'); ?>" class="sidebar-link <?php echo $currentPage === 'orders.php' ? 'active' : ''; ?>"><i class="bi bi-truck"></i> Orders</a>

        <div class="sidebar-section-label">Management</div>
        <a href="<?php echo tokenUrl('/admin/bags.php'); ?>" class="sidebar-link <?php echo $currentPage === 'bags.php' ? 'active' : ''; ?>"><i class="bi bi-bag-fill"></i> Bags (Packing)</a>
        <a href="<?php echo tokenUrl('/admin/manufacturing.php'); ?>" class="sidebar-link <?php echo $currentPage === 'manufacturing.php' ? 'active' : ''; ?>"><i class="bi bi-gear-wide-connected"></i> Manufacturing</a>
        <?php endif; ?>
    </div>
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-user-avatar"><?php echo $initials; ?></div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name"><?php echo htmlspecialchars($session['name']); ?></div>
                <div class="sidebar-user-role"><?php echo ucfirst($session['role']); ?></div>
            </div>
            <a href="<?php echo tokenUrl('/logout.php'); ?>" class="sidebar-logout" title="Logout"><i class="bi bi-box-arrow-right"></i></a>
        </div>
    </div>
</div>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<div class="mobile-topbar">
    <div class="topbar-brand"><i class="bi bi-flower1"></i> FertilizerPro</div>
    <button class="hamburger-btn" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
</div>

<div class="main-content" id="mainContent">
<?php endif; ?>
<?php if (!$session): ?>
<div>
<?php endif; ?>
