<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/utils.php';

require_admin_login(true);
$pdo = get_pdo();

$status = $_GET['status'] ?? '';
$where = '';
$params = [];
if (in_array($status, ['pending','processing','shipped','delivered'], true)) {
    $where = 'WHERE status = ?';
    $params[] = $status;
}

$page = max(1, (int)($_GET['page'] ?? 1));
[$offset, $limit, $page, $pages] = [0, DEFAULT_PAGE_SIZE, $page, 1];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders $where");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
[$offset, $limit, $page, $pages] = paginate($total, $page, DEFAULT_PAGE_SIZE);

$stmt = $pdo->prepare("SELECT * FROM orders $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Orders</title>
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
    <h3 class="m-0">Orders</h3>
    <form method="get" class="d-flex gap-2">
      <select name="status" class="form-select">
        <option value="">All</option>
        <?php foreach (['pending','processing','shipped','delivered'] as $st): ?>
          <option value="<?= $st ?>" <?= $status===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-outline-secondary" type="submit">Filter</button>
    </form>
  </div>

  <div class="table-responsive">
    <table class="table table-striped align-middle">
      <thead>
        <tr>
          <th>ID</th>
          <th>Customer</th>
          <th>Status</th>
          <th>Grand Total</th>
          <th>Created</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td>#<?= (int)$o['id'] ?></td>
          <td>
            <?= e($o['customer_name']) ?><br>
            <small><?= e($o['customer_email']) ?></small>
          </td>
          <td><?= ucfirst($o['status']) ?></td>
          <td>$<?= number_format((float)$o['grand_total'],2) ?></td>
          <td><?= e($o['created_at']) ?></td>
          <td><a class="btn btn-sm btn-outline-primary" href="<?= APP_BASE_URL ?>/admin/order_view.php?id=<?= (int)$o['id'] ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($pages>1): ?>
  <nav>
    <ul class="pagination">
      <?php for ($i=1;$i<=$pages;$i++): ?>
        <li class="page-item <?= $i===$page?'active':'' ?>">
          <a class="page-link" href="?status=<?= urlencode($status) ?>&page=<?= $i ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
  <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


