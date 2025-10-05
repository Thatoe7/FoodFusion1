<?php
require_once '../includes/session.php';
require_once '../includes/db_connect.php';

// Access control
if (!isLoggedIn() || !in_array((getCurrentUser()['role'] ?? ''), ['admin', 'moderator'])) {
	$_SESSION['error'] = 'You do not have permission to edit events.';
	header('Location: ../event-details.php');
	exit;
}

$pdo = getDB();
$user = getCurrentUser();
$user_logged_in = isLoggedIn();
$event_id = (int)($_GET['id'] ?? 0);

if ($event_id <= 0) {
	$_SESSION['error'] = 'Invalid event ID.';
	header('Location: ../event-details.php');
	exit;
}

// Fetch existing event
$stmt = $pdo->prepare('SELECT * FROM Events WHERE event_id = ?');
$stmt->execute([$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$event) {
	$_SESSION['error'] = 'Event not found.';
	header('Location: ../event-details.php');
	exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!checkCSRFToken()) {
		$errors[] = 'Invalid request token.';
	} else {
		$title = trim($_POST['title'] ?? '');
		$description = trim($_POST['description'] ?? '');
		$full_description = trim($_POST['full_description'] ?? '');
		$event_date = $_POST['event_date'] ?? '';
		$start_time = $_POST['start_time'] ?? '';
		$end_time = $_POST['end_time'] ?? '';
		$location = trim($_POST['location'] ?? '');
		$max_participants = (int)($_POST['max_participants'] ?? 0);
		$price = (float)($_POST['price'] ?? 0);
		$image_url = $event['image_url'];
		
		if ($title === '') $errors[] = 'Event title is required';
		if ($description === '') $errors[] = 'Short description is required';
		if ($event_date === '') $errors[] = 'Event date is required';
		if ($location === '') $errors[] = 'Location is required';
		if (!empty($event_date) && strtotime($event_date) < strtotime('today')) {
			$errors[] = 'Event date must be in the future';
		}
		
		// Handle new image upload (optional)
		if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] === 0) {
			$allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
			$ext = strtolower(pathinfo($_FILES['event_image']['name'], PATHINFO_EXTENSION));
			if (!in_array($ext, $allowed)) {
				$errors[] = 'Invalid image format. Allowed: JPG, PNG, GIF, WEBP';
			} else {
				$upload_dir = '../uploads/events/';
				if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
				$new_filename = uniqid() . '.' . $ext;
				$upload_path = $upload_dir . $new_filename;
				if (move_uploaded_file($_FILES['event_image']['tmp_name'], $upload_path)) {
					$image_url = 'uploads/events/' . $new_filename;
				}
			}
		}
		
		if (empty($errors)) {
			$stmt = $pdo->prepare('UPDATE Events SET title=?, description=?, full_description=?, event_date=?, start_time=?, end_time=?, location=?, max_participants=?, price=?, image_url=? WHERE event_id=?');
			$stmt->execute([
				$title,
				$description,
				$full_description,
				$event_date,
				$start_time ?: null,
				$end_time ?: null,
				$location,
				$max_participants > 0 ? $max_participants : null,
				$price,
				$image_url ?: null,
				$event_id
			]);
			$_SESSION['success'] = 'Event updated successfully!';
			header('Location: ../event-details.php');
			exit;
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
	<title>Edit Event - FoodFusion</title>
	<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
	<link rel="stylesheet" href="../assets/css/header.css">
	<style>
		:root { --primary-bg:#FAFBFC; --primary-text:#2C3E50; --secondary-text:#7F8C8D; --accent-color:#6C5CE7; --hover-color:#A29BFE; --divider-color:#E0E0E0; }
		* { margin:0; padding:0; box-sizing:border-box; }
		body { font-family:'Inter', sans-serif; background:var(--primary-bg); color:var(--primary-text); }
		.container { max-width:900px; margin:120px auto 60px; padding:0 2rem; }
		.form-card { background:#fff; border-radius:16px; padding:2.5rem; box-shadow:0 4px 24px rgba(0,0,0,0.06); }
		.form-group { margin-bottom:1.5rem; }
		.form-group label { display:block; font-weight:600; margin-bottom:0.5rem; }
		.form-group input, .form-group textarea { width:100%; padding:0.875rem 1rem; border:2px solid var(--divider-color); border-radius:8px; font-size:1rem; }
		.form-row { display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; }
		.actions { display:flex; gap:0.75rem; margin-top:1rem; }
		.btn { padding:0.875rem 1.25rem; border-radius:8px; border:2px solid transparent; cursor:pointer; font-weight:600; }
		.btn-primary { background:var(--accent-color); color:#fff; }
		.btn-primary:hover { background:var(--hover-color); }
		.btn-secondary { background:#fff; border-color:var(--divider-color); }
	</style>
</head>
<body>
	<?php require_once '../includes/header.php'; ?>
	<div class="container">
		<h1 style="margin-bottom:1rem;">Edit Event</h1>
		<?php if (!empty($errors)): ?>
			<div class="alert alert-error" style="color:#e74c3c; margin-bottom:1rem;">
				<?php echo implode('<br>', array_map('h', $errors)); ?>
			</div>
		<?php endif; ?>
		<div class="form-card">
			<form method="POST" enctype="multipart/form-data">
				<input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
				<div class="form-group">
					<label>Title</label>
					<input type="text" name="title" value="<?php echo h($event['title']); ?>" required>
				</div>
				<div class="form-group">
					<label>Short Description</label>
					<textarea name="description" rows="3" required><?php echo h($event['description']); ?></textarea>
				</div>
				<div class="form-group">
					<label>Full Description</label>
					<textarea name="full_description" rows="6"><?php echo h($event['full_description']); ?></textarea>
				</div>
				<div class="form-row">
					<div class="form-group">
						<label>Date</label>
						<input type="date" name="event_date" value="<?php echo h($event['event_date']); ?>" required>
					</div>
					<div class="form-group">
						<label>Start Time</label>
						<input type="time" name="start_time" value="<?php echo h($event['start_time']); ?>">
					</div>
				</div>
				<div class="form-row">
					<div class="form-group">
						<label>End Time</label>
						<input type="time" name="end_time" value="<?php echo h($event['end_time']); ?>">
					</div>
					<div class="form-group">
						<label>Location</label>
						<input type="text" name="location" value="<?php echo h($event['location']); ?>" required>
					</div>
				</div>
				<div class="form-row">
					<div class="form-group">
						<label>Max Participants</label>
						<input type="number" name="max_participants" value="<?php echo h((string)($event['max_participants'] ?? '')); ?>" min="0">
					</div>
					<div class="form-group">
						<label>Price (USD)</label>
						<input type="number" name="price" value="<?php echo h((string)$event['price']); ?>" step="0.01" min="0">
					</div>
				</div>
				<div class="form-group">
					<label>Event Image (optional)</label>
					<input type="file" name="event_image" accept="image/*">
					<?php if (!empty($event['image_url'])): ?>
						<div style="margin-top:0.5rem;">
							<img src="<?php echo h('../' . $event['image_url']); ?>" alt="Current image" style="max-width:200px; border-radius:8px;">
						</div>
					<?php endif; ?>
				</div>
				<div class="actions">
					<button class="btn btn-secondary" type="button" onclick="location.href='../event-details.php'">Cancel</button>
					<button class="btn btn-primary" type="submit">Save Changes</button>
				</div>
			</form>
		</div>
	</div>
    <script src= "assets/js/dropdown.js"></script>

</body>
</html> 