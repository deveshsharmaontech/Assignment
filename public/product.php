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


$stmt = $pdo->prepare('SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1 ORDER BY RAND() LIMIT 4');
$stmt->execute([$product['category_id'], $product['id']]);
$relatedProducts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($product['name']) ?></title>
  <link rel="stylesheet" href="../assets/css/styles.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="./index.php">My Store</a>
    <div class="d-flex gap-2">
      <a class="btn btn-sm btn-outline-light" href="./cart.php">Cart</a>
      <a class="btn btn-sm btn-outline-light" href="../admin/login.php">Admin</a>
    </div>
  </div>
</nav>

<div class="container py-4">
  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="./index.php">Home</a></li>
      <li class="breadcrumb-item"><a href="./index.php?category=<?= (int)$product['category_id'] ?>"><?= e($product['category_name']) ?></a></li>
      <li class="breadcrumb-item active"><?= e($product['name']) ?></li>
    </ol>
  </nav>

  <div class="row g-4">
    <div class="col-md-6">
      <div class="product-image-container">
        <?php if (!empty($product['image'])): ?>
          <img src="../uploads/<?= e($product['image']) ?>" class="img-fluid rounded shadow" alt="<?= e($product['name']) ?>" style="max-height:500px;object-fit:cover;width:100%">
        <?php else: ?>
          <div class="bg-light d-flex align-items-center justify-content-center rounded" style="height:400px">
            <div class="text-center">
              <i class="fas fa-image fa-3x text-muted"></i>
              <p class="text-muted mt-2">No Image Available</p>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <div class="col-md-6">
      <div class="product-details">
        <h1 class="h2 mb-3"><?= e($product['name']) ?></h1>
        
        <div class="mb-3">
          <span class="badge bg-secondary"><?= e($product['category_name']) ?></span>
          <span class="badge bg-info ms-2">Stock: <?= (int)$product['stock'] ?></span>
        </div>
        
        <div class="price-section mb-4">
          <h2 class="text-primary mb-0">$<?= number_format((float)$product['price'],2) ?></h2>
          <small class="text-muted">Free shipping on orders over $50</small>
        </div>
        
        <div class="description mb-4">
          <h5>Description</h5>
          <p class="text-muted"><?= nl2br(e($product['description'] ?? 'No description available.')) ?></p>
        </div>
        
        <div class="add-to-cart-section">
          <div class="row g-3 align-items-center">
            <div class="col-auto">
              <label for="qty" class="form-label mb-0">Quantity:</label>
            </div>
            <div class="col-auto">
              <div class="input-group" style="width:120px">
                <button class="btn btn-outline-secondary" type="button" onclick="changeQty(-1)">-</button>
                <input type="number" id="qty" class="form-control text-center" min="1" max="<?= (int)$product['stock'] ?>" value="1">
                <button class="btn btn-outline-secondary" type="button" onclick="changeQty(1)">+</button>
              </div>
            </div>
            <div class="col-auto">
              <button class="btn btn-success btn-lg" id="addToCart" data-id="<?= (int)$product['id'] ?>">
                <i class="fas fa-cart-plus me-2"></i>Add to Cart
              </button>
            </div>
          </div>
          <div class="mt-2">
            <small class="text-muted">Max quantity: <?= (int)$product['stock'] ?> units</small>
          </div>
        </div>
        
        <div class="product-features mt-4">
          <div class="row g-3">
            <div class="col-6">
              <div class="d-flex align-items-center">
                <i class="fas fa-shipping-fast text-success me-2"></i>
                <small>Free Shipping</small>
              </div>
            </div>
            <div class="col-6">
              <div class="d-flex align-items-center">
                <i class="fas fa-undo text-info me-2"></i>
                <small>Easy Returns</small>
              </div>
            </div>
            <div class="col-6">
              <div class="d-flex align-items-center">
                <i class="fas fa-shield-alt text-warning me-2"></i>
                <small>Secure Payment</small>
              </div>
            </div>
            <div class="col-6">
              <div class="d-flex align-items-center">
                <i class="fas fa-headset text-primary me-2"></i>
                <small>24/7 Support</small>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  
  <!-- Related Products -->
  <?php if (!empty($relatedProducts)): ?>
  <div class="mt-5">
    <h3 class="mb-4">Related Products</h3>
    <div class="row g-3">
      <?php foreach ($relatedProducts as $related): ?>
        <div class="col-6 col-md-3">
          <div class="card h-100">
            <?php if (!empty($related['image'])): ?>
              <img src="../uploads/<?= e($related['image']) ?>" class="card-img-top" alt="<?= e($related['name']) ?>" style="height:160px;object-fit:cover">
            <?php else: ?>
              <div class="bg-light d-flex align-items-center justify-content-center" style="height:160px">
                <span class="text-muted">No Image</span>
              </div>
            <?php endif; ?>
            <div class="card-body d-flex flex-column">
              <h6 class="card-title mb-1"><?= e($related['name']) ?></h6>
              <div class="text-muted small mb-2"><?= e($related['category_name']) ?></div>
              <div class="mt-auto">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <strong>$<?= number_format((float)$related['price'],2) ?></strong>
                  <small class="text-muted">Stock: <?= (int)$related['stock'] ?></small>
                </div>
                <div class="d-flex gap-1">
                  <button class="btn btn-sm btn-success flex-fill" onclick="addToCart(<?= (int)$related['id'] ?>, '<?= e($related['name']) ?>', <?= (float)$related['price'] ?>)">Add to Cart</button>
                  <a class="btn btn-sm btn-outline-primary" href="./product.php?slug=<?= urlencode($related['slug']) ?>">View</a>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
<script>
// Quantity controls
function changeQty(delta) {
  const qtyInput = document.getElementById('qty');
  const currentQty = parseInt(qtyInput.value) || 1;
  const maxQty = parseInt(qtyInput.max) || 999;
  const newQty = Math.max(1, Math.min(maxQty, currentQty + delta));
  qtyInput.value = newQty;
}

// Add to cart functionality
$('#addToCart').on('click', function(){
  const $btn = $(this);
  const id = $btn.data('id');
  const qty = parseInt($('#qty').val(), 10) || 1;
  
  // Disable button during request
  $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Adding...');
  
  $.post('../api/cart.php', { action: 'add', id, qty }, function(resp){
    if (resp.ok) {
      // Success feedback
      $btn.removeClass('btn-success').addClass('btn-success').html('<i class="fas fa-check me-2"></i>Added!');
      setTimeout(() => {
        $btn.prop('disabled', false).removeClass('btn-success').addClass('btn-success').html('<i class="fas fa-cart-plus me-2"></i>Add to Cart');
      }, 2000);
    } else {
      alert(resp.message || 'Failed to add to cart');
      $btn.prop('disabled', false).html('<i class="fas fa-cart-plus me-2"></i>Add to Cart');
    }
  }, 'json').fail(function(){ 
    alert('Failed to add to cart');
    $btn.prop('disabled', false).html('<i class="fas fa-cart-plus me-2"></i>Add to Cart');
  });
});

// Add to cart for related products
function addToCart(id, name, price) {
  $.post('../api/cart.php', {
    action: 'add',
    id: id,
    qty: 1
  }, function(resp){
    if (resp.ok) {
      // Show success feedback
      const $btn = $('button[onclick*="addToCart(' + id + '"]');
      const originalText = $btn.text();
      $btn.text('Added!').addClass('btn-success').removeClass('btn-success');
      setTimeout(() => {
        $btn.text(originalText).removeClass('btn-success').addClass('btn-success');
      }, 1500);
    } else {
      alert(resp.message || 'Failed to add to cart');
    }
  }, 'json').fail(function(){
    alert('Failed to add to cart');
  });
}
</script>
</body>
</html>


