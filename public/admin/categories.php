<?php
require_once __DIR__ . '/../../app/config/database.php';
requireAdmin();
$page_title = 'Categories';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name']);
    $slug = trim($_POST['slug']) ?: preg_replace('/[^a-z0-9-]+/', '-', strtolower($name));
    $description = trim($_POST['description'] ?? '');
    $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $status = $_POST['status'] ?? 'active';

    if ($id) {
        $pdo->prepare("UPDATE categories SET name=?, slug=?, description=?, parent_id=?, sort_order=?, status=? WHERE id=?")
            ->execute([$name, $slug, $description, $parent_id, $sort_order, $status, $id]);
        $_SESSION['success'] = 'Category updated';
    } else {
        $pdo->prepare("INSERT INTO categories (name, slug, description, parent_id, sort_order, status) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$name, $slug, $description, $parent_id, $sort_order, $status]);
        $_SESSION['success'] = 'Category added';
    }
    header('Location: categories.php');
    exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("UPDATE products SET category_id = NULL WHERE category_id = ?")->execute([$id]);
    $pdo->prepare("UPDATE categories SET parent_id = NULL WHERE parent_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
    $_SESSION['success'] = 'Category deleted';
    header('Location: categories.php');
    exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY parent_id IS NOT NULL, sort_order, name")->fetchAll();
$edit_cat = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_cat = $stmt->fetch();
}

include_once __DIR__ . '/../../app/views/admin/header.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo $edit_cat ? 'Edit Category' : 'Add Category'; ?></h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <?php if ($edit_cat): ?><input type="hidden" name="id" value="<?php echo $edit_cat['id']; ?>"><?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">Category Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo $edit_cat['name'] ?? ''; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Slug</label>
                        <input type="text" name="slug" class="form-control" value="<?php echo $edit_cat['slug'] ?? ''; ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Parent Category</label>
                        <select name="parent_id" class="form-select">
                            <option value="">— Main Category —</option>
                            <?php foreach ($categories as $cat):
                                if ($cat['parent_id'] !== null) continue;
                                if ($edit_cat && $edit_cat['id'] == $cat['id']) continue;
                            ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($edit_cat['parent_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" value="<?php echo $edit_cat['sort_order'] ?? 0; ?>" min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"><?php echo $edit_cat['description'] ?? ''; ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" <?php echo ($edit_cat['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($edit_cat['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><?php echo $edit_cat ? 'Update' : 'Add'; ?> Category</button>
                    <?php if ($edit_cat): ?><a href="categories.php" class="btn btn-secondary w-100 mt-2">Cancel</a><?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">All Categories</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>ID</th><th>Name</th><th>Slug</th><th>Products</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($categories as $cat):
                                $count = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
                                $count->execute([$cat['id']]);
                                $is_sub = $cat['parent_id'] !== null;
                            ?>
                            <tr>
                                <td>#<?php echo $cat['id']; ?></td>
                                <td>
                                    <?php if ($is_sub): ?><span class="text-muted me-1">└─</span><?php endif; ?>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                    <?php if (!$is_sub): ?><span class="badge bg-secondary ms-1">Main</span><?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($cat['slug']); ?></td>
                                <td><?php echo $count->fetchColumn(); ?></td>
                                <td><?php echo getStatusBadge($cat['status']); ?></td>
                                <td>
                                    <a href="categories.php?edit=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                    <a href="categories.php?delete=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this category and unlink its subcategories/products?')"><i class="bi bi-trash"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../app/views/admin/footer.php'; ?>
