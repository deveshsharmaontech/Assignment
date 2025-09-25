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
if ($id <= 0) { header('Location: ' . APP_BASE_URL . '/admin/orders.php'); exit; }

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) { header('Location: ' . APP_BASE_URL . '/admin/orders.php'); exit; }

if (is_post() && csrf_validate_from_request()) {
    $status = $_POST['status'] ?? $order['status'];
    if (in_array($status, ['pending','processing','shipped','delivered'], true)) {
        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
        header('Location: ' . APP_BASE_URL . '/admin/order_view.php?id=' . $id);
        exit;
    }
}

$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$items->execute([$id]);
$items = $items->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Order #<?= (int)$order['id'] ?></title>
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
    <h3 class="m-0">Order #<?= (int)$order['id'] ?></h3>
    <a class="btn btn-secondary" href="<?= APP_BASE_URL ?>/admin/orders.php">Back</a>
  </div>

  <div class="row g-3">
    <div class="col-md-6">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Customer</h5>
          <div><strong><?= e($order['customer_name']) ?></strong></div>
          <div><?= e($order['customer_email']) ?></div>
          <div><?= e($order['customer_phone'] ?? '') ?></div>
          <div class="mt-2">Address: <?= e($order['shipping_address']) ?></div>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Summary</h5>
          <div>Status: <span class="badge bg-info text-dark"><?= ucfirst($order['status']) ?></span></div>
          <div class="mt-2">Subtotal: $<?= number_format((float)$order['subtotal'],2) ?></div>
          <div>Discount: $<?= number_format((float)$order['discount_total'],2) ?></div>
          <div><strong>Grand Total: $<?= number_format((float)$order['grand_total'],2) ?></strong></div>
          <form method="post" class="mt-3">
            <?= csrf_input_field() ?>
            <div class="input-group">
              <select name="status" class="form-select">
                <?php foreach (['pending','processing','shipped','delivered'] as $st): ?>
                  <option value="<?= $st ?>" <?= $order['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-primary" type="submit">Update</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div class="card mt-3">
    <div class="card-body">
      <h5 class="card-title">Items</h5>
      <div class="table-responsive">
        <table class="table table-striped align-middle">
          <thead>
            <tr>
              <th>Product</th>
              <th>Unit Price</th>
              <th>Qty</th>
              <th>Line Total</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td><?= e($it['product_name']) ?></td>
              <td>$<?= number_format((float)$it['unit_price'],2) ?></td>
              <td><?= (int)$it['quantity'] ?></td>
              <td>$<?= number_format((float)$it['line_total'],2) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


