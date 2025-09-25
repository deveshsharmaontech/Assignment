<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');
bootstrap_session();

if (!isset($_SESSION['cart'])) { $_SESSION['cart'] = []; }

function json_response(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
if ($action === '') { json_response(['ok' => false, 'message' => 'No action'], 400); }

$pdo = get_pdo();

if ($action === 'get') {
    json_response(['ok' => true, 'cart' => $_SESSION['cart']]);
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    json_response(['ok' => true, 'message' => 'Cart cleared']);
}

if (in_array($action, ['add','update','remove'], true)) {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) { json_response(['ok' => false, 'message' => 'Invalid product'], 400); }

    
    $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ? AND is_active = 1');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) { json_response(['ok' => false, 'message' => 'Product not available'], 404); }

    if ($action === 'remove') {
        unset($_SESSION['cart'][$id]);
        json_response(['ok' => true, 'message' => 'Removed from cart']);
    }

    $qty = max(1, (int)($_POST['qty'] ?? 1));
    
    
    if ($action === 'add' && isset($_SESSION['cart'][$id])) {
        $existingQty = (int)$_SESSION['cart'][$id]['qty'];
        $qty = min($existingQty + $qty, (int)$product['stock']);
    } else {
        
        if ($qty > (int)$product['stock']) {
            $qty = (int)$product['stock'];
            if ($qty <= 0) {
                unset($_SESSION['cart'][$id]);
                json_response(['ok' => false, 'message' => 'Out of stock'], 400);
            }
        }
    }

    $line = [
        'id' => (int)$product['id'],
        'name' => $product['name'],
        'price' => (float)$product['price'],
        'qty' => $qty,
    ];
    $_SESSION['cart'][$id] = $line;
    json_response(['ok' => true, 'message' => 'Added to cart', 'item' => $line]);
}

json_response(['ok' => false, 'message' => 'Unsupported action'], 400);


