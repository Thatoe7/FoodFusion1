<?php
require_once __DIR__ . '/includes/db_connect.php';

// Force file download by resource_id with basic security checks
function fail($code, $message) {
    http_response_code($code);
    echo $message;
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    fail(400, 'Missing or invalid resource id');
}

try {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT title, file_url FROM Resources WHERE resource_id = ? LIMIT 1");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        fail(404, 'Resource not found');
    }

    $fileUrl = (string)$row['file_url'];
    if ($fileUrl === '') {
        fail(404, 'File path missing');
    }

    // Resolve absolute path
    $baseDir = __DIR__;
    $path = realpath($baseDir . '/' . ltrim($fileUrl, '/'));
    if ($path === false || !is_file($path)) {
        fail(404, 'File not found');
    }

    // Allow only files within specific directories
    $allowedDirs = array_filter([
        realpath($baseDir . '/uploads/resources'),
        realpath($baseDir . '/resources'), // optional seeded files directory
    ]);

    $allowed = false;
    foreach ($allowedDirs as $dir) {
        if ($dir !== false && strncmp($path, $dir, strlen($dir)) === 0) {
            $allowed = true;
            break;
        }
    }

    if (!$allowed) {
        fail(403, 'Access to this file is not permitted');
    }

    $filename = basename($path);

    // Determine MIME type
    $mime = 'application/octet-stream';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detected = finfo_file($finfo, $path);
            if (is_string($detected) && $detected !== '') {
                $mime = $detected;
            }
            finfo_close($finfo);
        }
    }

    // Clean output buffering
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Description: File Transfer');
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=3600');
    header('Pragma: public');

    readfile($path);
    exit;

} catch (Throwable $e) {
    error_log('Download error: ' . $e->getMessage());
    fail(500, 'Internal server error');
}
