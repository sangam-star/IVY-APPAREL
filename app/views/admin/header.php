<?php checkAdminSession(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Dashboard'; ?> - Admin | Ivy Apparel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>css/admin.css">
    <meta name="csrf-token" content="<?php echo generateCSRFToken(); ?>">
</head>
<body class="admin-page">
<div class="admin-wrapper">
    <aside class="admin-sidebar">
        <div class="sidebar-header">
            <a href="<?php echo ADMIN_URL; ?>index.php" class="sidebar-brand">Ivy Apparel</a>
            <span class="sidebar-subtitle">Admin Panel</span>
        </div>
        <ul class="sidebar-nav">
            <li><a href="<?php echo ADMIN_URL; ?>index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="<?php echo ADMIN_URL; ?>products.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'products') ? 'active' : ''; ?>"><i class="bi bi-box"></i> Products</a></li>
            <li><a href="<?php echo ADMIN_URL; ?>categories.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'categories') ? 'active' : ''; ?>"><i class="bi bi-tags"></i> Categories</a></li>
            <li><a href="<?php echo ADMIN_URL; ?>orders.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'orders') ? 'active' : ''; ?>"><i class="bi bi-cart-check"></i> Orders</a></li>
            <li><a href="<?php echo ADMIN_URL; ?>users.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'users') ? 'active' : ''; ?>"><i class="bi bi-people"></i> Users</a></li>
            <?php if (isSuperadmin()): ?>
            <li><a href="<?php echo ADMIN_URL; ?>admins.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'admins') ? 'active' : ''; ?>"><i class="bi bi-shield-lock"></i> Admins</a></li>
            <?php endif; ?>
            <li><a href="<?php echo ADMIN_URL; ?>reviews.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'reviews') ? 'active' : ''; ?>"><i class="bi bi-star"></i> Reviews <?php $pending_reviews = $pdo->query("SELECT COUNT(*) FROM reviews WHERE status='pending'")->fetchColumn(); if ($pending_reviews > 0): ?><span class="badge bg-warning text-dark ms-1"><?php echo $pending_reviews; ?></span><?php endif; ?></a></li>
            <li><a href="<?php echo ADMIN_URL; ?>subscribers.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'subscribers') ? 'active' : ''; ?>"><i class="bi bi-envelope"></i> Subscribers <?php $sub_count = $pdo->query("SELECT COUNT(*) FROM subscribers WHERE status='active'")->fetchColumn(); if ($sub_count > 0): ?><span class="badge bg-secondary ms-1"><?php echo $sub_count; ?></span><?php endif; ?></a></li>
            <li><a href="<?php echo ADMIN_URL; ?>feedback.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'feedback') ? 'active' : ''; ?>"><i class="bi bi-chat-dots"></i> Feedback <?php $pending_feedback = $pdo->query("SELECT COUNT(*) FROM feedback WHERE status='pending'")->fetchColumn(); if ($pending_feedback > 0): ?><span class="badge bg-warning text-dark ms-1"><?php echo $pending_feedback; ?></span><?php endif; ?></a></li>
            <li><hr></li>
            <li><a href="<?php echo ADMIN_URL; ?>logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </aside>
    <main class="admin-main">
        <header class="admin-topbar">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <h5 class="mb-0"><?php echo $page_title ?? 'Dashboard'; ?></h5>
                    <span class="topbar-date text-muted small"><?php echo date('l, F j, Y'); ?></span>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-dark btn-notif" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-bell"></i>
                            <?php $notif_count = getUnreadNotificationCount(); if ($notif_count > 0): ?>
                            <span class="notif-badge"><?php echo $notif_count > 99 ? '99+' : $notif_count; ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end notif-dropdown">
                            <div class="notif-header">
                                <strong>Notifications</strong>
                                <a href="<?php echo ADMIN_URL; ?>activity-log.php?clear=1">Mark all read</a>
                            </div>
                            <div class="notif-list">
                                <?php $notifs = getRecentNotifications(8); if (empty($notifs)): ?>
                                <div class="notif-empty">
                                    <i class="bi bi-bell-slash"></i>
                                    <p class="mb-0">No notifications</p>
                                </div>
                                <?php else: foreach ($notifs as $n): ?>
                                <a href="<?php echo $n['link'] ?: '#'; ?>" class="notif-item <?php echo !$n['is_read'] ? 'unread' : ''; ?>">
                                    <span class="notif-icon notif-<?php echo $n['type']; ?>"><i class="bi bi-<?php echo getNotifIcon($n['type']); ?>"></i></span>
                                    <div class="notif-content">
                                        <p class="notif-title"><?php echo htmlspecialchars($n['title']); ?></p>
                                        <span class="notif-time"><?php echo date('M d, h:i A', strtotime($n['created_at'])); ?></span>
                                    </div>
                                </a>
                                <?php endforeach; endif; ?>
                            </div>
                            <a href="<?php echo ADMIN_URL; ?>activity-log.php" class="notif-footer">View all notifications</a>
                        </div>
                    </div>  
                    <div class="admin-user dropdown">
                        <button class="btn btn-sm btn-outline-dark dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION['admin_name']); ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?php echo ADMIN_URL; ?>settings.php"><i class="bi bi-gear me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?php echo ADMIN_URL; ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </header>
        <div class="admin-content">
            <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
