<?php
require_once __DIR__ . '/../app/config/database.php';
$page_title = 'Home';

$stmt = $pdo->query("SELECT * FROM banners WHERE status = 'active' ORDER BY sort_order LIMIT 3");
$banners = $stmt->fetchAll();

$stmt = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.featured = 1 AND p.status = 'active' ORDER BY p.created_at DESC LIMIT 8");
$featured_products = $stmt->fetchAll();

$stmt = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' ORDER BY p.created_at DESC LIMIT 8");
$new_products = $stmt->fetchAll();

include_once __DIR__ . '/../app/views/header.php';
?>

<section class="hero-section">
    <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-indicators">
            <?php foreach ($banners as $index => $banner): ?>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?php echo $index; ?>" class="<?php echo $index === 0 ? 'active' : ''; ?>"></button>
            <?php endforeach; ?>
        </div>
        <div class="carousel-inner">
            <?php foreach ($banners as $index => $banner): ?>
            <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                <div class="hero-slide" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <div class="container">
                        <div class="row align-items-center" style="min-height: 500px;">
                            <div class="col-lg-6">
                                <h1 class="hero-title"><?php echo htmlspecialchars($banner['title']); ?></h1>
                                <p class="hero-subtitle"><?php echo htmlspecialchars($banner['subtitle']); ?></p>
                                <a href="<?php echo $banner['link'] ?: 'shop.php'; ?>" class="btn btn-light btn-lg px-5">Shop Now</a>
                            </div>
                            <div class="col-lg-6 text-center">
                                <i class="fas fa-tshirt hero-icon"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
        </button>
    </div>
</section>

<section class="section-padding features-bar">
    <div class="container">
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div class="feature-card text-center">
                    <i class="bi bi-truck"></i>
                    <h6>Free Shipping</h6>
                    <p>On orders over RS 5,000</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="feature-card text-center">
                    <i class="bi bi-arrow-repeat"></i>
                    <h6>Easy Returns</h6>
                    <p>30-day return policy</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="feature-card text-center">
                    <i class="bi bi-shield-check"></i>
                    <h6>Secure Payment</h6>
                    <p>100% secure checkout</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="feature-card text-center">
                    <i class="bi bi-headset"></i>
                    <h6>24/7 Support</h6>
                    <p>Dedicated support</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-padding bg-light">
    <div class="container">
        <div class="section-header text-center mb-5">
            <span class="section-tag">Collection</span>
            <h2>Shop by Category</h2>
        </div>
        <div class="row g-4 justify-content-center">
            <?php $parent_cats = getParentCategories(); ?>
            <?php foreach ($parent_cats as $cat):
                $subs = getSubCategories($cat['id']);
            ?>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="category-card-wrapper">
                    <a href="<?php echo SITE_URL; ?>shop.php?category=<?php echo $cat['id']; ?>" class="category-card">
                        <div class="category-icon">
                            <i class="bi bi-grid"></i>
                        </div>
                        <h6><?php echo htmlspecialchars($cat['name']); ?></h6>
                    </a>
                    <?php if (count($subs) > 0): ?>
                    <div class="category-subs">
                        <?php foreach ($subs as $sub): ?>
                        <a href="<?php echo SITE_URL; ?>shop.php?category=<?php echo $sub['id']; ?>"><?php echo htmlspecialchars($sub['name']); ?></a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section-padding">
    <div class="container">
        <div class="section-header text-center mb-5">
            <span class="section-tag">Featured</span>
            <h2>Featured Products</h2>
        </div>
        <div class="row g-4">
            <?php foreach ($featured_products as $product): ?>
            <div class="col-6 col-md-4 col-lg-3">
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
    </div>
</section>

<section class="section-padding bg-light">
    <div class="container">
        <div class="section-header text-center mb-5">
            <span class="section-tag">New</span>
            <h2>New Arrivals</h2>
        </div>
        <div class="row g-4">
            <?php foreach ($new_products as $product): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="product-card">
                    <a href="<?php echo SITE_URL; ?>product.php?slug=<?php echo $product['slug']; ?>" class="product-card-link">
                        <div class="product-image">
                            <img src="<?php echo UPLOADS_URL; ?>products/<?php echo getProductImage($product['id']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                            <span class="product-badge">Sale</span>
                            <?php endif; ?>
                            <span class="product-badge new-badge">New</span>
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
    </div>
</section>

<section class="promo-section section-padding">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <h2 class="promo-title">Summer Collection 2026</h2>
                <p class="promo-text">Get ready for summer with our latest collection of trendy dresses, tops, and accessories. Limited time offer with up to 40% off on selected items.</p>
                <div class="promo-features">
                    <div class="promo-item"><i class="bi bi-check-circle-fill"></i> Premium Quality Fabrics</div>
                    <div class="promo-item"><i class="bi bi-check-circle-fill"></i> Latest Trends</div>
                    <div class="promo-item"><i class="bi bi-check-circle-fill"></i> Free Shipping</div>
                </div>
                <a href="<?php echo SITE_URL; ?>shop.php" class="btn btn-light btn-lg mt-3">Shop Collection</a>
            </div>
            <div class="col-lg-6">
                <div class="promo-image">
                    <i class="fas fa-sun promo-icon"></i>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-padding testimonials-section bg-light">
    <div class="container">
        <div class="section-header text-center mb-5">
            <span class="section-tag">Testimonials</span>
            <h2>What Our Customers Say</h2>
        </div>
        <div class="row g-4">
            <?php
            $testimonials = [
                ['name' => 'Barsha Siwakoti', 'text' => 'Absolutely love the quality of the dresses! The fabric is amazing and the fit is perfect. Will definitely shop again.', 'rating' => 5],
                ['name' => 'Samragyee R.L. Shah', 'text' => 'Fast shipping and beautiful packaging. The lehenga set was stunning for my cousin\'s wedding. Highly recommend!', 'rating' => 5],
                ['name' => 'Priyanka Karki', 'text' => 'Great customer service! Had an issue with sizing and they resolved it immediately. The clothes are top quality.', 'rating' => 4],
            ];
            foreach ($testimonials as $t): ?>
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="stars mb-2">
                        <?php for ($i = 0; $i < $t['rating']; $i++): ?><i class="bi bi-star-fill text-warning"></i><?php endfor; ?>
                        <?php for ($i = $t['rating']; $i < 5; $i++): ?><i class="bi bi-star text-warning"></i><?php endfor; ?>
                    </div>
                    <p class="testimonial-text">"<?php echo htmlspecialchars($t['text']); ?>"</p>
                    <div class="testimonial-author">
                        <div class="testimonial-avatar"><?php echo strtoupper(substr($t['name'], 0, 1)); ?></div>
                        <div>
                            <h6 class="mb-0"><?php echo $t['name']; ?></h6>
                            <small class="text-muted">Verified Buyer</small>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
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
