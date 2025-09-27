<?php
require_once 'includes/session.php';

if (!isLoggedIn()) {
    header("Location: auth/login.php?redirect=favorites.php");
    exit;
}

require_once 'includes/db_connect.php';

$user_id = $_SESSION['user_id'];
$pdo = getDB();

// Fetch favorite recipes for the user
$stmt = $pdo->prepare(
    "SELECT r.recipe_id, r.title, r.description, r.slug, r.image_url 
     FROM Recipes r
     JOIN Recipe_Favorites rf ON r.recipe_id = rf.recipe_id
     WHERE rf.user_id = ?"
);
$stmt->execute([$user_id]);
$recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Favorites</title>
</head>
<body>
    <h1>My Favorites</h1>
    <a href="recipes.php">Find New Recipes</a>
    <ul>
        <?php if (empty($recipes)): ?>
            <p>You haven't favorited any recipes yet.</p>
        <?php else: ?>
            <?php foreach ($recipes as $r): ?>
                <li>
                    <a href="recipe-detail.php?slug=<?= urlencode($r['slug']) ?>"><strong><?= htmlspecialchars($r['title']) ?></strong></a><br>
                    <?= htmlspecialchars($r['description']) ?>
                </li>
            <?php endforeach; ?>
        <?php endif; ?>
    </ul>
</body>
</html>
