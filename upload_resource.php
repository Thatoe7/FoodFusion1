<?php
require_once 'includes/session.php';
require_once 'includes/db_connect.php';

requireLogin();

$upload_dir_public = 'uploads/resources/';
$upload_dir_fs = __DIR__ . '/uploads/resources/';
$allowed_types = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'mp4', 'mov', 'avi', 'mkv'];
$video_types = ['mp4', 'mov', 'avi', 'mkv'];
$base_max_size = 100 * 1024 * 1024; // 100 MB for documents/images
$video_max_size = 500 * 1024 * 1024; // 500 MB for videos

$redirect_url = 'culinary-resources.php'; // Default redirect

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // If POST body exceeds post_max_size, PHP discards payload and $_POST/$_FILES are empty
    if (empty($_POST) && empty($_FILES)) {
        $iniUpload = ini_get('upload_max_filesize');
        $iniPost = ini_get('post_max_size');
        $iniMaxExec = ini_get('max_execution_time');
        $iniMaxInput = ini_get('max_input_time');
        error_log("Oversize POST rejected: upload_max_filesize={$iniUpload}, post_max_size={$iniPost}, max_execution_time={$iniMaxExec}, max_input_time={$iniMaxInput}");
        $msg = 'Your upload was rejected because it exceeded the server limits. For videos, the app allows up to 500MB. Please ensure the server\'s post_max_size and upload_max_filesize are >= 500MB.';
        header("Location: {$redirect_url}?error=" . rawurlencode($msg));
        exit();
    }

    if (isset($_POST['resource_type'])) {
        if ($_POST['resource_type'] === 'educational') {
            $redirect_url = 'educational-resources.php';
        }
    }

    // If form fields present but no file received, likely exceeded server limits (post_max_size)
    if (isset($_POST['title'], $_POST['resource_type']) && empty($_FILES)) {
        $contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
        $postMax = ini_get('post_max_size');
        $uploadMax = ini_get('upload_max_filesize');
        $toBytes = function($val) {
            $val = trim((string)$val);
            if ($val === '') return 0;
            $last = strtolower($val[strlen($val)-1]);
            $num = (float)$val;
            switch ($last) {
                case 'g': $num *= 1024;
                case 'm': $num *= 1024;
                case 'k': $num *= 1024;
            }
            return (int)$num;
        };
        $postMaxBytes = $toBytes($postMax);
        error_log("No file received: CONTENT_LENGTH={$contentLength}, post_max_size={$postMax} ({$postMaxBytes} bytes), upload_max_filesize={$uploadMax}");
        $msg = 'No file was received. The upload likely exceeded the server limits. For videos, ensure server post_max_size and upload_max_filesize are >= 500MB.';
        header("Location: {$redirect_url}?error=" . rawurlencode($msg));
        exit();
    }

    if (isset($_POST['title'], $_POST['resource_type']) && (isset($_FILES['resource_file']) || isset($_FILES['resourceFile']))) {
        $title = trim($_POST['title']);
        $resource_type = $_POST['resource_type'];
        $file = $_FILES['resource_file'] ?? $_FILES['resourceFile'];

        // Basic validation
        if (!in_array($resource_type, ['culinary', 'educational'], true)) {
            header("Location: {$redirect_url}?error=Invalid resource type.");
            exit();
        }
        if (empty($title)) {
            header("Location: {$redirect_url}?error=Title is required.");
            exit();
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errorMap = [
                UPLOAD_ERR_INI_SIZE => 'File exceeds the server upload_max_filesize limit.',
                UPLOAD_ERR_FORM_SIZE => 'File exceeds the form MAX_FILE_SIZE limit.',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder on the server.',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
                UPLOAD_ERR_EXTENSION => 'File upload stopped by a PHP extension.'
            ];
            $code = (int)$file['error'];
            $err = $errorMap[$code] ?? 'Unknown upload error.';
            $iniUpload = ini_get('upload_max_filesize');
            $iniPost = ini_get('post_max_size');
            $iniMaxExec = ini_get('max_execution_time');
            $iniMaxInput = ini_get('max_input_time');
            error_log("Upload error code {$code}: {$err} | ini: upload_max_filesize={$iniUpload}, post_max_size={$iniPost}, max_execution_time={$iniMaxExec}, max_input_time={$iniMaxInput}");
            header("Location: {$redirect_url}?error=" . rawurlencode($err . ' For large videos, max allowed is 500MB.'));
            exit();
        }

        // File type validation
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($file_extension, $allowed_types)) {
            header("Location: {$redirect_url}?error=Invalid file type.");
            exit();
        }

        // Determine max size based on type
        $max_size = in_array($file_extension, $video_types, true) ? $video_max_size : $base_max_size;

        // File size validation
        if ($file['size'] > $max_size) {
            $max_mb = round($max_size / (1024 * 1024));
            header("Location: {$redirect_url}?error=File size exceeds the {$max_mb}MB limit.");
            exit();
        }

        // Generate unique filename
        $new_filename = uniqid('', true) . '.' . $file_extension;
        $destination_fs = $upload_dir_fs . $new_filename;
        $destination_public = $upload_dir_public . $new_filename;

        // Ensure upload directory exists and is writable
        if (!is_dir($upload_dir_fs)) {
            mkdir($upload_dir_fs, 0775, true);
        }
        if (!is_writable($upload_dir_fs)) {
            error_log('Upload dir not writable: ' . $upload_dir_fs);
            header("Location: {$redirect_url}?error=Upload directory is not writable.");
            exit();
        }

        // Move the file
        if (!is_uploaded_file($file['tmp_name'])) {
            error_log('Invalid tmp upload file: ' . $file['tmp_name']);
            header("Location: {$redirect_url}?error=Invalid temporary upload file.");
            exit();
        }
        if (move_uploaded_file($file['tmp_name'], $destination_fs)) {
            @chmod($destination_fs, 0644);
            try {
                $pdo = getDB();
                $stmt = $pdo->prepare("INSERT INTO Resources (title, resource_type, file_url) VALUES (?, ?, ?)");
                $stmt->execute([$title, $resource_type, $destination_public]);

                header("Location: {$redirect_url}?success=File uploaded successfully.");
                exit();
            } catch (PDOException $e) {
                // If DB insert fails, delete the uploaded file
                if (is_file($destination_fs)) {
                    unlink($destination_fs);
                }
                error_log('Upload DB error: ' . $e->getMessage());
                header("Location: {$redirect_url}?error=Database error.");
                exit();
            }
        } else {
            error_log('move_uploaded_file failed to: ' . $destination_fs);
            header("Location: {$redirect_url}?error=Failed to move uploaded file. Please check folder permissions.");
            exit();
        }
    } else {
        header("Location: {$redirect_url}?error=Invalid request.");
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}
?>