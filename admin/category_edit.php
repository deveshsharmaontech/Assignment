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
$category = null;
if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([$id]);
    $category = $stmt->fetch();
    if (!$category) { header('Location: ' . APP_BASE_URL . '/admin/categories.php'); exit; }
}

$error = '';
if (is_post()) {
    if (!csrf_validate_from_request()) {
        $error = 'Invalid CSRF token';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $slug = trim((string)($_POST['slug'] ?? ''));
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        if ($name === '' || $slug === '') {
            $error = 'Please fill required fields';
        } else {
            if ($isEdit) {
                $stmt = $pdo->prepare('UPDATE categories SET name=?, slug=?, is_active=? WHERE id=?');
                $stmt->execute([$name, $slug, $is_active, $id]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO categories (name, slug, is_active) VALUES (?,?,?)');
                $stmt->execute([$name, $slug, $is_active]);
            }
            header('Location: ' . APP_BASE_URL . '/admin/categories.php');
            exit;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Edit' : 'Add' ?> Category</title>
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
    <h3 class="mb-3"><?= $isEdit ? 'Edit' : 'Add' ?> Category</h3>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_input_field() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control" value="<?= e($category['name'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Slug</label>
                <input type="text" name="slug" class="form-control" value="<?= e($category['slug'] ?? '') ?>" required>
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" <?= (isset($category['is_active']) ? ((int)$category['is_active']===1 ? 'checked' : '') : 'checked') ?>>
                    <label class="form-check-label" for="is_active">Active</label>
                </div>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Save</button>
            <a href="<?= APP_BASE_URL ?>/admin/categories.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
    <div class="mt-3 text-muted small">Assign products to categories from the product edit page.</div>
  </div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


