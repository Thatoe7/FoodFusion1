<?php
require_once 'includes/session.php';

if (!isLoggedIn()) {
    header("Location: auth/login.php?redirect=settings.php");
    exit;
}

$user = getCurrentUser();
$success = '';

// Example update handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'includes/db_connect.php';

    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $pdo = getDB();

    $stmt = $pdo->prepare("UPDATE Users SET first_name = ?, last_name = ? WHERE user_id = ?");
    $stmt->execute([$first_name, $last_name, $user['user_id']]);

    // Refresh session
    $user['first_name'] = $first_name;
    $user['last_name'] = $last_name;
    loginUser($user);

    $success = "Profile updated successfully.";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Settings</title>
</head>
<body>
    <h1>Account Settings</h1>
    <?php if (!empty($success)) echo "<p style='color:green;'>$success</p>"; ?>
    
    <form method="post">
        <label>First Name: <input type="text" name="first_name" value="<?= htmlspecialchars($user['first_name']) ?>"></label><br>
        <label>Last Name: <input type="text" name="last_name" value="<?= htmlspecialchars($user['last_name']) ?>"></label><br>
        <button type="submit">Save Changes</button>
    </form>
</body>
</html>
