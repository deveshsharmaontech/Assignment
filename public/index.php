<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/utils.php';

$pdo = get_pdo();

$q = trim((string)($_GET['q'] ?? ''));
$categoryId = (int)($_GET['category'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(1, (int)($_GET['per'] ?? 12));

$categories = $pdo->query('SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name')->fetchAll();

$where = ['p.is_active = 1'];
$params = [];
if ($q !== '') { $where[] = 'p.name LIKE ?'; $params[] = '%' . $q . '%'; }
if ($categoryId > 0) { $where[] = 'p.category_id = ?'; $params[] = $categoryId; }
$whereSql = 'WHERE ' . implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM products p $whereSql");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
[$offset, $limit, $page, $pages] = paginate($total, $page, $perPage);

$stmt = $pdo->prepare("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id $whereSql ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Storefront</title>
  <link rel="stylesheet" href="<?= APP_BASE_URL ?>/assets/css/styles.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="<?= APP_BASE_URL ?>/public/index.php">My Store</a>
    <div class="d-flex gap-2">
      <a class="btn btn-sm btn-outline-light" href="<?= APP_BASE_URL ?>/public/cart.php">Cart</a>
      <a class="btn btn-sm btn-outline-light" href="<?= APP_BASE_URL ?>/admin/login.php">Admin</a>
    </div>
  </div>
</nav>

<div class="container py-4">
  <form class="row g-2 mb-4" method="get">
    <div class="col-md-5">
      <input type="text" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search products...">
    </div>
    <div class="col-md-4">
      <select name="category" class="form-select">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int)$cat['id'] ?>" <?= $categoryId===(int)$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <button class="btn btn-primary w-100" type="submit">Filter</button>
    </div>
  </form>

  <div class="row g-3">
    <?php foreach ($products as $p): ?>
      <div class="col-6 col-md-3">
        <div class="card h-100">
          <?php if (!empty($p['image'])): ?>
            <img src="<?= APP_BASE_URL ?>/uploads/<?= e($p['image']) ?>" class="card-img-top" alt="<?= e($p['name']) ?>">
          <?php else: ?>
            <div class="bg-light" style="height:160px"></div>
          <?php endif; ?>
          <div class="card-body d-flex flex-column">
            <h6 class="card-title mb-1"><?= e($p['name']) ?></h6>
            <div class="text-muted small mb-2"><?= e($p['category_name']) ?></div>
            <div class="mt-auto d-flex justify-content-between align-items-center">
              <strong>$<?= number_format((float)$p['price'],2) ?></strong>
              <a class="btn btn-sm btn-outline-primary" href="<?= APP_BASE_URL ?>/public/product.php?slug=<?= urlencode($p['slug']) ?>">View</a>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if ($pages>1): ?>
  <nav class="mt-4">
    <ul class="pagination">
      <?php for ($i=1;$i<=$pages;$i++): ?>
        <li class="page-item <?= $i===$page?'active':'' ?>">
          <a class="page-link" href="?q=<?= urlencode($q) ?>&category=<?= (int)$categoryId ?>&page=<?= $i ?>&per=<?= (int)$perPage ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
  <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="<?= APP_BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>


