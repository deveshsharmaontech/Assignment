<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/session.php';

require_admin_login(true);
bootstrap_session();
$username = htmlspecialchars($_SESSION['admin_user']['username'] ?? 'admin', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="<?= APP_BASE_URL ?>/assets/css/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">Admin</a>
    <div>
      <a class="btn btn-sm btn-outline-light" href="<?= APP_BASE_URL ?>/admin/logout.php">Logout</a>
    </div>
  </div>
  </nav>
<div class="container py-4">
  <h3 class="mb-4">Welcome, <?= $username ?></h3>
  <div class="row g-3">
    <div class="col-md-4">
      <a class="card text-decoration-none" href="<?= APP_BASE_URL ?>/admin/products.php">
        <div class="card-body">
          <h5 class="card-title">Products</h5>
          <p class="card-text">Manage products, images, and inventory.</p>
        </div>
      </a>
    </div>
    <div class="col-md-4">
      <a class="card text-decoration-none" href="<?= APP_BASE_URL ?>/admin/categories.php">
        <div class="card-body">
          <h5 class="card-title">Categories</h5>
          <p class="card-text">Create and edit product categories.</p>
        </div>
      </a>
    </div>
    <div class="col-md-4">
      <a class="card text-decoration-none" href="<?= APP_BASE_URL ?>/admin/orders.php">
        <div class="card-body">
          <h5 class="card-title">Orders</h5>
          <p class="card-text">View and update order statuses.</p>
        </div>
      </a>
    </div>
  </div>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


