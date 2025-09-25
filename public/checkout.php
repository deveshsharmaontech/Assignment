<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/utils.php';

bootstrap_session();
if (!isset($_SESSION['cart'])) { $_SESSION['cart'] = []; }
$cart = $_SESSION['cart'];
if (!$cart) { header('Location: ' . APP_BASE_URL . '/public/cart.php'); exit; }

$error = '';
$successId = null;

if (is_post()) {
    if (!csrf_validate_from_request()) {
        $error = 'Invalid CSRF token';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        if ($name === '' || $email === '' || $address === '') {
            $error = 'Please fill all required fields';
        } else {
            $pdo = get_pdo();
            try {
                $pdo->beginTransaction();
                // Re-validate products and totals
                $subtotal = 0.0; $items = [];
                foreach ($cart as $line) {
                    $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ? AND is_active = 1 FOR UPDATE');
                    $stmt->execute([(int)$line['id']]);
                    $p = $stmt->fetch();
                    if (!$p) { throw new RuntimeException('Product unavailable: '.$line['id']); }
                    $qty = min((int)$line['qty'], (int)$p['stock']);
                    if ($qty <= 0) { throw new RuntimeException('Out of stock: '.$p['name']); }
                    $lineTotal = (float)$p['price'] * $qty;
                    $subtotal += $lineTotal;
                    $items[] = ['product'=>$p,'qty'=>$qty,'line_total'=>$lineTotal];
                }
                $discount = 0.0;
                $grand = $subtotal - $discount;

                // Create order
                $stmt = $pdo->prepare('INSERT INTO orders (customer_name,customer_email,customer_phone,shipping_address,status,subtotal,discount_total,grand_total) VALUES (?,?,?,?,"pending",?,?,?)');
                $stmt->execute([$name,$email,$phone,$address,$subtotal,$discount,$grand]);
                $orderId = (int)$pdo->lastInsertId();

                // Items and stock decrement
                $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,unit_price,quantity,line_total) VALUES (?,?,?,?,?,?)');
                $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
                foreach ($items as $it) {
                    $itemStmt->execute([$orderId, (int)$it['product']['id'], $it['product']['name'], (float)$it['product']['price'], (int)$it['qty'], (float)$it['line_total']]);
                    $stockStmt->execute([(int)$it['qty'], (int)$it['product']['id']]);
                }

                $pdo->commit();
                // Send confirmation email (basic; ensure mail() is configured)
                $to = $email;
                $subject = 'Order Confirmation #' . $orderId;
                $message = "Thank you, $name! Your order #$orderId totaling $" . number_format($grand,2) . " has been received.";
                $headers = 'From: no-reply@example.com' . "\r\n" . 'Content-Type: text/plain; charset=UTF-8';
                @mail($to, $subject, $message, $headers);

                $_SESSION['cart'] = [];
                $successId = $orderId;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'Checkout failed: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Checkout</title>
  <link rel="stylesheet" href="<?= APP_BASE_URL ?>/assets/css/styles.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="<?= APP_BASE_URL ?>/public/index.php">My Store</a>
  </div>
</nav>

<div class="container py-4">
  <h3 class="mb-3">Checkout</h3>
  <?php if ($successId): ?>
    <div class="alert alert-success">Thank you! Your order #<?= (int)$successId ?> has been placed.</div>
    <a class="btn btn-primary" href="<?= APP_BASE_URL ?>/public/index.php">Continue Shopping</a>
  <?php else: ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <div class="row g-4">
      <div class="col-md-6">
        <form method="post" novalidate>
          <?= csrf_input_field() ?>
          <div class="mb-3">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Shipping Address</label>
            <textarea name="address" class="form-control" rows="3" required></textarea>
          </div>
          <button class="btn btn-success" type="submit">Place Order</button>
        </form>
      </div>
      <div class="col-md-6">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">Order Summary</h5>
            <ul class="list-group">
              <?php $subtotal=0; foreach ($cart as $it): $line=$it['price']*$it['qty']; $subtotal+=$line; ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">
                <span><?= e($it['name']) ?> x <?= (int)$it['qty'] ?></span>
                <strong>$<?= number_format($line,2) ?></strong>
              </li>
              <?php endforeach; ?>
            </ul>
            <div class="d-flex justify-content-between mt-3"><span>Subtotal</span><strong>$<?= number_format($subtotal,2) ?></strong></div>
            <div class="d-flex justify-content-between"><span>Discount</span><strong>$0.00</strong></div>
            <div class="d-flex justify-content-between"><span>Total</span><strong>$<?= number_format($subtotal,2) ?></strong></div>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</body>
</html>


