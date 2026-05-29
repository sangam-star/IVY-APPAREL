<?php

function getSiteSettings() {
    global $pdo;
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
    $settings = [];
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserRole() {
    return $_SESSION['user_role'] ?? null;
}

function isAdmin() {
    return isset($_SESSION['admin_id']) || in_array(getUserRole(), ['admin', 'super_admin']);
}

function isSuperadmin() {
    return getUserRole() === 'super_admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['error'] = 'Please login to continue';
        header('Location: ' . SITE_URL . 'login.php');
        exit;
    }
}

function requireBuyer() {
    requireLogin();
    if (in_array(getUserRole(), ['admin', 'super_admin'])) {
        $_SESSION['error'] = 'Admin accounts cannot make purchases. Please use a customer account.';
        header('Location: ' . SITE_URL . 'index.php');
        exit;
    }
}

function requireAdmin() {
    SessionGuard::init();
    if (!isAdmin()) {
        header('Location: ' . ADMIN_URL . 'login.php');
        exit;
    }
}

function formatPrice($price) {
    global $settings;
    $currency = isset($settings['currency']) ? $settings['currency'] : 'RS';
    return $currency . ' ' . number_format($price, 2);
}

function getCartCount() {
    global $pdo;
    if (isLoggedIn()) {
        $stmt = $pdo->prepare("SELECT SUM(quantity) FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetchColumn() ?: 0;
    }
    return 0;
}

function getWishlistCount() {
    global $pdo;
    if (isLoggedIn()) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetchColumn() ?: 0;
    }
    return 0;
}

function getCategories() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM categories WHERE status = 'active' ORDER BY name");
    return $stmt->fetchAll();
}

function getParentCategories() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM categories WHERE status = 'active' AND parent_id IS NULL ORDER BY sort_order, name");
    return $stmt->fetchAll();
}

function getSubCategories($parent_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE status = 'active' AND parent_id = ? ORDER BY name");
    $stmt->execute([$parent_id]);
    return $stmt->fetchAll();
}

function getProductImage($product_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT image FROM product_images WHERE product_id = ? ORDER BY sort_order LIMIT 1");
    $stmt->execute([$product_id]);
    $img = $stmt->fetch();
    $filename = $img ? $img['image'] : 'placeholder.jpg';
    $filepath = __DIR__ . '/../../public/uploads/products/' . $filename;
    if (!file_exists($filepath)) {
        $filename = 'placeholder.svg';
    }
    return $filename;
}

function getProductImages($product_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order");
    $stmt->execute([$product_id]);
    return $stmt->fetchAll();
}

function getAverageRating($product_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM reviews WHERE product_id = ? AND status = 'approved'");
    $stmt->execute([$product_id]);
    return $stmt->fetch();
}

function generateOrderNumber() {
    return 'ORD-' . strtoupper(uniqid());
}

function displayFlashMessage() {
    $types = ['success', 'error', 'info', 'warning'];
    foreach ($types as $type) {
        if (isset($_SESSION[$type])) {
            $alertClass = $type === 'error' ? 'danger' : $type;
            echo '<div class="alert alert-' . $alertClass . ' alert-dismissible fade show" role="alert">
                    ' . htmlspecialchars($_SESSION[$type]) . '
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                  </div>';
            unset($_SESSION[$type]);
        }
    }
}

function truncateText($text, $length = 100) {
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . '...';
}

function getStatusBadge($status) {
    $badges = [
        'pending' => 'warning',
        'confirmed' => 'info',
        'processing' => 'primary',
        'shipped' => 'secondary',
        'delivered' => 'success',
        'cancelled' => 'danger',
        'paid' => 'success',
        'completed' => 'success',
        'failed' => 'danger',
        'active' => 'success',
        'inactive' => 'danger',
        'approved' => 'success',
        'rejected' => 'danger'
    ];
    $class = isset($badges[$status]) ? $badges[$status] : 'secondary';
    return '<span class="badge bg-' . $class . '">' . ucfirst($status) . '</span>';
}

// ============================================
// Admin-specific helper functions
// ============================================

function logAdminActivity($action, $entity_type = null, $entity_id = null, $details = null) {
    global $pdo;
    if (!isAdmin()) return;
    $stmt = $pdo->prepare("INSERT INTO admin_activity_log (admin_id, admin_name, action, entity_type, entity_id, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_SESSION['admin_id'],
        $_SESSION['admin_name'] ?? 'Admin',
        $action,
        $entity_type,
        $entity_id,
        $details,
        $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        $_SERVER['HTTP_USER_AGENT'] ?? ''
    ]);
}

function createNotification($type, $title, $message, $link = null) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO notifications (type, title, message, link) VALUES (?, ?, ?, ?)");
    $stmt->execute([$type, $title, $message, $link]);
}

function getUnreadNotificationCount() {
    global $pdo;
    return $pdo->query("SELECT COUNT(*) FROM notifications WHERE is_read = 0")->fetchColumn();
}

function getRecentNotifications($limit = 5) {
    global $pdo;
    return $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT $limit")->fetchAll();
}

function getNotifIcon($type) {
    return match ($type) {
        'order'    => 'cart',
        'stock'    => 'exclamation-triangle',
        'user'     => 'person',
        'review'   => 'star',
        'feedback' => 'chat-dots',
        default    => 'bell',
    };
}

function getDashboardStats() {
    global $pdo;
    $stats = [];

    $stats['total_revenue'] = $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE order_status != 'cancelled'")->fetchColumn();
    $stats['total_orders'] = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $stats['total_products'] = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $stats['pending_orders'] = $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'pending'")->fetchColumn();
    $stats['low_stock'] = $pdo->query("SELECT COUNT(*) FROM products WHERE stock > 0 AND stock <= 5")->fetchColumn();
    $stats['out_of_stock'] = $pdo->query("SELECT COUNT(*) FROM products WHERE stock = 0")->fetchColumn();
    $stats['pending_reviews'] = $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'pending'")->fetchColumn();

    $stats['avg_order_value'] = $stats['total_orders'] > 0
        ? $stats['total_revenue'] / $stats['total_orders']
        : 0;

    $stats['today_revenue'] = $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE DATE(created_at) = CURDATE() AND order_status != 'cancelled'")->fetchColumn();
    $stats['today_orders'] = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    $stats['new_users_today'] = $pdo->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()")->fetchColumn();

    $stats['cod_count'] = $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_method = 'cod'")->fetchColumn();
    $stats['esewa_count'] = $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_method = 'esewa'")->fetchColumn();
    $stats['cod_revenue'] = $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE payment_method = 'cod' AND order_status != 'cancelled'")->fetchColumn();
    $stats['esewa_revenue'] = $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE payment_method = 'esewa' AND order_status != 'cancelled'")->fetchColumn();

    return $stats;
}

function getTopSellingProducts($limit = 5) {
    global $pdo;
    return $pdo->query("SELECT p.id, p.name, p.price, p.sale_price, p.stock, SUM(oi.quantity) as total_sold, SUM(oi.subtotal) as total_revenue
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        JOIN orders o ON oi.order_id = o.id
        WHERE o.order_status != 'cancelled'
        GROUP BY p.id
        ORDER BY total_sold DESC
        LIMIT $limit")->fetchAll();
}

function getTopCustomers($limit = 5) {
    global $pdo;
    return $pdo->query("SELECT u.id, u.name, u.email, COUNT(o.id) as order_count, COALESCE(SUM(o.total), 0) as total_spent
        FROM users u
        JOIN orders o ON u.id = o.user_id
        WHERE o.order_status != 'cancelled'
        GROUP BY u.id
        ORDER BY total_spent DESC
        LIMIT $limit")->fetchAll();
}

function getMonthlyRevenue($months = 6) {
    global $pdo;
    return $pdo->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(total) as revenue, COUNT(*) as orders
        FROM orders WHERE order_status != 'cancelled'
        GROUP BY month ORDER BY month ASC LIMIT $months")->fetchAll();
}

function getRevenueByDay($days = 7) {
    global $pdo;
    return $pdo->query("SELECT DATE(created_at) as date, SUM(total) as revenue, COUNT(*) as orders
        FROM orders WHERE order_status != 'cancelled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL $days DAY)
        GROUP BY DATE(created_at) ORDER BY date ASC")->fetchAll();
}

function exportToCSV($filename, $headers, $data) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');
    fputcsv($output, $headers);
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}

// ============================================
// RBAC FUNCTIONS
// ============================================
function getAdminData() {
    global $pdo;
    $adminId = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
    if (!$adminId) return null;
    $stmt = $pdo->prepare("SELECT u.*, r.name as role_name, r.slug as role_slug FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
    $stmt->execute([$adminId]);
    return $stmt->fetch();
}

function hasPermission($resource, $action = 'read') {
    global $pdo;
    if (!isAdmin()) return false;
    if (isSuperadmin()) return true;
    
    $stmt = $pdo->prepare("SELECT u.role_id FROM users u WHERE u.id = ?");
    $stmt->execute([$_SESSION['admin_id'] ?? $_SESSION['user_id']]);
    $roleId = $stmt->fetchColumn();
    if (!$roleId) return false;
    
    $stmt = $pdo->prepare("SELECT allowed FROM permissions WHERE role_id = ? AND resource = ? AND action = ?");
    $stmt->execute([$roleId, $resource, $action]);
    return $stmt->fetchColumn() == 1;
}

function requirePermission($resource, $action = 'read') {
    if (!hasPermission($resource, $action)) {
        $_SESSION['error'] = 'You do not have permission to perform this action.';
        if (!isAdmin()) {
            header('Location: ' . ADMIN_URL . 'login.php');
        } else {
            header('Location: ' . ADMIN_URL . 'index.php');
        }
        exit;
    }
}

function requireSuperadmin() {
    if (!isAdmin()) {
        header('Location: ' . ADMIN_URL . 'login.php');
        exit;
    }
    if (!isSuperadmin()) {
        $_SESSION['error'] = 'Only superadmin can perform this action.';
        header('Location: ' . ADMIN_URL . 'index.php');
        exit;
    }
}

// ============================================
// FORCE LOGOUT SYSTEM
// ============================================
function checkAdminSession() {
    if (!isAdmin()) return true;
    SessionGuard::init();
    global $pdo;
    
    $adminId = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
    if (!$adminId) return true;
    
    $stmt = $pdo->prepare("SELECT status, deleted_at, is_active, role FROM users WHERE id = ?");
    $stmt->execute([$adminId]);
    $admin = $stmt->fetch();
    
    if (!$admin || $admin['deleted_at'] !== null || !$admin['is_active'] || in_array($admin['status'], ['blocked', 'inactive']) || !in_array($admin['role'], ['admin', 'super_admin'])) {
        session_destroy();
        session_start();
        $_SESSION['error'] = 'Your account has been ' . ($admin ? $admin['status'] : 'deleted') . '. Please contact superadmin.';
        header('Location: ' . ADMIN_URL . 'login.php');
        exit;
    }
    return true;
}

function checkUserSession() {
    if (!isLoggedIn()) return true;
    SessionGuard::init();
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT status, is_active FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user || $user['status'] === 'blocked' || !$user['is_active']) {
        session_destroy();
        session_start();
        $_SESSION['error'] = 'Your account has been blocked. Contact support.';
        header('Location: ' . SITE_URL . 'login.php');
        exit;
    }
    return true;
}

// ============================================
// NEW: ACTIVITY LOGGING (users)
// ============================================
function logUserActivity($type, $description, $metadata = null) {
    global $pdo;
    if (!isLoggedIn()) return;
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, type, description, ip_address, user_agent, metadata) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_SESSION['user_id'],
        $type,
        $description,
        getClientIP(),
        $_SERVER['HTTP_USER_AGENT'] ?? '',
        $metadata ? json_encode($metadata) : null
    ]);
}

function createSessionToken() {
    return bin2hex(random_bytes(32));
}

function logActivity($type, $description, $metadata = null) {
    logUserActivity($type, $description, $metadata);
}
