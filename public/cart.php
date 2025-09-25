<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/utils.php';

bootstrap_session();
if (!isset($_SESSION['cart'])) { $_SESSION['cart'] = []; }
$cart = $_SESSION['cart'];

function totals(array $cart): array {
    $subtotal = 0.0;
    foreach ($cart as $item) { $subtotal += (float)$item['price'] * (int)$item['qty']; }
    return [$subtotal, 0.0, $subtotal];
}
[$subtotal, $discount, $grand] = totals($cart);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shopping Cart</title>
  <link rel="stylesheet" href="<?= APP_BASE_URL ?>/assets/css/styles.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="<?= APP_BASE_URL ?>/public/index.php">My Store</a>
    <div class="d-flex">
      <a class="btn btn-sm btn-outline-light" href="<?= APP_BASE_URL ?>/public/checkout.php">Checkout</a>
    </div>
  </div>
</nav>

<div class="container py-4">
  <h3 class="mb-3">Cart</h3>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>Product</th>
          <th>Price</th>
          <th>Qty</th>
          <th>Total</th>
          <th></th>
        </tr>
      </thead>
      <tbody id="cartBody">
        <?php foreach ($cart as $item): ?>
          <tr data-id="<?= (int)$item['id'] ?>">
            <td><?= e($item['name']) ?></td>
            <td>$<?= number_format((float)$item['price'],2) ?></td>
            <td><input type="number" class="form-control form-control-sm qty" min="1" value="<?= (int)$item['qty'] ?>" style="width:100px"></td>
            <td class="line-total">$<?= number_format((float)$item['price']*(int)$item['qty'],2) ?></td>
            <td><button class="btn btn-sm btn-outline-danger remove">Remove</button></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="d-flex justify-content-end">
    <div class="card" style="min-width:280px">
      <div class="card-body">
        <div class="d-flex justify-content-between"><span>Subtotal</span><strong id="subtotal">$<?= number_format($subtotal,2) ?></strong></div>
        <div class="d-flex justify-content-between"><span>Discount</span><strong id="discount">$<?= number_format($discount,2) ?></strong></div>
        <div class="d-flex justify-content-between"><span>Total</span><strong id="grand">$<?= number_format($grand,2) ?></strong></div>
        <a href="<?= APP_BASE_URL ?>/public/checkout.php" class="btn btn-primary w-100 mt-3">Proceed to Checkout</a>
      </div>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
function recalc(){
  let subtotal=0;
  $('#cartBody tr').each(function(){
    const price = parseFloat($(this).find('td:nth-child(2)').text().replace('$',''))||0;
    const qty = parseInt($(this).find('.qty').val(),10)||1;
    const line = price*qty; subtotal+=line;
    $(this).find('.line-total').text('$'+line.toFixed(2));
  });
  $('#subtotal').text('$'+subtotal.toFixed(2));
  $('#grand').text('$'+subtotal.toFixed(2));
}
$('#cartBody').on('change','.qty', function(){
  const tr = $(this).closest('tr');
  const id = tr.data('id');
  const qty = parseInt($(this).val(),10)||1;
  $.post('<?= APP_BASE_URL ?>/api/cart.php', { action:'update', id, qty }, function(resp){
    if(!resp.ok){ alert(resp.message||'Update failed'); return; }
    recalc();
  }, 'json');
});
$('#cartBody').on('click','.remove', function(){
  const tr = $(this).closest('tr');
  const id = tr.data('id');
  $.post('<?= APP_BASE_URL ?>/api/cart.php', { action:'remove', id }, function(resp){
    if(!resp.ok){ alert(resp.message||'Remove failed'); return; }
    tr.remove();
    recalc();
  }, 'json');
});
</script>
</body>
</html>


