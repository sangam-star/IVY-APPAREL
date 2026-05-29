<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once __DIR__ . '/../../app/config/database.php';
requireAdmin();
$page_title = 'Products';

$action = $_GET['action'] ?? 'list';
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$form_action = $_POST['form_action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit' || $form_action === 'add' || $form_action === 'edit')) {
    try {
        $is_add = ($action === 'add' || $form_action === 'add');
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        if (empty($name)) throw new Exception('Product name is required.');
        $slug = trim($_POST['slug'] ?? '');
        if (empty($slug)) {
            $slug = preg_replace('/[^a-z0-9-]+/', '-', strtolower($name));
            $slug = trim($slug, '-');
            if (empty($slug)) $slug = 'product-' . time();
        }
        // ensure unique slug
        $base_slug = $slug;
        $counter = 1;
        while (true) {
            $check = $pdo->prepare("SELECT id FROM products WHERE slug = ?" . ($is_add ? "" : " AND id != ?"));
            if ($is_add) {
                $check->execute([$slug]);
            } else {
                $check->execute([$slug, $id]);
            }
            if (!$check->fetch()) break;
            $slug = $base_slug . '-' . $counter++;
        }
        $description = trim($_POST['description'] ?? '');
        $short_description = trim($_POST['short_description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        if ($price <= 0) throw new Exception('Price must be greater than 0.');
        $sale_price = ($_POST['sale_price'] ?? '') !== '' ? (float)$_POST['sale_price'] : null;
        $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $sizes = trim($_POST['sizes'] ?? '');
        $colors = trim($_POST['colors'] ?? '');
        $stock = (int)($_POST['stock'] ?? 0);
        $sku = trim($_POST['sku'] ?? '');
        $featured = isset($_POST['featured']) ? 1 : 0;
        $status = $_POST['status'] ?? 'active';

        if ($is_add) {
            $stmt = $pdo->prepare("INSERT INTO products (name, slug, description, short_description, price, sale_price, category_id, sizes, colors, stock, sku, featured, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $slug, $description, $short_description, $price, $sale_price, $category_id, $sizes, $colors, $stock, $sku, $featured, $status]);
            $product_id = $pdo->lastInsertId();
            logAdminActivity('Created product', 'product', $product_id, "Name: $name");
            createNotification('system', "New product added: $name", "Product #$product_id has been created.");
            $_SESSION['success'] = 'Product added successfully';
        } else {
            if (!$id) throw new Exception('Invalid product ID for update.');
            $stmt = $pdo->prepare("UPDATE products SET name=?, slug=?, description=?, short_description=?, price=?, sale_price=?, category_id=?, sizes=?, colors=?, stock=?, sku=?, featured=?, status=? WHERE id=?");
            $stmt->execute([$name, $slug, $description, $short_description, $price, $sale_price, $category_id, $sizes, $colors, $stock, $sku, $featured, $status, $id]);
            $product_id = $id;
            logAdminActivity('Updated product', 'product', $id, "Name: $name");
            $_SESSION['success'] = 'Product updated successfully';
        }

        if (!empty($_FILES['images']['name'][0])) {
            $upload_dir = __DIR__ . '/../uploads/products/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['images']['error'][$key] === 0) {
                    $ext = strtolower(pathinfo($_FILES['images']['name'][$key], PATHINFO_EXTENSION));
                    $allowed = ['jpg','jpeg','png','gif','webp'];
                    if (!in_array($ext, $allowed)) continue;
                    $filename = 'product_' . $product_id . '_' . time() . '_' . $key . '.' . $ext;
                    move_uploaded_file($tmp_name, $upload_dir . $filename);
                    $pdo->prepare("INSERT INTO product_images (product_id, image, sort_order) VALUES (?, ?, ?)")->execute([$product_id, $filename, $key]);
                }
            }
        }

        header('Location: products.php');
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = 'Error: ' . $e->getMessage();
    }
}

if ($action === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $del = $pdo->prepare("SELECT name FROM products WHERE id = ?");
    $del->execute([$id]);
    $del_name = $del->fetchColumn();
    $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
    logAdminActivity('Deleted product', 'product', $id, "Name: $del_name");
    $_SESSION['success'] = 'Product deleted';
    header('Location: products.php');
    exit;
}

if ($action === 'delete_image' && isset($_GET['img_id'])) {
    $img = $pdo->prepare("SELECT image FROM product_images WHERE id = ?");
    $img->execute([(int)$_GET['img_id']]);
    $img_data = $img->fetch();
    if ($img_data) {
        @unlink(__DIR__ . '/../uploads/products/' . $img_data['image']);
        $pdo->prepare("DELETE FROM product_images WHERE id = ?")->execute([(int)$_GET['img_id']]);
    }
    header('Location: products.php?action=edit&id=' . (int)$_GET['product_id']);
    exit;
}

$product = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $product = $stmt->fetch();
    if (!$product) { header('Location: products.php'); exit; }
}

$products = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC")->fetchAll();

include_once __DIR__ . '/../../app/views/admin/header.php';
?>

<?php if ($action === 'list'): ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0">All Products</h5>
    <a href="products.php?action=add" class="btn btn-primary"><i class="bi bi-plus"></i> Add Product</a>
</div>
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr><th>ID</th><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                    <tr>
                        <td>#<?php echo $p['id']; ?></td>
                        <td><img src="<?php echo UPLOADS_URL; ?>products/<?php echo getProductImage($p['id']); ?>" style="width:50px;height:50px;object-fit:cover;" class="rounded"></td>
                        <td><?php echo htmlspecialchars($p['name']); ?></td>
                        <td><?php echo htmlspecialchars($p['category_name'] ?? 'Uncategorized'); ?></td>
                        <td><?php echo formatPrice($p['sale_price'] ?: $p['price']); ?></td>
                        <td><span class="badge bg-<?php echo $p['stock'] > 10 ? 'success' : ($p['stock'] > 0 ? 'warning' : 'danger'); ?>"><?php echo $p['stock']; ?></span></td>
                        <td><?php echo getStatusBadge($p['status']); ?></td>
                        <td>
                            <a href="products.php?action=edit&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                            <a href="products.php?action=delete&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this product?')"><i class="bi bi-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><?php echo $action === 'add' ? 'Add New Product' : 'Edit Product'; ?></h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="form_action" value="<?php echo $action; ?>">
            <?php if ($product): ?><input type="hidden" name="id" value="<?php echo $product['id']; ?>"><?php endif; ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Product Name</label>
                    <input type="text" name="name" class="form-control" value="<?php echo $product['name'] ?? ''; ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Slug</label>
                    <input type="text" name="slug" class="form-control" value="<?php echo $product['slug'] ?? ''; ?>" placeholder="Auto-generated if empty">
                </div>
                <div class="col-12">
                    <label class="form-label">Short Description</label>
                    <input type="text" name="short_description" class="form-control" value="<?php echo $product['short_description'] ?? ''; ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="4"><?php echo $product['description'] ?? ''; ?></textarea>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Price (<?php echo htmlspecialchars($settings['currency'] ?? 'RS'); ?>)</label>
                    <input type="number" step="0.01" name="price" class="form-control" value="<?php echo $product['price'] ?? ''; ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sale Price (<?php echo htmlspecialchars($settings['currency'] ?? 'RS'); ?>)</label>
                    <input type="number" step="0.01" name="sale_price" class="form-control" value="<?php echo $product['sale_price'] ?? ''; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Stock</label>
                    <input type="number" name="stock" class="form-control" value="<?php echo $product['stock'] ?? 0; ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">SKU</label>
                    <input type="text" name="sku" class="form-control" value="<?php echo $product['sku'] ?? ''; ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Category</label>
                    <select name="category_id" class="form-select">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ($product['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Sizes (comma separated)</label>
                    <input type="text" name="sizes" class="form-control" value="<?php echo $product['sizes'] ?? ''; ?>" placeholder="S,M,L,XL">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Colors (comma separated)</label>
                    <input type="text" name="colors" class="form-control" value="<?php echo $product['colors'] ?? ''; ?>" placeholder="Red,Blue,Black">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?php echo ($product['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo ($product['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <div class="form-check mt-4">
                        <input type="checkbox" name="featured" class="form-check-input" id="featured" <?php echo ($product['featured'] ?? 0) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="featured">Featured Product</label>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label">Product Images</label>
                    <input type="file" name="images[]" class="form-control" multiple accept="image/*">
                    <?php if ($product): $images = getProductImages($product['id']); ?>
                        <?php if (!empty($images)): ?>
                        <div class="d-flex gap-2 mt-2 flex-wrap">
                            <?php foreach ($images as $img): ?>
                            <div class="position-relative">
                                <img src="<?php echo UPLOADS_URL; ?>products/<?php echo $img['image']; ?>" style="width:80px;height:80px;object-fit:cover;" class="rounded">
                                <a href="products.php?action=delete_image&img_id=<?php echo $img['id']; ?>&product_id=<?php echo $product['id']; ?>" class="position-absolute top-0 end-0 btn btn-sm btn-danger" style="padding: 0 5px;">&times;</a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary"><?php echo $action === 'add' ? 'Add Product' : 'Update Product'; ?></button>
                    <a href="products.php" class="btn btn-secondary">Cancel</a>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include_once __DIR__ . '/../../app/views/admin/footer.php'; ?>
