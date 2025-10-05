<?php
/**
 * Handle resource uploads
 */

require_once '../includes/db_connect.php';
require_once '../includes/session.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to upload resources']);
    exit;
}

$user = getCurrentUser();

try {
    $pdo = getDB();
    
    // Validate input
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type_id = (int)($_POST['type_id'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    if (!$title || !$description || !$type_id || !$category_id || !isset($_FILES['file'])) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit;
    }
    $upload_dir = realpath(__DIR__ . '/../uploads/resources');
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0775, true);
    $file = $_FILES['file'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['pdf','mp4','png','jpg','jpeg','gif','webm','doc','docx','ppt','pptx'];
    if (!in_array($ext, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type.']);
        exit;
    }
    if ($file['size'] > 25*1024*1024) {
        echo json_encode(['success' => false, 'message' => 'File too large (max 25MB).']);
        exit;
    }
    $unique = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/','_',$file['name']);
    $target = $upload_dir . '/' . $unique;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        echo json_encode(['success' => false, 'message' => 'Upload failed.']);
        exit;
    }
    $file_path = $unique;
    try {
        $stmt = $pdo->prepare("INSERT INTO resources (user_id, title, description, file_path, category_id, type_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user['user_id'], $title, $description, $file_path, $category_id, $type_id]);
        echo json_encode(['success' => true, 'message' => 'Resource uploaded successfully!']);
    } catch (Exception $e) {
        @unlink($target);
        echo json_encode(['success' => false, 'message' => 'Database error.']);
    }
    
} catch (Exception $e) {
    error_log("Upload error: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}