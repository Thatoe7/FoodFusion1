<?php 
// Get the current page name for active navigation
$currentPage = basename($_SERVER['PHP_SELF']);

// Ensure we have user session data
if (!isset($user_logged_in)) {
    $user_logged_in = false;
    $user = null;
}
?>
  <!-- Universal Navigation Header -->
    <nav class="navbar" id="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">FoodFusion</a>
            
            <!-- Desktop Navigation -->
            <ul class="nav-menu">
                <li><a href="index.php" class="nav-link <?php echo ($currentPage == 'index.php') ? 'active' : ''; ?>">Home</a></li>
                <li><a href="about.php" class="nav-link <?php echo ($currentPage == 'about.php') ? 'active' : ''; ?>">About</a></li>
                <li><a href="recipes.php" class="nav-link <?php echo ($currentPage == 'recipes.php') ? 'active' : ''; ?>">Recipes</a></li>
                <li><a href="community.php" class="nav-link <?php echo ($currentPage == 'community.php') ? 'active' : ''; ?>">Community</a></li>
                <li><a href="contact.php" class="nav-link <?php echo ($currentPage == 'contact.php') ? 'active' : ''; ?>">Contact</a></li>
                <li><a href="culinary-resources.php" class="nav-link <?php echo ($currentPage == 'culinary-resources.php') ? 'active' : ''; ?>">Resources</a></li>
                <li><a href="educational-resources.php" class="nav-link <?php echo ($currentPage == 'educational-resources.php') ? 'active' : ''; ?>">Education</a></li>
            </ul>
            
            <div class="auth-buttons">
                <!-- Theme Toggle -->
                <div class="theme-toggle-wrapper">
                    <button class="theme-toggle" id="theme-toggle" aria-label="Toggle theme">
                        <i class="fas fa-sun theme-icon sun"></i>
                        <i class="fas fa-moon theme-icon moon"></i>
                    </button>
                </div>
                
                <?php if ($user_logged_in): ?>
                    <!-- Logged in user - Profile dropdown -->
                    <div class="profile-dropdown">
                        <button class="profile-button" onclick="toggleProfileDropdown()" aria-expanded="false">
                            <div class="profile-avatar">
                                <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                            </div>
                            <span><?php echo htmlspecialchars($user['first_name']); ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="dropdown-content" id="profile-dropdown">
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
                                <button type="submit" class="dropdown-item">
                                    <i class="fas fa-sign-out-alt"></i>Logout
                                </button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Not logged in - Auth buttons -->
                    <a href="auth/login.php" class="btn btn-secondary">Login</a>
                    <a href="auth/register.php" class="btn btn-primary">Sign Up</a>
                <?php endif; ?>
                
                <!-- Mobile Menu Toggle -->
                <button class="mobile-nav-toggle" id="mobile-nav-toggle" aria-label="Toggle navigation">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
        
        <!-- Mobile Navigation Menu -->
        <div class="mobile-nav-menu" id="mobile-nav-menu">
            <div class="mobile-nav-links">
                <a href="index.php" class="nav-link <?php echo ($currentPage == 'index.php') ? 'active' : ''; ?>">Home</a>
                <a href="about.php" class="nav-link <?php echo ($currentPage == 'about.php') ? 'active' : ''; ?>">About</a>
                <a href="recipes.php" class="nav-link <?php echo ($currentPage == 'recipes.php') ? 'active' : ''; ?>">Recipes</a>
                <a href="community.php" class="nav-link <?php echo ($currentPage == 'community.php') ? 'active' : ''; ?>">Community</a>
                <a href="contact.php" class="nav-link <?php echo ($currentPage == 'contact.php') ? 'active' : ''; ?>">Contact</a>
                <a href="culinary-resources.php" class="nav-link <?php echo ($currentPage == 'culinary-resources.php') ? 'active' : ''; ?>">Resources</a>
                <a href="educational-resources.php" class="nav-link <?php echo ($currentPage == 'educational-resources.php') ? 'active' : ''; ?>">Education</a>
            </div>
            
            <?php if (!$user_logged_in): ?>
            <div class="mobile-auth-buttons">
                <a href="auth/login.php" class="btn btn-secondary">Login</a>
                <a href="auth/register.php" class="btn btn-primary">Sign Up</a>
            </div>
            <?php endif; ?>
        </div>
    </nav>