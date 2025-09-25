<?php 
// Get the current page name
$currentPage = basename($_SERVER['PHP_SELF']);
?>
  <!-- Navigation - Jevelin Theme -->
    <nav class="navbar">
        <div class="navbar-container container">
            <a href="index.php" class="navbar-brand">FoodFusion</a>
            <ul class="navbar-nav">
                <li><a href="index.php" class="navbar-link <?php echo ($currentPage == 'index.php') ? 'active' : ''; ?>">Home</a></li>
                <li><a href="about.php" class="navbar-link <?php echo ($currentPage == 'about.php') ? 'active' : ''; ?>">About Us</a></li>
                <li><a href="recipes.php" class="navbar-link <?php echo ($currentPage == 'recipes.php') ? 'active' : ''; ?>">Recipes</a></li>
                <li><a href="community.php" class="navbar-link <?php echo ($currentPage == 'community.php') ? 'active' : ''; ?>">Community</a></li>
                <li><a href="contact.php" class="navbar-link <?php echo ($currentPage == 'contact.php') ? 'active' : ''; ?>">Contact</a></li>
                <li><a href="culinary-resources.php" class="navbar-link <?php echo ($currentPage == 'culinary-resources.php') ? 'active' : ''; ?>">Resources</a></li>
                <li><a href="educational-resources.php" class="navbar-link <?php echo ($currentPage == 'educational-resources.php') ? 'active' : ''; ?>">Education</a></li>
            </ul>
            
            <?php if ($user_logged_in): ?>
                <!-- Logged in user - Profile dropdown - Jevelin Style -->
                <div class="profile-dropdown">
                    <button class="btn btn-ghost profile-button" onclick="toggleProfileDropdown()" aria-expanded="false">
                        <div class="profile-avatar">
                            <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                        </div>
                        <span class="font-medium"><?php echo htmlspecialchars($user['first_name']); ?></span>
                        <i class="fas fa-chevron-down text-sm"></i>
                    </button>
                    <div class="dropdown-content card" id="profile-dropdown" style="display: none;">
                        <a href="profile.php" class="dropdown-item">
                            <i class="fas fa-user"></i>My Profile
                        </a>
                        <a href="my-recipes.php" class="dropdown-item">
                            <i class="fas fa-utensils"></i>My Recipes
                        </a>
                        <a href="favorites.php" class="dropdown-item">
                            <i class="fas fa-heart"></i>Favorites
                        </a>
                        <a href="settings.php" class="dropdown-item">
                            <i class="fas fa-cog"></i>Settings
                        </a>
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="auth/logout.php" id="logout-form" style="margin: 0;">
                            <a href="#" class="dropdown-item text-danger" onclick="document.getElementById('logout-form').submit(); return false;">
                                <i class="fas fa-sign-out-alt"></i>Logout
                            </a>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <!-- Not logged in - Auth buttons - Jevelin Style -->
                <div class="flex gap-3">
                    <a href="auth/login.php" class="btn btn-ghost">Login</a>
                    <a href="auth/register.php" class="btn btn-primary">Sign Up</a>
                </div>
            <?php endif; ?>
        </div>
    </nav>