<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/nepal-address.php';
$page_title = 'My Account';
requireLogin();

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'profile';

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$provinces = getNepalProvinces();
$districts = getNepalDistricts();
$municipalities = getNepalMunicipalities();

// Parse existing address for pre-population
$selected_province = $selected_district = $selected_municipality = $selected_ward = $selected_landmark = '';
if ($user['address']) {
    $parts = array_map('trim', explode(',', $user['address']));
    if (count($parts) >= 4) {
        $selected_province = $parts[0];
        $selected_district = $parts[1];
        $selected_municipality = $parts[2];
        if (preg_match('/^Ward[-\s]?(\d+)$/i', $parts[3], $m)) {
            $selected_ward = $m[1];
            $selected_landmark = $parts[4] ?? '';
        } else {
            $selected_ward = $parts[3];
            $selected_landmark = $parts[4] ?? '';
        }
    } else {
        // Legacy free-form address — show as-is in landmark
        $selected_landmark = $user['address'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $province = trim($_POST['province'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $municipality = trim($_POST['municipality'] ?? '');
    $ward = trim($_POST['ward'] ?? '');
    $landmark = trim($_POST['landmark'] ?? '');
    $errors = [];

    if ($name === '') {
        $errors[] = 'Full name is required.';
    }
    if (!preg_match('/^\d{10}$/', $phone)) {
        $errors[] = 'Phone must be exactly 10 digits.';
    }
    if ($province === '') {
        $errors[] = 'Please select a province.';
    }
    if ($district === '') {
        $errors[] = 'Please select a district.';
    }
    if ($municipality === '') {
        $errors[] = 'Please select a municipality.';
    }
    if ($ward === '' || !preg_match('/^\d{1,2}$/', $ward) || $ward < 1 || $ward > 99) {
        $errors[] = 'Ward must be a number between 1 and 99.';
    }
    if ($landmark === '') {
        $errors[] = 'Landmark / tole is required.';
    }

    if (empty($errors)) {
        $full_address = "$province, $district, $municipality, Ward-$ward" . ($landmark ? ", $landmark" : '');
        $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, address = ?, city = ?, state = ? WHERE id = ?");
        $stmt->execute([$name, $phone, $full_address, $municipality, $province, $_SESSION['user_id']]);
        $_SESSION['user_name'] = $name;
        $_SESSION['success'] = 'Profile updated successfully';
        header('Location: profile.php');
        exit;
    }

    $selected_province = $province;
    $selected_district = $district;
    $selected_municipality = $municipality;
    $selected_ward = $ward;
    $selected_landmark = $landmark;
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT w.*, p.name, p.price, p.sale_price, p.slug FROM wishlist w JOIN products p ON w.product_id = p.id WHERE w.user_id = ? ORDER BY w.created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$wishlist_items = $stmt->fetchAll();

$feedback = $pdo->prepare("SELECT * FROM feedback WHERE user_id = ? ORDER BY created_at DESC");
$feedback->execute([$_SESSION['user_id']]);
$feedback_items = $feedback->fetchAll();

// Mark unread feedback replies as read if viewing feedback tab
if ($tab === 'feedback') {
    $pdo->prepare("UPDATE feedback SET reply_read = 1 WHERE user_id = ? AND admin_reply IS NOT NULL AND reply_read = 0")
        ->execute([$_SESSION['user_id']]);
}

include_once __DIR__ . '/../app/views/header.php';
?>

<div class="page-banner">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>">Home</a></li>
                <li class="breadcrumb-item active">My Account</li>
            </ol>
        </nav>
        <h1>My Account</h1>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <div class="row">
            <div class="col-lg-3 mb-4">
                <div class="list-group profile-sidebar">
                    <a href="?tab=profile" class="list-group-item list-group-item-action <?php echo $tab === 'profile' ? 'active' : ''; ?>">
                        <i class="bi bi-person me-2"></i> My Profile
                    </a>
                    <a href="?tab=orders" class="list-group-item list-group-item-action <?php echo $tab === 'orders' ? 'active' : ''; ?>">
                        <i class="bi bi-box me-2"></i> My Orders
                    </a>
                    <a href="?tab=wishlist" class="list-group-item list-group-item-action <?php echo $tab === 'wishlist' ? 'active' : ''; ?>">
                        <i class="bi bi-heart me-2"></i> Wishlist (<?php echo count($wishlist_items); ?>)
                    </a>
                    <a href="?tab=feedback" class="list-group-item list-group-item-action <?php echo $tab === 'feedback' ? 'active' : ''; ?>">
                        <i class="bi bi-chat-dots me-2"></i> My Feedback <?php $unread_fb = $pdo->prepare("SELECT COUNT(*) FROM feedback WHERE user_id = ? AND admin_reply IS NOT NULL AND reply_read = 0"); $unread_fb->execute([$_SESSION['user_id']]); $fb_unread = $unread_fb->fetchColumn(); if ($fb_unread > 0): ?><span class="badge bg-danger"><?php echo $fb_unread; ?></span><?php endif; ?>
                    </a>
                    <a href="<?php echo SITE_URL; ?>logout.php" class="list-group-item list-group-item-action text-danger">
                        <i class="bi bi-box-arrow-right me-2"></i> Logout
                    </a>
                </div>
            </div>
            <div class="col-lg-9">
                <?php if ($tab === 'profile'): ?>
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Edit Profile</h5>
                        <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <?php foreach ($errors as $e): ?>
                            <div><?php echo htmlspecialchars($e); ?></div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <form method="POST">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone <span class="text-muted">(10 digits)</span></label>
                                    <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" pattern="[0-9]{10}" maxlength="10" inputmode="numeric" required>
                                </div>

                                <div class="col-12"><hr class="my-1"><p class="text-muted small mb-2">Nepal Address</p></div>

                                <div class="col-md-6">
                                    <label class="form-label">Province</label>
                                    <select name="province" id="province" class="form-select" required>
                                        <option value="">-- Select Province --</option>
                                        <?php foreach ($provinces as $id => $name): ?>
                                        <option value="<?php echo htmlspecialchars($name); ?>" data-id="<?php echo $id; ?>" <?php echo $selected_province === $name ? 'selected' : ''; ?>><?php echo htmlspecialchars($name); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">District</label>
                                    <select name="district" id="district" class="form-select" required>
                                        <option value="">-- Select District --</option>
                                        <?php if ($selected_province): $pid = array_search($selected_province, $provinces); if ($pid && isset($districts[$pid])): foreach ($districts[$pid] as $d): ?>
                                        <option value="<?php echo htmlspecialchars($d); ?>" <?php echo $selected_district === $d ? 'selected' : ''; ?>><?php echo htmlspecialchars($d); ?></option>
                                        <?php endforeach; endif; endif; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Municipality</label>
                                    <select name="municipality" id="municipality" class="form-select" required>
                                        <option value="">-- Select Municipality --</option>
                                        <?php if ($selected_district && isset($municipalities[$selected_district])): foreach ($municipalities[$selected_district] as $m): ?>
                                        <option value="<?php echo htmlspecialchars($m); ?>" <?php echo $selected_municipality === $m ? 'selected' : ''; ?>><?php echo htmlspecialchars($m); ?></option>
                                        <?php endforeach; endif; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Ward No.</label>
                                    <input type="number" name="ward" class="form-control" value="<?php echo htmlspecialchars($selected_ward); ?>" min="1" max="99" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Landmark / Tole</label>
                                    <input type="text" name="landmark" class="form-control" value="<?php echo htmlspecialchars($selected_landmark); ?>" placeholder="e.g. near Ram Mandir" required>
                                </div>
                            </div>
                            <button type="submit" name="update_profile" class="btn btn-dark mt-3">Update Profile</button>
                        </form>
                    </div>
                </div>
                <?php elseif ($tab === 'orders'): ?>
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">My Orders</h5>
                        <?php if (empty($orders)): ?>
                        <p class="text-muted">No orders yet. <a href="<?php echo SITE_URL; ?>shop.php">Start shopping</a></p>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Order #</th>
                                        <th>Date</th>
                                        <th>Total</th>
                                        <th>Payment</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                        <td><?php echo formatPrice($order['total']); ?></td>
                                        <td><?php echo getStatusBadge($order['payment_status']); ?><br><small class="text-muted"><?php echo strtoupper($order['payment_method']); ?></small></td>
                                        <td><?php echo getStatusBadge($order['order_status']); ?></td>
                                        <td><a href="order-detail.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-dark">View</a></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php elseif ($tab === 'wishlist'): ?>
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">My Wishlist</h5>
                        <?php if (empty($wishlist_items)): ?>
                        <p class="text-muted">Your wishlist is empty. <a href="<?php echo SITE_URL; ?>shop.php">Browse products</a></p>
                        <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($wishlist_items as $item):
                                $price = $item['sale_price'] ?: $item['price'];
                            ?>
                            <div class="col-md-4">
                                <div class="product-card">
                                    <div class="product-image">
                                        <img src="<?php echo UPLOADS_URL; ?>products/<?php echo getProductImage($item['product_id']); ?>" alt="">
                                        <div class="product-overlay">
                                            <a href="<?php echo SITE_URL; ?>product.php?slug=<?php echo $item['slug']; ?>" class="btn btn-sm btn-light">View</a>
                                        </div>
                                    </div>
                                    <div class="product-info">
                                        <h6><?php echo htmlspecialchars($item['name']); ?></h6>
                                        <div class="product-price"><?php echo formatPrice($price); ?></div>
                                        <form method="POST" action="<?php echo SITE_URL; ?>cart.php">
                                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                            <input type="hidden" name="quantity" value="1">
                                            <div class="d-flex gap-1 mt-1">
                                                <button type="submit" class="btn btn-dark btn-sm flex-grow-1"><i class="bi bi-cart me-1"></i>Add to Cart</button>
                                                <a href="<?php echo SITE_URL; ?>wishlist.php?action=remove&id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></a>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php elseif ($tab === 'feedback'): ?>
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="card-title mb-0">My Feedback</h5>
                            <a href="<?php echo SITE_URL; ?>feedback.php" class="btn btn-dark btn-sm">Submit New</a>
                        </div>
                        <?php if (empty($feedback_items)): ?>
                        <p class="text-muted">You haven't submitted any feedback yet. <a href="<?php echo SITE_URL; ?>feedback.php">Share your thoughts</a></p>
                        <?php else: ?>
                        <?php foreach ($feedback_items as $f): ?>
                        <div class="border rounded p-3 mb-3 <?php echo $f['status'] === 'replied' ? 'border-success' : ''; ?>">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <?php if ($f['subject']): ?>
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($f['subject']); ?></span>
                                    <?php endif; ?>
                                    <span class="text-muted small ms-2"><?php echo date('M d, Y', strtotime($f['created_at'])); ?></span>
                                </div>
                                <?php echo getStatusBadge($f['status']); ?>
                            </div>
                            <p class="mt-2 mb-0"><?php echo nl2br(htmlspecialchars($f['message'])); ?></p>
                            <?php if ($f['admin_reply']): ?>
                            <div class="mt-3 p-3 bg-success bg-opacity-10 rounded border-start border-success border-4">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <i class="bi bi-shield-check text-success"></i>
                                    <strong class="small text-success">Ivy Apparel Response</strong>
                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($f['replied_at'])); ?></small>
                                </div>
                                <p class="mb-0 small"><?php echo nl2br(htmlspecialchars($f['admin_reply'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script>
const nepalData = {
    provinces: <?php echo json_encode($provinces); ?>,
    districts: <?php echo json_encode($districts); ?>,
    municipalities: <?php echo json_encode($municipalities); ?>
};

const provinceSel = document.getElementById('province');
const districtSel = document.getElementById('district');
const municipalitySel = document.getElementById('municipality');

function getDistricts(provinceName) {
    const pid = Object.entries(nepalData.provinces).find(([, v]) => v === provinceName)?.[0];
    return pid ? (nepalData.districts[pid] || []) : [];
}

function getMunicipalities(districtName) {
    return nepalData.municipalities[districtName] || [];
}

function populateSelect(sel, items, selectedVal) {
    sel.innerHTML = '<option value="">-- Select ' + sel.id.charAt(0).toUpperCase() + sel.id.slice(1) + ' --</option>';
    items.forEach(function(item) {
        const opt = document.createElement('option');
        opt.value = item;
        opt.textContent = item;
        if (item === selectedVal) opt.selected = true;
        sel.appendChild(opt);
    });
}

provinceSel.addEventListener('change', function() {
    const dists = getDistricts(this.value);
    const oldDist = districtSel.value;
    populateSelect(districtSel, dists, dists.includes(oldDist) ? oldDist : '');
    districtSel.dispatchEvent(new Event('change'));
});

districtSel.addEventListener('change', function() {
    const munics = getMunicipalities(this.value);
    const oldMunic = municipalitySel.value;
    populateSelect(municipalitySel, munics, munics.includes(oldMunic) ? oldMunic : '');
});
</script>

<?php
include_once __DIR__ . '/../app/views/footer.php';
?>
