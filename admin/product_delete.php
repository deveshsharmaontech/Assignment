<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';

require_once __DIR__ . '/../includes/csrf.php';
require_admin_login(true);
$pdo = get_pdo();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && csrf_validate_from_request()) {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);
    }
}
header('Location: ' . APP_BASE_URL . '/admin/products.php');
exit;


