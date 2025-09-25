<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/utils.php';

$pdo = get_pdo();
$slug = (string)($_GET['slug'] ?? '');
if ($slug === '') { header('Location: ' . APP_BASE_URL . '/public/index.php'); exit; }

$stmt = $pdo->prepare('SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE p.slug = ? AND p.is_active = 1');
$stmt->execute([$slug]);
$product = $stmt->fetch();
if (!$product) { header('Location: ' . APP_BASE_URL . '/public/index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($product['name']) ?></title>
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
  <div class="row g-4">
    <div class="col-md-6">
      <?php if (!empty($product['image'])): ?>
        <img src="<?= APP_BASE_URL ?>/uploads/<?= e($product['image']) ?>" class="img-fluid" alt="<?= e($product['name']) ?>">
      <?php else: ?>
        <div class="bg-light" style="height:300px"></div>
      <?php endif; ?>
    </div>
    <div class="col-md-6">
      <h3><?= e($product['name']) ?></h3>
      <div class="text-muted mb-2">Category: <?= e($product['category_name']) ?></div>
      <h4 class="text-primary">$<?= number_format((float)$product['price'],2) ?></h4>
      <p class="mt-3"><?= nl2br(e($product['description'] ?? '')) ?></p>
      <div class="d-flex gap-2 align-items-center">
        <input type="number" id="qty" class="form-control" style="width:120px" min="1" value="1">
        <button class="btn btn-success" id="addToCart" data-id="<?= (int)$product['id'] ?>">Add to Cart</button>
      </div>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$('#addToCart').on('click', function(){
  const id = $(this).data('id');
  const qty = parseInt($('#qty').val(), 10) || 1;
  $.post('<?= APP_BASE_URL ?>/api/cart.php', { action: 'add', id, qty }, function(resp){
    alert(resp.message || 'Added to cart');
  }, 'json').fail(function(){ alert('Failed to add to cart'); });
});
</script>
</body>
</html>


