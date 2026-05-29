<?php
$parent_cats = getParentCategories();
?>

</main>

<footer class="footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="footer-brand">
                    <span class="brand-text">Ivy</span> <span class="brand-text-alt">Apparel</span>
                </div>
                <p class="text-muted mt-3"><?php echo htmlspecialchars($settings['site_description'] ?? ''); ?></p>
                <div class="social-links">
                    <a href="<?php echo htmlspecialchars($settings['social_facebook'] ?? '#'); ?>" target="_blank"><i class="fab fa-facebook-f"></i></a>
                    <a href="<?php echo htmlspecialchars($settings['social_instagram'] ?? '#'); ?>" target="_blank"><i class="fab fa-instagram"></i></a>
                    <a href="<?php echo htmlspecialchars($settings['social_twitter'] ?? '#'); ?>" target="_blank"><i class="fab fa-twitter"></i></a>
                    <a href="<?php echo htmlspecialchars($settings['social_youtube'] ?? '#'); ?>" target="_blank"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <h5>Quick Links</h5>
                <ul class="footer-links">
                    <li><a href="<?php echo SITE_URL; ?>">Home</a></li>
                    <li><a href="<?php echo SITE_URL; ?>shop.php">Shop</a></li>
                    <li><a href="<?php echo SITE_URL; ?>shop.php?sort=newest">New Arrivals</a></li>
                    <li><a href="<?php echo SITE_URL; ?>shop.php?featured=1">Featured</a></li>
                    <li><a href="<?php echo SITE_URL; ?>contact.php">Contact Us</a></li>
                </ul>
            </div>
            <div class="col-lg-2 col-md-4">
                <h5>Categories</h5>
                <ul class="footer-links">
                    <?php foreach ($parent_cats as $cat): ?>
                    <li><a href="<?php echo SITE_URL; ?>shop.php?category=<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="col-lg-4 col-md-4">
                <h5>Contact Us</h5>
                <ul class="footer-contact">
                    <li><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($settings['site_address'] ?? ''); ?></li>
                    <li><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($settings['site_email'] ?? ''); ?></li>
                    <li><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($settings['site_phone'] ?? ''); ?></li>
                </ul>
                <div class="newsletter mt-3">
                    <h6>Subscribe to our newsletter</h6>
                    <form action="newsletter.php" method="POST" class="d-flex">
                        <?php $user_email = isLoggedIn() ? ($_SESSION['user_email'] ?? '') : ''; ?>
                        <input type="email" name="email" class="form-control form-control-sm" placeholder="Your email" value="<?php echo htmlspecialchars($user_email); ?>" <?php echo $user_email ? 'readonly' : ''; ?> required>
                        <?php echo csrfField(); ?>
                        <button type="submit" class="btn btn-dark btn-sm ms-2"><i class="bi bi-send"></i></button>
                    </form>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p class="mb-0">&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($settings['site_name'] ?? 'Ivy Apparel'); ?>. All rights reserved.</p>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="<?php echo ASSETS_URL; ?>js/main.js"></script>

<?php
// Output flash messages as toast data
$toast_queue = [];
foreach (['success' => 'success', 'error' => 'danger', 'info' => 'info', 'warning' => 'warning'] as $key => $bsClass) {
    if (isset($_SESSION[$key])) {
        $toast_queue[] = ['msg' => $_SESSION[$key], 'type' => $bsClass];
        unset($_SESSION[$key]);
    }
}
?>
<?php if (!empty($toast_queue)): ?>
<div aria-live="polite" class="position-fixed bottom-0 end-0 p-3" style="z-index: 9999;">
    <?php foreach ($toast_queue as $t): ?>
    <div class="toast align-items-center text-bg-<?php echo $t['type']; ?> border-0 mb-2" role="alert" data-bs-delay="4000">
        <div class="d-flex">
            <div class="toast-body">
                <i class="bi bi-<?php echo $t['type'] === 'success' ? 'check-circle' : ($t['type'] === 'danger' ? 'exclamation-circle' : 'info-circle'); ?> me-2"></i>
                <?php echo htmlspecialchars($t['msg']); ?>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<script>
document.querySelectorAll('.toast').forEach(el => {
    const t = new bootstrap.Toast(el);
    t.show();
});
</script>
<?php endif; ?>

</body>
</html>
