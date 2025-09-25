<?php
require_once 'includes/session.php';
require_once 'includes/db_connect.php';

if (!isLoggedIn()) {
    header("Location: auth/login.php?redirect=favorites.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$pdo = getDB();

// Fetch favorite recipes (normalized)
$stmt = $pdo->prepare(
    "SELECT r.recipe_id, r.title, r.description, r.image_url
     FROM Recipes r
     JOIN Recipe_Favorites rf ON r.recipe_id = rf.recipe_id
     WHERE rf.user_id = ?
     ORDER BY rf.created_at DESC"
);
$stmt->execute([$user_id]);
$recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Favorites - FoodFusion</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/theme.css">
    <style>
        .favorites-container{max-width:1200px;margin:0 auto;padding:100px 24px 40px}
        .fav-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:24px}
        .fav-card{background:#fff;border-radius:16px;box-shadow:var(--shadow);overflow:hidden;border:1px solid rgba(0,0,0,.06)}
        .fav-img{height:200px;object-fit:cover;width:100%}
        .fav-content{padding:18px}
        .empty{padding:60px;text-align:center;background:#f8f9fa;border-radius:16px}
    </style>
    </head>
<body>
    <?php require_once 'includes/header.php'; ?>
    <main class="favorites-container">
        <h1 style="font-family:'Poppins',sans-serif;margin-bottom:12px;">My Favorites</h1>
        <p style="color:var(--color-muted);margin-bottom:24px;">Your saved recipes in one place.</p>
        <?php if (empty($recipes)): ?>
            <div class="empty">
                <p>You haven't favorited any recipes yet.</p>
                <div style="margin-top:12px;"><a class="btn btn-primary" href="recipes.php">Find New Recipes</a></div>
            </div>
        <?php else: ?>
            <div class="fav-grid">
                <?php foreach ($recipes as $r): ?>
                    <article class="fav-card" onclick="location.href='recipe-detail.php?id=<?= (int)$r['recipe_id'] ?>'" role="button" tabindex="0">
                        <?php if (!empty($r['image_url'])): ?>
                            <img class="fav-img" src="<?= htmlspecialchars($r['image_url']) ?>" alt="<?= htmlspecialchars($r['title']) ?>">
                        <?php else: ?>
                            <div class="fav-img" style="background:linear-gradient(45deg,var(--color-accent),#ffa270);"></div>
                        <?php endif; ?>
                        <div class="fav-content">
                            <h3 style="font-family:'Poppins',sans-serif;"><?= htmlspecialchars($r['title']) ?></h3>
                            <p style="color:var(--color-muted);margin-top:6px;"><?= htmlspecialchars($r['description']) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
