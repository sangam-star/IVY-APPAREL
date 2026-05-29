<?php
require_once __DIR__ . '/../app/config/database.php';
$page_title = 'Product';

$slug = isset($_GET['slug']) ? $_GET['slug'] : '';
if (!$slug) { header('Location: shop.php'); exit; }

$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.slug = ? AND p.status = 'active'");
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) { header('Location: shop.php'); exit; }

$images = getProductImages($product['id']);
$rating_data = getAverageRating($product['id']);

$stmt = $pdo->prepare("SELECT r.*, u.name as user_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? AND r.status = 'approved' ORDER BY r.created_at DESC");
$stmt->execute([$product['id']]);
$reviews = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT p.* FROM products p WHERE p.category_id = ? AND p.id != ? AND p.status = 'active' LIMIT 4");
$stmt->execute([$product['category_id'], $product['id']]);
$related = $stmt->fetchAll();

$sizes = $product['sizes'] ? explode(',', $product['sizes']) : [];
$colors = $product['colors'] ? explode(',', $product['colors']) : [];

$in_wishlist = false;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$_SESSION['user_id'], $product['id']]);
    $in_wishlist = $stmt->fetch();
}

include_once __DIR__ . '/../app/views/header.php';
?>

<div class="page-banner">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>shop.php">Shop</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($product['name']); ?></li>
            </ol>
        </nav>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-6">
                <div class="product-gallery">
                    <div class="main-image">
                        <?php $mainImg = $images[0]['image'] ?? 'placeholder.jpg'; ?>
                        <img src="<?php echo UPLOADS_URL; ?>products/<?php echo $mainImg; ?>" id="mainProductImage" alt="<?php echo htmlspecialchars($product['name']); ?>">
                    </div>
                    <?php if (count($images) > 1): ?>
                    <div class="thumbnails mt-3 d-flex gap-2">
                        <?php foreach ($images as $img): ?>
                        <div class="thumb-item" onclick="document.getElementById('mainProductImage').src='<?php echo UPLOADS_URL; ?>products/<?php echo $img['image']; ?>'">
                            <img src="<?php echo UPLOADS_URL; ?>products/<?php echo $img['image']; ?>" alt="">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="product-details">
                    <span class="product-category"><?php echo htmlspecialchars($product['category_name'] ?? ''); ?></span>
                    <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                    <div class="rating mb-3">
                        <?php
                        $avg = round($rating_data['avg_rating'] ?? 0);
                        for ($i = 1; $i <= 5; $i++):
                        ?>
                        <i class="bi bi-star<?php echo $i <= $avg ? '-fill' : ''; ?> text-warning"></i>
                        <?php endfor; ?>
                        <span class="ms-2 text-muted">(<?php echo $rating_data['total'] ?? 0; ?> reviews)</span>
                    </div>
                    <div class="product-price-display mb-4">
                        <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                        <span class="current-price"><?php echo formatPrice($product['sale_price']); ?></span>
                        <span class="old-price ms-2"><?php echo formatPrice($product['price']); ?></span>
                        <span class="badge bg-danger ms-2">Save <?php echo formatPrice($product['price'] - $product['sale_price']); ?></span>
                        <?php else: ?>
                        <span class="current-price"><?php echo formatPrice($product['price']); ?></span>
                        <?php endif; ?>
                    </div>
                    <p class="product-description"><?php echo nl2br(htmlspecialchars($product['description'] ?? '')); ?></p>

                    <form id="addToCartForm" method="POST" action="<?php echo SITE_URL; ?>cart.php">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        <?php if (!empty($sizes)): ?>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Size</label>
                            <div class="d-flex gap-2 flex-wrap">
                                <?php foreach ($sizes as $size): $size = trim($size); ?>
                                <label class="size-option">
                                    <input type="radio" name="size" value="<?php echo $size; ?>">
                                    <span><?php echo $size; ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($colors)): ?>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Color</label>
                            <div class="d-flex gap-2 flex-wrap">
                                <?php foreach ($colors as $color): $color = trim($color); ?>
                                <label class="color-option">
                                    <input type="radio" name="color" value="<?php echo $color; ?>">
                                    <span><?php echo $color; ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Quantity</label>
                            <div class="quantity-selector d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-outline-secondary" onclick="changeQty(-1)">-</button>
                                <input type="number" name="quantity" id="productQty" value="1" min="1" max="<?php echo $product['stock']; ?>" class="form-control text-center" style="width: 70px;">
                                <button type="button" class="btn btn-outline-secondary" onclick="changeQty(1)">+</button>
                                <?php if ($product['stock'] > 0): ?>
                                <span class="ms-2">
                                    <span class="badge bg-<?php echo $product['stock'] > 10 ? 'success' : 'warning'; ?>">
                                        <?php echo $product['stock'] > 10 ? 'In Stock' : 'Low Stock'; ?>
                                    </span>
                                    (<?php echo $product['stock']; ?> available)
                                </span>
                                <?php else: ?>
                                <span class="badge bg-danger ms-2">Out of Stock</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-dark btn-lg flex-grow-1" <?php echo $product['stock'] < 1 ? 'disabled' : ''; ?>>
                                <?php echo $product['stock'] < 1 ? 'Out of Stock' : 'Add to Cart'; ?>
                            </button>
                            <a href="<?php echo SITE_URL; ?>wishlist.php?action=toggle&product_id=<?php echo $product['id']; ?>" class="btn btn-outline-dark btn-lg <?php echo $in_wishlist ? 'active' : ''; ?>">
                                <i class="bi bi-heart<?php echo $in_wishlist ? '-fill' : ''; ?>"></i>
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-padding bg-light">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <ul class="nav nav-tabs" id="productTabs">
                    <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#description">Description</a></li>
                    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#reviews">Reviews (<?php echo count($reviews); ?>)</a></li>
                </ul>
                <div class="tab-content mt-4">
                    <div class="tab-pane fade show active" id="description">
                        <p><?php echo nl2br(htmlspecialchars($product['description'] ?? '')); ?></p>
                        <p><strong>SKU:</strong> <?php echo htmlspecialchars($product['sku'] ?? 'N/A'); ?></p>
                        <p><strong>Stock:</strong> <?php echo $product['stock']; ?> units</p>
                    </div>
                    <div class="tab-pane fade" id="reviews">
                        <?php if (empty($reviews)): ?>
                        <p>No reviews yet. Be the first to review!</p>
                        <?php else: ?>
                        <?php foreach ($reviews as $review): ?>
                        <div class="review-item mb-3 p-3 border rounded">
                            <div class="d-flex justify-content-between">
                                <strong><?php echo htmlspecialchars($review['user_name']); ?></strong>
                                <span class="text-muted small"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></span>
                            </div>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="bi bi-star<?php echo $i <= $review['rating'] ? '-fill' : ''; ?> text-warning small"></i>
                                <?php endfor; ?>
                            </div>
                            <p class="mb-0 mt-2"><?php echo nl2br(htmlspecialchars($review['comment'] ?? '')); ?></p>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if (isLoggedIn()): ?>
                        <hr>
                        <h5>Write a Review</h5>
                        <form method="POST" action="<?php echo SITE_URL; ?>submit-review.php">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            <div class="mb-3">
                                <label class="form-label">Rating</label>
                                <div class="star-rating" id="reviewStarRating">
                                    <span class="star" data-value="1" onclick="setRating(1)" onmouseenter="highlightStars(1)" onmouseleave="resetStars()"><i class="bi bi-star"></i></span>
                                    <span class="star" data-value="2" onclick="setRating(2)" onmouseenter="highlightStars(2)" onmouseleave="resetStars()"><i class="bi bi-star"></i></span>
                                    <span class="star" data-value="3" onclick="setRating(3)" onmouseenter="highlightStars(3)" onmouseleave="resetStars()"><i class="bi bi-star"></i></span>
                                    <span class="star" data-value="4" onclick="setRating(4)" onmouseenter="highlightStars(4)" onmouseleave="resetStars()"><i class="bi bi-star"></i></span>
                                    <span class="star" data-value="5" onclick="setRating(5)" onmouseenter="highlightStars(5)" onmouseleave="resetStars()"><i class="bi bi-star"></i></span>
                                    <input type="hidden" name="rating" id="ratingValue">
                                </div>
                            </div>
                            <div class="mb-3">
                                <textarea name="comment" class="form-control" rows="3" placeholder="Your review..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-dark">Submit Review</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($related)): ?>
<section class="section-padding">
    <div class="container">
        <div class="section-header text-center mb-5">
            <span class="section-tag">Related</span>
            <h2>Related Products</h2>
        </div>
        <div class="row g-4">
            <?php foreach ($related as $rel): ?>
            <div class="col-6 col-md-3">
                <div class="product-card">
                    <a href="<?php echo SITE_URL; ?>product.php?slug=<?php echo $rel['slug']; ?>" class="product-card-link">
                        <div class="product-image">
                            <img src="<?php echo UPLOADS_URL; ?>products/<?php echo getProductImage($rel['id']); ?>" alt="<?php echo htmlspecialchars($rel['name']); ?>">
                            <?php if ($rel['sale_price'] && $rel['sale_price'] < $rel['price']): ?>
                            <span class="product-badge">Sale</span>
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <span class="product-category"><?php echo htmlspecialchars($rel['category_name'] ?? ''); ?></span>
                            <h6 class="product-name"><?php echo htmlspecialchars($rel['name']); ?></h6>
                            <div class="product-price">
                                <?php if ($rel['sale_price'] && $rel['sale_price'] < $rel['price']): ?>
                                <span class="old-price"><?php echo formatPrice($rel['price']); ?></span>
                                <span class="sale-price"><?php echo formatPrice($rel['sale_price']); ?></span>
                                <?php else: ?>
                                <span><?php echo formatPrice($rel['price']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($sizes) || !empty($colors)): ?>
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 9999;">
    <div id="sizeToast" class="toast align-items-center text-bg-warning border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body">
                <i class="bi bi-info-circle me-2"></i> <span id="toastMsg">Please select a <?php echo !empty($sizes) ? 'size' : ''; ?><?php echo (!empty($sizes) && !empty($colors)) ? ' and ' : ''; ?><?php echo !empty($colors) ? 'color' : ''; ?> before adding to cart.</span>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 9999;">
    <div id="cartToast" class="toast align-items-center text-bg-success border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body"><i class="bi bi-check-circle me-2"></i> <span id="cartToastMsg"></span></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
    <div id="cartErrorToast" class="toast align-items-center text-bg-danger border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body"><i class="bi bi-exclamation-circle me-2"></i> <span id="cartErrorToastMsg"></span></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<script>
function changeQty(delta) {
    const input = document.getElementById('productQty');
    let val = parseInt(input.value) + delta;
    if (val < 1) val = 1;
    if (val > <?php echo $product['stock']; ?>) val = <?php echo $product['stock']; ?>;
    input.value = val;
}

let currentRating = 0;
function setRating(val) {
    currentRating = val;
    document.getElementById('ratingValue').value = val;
    highlightStars(val);
}
function highlightStars(val) {
    const stars = document.querySelectorAll('#reviewStarRating .star');
    stars.forEach((s, i) => {
        s.innerHTML = i < val ? '<i class="bi bi-star-fill text-warning"></i>' : '<i class="bi bi-star"></i>';
    });
}
function resetStars() {
    highlightStars(currentRating);
}

document.getElementById('addToCartForm')?.addEventListener('submit', function(e) {
    e.preventDefault();

    <?php if (!empty($sizes)): ?>
    if (!this.querySelector('input[name="size"]:checked')) {
        showToast('Please select a size before adding to cart.');
        return;
    }
    <?php endif; ?>
    <?php if (!empty($colors)): ?>
    if (!this.querySelector('input[name="color"]:checked')) {
        showToast('Please select a color before adding to cart.');
        return;
    }
    <?php endif; ?>

    const formData = new FormData(this);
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

function showToast(msg) {
    const toastEl = document.getElementById('sizeToast');
    if (!toastEl) return;
    document.getElementById('toastMsg').textContent = msg;
    const toast = new bootstrap.Toast(toastEl, { delay: 3000 });
    toast.show();
}
</script>

<?php
include_once __DIR__ . '/../app/views/footer.php';
?>
