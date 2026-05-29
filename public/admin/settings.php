<?php
require_once __DIR__ . '/../../app/config/database.php';
requireAdmin();
$page_title = 'Settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $allowed_keys = ['site_name', 'site_description', 'site_email', 'site_phone', 'site_address', 'social_facebook', 'social_instagram', 'social_twitter', 'social_youtube', 'currency', 'shipping_fee', 'free_shipping_min'];
    foreach ($allowed_keys as $key) {
        if (isset($_POST[$key])) {
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$key, $_POST[$key], $_POST[$key]]);
        }
    }

    if (!empty($_FILES['logo']['name'])) {
        $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
        $filename = 'logo_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['logo']['tmp_name'], __DIR__ . '/../uploads/settings/' . $filename);
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('site_logo', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->execute([$filename, $filename]);
    }

    $_SESSION['success'] = 'Settings updated';
    header('Location: settings.php');
    exit;
}

$settings = getSiteSettings();

include_once __DIR__ . '/../../app/views/admin/header.php';
?>

<div class="card">
    <div class="card-header"><h5 class="mb-0">Website Settings</h5></div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Site Name</label>
                    <input type="text" name="site_name" class="form-control" value="<?php echo htmlspecialchars($settings['site_name'] ?? ''); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Currency Symbol</label>
                    <input type="text" name="currency" class="form-control" value="<?php echo htmlspecialchars($settings['currency'] ?? '$'); ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Site Description</label>
                    <textarea name="site_description" class="form-control" rows="2"><?php echo htmlspecialchars($settings['site_description'] ?? ''); ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Contact Email</label>
                    <input type="email" name="site_email" class="form-control" value="<?php echo htmlspecialchars($settings['site_email'] ?? ''); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Contact Phone</label>
                    <input type="text" name="site_phone" class="form-control" value="<?php echo htmlspecialchars($settings['site_phone'] ?? ''); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Shipping Fee ($)</label>
                    <input type="number" step="0.01" name="shipping_fee" class="form-control" value="<?php echo $settings['shipping_fee'] ?? '5.00'; ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Site Address</label>
                    <textarea name="site_address" class="form-control" rows="2"><?php echo htmlspecialchars($settings['site_address'] ?? ''); ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Free Shipping Minimum ($)</label>
                    <input type="number" step="0.01" name="free_shipping_min" class="form-control" value="<?php echo $settings['free_shipping_min'] ?? '50.00'; ?>">
                </div>
                <div class="col-12"><hr><h6>Social Media Links</h6></div>
                <div class="col-md-3">
                    <label class="form-label">Facebook</label>
                    <input type="url" name="social_facebook" class="form-control" value="<?php echo htmlspecialchars($settings['social_facebook'] ?? ''); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Instagram</label>
                    <input type="url" name="social_instagram" class="form-control" value="<?php echo htmlspecialchars($settings['social_instagram'] ?? ''); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Twitter</label>
                    <input type="url" name="social_twitter" class="form-control" value="<?php echo htmlspecialchars($settings['social_twitter'] ?? ''); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Youtube</label>
                    <input type="url" name="social_youtube" class="form-control" value="<?php echo htmlspecialchars($settings['social_youtube'] ?? ''); ?>">
                </div>
                <div class="col-12"><hr><h6>Logo</h6></div>
                <div class="col-md-6">
                    <label class="form-label">Upload Logo</label>
                    <input type="file" name="logo" class="form-control" accept="image/*">
                    <?php if (!empty($settings['site_logo'])): ?>
                    <div class="mt-2">
                        <img src="<?php echo UPLOADS_URL; ?>settings/<?php echo $settings['site_logo']; ?>" style="max-height: 60px;">
                    </div>
                    <?php endif; ?>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Save Settings</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php include_once __DIR__ . '/../../app/views/admin/footer.php'; ?>
