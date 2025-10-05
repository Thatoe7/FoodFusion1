<?php
// Handles resource deletion by author
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
header('Content-Type: application/json');
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in.']);
    exit;
}
$user = getCurrentUser();
$resource_id = (int)($_POST['resource_id'] ?? 0);
if (!$resource_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid resource.']);
    exit;
}
try {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM resources WHERE resource_id = ?");
    $stmt->execute([$resource_id]);
    $resource = $stmt->fetch();
    if (!$resource) {
        echo json_encode(['success' => false, 'message' => 'Resource not found.']);
        exit;
    }
    if ($resource['user_id'] != $user['user_id']) {
        echo json_encode(['success' => false, 'message' => 'You are not the author.']);
        exit;
    }
    // Delete file
    $file = realpath(__DIR__ . '/../uploads/resources/' . basename($resource['file_path']));
    if ($file && file_exists($file)) @unlink($file);
    // Delete DB record
    $stmt = $pdo->prepare("DELETE FROM resources WHERE resource_id = ?");
    $stmt->execute([$resource_id]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Delete failed.']);
}
