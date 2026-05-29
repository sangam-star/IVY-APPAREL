<?php
require_once __DIR__ . '/../../app/config/database.php';
requireAdmin();
$page_title = 'Banners';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $link = trim($_POST['link'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $sort_order = (int)($_POST['sort_order'] ?? 0);

    if ($id) {
        $pdo->prepare("UPDATE banners SET title=?, subtitle=?, link=?, status=?, sort_order=? WHERE id=?")->execute([$title, $subtitle, $link, $status, $sort_order, $id]);
        $_SESSION['success'] = 'Banner updated';
    } else {
        $pdo->prepare("INSERT INTO banners (title, subtitle, link, status, sort_order) VALUES (?, ?, ?, ?, ?)")->execute([$title, $subtitle, $link, $status, $sort_order]);
        $id = $pdo->lastInsertId();
        $_SESSION['success'] = 'Banner added';
    }

    if (!empty($_FILES['image']['name'])) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = 'banner_' . $id . '_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../uploads/banners/' . $filename);
        $pdo->prepare("UPDATE banners SET image = ? WHERE id = ?")->execute([$filename, $id]);
    }

    header('Location: banners.php');
    exit;
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM banners WHERE id = ?")->execute([(int)$_GET['delete']]);
    $_SESSION['success'] = 'Banner deleted';
    header('Location: banners.php');
    exit;
}

$banners = $pdo->query("SELECT * FROM banners ORDER BY sort_order")->fetchAll();

include_once __DIR__ . '/../../app/views/admin/header.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Add Banner</h5></div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subtitle</label>
                        <input type="text" name="subtitle" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Link URL</label>
                        <input type="text" name="link" class="form-control" value="shop.php">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" value="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Banner Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Add Banner</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">All Banners</h5></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Image</th><th>Title</th><th>Subtitle</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($banners as $b): ?>
                            <tr>
                                <td>
                                    <?php if ($b['image']): ?>
                                    <img src="<?php echo UPLOADS_URL; ?>banners/<?php echo $b['image']; ?>" style="width:100px;height:50px;object-fit:cover;" class="rounded">
                                    <?php else: ?>
                                    <span class="text-muted">No image</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($b['title'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($b['subtitle'] ?? '-'); ?></td>
                                <td><?php echo $b['sort_order']; ?></td>
                                <td><?php echo getStatusBadge($b['status']); ?></td>
                                <td>
                                    <a href="banners.php?delete=<?php echo $b['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete?')"><i class="bi bi-trash"></i></a>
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
