<?php
// File: api/search_suggestions.php
declare(strict_types=1);
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

$pdo = getDB();

$q = trim($_GET['q'] ?? '');
if ($q === '' || mb_strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

try {
    // Match on title or cuisine (normalized view); limit to 8 to keep UI snappy
    $stmt = $pdo->prepare("
        SELECT recipe_id AS id, title
        FROM Recipe_Summary
        WHERE title LIKE :q OR cuisine_name LIKE :q
        ORDER BY created_at DESC
        LIMIT 8
    ");
    $like = '%' . $q . '%';
    $stmt->execute([':q' => $like]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($rows ?: []);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([]);
}