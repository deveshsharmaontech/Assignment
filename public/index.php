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
  <div class="row g-2 mb-4">
    <div class="col-md-5">
      <input type="text" id="searchInput" class="form-control" placeholder="Search products..." value="<?= e($q) ?>">
    </div>
    <div class="col-md-4">
      <select id="categoryFilter" class="form-select">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int)$cat['id'] ?>" <?= $categoryId===(int)$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <button class="btn btn-primary w-100" onclick="applyFilters()">Filter</button>
    </div>
  </div>

  <div class="row g-3" id="productsGrid">
    <?php foreach ($products as $p): ?>
      <div class="col-6 col-md-3 product-item" data-name="<?= e($p['name']) ?>" data-category="<?= (int)$p['category_id'] ?>">
        <div class="card h-100">
          <?php if (!empty($p['image'])): ?>
            <img src="../uploads/<?= e($p['image']) ?>" class="card-img-top" alt="<?= e($p['name']) ?>" style="height:160px;object-fit:cover">
          <?php else: ?>
            <div class="bg-light d-flex align-items-center justify-content-center" style="height:160px">
              <span class="text-muted">No Image</span>
            </div>
          <?php endif; ?>
          <div class="card-body d-flex flex-column">
            <h6 class="card-title mb-1"><?= e($p['name']) ?></h6>
            <div class="text-muted small mb-2"><?= e($p['category_name']) ?></div>
            <div class="mt-auto">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <strong>$<?= number_format((float)$p['price'],2) ?></strong>
                <small class="text-muted">Stock: <?= (int)$p['stock'] ?></small>
              </div>
              <div class="d-flex gap-1">
                <button class="btn btn-sm btn-success flex-fill" onclick="addToCart(<?= (int)$p['id'] ?>, '<?= e($p['name']) ?>', <?= (float)$p['price'] ?>)">Add to Cart</button>
                <a class="btn btn-sm btn-outline-primary" href="./product.php?slug=<?= urlencode($p['slug']) ?>">View</a>
              </div>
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
<script src="../assets/js/app.js"></script>
<script>
// Live search and filtering
$(function(){
  $('#searchInput').on('input', function(){
    filterProducts();
  });
  
  $('#categoryFilter').on('change', function(){
    filterProducts();
  });
});

function filterProducts() {
  const searchTerm = $('#searchInput').val().toLowerCase();
  const categoryId = parseInt($('#categoryFilter').val()) || 0;
  
  $('.product-item').each(function(){
    const $item = $(this);
    const name = $item.data('name').toLowerCase();
    const category = parseInt($item.data('category'));
    
    const matchesSearch = searchTerm === '' || name.includes(searchTerm);
    const matchesCategory = categoryId === 0 || category === categoryId;
    
    if (matchesSearch && matchesCategory) {
      $item.show();
    } else {
      $item.hide();
    }
  });
}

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

function applyFilters() {
  const searchTerm = $('#searchInput').val();
  const categoryId = $('#categoryFilter').val();
  
  // Update URL and reload with filters
  const url = new URL(window.location);
  if (searchTerm) {
    url.searchParams.set('q', searchTerm);
  } else {
    url.searchParams.delete('q');
  }
  if (categoryId && categoryId !== '0') {
    url.searchParams.set('category', categoryId);
  } else {
    url.searchParams.delete('category');
  }
  url.searchParams.delete('page'); // Reset to page 1
  window.location.href = url.toString();
}
</script>
</body>
</html>


