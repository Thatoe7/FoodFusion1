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
    "SELECT r.recipe_id, r.title, r.description 
     FROM Recipes r
     JOIN UserFavorites uf ON r.recipe_id = uf.recipe_id
     WHERE uf.user_id = ?"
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
                    <strong><?= htmlspecialchars($r['title']) ?></strong><br>
                    <?= htmlspecialchars($r['description']) ?>
                </li>
            <?php endforeach; ?>
        <?php endif; ?>
    </ul>
</body>
</html>
