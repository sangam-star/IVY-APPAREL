<?php
require_once __DIR__ . '/../app/config/database.php';
requireLogin();
$page_title = 'My Wishlist';

$action = $_GET['action'] ?? '';
$product_id = (int)($_GET['product_id'] ?? 0);
$wish_id = (int)($_GET['id'] ?? 0);

if ($action === 'toggle' && $product_id) {
    $stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$_SESSION['user_id'], $product_id]);
    if ($stmt->fetch()) {
        $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?")->execute([$_SESSION['user_id'], $product_id]);
        $_SESSION['info'] = 'Removed from wishlist';
    } else {
        $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)")->execute([$_SESSION['user_id'], $product_id]);
        $_SESSION['success'] = 'Added to wishlist';
    }
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'wishlist.php'));
    exit;
}

if ($action === 'remove' && $wish_id) {
    $pdo->prepare("DELETE FROM wishlist WHERE id = ? AND user_id = ?")->execute([$wish_id, $_SESSION['user_id']]);
    $_SESSION['info'] = 'Removed from wishlist';
    header('Location: wishlist.php');
    exit;
}

$stmt = $pdo->prepare("SELECT w.*, p.name, p.price, p.sale_price, p.slug, p.stock, c.name as category_name FROM wishlist w JOIN products p ON w.product_id = p.id LEFT JOIN categories c ON p.category_id = c.id WHERE w.user_id = ? ORDER BY w.created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$items = $stmt->fetchAll();

include_once __DIR__ . '/../app/views/header.php';
?>

<div class="page-banner">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>">Home</a></li>
                <li class="breadcrumb-item active">My Wishlist</li>
            </ol>
        </nav>
        <h1>My Wishlist <span class="text-muted small">(<?php echo count($items); ?> items)</span></h1>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <?php if (empty($items)): ?>
        <div class="text-center py-5">
            <i class="bi bi-heart" style="font-size: 4rem; color: #ddd;"></i>
            <h4 class="mt-3">Your wishlist is empty</h4>
            <p class="text-muted">Save your favorite items here and shop them later!</p>
            <a href="<?php echo SITE_URL; ?>shop.php" class="btn btn-dark">Browse Products</a>
        </div>
        <?php else: ?>
        <div class="row g-4">
            <?php foreach ($items as $item):
                $price = $item['sale_price'] ?: $item['price'];
            ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="product-card">
                    <div class="product-image">
                        <a href="<?php echo SITE_URL; ?>product.php?slug=<?php echo $item['slug']; ?>">
                            <img src="<?php echo UPLOADS_URL; ?>products/<?php echo getProductImage($item['product_id']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        </a>
                        <div class="product-overlay">
                            <a href="<?php echo SITE_URL; ?>product.php?slug=<?php echo $item['slug']; ?>" class="btn btn-sm btn-light">View</a>
                        </div>
                        <a href="<?php echo SITE_URL; ?>wishlist.php?action=remove&id=<?php echo $item['wishlist_id'] ?? $item['id']; ?>" class="btn btn-sm btn-outline-danger position-absolute top-0 end-0 m-2 rounded-circle" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;background:#fff;" title="Remove"><i class="bi bi-x"></i></a>
                    </div>
                    <div class="product-info">
                        <span class="product-category"><?php echo htmlspecialchars($item['category_name'] ?? ''); ?></span>
                        <h6 class="product-name"><?php echo htmlspecialchars($item['name']); ?></h6>
                        <div class="product-price"><?php echo formatPrice($price); ?></div>
                        <form method="POST" action="<?php echo SITE_URL; ?>cart.php">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="btn btn-dark btn-sm w-100 mt-2" <?php echo $item['stock'] < 1 ? 'disabled' : ''; ?>>
                                <?php echo $item['stock'] < 1 ? 'Out of Stock' : 'Add to Cart'; ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include_once __DIR__ . '/../app/views/footer.php'; ?>
