<?php
require_once __DIR__ . '/../app/config/database.php';
$page_title = 'Shop';

$category_id = isset($_GET['category']) ? (int)$_GET['category'] : null;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$featured = isset($_GET['featured']) ? (int)$_GET['featured'] : null;
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

$where = "WHERE p.status = 'active'";
$params = [];

if ($category_id) {
    $where .= " AND p.category_id = ?";
    $params[] = $category_id;
}

if ($search) {
    $where .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($featured) {
    $where .= " AND p.featured = 1";
}

if ($min_price > 0) {
    $where .= " AND COALESCE(p.sale_price, p.price) >= ?";
    $params[] = $min_price;
}

if ($max_price > 0) {
    $where .= " AND COALESCE(p.sale_price, p.price) <= ?";
    $params[] = $max_price;
}

$orderBy = match($sort) {
    'price_low' => 'ORDER BY COALESCE(p.sale_price, p.price) ASC',
    'price_high' => 'ORDER BY COALESCE(p.sale_price, p.price) DESC',
    'name' => 'ORDER BY p.name ASC',
    'newest' => 'ORDER BY p.created_at DESC',
    default => 'ORDER BY p.created_at DESC'
};

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p $where");
$countStmt->execute($params);
$total_products = $countStmt->fetchColumn();
$total_pages = ceil($total_products / $limit);

$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id $where $orderBy LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$products = $stmt->fetchAll();

$parent_categories = getParentCategories();

include_once __DIR__ . '/../app/views/header.php';
?>

<div class="page-banner">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Shop</li>
            </ol>
        </nav>
        <h1><?php echo $search ? "Search: $search" : 'Our Collection'; ?></h1>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <div class="row">
            <div class="col-lg-3 mb-4">
                <div class="filter-sidebar">
                    <div class="filter-card">
                        <h5>Categories</h5>
                        <ul class="filter-list">
                            <li><a href="<?php echo SITE_URL; ?>shop.php" class="<?php echo !$category_id ? 'active' : ''; ?>">All</a></li>
                            <?php foreach ($parent_categories as $cat):
                                $subs = getSubCategories($cat['id']);
                            ?>
                            <li class="has-subs">
                                <a href="<?php echo SITE_URL; ?>shop.php?category=<?php echo $cat['id']; ?>" class="<?php echo $category_id == $cat['id'] ? 'active' : ''; ?>"><?php echo htmlspecialchars($cat['name']); ?></a>
                                <?php if (count($subs) > 0): ?>
                                <ul class="sub-filter-list">
                                    <?php foreach ($subs as $sub): ?>
                                    <li><a href="<?php echo SITE_URL; ?>shop.php?category=<?php echo $sub['id']; ?>" class="<?php echo $category_id == $sub['id'] ? 'active' : ''; ?>"><?php echo htmlspecialchars($sub['name']); ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php endif; ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="filter-card">
                        <h5>Price Range</h5>
                        <form method="GET" class="price-filter-form">
                            <?php if ($category_id): ?>
                            <input type="hidden" name="category" value="<?php echo $category_id; ?>">
                            <?php endif; ?>
                            <?php if ($search): ?>
                            <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                            <?php endif; ?>
                            <?php if ($featured): ?>
                            <input type="hidden" name="featured" value="<?php echo $featured; ?>">
                            <?php endif; ?>
                            <?php if ($sort && $sort !== 'newest'): ?>
                            <input type="hidden" name="sort" value="<?php echo $sort; ?>">
                            <?php endif; ?>
                            <div class="d-flex gap-2 align-items-center">
                                <input type="number" name="min_price" class="form-control form-control-sm" placeholder="Min" min="0" value="<?php echo $min_price > 0 ? $min_price : ''; ?>">
                                <span class="text-muted">-</span>
                                <input type="number" name="max_price" class="form-control form-control-sm" placeholder="Max" min="0" value="<?php echo $max_price > 0 ? $max_price : ''; ?>">
                            </div>
                            <button type="submit" class="btn btn-dark btn-sm w-100 mt-2">Filter</button>
                            <?php if ($min_price > 0 || $max_price > 0): ?>
                            <a href="<?php
                                $clean = $_GET;
                                unset($clean['min_price'], $clean['max_price'], $clean['page']);
                                echo '?' . http_build_query($clean);
                            ?>" class="btn btn-outline-secondary btn-sm w-100 mt-1">Clear</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-9">
                <div class="shop-toolbar d-flex justify-content-between align-items-center mb-4">
                    <p class="mb-0"><?php echo $total_products; ?> products found</p>
                    <div class="d-flex align-items-center gap-2">
                        <form method="GET" class="d-flex gap-2">
                            <?php if ($category_id): ?>
                            <input type="hidden" name="category" value="<?php echo $category_id; ?>">
                            <?php endif; ?>
                            <?php if ($search): ?>
                            <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                            <?php endif; ?>
                            <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
                                <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                                <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                                <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Name: A-Z</option>
                            </select>
                        </form>
                    </div>
                </div>
                <div class="row g-4">
                    <?php if (empty($products)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-search" style="font-size: 3rem;"></i>
                        <h4 class="mt-3">No products found</h4>
                        <p>Try adjusting your search or filter criteria</p>
                    </div>
                    <?php endif; ?>
                    <?php foreach ($products as $product): ?>
                    <div class="col-6 col-md-4">
                        <div class="product-card">
                            <a href="<?php echo SITE_URL; ?>product.php?slug=<?php echo $product['slug']; ?>" class="product-card-link">
                                <div class="product-image">
                                    <img src="<?php echo UPLOADS_URL; ?>products/<?php echo getProductImage($product['id']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                                    <span class="product-badge">Sale</span>
                                    <?php endif; ?>
                                </div>
                                <div class="product-info">
                                    <span class="product-category"><?php echo htmlspecialchars($product['category_name'] ?? ''); ?></span>
                                    <h6 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h6>
                                    <div class="product-price">
                                        <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                                        <span class="old-price"><?php echo formatPrice($product['price']); ?></span>
                                        <span class="sale-price"><?php echo formatPrice($product['sale_price']); ?></span>
                                        <?php else: ?>
                                        <span><?php echo formatPrice($product['price']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>
                            <div class="product-actions">
                                <button type="button" class="btn btn-dark btn-sm w-100 add-to-cart-btn" 
                                        data-product-id="<?php echo $product['id']; ?>"
                                        data-product-name="<?php echo htmlspecialchars($product['name']); ?>">
                                    Add to Cart
                                </button>
                                <a href="<?php echo SITE_URL; ?>wishlist.php?action=toggle&product_id=<?php echo $product['id']; ?>" 
                                   class="btn btn-outline-dark btn-sm wishlist-btn" title="Add to Wishlist">
                                    <i class="bi bi-heart"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($total_pages > 1): ?>
                <nav class="mt-5">
                    <ul class="pagination justify-content-center">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                        </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script>
document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const productId = this.dataset.productId;
        const formData = new FormData();
        formData.append('product_id', productId);
        formData.append('quantity', 1);
        formData.append('csrf_token', '<?php echo generateCSRFToken(); ?>');
        formData.append('ajax', '1');

        fetch('<?php echo SITE_URL; ?>cart.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.cart_count !== undefined) {
                updateCartBadge(data.cart_count);
            }
        })
        .catch(() => {});
    });
});
</script>

<?php
include_once __DIR__ . '/../app/views/footer.php';
?>
