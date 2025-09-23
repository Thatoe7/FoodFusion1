<?php
require_once 'includes/session.php';

if (!isLoggedIn()) {
    header("Location: auth/login.php?redirect=profile.php");
    exit;
}

$user = getCurrentUser(); // contains user_id, first_name, last_name, email, etc.
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Profile</title>
</head>
<body>
    <h1>Welcome, <?= htmlspecialchars($user['first_name']) ?>!</h1>
    <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
    <p><strong>Role:</strong> <?= htmlspecialchars($user['role']) ?></p>

    <a href="settings.php">Edit Settings</a> | 
    <a href="auth/logout.php">Logout</a>
</body>
</html>
