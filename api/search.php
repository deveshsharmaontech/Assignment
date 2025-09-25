<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

$term = trim((string)($_GET['q'] ?? ''));
if ($term === '') { echo json_encode(['ok'=>true,'results'=>[]]); exit; }

$pdo = get_pdo();
$stmt = $pdo->prepare('SELECT id, name, slug FROM products WHERE is_active = 1 AND name LIKE ? ORDER BY created_at DESC LIMIT 10');
$stmt->execute(['%' . $term . '%']);
$rows = $stmt->fetchAll();
echo json_encode(['ok'=>true,'results'=>$rows]);


