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
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $stmt->execute([$id]);
        $count = (int)$stmt->fetchColumn();
        if ($count === 0) {
            $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        }
    }
}
header('Location: ' . APP_BASE_URL . '/admin/categories.php');
exit;


