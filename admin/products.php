<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/utils.php';

require_admin_login(true);

$pdo = get_pdo();

// Handle bulk actions
if (is_post() && isset($_POST['bulk_action'], $_POST['ids']) && csrf_validate_from_request()) {
    $ids = array_filter(array_map('intval', (array)$_POST['ids']));
    if ($ids) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        if ($_POST['bulk_action'] === 'activate') {
            $stmt = $pdo->prepare("UPDATE products SET is_active = 1 WHERE id IN ($placeholders)");
            $stmt->execute($ids);
        } elseif ($_POST['bulk_action'] === 'deactivate') {
            $stmt = $pdo->prepare("UPDATE products SET is_active = 0 WHERE id IN ($placeholders)");
            $stmt->execute($ids);
        }
    }
    header('Location: ' . APP_BASE_URL . '/admin/products.php');
    exit;
}

// Filters and pagination
$q = trim((string)($_GET['q'] ?? ''));
$categoryId = (int)($_GET['category'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(1, (int)($_GET['per'] ?? DEFAULT_PAGE_SIZE));

// Categories for filter and display
$categories = $pdo->query('SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name')->fetchAll();

// Count
$where = [];
$params = [];
if ($q !== '') { $where[] = 'p.name LIKE ?'; $params[] = '%' . $q . '%'; }
if ($categoryId > 0) { $where[] = 'p.category_id = ?'; $params[] = $categoryId; }
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM products p $whereSql");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
[$offset, $limit, $page, $pages] = paginate($total, $page, $perPage);

// Data
$stmt = $pdo->prepare("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id $whereSql ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$products = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products</title>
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
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="m-0">Products</h3>
        <a href="<?= APP_BASE_URL ?>/admin/product_edit.php" class="btn btn-primary">Add Product</a>
    </div>

    <form method="get" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Search by name...">
        </div>
        <div class="col-md-3">
            <select name="category" class="form-select">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= $categoryId===(int)$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-outline-secondary w-100" type="submit">Filter</button>
        </div>
    </form>

    <form method="post" id="bulkForm" class="mb-2">
        <?= csrf_input_field() ?>
        <input type="hidden" name="bulk_action" id="bulk_action" value="">
        <div class="d-flex gap-2 mb-2">
            <button type="button" class="btn btn-success btn-sm" onclick="submitBulk('activate')">Activate</button>
            <button type="button" class="btn btn-warning btn-sm" onclick="submitBulk('deactivate')">Deactivate</button>
        </div>

        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="checkAll"></th>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><input type="checkbox" name="ids[]" value="<?= (int)$p['id'] ?>"></td>
                        <td><?= (int)$p['id'] ?></td>
                        <td><?= e($p['name']) ?></td>
                        <td><?= e($p['category_name']) ?></td>
                        <td>$<?= number_format((float)$p['price'], 2) ?></td>
                        <td><?= (int)$p['stock'] ?></td>
                        <td>
                            <?php if ((int)$p['is_active'] === 1): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a class="btn btn-sm btn-outline-primary" href="<?= APP_BASE_URL ?>/admin/product_edit.php?id=<?= (int)$p['id'] ?>">Edit</a>
                            <form action="<?= APP_BASE_URL ?>/admin/product_delete.php" method="post" class="d-inline" onsubmit="return confirm('Delete this product?');">
                                <?= csrf_input_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </form>

    <?php if ($pages > 1): ?>
        <nav>
            <ul class="pagination">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <li class="page-item <?= $i===$page?'active':'' ?>">
                        <a class="page-link" href="?q=<?= urlencode($q) ?>&category=<?= (int)$categoryId ?>&page=<?= $i ?>&per=<?= (int)$perPage ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(function(){
  $('#checkAll').on('change', function(){
    $('input[name="ids[]"]').prop('checked', $(this).is(':checked'));
  });
});
function submitBulk(action){
  if ($('input[name="ids[]"]:checked').length===0){ alert('Select at least one product'); return; }
  if (!confirm('Apply to selected products?')) return;
  document.getElementById('bulk_action').value = action;
  document.getElementById('bulkForm').submit();
}
</script>
</body>
</html>


