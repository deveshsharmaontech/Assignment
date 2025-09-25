<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/utils.php';

require_admin_login(true);
$pdo = get_pdo();

$id = (int)($_GET['id'] ?? 0);
$isEdit = $id > 0;
$product = null;
if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) { header('Location: ' . APP_BASE_URL . '/admin/products.php'); exit; }
}

$categories = $pdo->query('SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name')->fetchAll();
$error = '';

if (is_post()) {
    if (!csrf_validate_from_request()) {
        $error = 'Invalid CSRF token';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $category_id = (int)($_POST['category_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $description = trim((string)($_POST['description'] ?? ''));
        $slug = trim((string)($_POST['slug'] ?? ''));
        if ($name === '' || $category_id <= 0 || $price < 0) {
            $error = 'Please fill required fields correctly';
        } else {
            $imageName = $product['image'] ?? null;
            if (!empty($_FILES['image']['name'])) {
                [$ok, $msg] = validate_uploaded_image($_FILES['image']);
                if (!$ok) { $error = $msg; }
                else {
                    $imageName = random_filename($_FILES['image']['name']);
                    $dst = __DIR__ . '/../uploads/' . $imageName;
                    if (!move_uploaded_file($_FILES['image']['tmp_name'], $dst)) {
                        $error = 'Failed to save uploaded image';
                    }
                }
            }

            if ($error === '') {
                if ($isEdit) {
                    $stmt = $pdo->prepare('UPDATE products SET category_id=?, name=?, slug=?, description=?, price=?, image=?, is_active=?, stock=? WHERE id=?');
                    $stmt->execute([$category_id, $name, $slug, $description, $price, $imageName, $is_active, $stock, $id]);
                } else {
                    $stmt = $pdo->prepare('INSERT INTO products (category_id,name,slug,description,price,image,is_active,stock) VALUES (?,?,?,?,?,?,?,?)');
                    $stmt->execute([$category_id, $name, $slug, $description, $price, $imageName, $is_active, $stock]);
                }
                header('Location: ' . APP_BASE_URL . '/admin/products.php');
                exit;
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Edit' : 'Add' ?> Product</title>
    <link rel="stylesheet" href="<?= APP_BASE_URL ?>/assets/css/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="<?= APP_BASE_URL ?>/admin/dashboard.php">Admin</a>
    <div class="d-flex gap-2">
      <a class="btn btn-sm btn-outline-light" href="<?= APP_BASE_URL ?>/admin/logout.php">Logout</a>
    </div>
  </div>
</nav>

<div class="container py-4">
    <h3 class="mb-3"><?= $isEdit ? 'Edit' : 'Add' ?> Product</h3>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_input_field() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control" value="<?= e($product['name'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Slug</label>
                <input type="text" name="slug" class="form-control" value="<?= e($product['slug'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select" required>
                    <option value="">Select...</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (isset($product['category_id']) && (int)$product['category_id']===(int)$c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Price</label>
                <input type="number" name="price" class="form-control" step="0.01" value="<?= isset($product['price']) ? (float)$product['price'] : '' ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Stock</label>
                <input type="number" name="stock" class="form-control" value="<?= isset($product['stock']) ? (int)$product['stock'] : 0 ?>" required>
            </div>
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="4"><?= e($product['description'] ?? '') ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label">Image</label>
                <input type="file" name="image" class="form-control" accept="image/*">
                <?php if (!empty($product['image'])): ?>
                    <div class="mt-2"><img src="<?= APP_BASE_URL ?>/uploads/<?= e($product['image']) ?>" alt="" style="max-width:140px"></div>
                <?php endif; ?>
            </div>
            <div class="col-md-6 d-flex align-items-end">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" <?= (isset($product['is_active']) ? ((int)$product['is_active']===1 ? 'checked' : '') : 'checked') ?>>
                    <label class="form-check-label" for="is_active">Active</label>
                </div>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Save</button>
            <a href="<?= APP_BASE_URL ?>/admin/products.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


