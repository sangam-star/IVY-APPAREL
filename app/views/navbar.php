<?php
$cart_count = getCartCount();
$wishlist_count = getWishlistCount();
$parent_cats = getParentCategories();
?>

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold text-uppercase" href="<?php echo SITE_URL; ?>">
            <span class="brand-text">Ivy</span> <span class="brand-text-alt">Apparel</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>">Home</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        Shop
                    </a>
                    <ul class="dropdown-menu dropdown-menu-cats">
                        <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>shop.php">All Products</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php foreach ($parent_cats as $cat):
                            $subs = getSubCategories($cat['id']);
                        ?>
                        <li class="dropdown-submenu">
                            <a class="dropdown-item" href="<?php echo SITE_URL; ?>shop.php?category=<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></a>
                            <?php if (count($subs) > 0): ?>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>shop.php?category=<?php echo $cat['id']; ?>">All <?php echo htmlspecialchars($cat['name']); ?></a></li>
                                <li><hr class="dropdown-divider"></li>
                                <?php foreach ($subs as $sub): ?>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>shop.php?category=<?php echo $sub['id']; ?>"><?php echo htmlspecialchars($sub['name']); ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                            <?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li class="nav-item"><a class="nav-link" href="<?php echo SITE_URL; ?>shop.php?sort=newest">New Arrivals</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo SITE_URL; ?>shop.php?featured=1">Featured</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo SITE_URL; ?>feedback.php">Feedback<?php if (isLoggedIn()): $unread_reply = $pdo->prepare("SELECT COUNT(*) FROM feedback WHERE user_id = ? AND admin_reply IS NOT NULL AND reply_read = 0"); $unread_reply->execute([$_SESSION['user_id']]); $unread_count = $unread_reply->fetchColumn(); if ($unread_count > 0): ?><span class="badge bg-danger ms-1"><?php echo $unread_count; ?></span><?php endif; endif; ?></a></li>
            </ul>
            <div class="d-flex align-items-center gap-3">
                <a href="<?php echo SITE_URL; ?>wishlist.php" class="nav-icon position-relative">
                    <i class="bi bi-heart"></i>
                    <?php if ($wishlist_count > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?php echo $wishlist_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?php echo SITE_URL; ?>cart.php" class="nav-icon position-relative">
                    <i class="bi bi-bag"></i>
                    <?php if ($cart_count > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-dark" id="cartBadge"><?php echo $cart_count; ?></span>
                    <?php else: ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-dark" id="cartBadge" style="display:none;">0</span>
                    <?php endif; ?>
                </a>
                <?php if (isLoggedIn()): ?>
                <?php
                $user_is_admin = false;
                if (isLoggedIn()) {
                    $role_check = $pdo->prepare("SELECT role FROM users WHERE id = ?");
                    $role_check->execute([$_SESSION['user_id']]);
                    $user_role = $role_check->fetchColumn();
                    $user_is_admin = ($user_role === 'admin');
                }
                ?>
                <div class="dropdown">
                    <button class="btn btn-dark btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <?php if ($user_is_admin): ?>
                        <li><a class="dropdown-item text-primary fw-bold" href="<?php echo ADMIN_URL; ?>index.php" target="_blank"><i class="bi bi-shield me-2"></i>Admin Panel</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>profile.php"><i class="bi bi-person me-2"></i>My Profile</a></li>
                        <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>profile.php?tab=orders"><i class="bi bi-box me-2"></i>My Orders</a></li>
                        <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>wishlist.php"><i class="bi bi-heart me-2"></i>Wishlist</a></li>
                        <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>feedback.php"><i class="bi bi-chat-dots me-2"></i>Send Feedback</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?php echo SITE_URL; ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
                <?php else: ?>
                <a href="<?php echo SITE_URL; ?>login.php" class="btn btn-outline-dark btn-sm">Login</a>
                <a href="<?php echo SITE_URL; ?>register.php" class="btn btn-dark btn-sm">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
