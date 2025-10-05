<?php
require_once '../includes/session.php';
require_once '../includes/db_connect.php';

// Check if user is admin or moderator
if (!isLoggedIn() || !in_array((getCurrentUser()['role'] ?? ''), ['admin', 'moderator'])) {
    $_SESSION['error'] = 'You do not have permission to create events.';
    header('Location: ../index.php#events');
    exit;
}

$pdo = getDB();
$user = getCurrentUser();
$user_logged_in = isLoggedIn();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Validate required fields
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $full_description = trim($_POST['full_description'] ?? '');
    $event_date = $_POST['event_date'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $max_participants = (int)($_POST['max_participants'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    
    if (empty($title)) $errors[] = 'Event title is required';
    if (empty($description)) $errors[] = 'Short description is required';
    if (empty($event_date)) $errors[] = 'Event date is required';
    if (empty($location)) $errors[] = 'Location is required';
    
    // Validate date is in future
    if (!empty($event_date) && strtotime($event_date) < strtotime('today')) {
        $errors[] = 'Event date must be in the future';
    }
    
    // Generate slug from title
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
    $slug = $slug . '-' . uniqid();
    
    // Handle image upload
    $image_url = '';
    if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['event_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed)) {
            $errors[] = 'Invalid image format. Allowed: JPG, PNG, GIF, WEBP';
        } else {
            $upload_dir = '../uploads/events/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['event_image']['tmp_name'], $upload_path)) {
                $image_url = 'uploads/events/' . $new_filename;
            } else {
                $errors[] = 'Failed to upload image';
            }
        }
    }
    
    // If no errors, insert into database
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO Events (
                    user_id, title, slug, description, full_description,
                    event_date, start_time, end_time, location,
                    max_participants, price, image_url, is_active
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1
                )
            ");
            
            $stmt->execute([
                $user['user_id'],
                $title,
                $slug,
                $description,
                $full_description,
                $event_date,
                $start_time ?: null,
                $end_time ?: null,
                $location,
                $max_participants > 0 ? $max_participants : null,
                $price,
                $image_url ?: null
            ]);
            
            $_SESSION['success'] = 'Event created successfully!';
            header('Location: ../index.php#events');
            exit;
            
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Event - FoodFusion</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/header.css">
    <style>
        :root {
            --primary: #1C1C1C;
            --secondary: #2d2d2d;
            --light: #f5f6fa;
            --dark: #1a1d29;
            --gray: #6b7280;
            --accent: #6C5CE7;
            --accent-light: #A29BFE;
            --card-radius: 15px;
            --transition: all 0.3s ease;
            --success-color: #55da5c;
            --error-color: #e74c3c;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Inter', sans-serif; 
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: var(--light); 
            line-height: 1.6;
            overflow-x: hidden;
        }
        
        .container {
            max-width: 900px;
            margin: 120px auto 60px;
            padding: 0 2rem;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .page-header h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 8px rgba(0,0,0,0.5);
        }
        
        .page-header p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.1rem;
        }
        
        .form-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius);
            padding: 2.5rem;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--light);
        }
        
        .form-group label .required {
            color: var(--error-color);
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 0.875rem 1rem;
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            font-size: 1rem;
            font-family: inherit;
            transition: var(--transition);
            color: var(--light);
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(108, 92, 231, 0.2);
            background: rgba(255, 255, 255, 0.15);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-group small {
            display: block;
            margin-top: 0.5rem;
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.875rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        
        .image-upload {
            border: 2px dashed rgba(255, 255, 255, 0.3);
            border-radius: 8px;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.05);
        }
        
        .image-upload:hover {
            border-color: var(--accent);
            background: rgba(108, 92, 231, 0.1);
        }
        
        .image-upload input[type="file"] {
            display: none;
        }
        
        .image-preview {
            margin-top: 1rem;
            display: none;
        }
        
        .image-preview img {
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.1);
        }
        
        .alert {
            padding: 1rem 1.25rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            background: rgba(255, 255, 255, 0.1);
            border-left: 4px solid var(--error-color);
        }
        
        .alert ul {
            margin: 0.5rem 0 0 1.5rem;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .btn {
            padding: 12px 28px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: none;
            font-size: 1rem;
        }
        
        .btn-primary {
            background-color: rgba(108, 92, 231, 0.8);
            backdrop-filter: blur(1px);
            color: var(--light);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .btn-primary:hover {
            background-color: rgba(108, 92, 231, 0.9);
            backdrop-filter: blur(10px);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4);
        }
        
        .btn-secondary {
            background: transparent;
            color: var(--light);
            border: 2px solid rgba(255, 255, 255, 0.3);
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--light);
            transform: translateY(-2px);
        }
        
        @media (max-width: 768px) {
            .container {
                margin-top: 100px;
                padding: 0 1rem;
            }
            
            .form-card {
                padding: 1.5rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column-reverse;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <?php require_once '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Create New Event</h1>
            <p>Share an exciting culinary experience with the community</p>
        </div>
        
        <?php if (!empty($errors)): ?>
        <div class="alert">
            <strong><i class="fas fa-exclamation-circle"></i> Please fix the following errors:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo h($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" class="form-card">
            <div class="form-group">
                <label for="title">Event Title <span class="required">*</span></label>
                <input type="text" id="title" name="title" required 
                       value="<?php echo h($_POST['title'] ?? ''); ?>"
                       placeholder="e.g., Italian Pasta Making Workshop">
                <small>A clear, descriptive title for your event</small>
            </div>
            
            <div class="form-group">
                <label for="description">Short Description <span class="required">*</span></label>
                <textarea id="description" name="description" required 
                          placeholder="Brief overview of the event (shown in cards)"><?php echo h($_POST['description'] ?? ''); ?></textarea>
                <small>A brief summary (100-200 characters recommended)</small>
            </div>
            
            <div class="form-group">
                <label for="full_description">Full Description</label>
                <textarea id="full_description" name="full_description" rows="6"
                          placeholder="Detailed information about the event, what participants will learn, requirements, etc."><?php echo h($_POST['full_description'] ?? ''); ?></textarea>
                <small>Detailed event information shown in the modal</small>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="event_date">Event Date <span class="required">*</span></label>
                    <input type="date" id="event_date" name="event_date" required
                           value="<?php echo h($_POST['event_date'] ?? ''); ?>"
                           min="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="location">Location <span class="required">*</span></label>
                    <input type="text" id="location" name="location" required
                           value="<?php echo h($_POST['location'] ?? ''); ?>"
                           placeholder="e.g., Culinary Studio, Downtown">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="start_time">Start Time</label>
                    <input type="time" id="start_time" name="start_time"
                           value="<?php echo h($_POST['start_time'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="end_time">End Time</label>
                    <input type="time" id="end_time" name="end_time"
                           value="<?php echo h($_POST['end_time'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="max_participants">Max Participants</label>
                    <input type="number" id="max_participants" name="max_participants" min="0"
                           value="<?php echo h($_POST['max_participants'] ?? ''); ?>"
                           placeholder="Leave blank for unlimited">
                    <small>Optional capacity limit</small>
                </div>
                
                <div class="form-group">
                    <label for="price">Price ($)</label>
                    <input type="number" id="price" name="price" min="0" step="0.01"
                           value="<?php echo h($_POST['price'] ?? '0'); ?>"
                           placeholder="0.00">
                    <small>Set to 0 for free events</small>
                </div>
            </div>
            
            <div class="form-group">
                <label>Event Image</label>
                <div class="image-upload" onclick="document.getElementById('event_image').click()">
                    <i class="fas fa-cloud-upload-alt" style="font-size: 2.5rem; color: var(--accent); margin-bottom: 0.5rem;"></i>
                    <p><strong>Click to upload</strong> or drag and drop</p>
                    <small>PNG, JPG, GIF or WEBP (MAX. 5MB)</small>
                    <input type="file" id="event_image" name="event_image" accept="image/*">
                </div>
                <div class="image-preview" id="image-preview">
                    <img id="preview-img" src="" alt="Preview">
                </div>
            </div>
            
            <div class="form-actions">
                <a href="../index.php#events" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-check"></i> Create Event
                </button>
            </div>
        </form>
    </div>
    
    <script>
        // Image preview
        document.getElementById('event_image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('preview-img').src = e.target.result;
                    document.getElementById('image-preview').style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Validate end time is after start time
        document.getElementById('end_time').addEventListener('change', function() {
            const startTime = document.getElementById('start_time').value;
            const endTime = this.value;
            
            if (startTime && endTime && endTime <= startTime) {
                alert('End time must be after start time');
                this.value = '';
            }
        });

        // Drag and drop functionality
        const imageUpload = document.querySelector('.image-upload');
        
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            imageUpload.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            imageUpload.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            imageUpload.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight() {
            imageUpload.style.borderColor = 'var(--accent)';
            imageUpload.style.background = 'rgba(108, 92, 231, 0.2)';
        }
        
        function unhighlight() {
            imageUpload.style.borderColor = 'rgba(255, 255, 255, 0.3)';
            imageUpload.style.background = 'rgba(255, 255, 255, 0.05)';
        }
        
        imageUpload.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            document.getElementById('event_image').files = files;
            
            // Trigger change event
            const event = new Event('change');
            document.getElementById('event_image').dispatchEvent(event);
        }
    </script>
</body>
</html>