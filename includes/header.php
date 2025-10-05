<?php 
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db_connect.php';
// Get the current page name
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!-- Navigation -->
<nav class="navbar">
    <div class="nav-container">
        <a href="<?php echo url('index.php'); ?>" class="logo">FoodFusion</a>
        
        <button class="mobile-menu-toggle" id="mobileMenuToggle">
            <i class="fas fa-bars"></i>
        </button>
        
        <ul class="nav-menu" id="navMenu">
            <li><a href="<?php echo url('index.php'); ?>" class="nav-link <?php echo ($currentPage == 'index.php') ? 'active' : ''; ?>">Home</a></li>
            <li><a href="<?php echo url('about.php'); ?>" class="nav-link <?php echo ($currentPage == 'about.php') ? 'active' : ''; ?>">About Us</a></li>
            <li><a href="<?php echo url('recipes.php'); ?>" class="nav-link <?php echo ($currentPage == 'recipes.php') ? 'active' : ''; ?>">Recipes</a></li>
            <li><a href="<?php echo url('community.php'); ?>" class="nav-link <?php echo ($currentPage == 'community.php') ? 'active' : ''; ?>">Community</a></li>
            <li><a href="<?php echo url('contact.php'); ?>" class="nav-link <?php echo ($currentPage == 'contact.php') ? 'active' : ''; ?>">Contact</a></li>
            <li><a href="<?php echo url('culinary-resources.php'); ?>" class="nav-link <?php echo ($currentPage == 'culinary-resources.php') ? 'active' : ''; ?>">Resources</a></li>
            <li><a href="<?php echo url('educational-resources.php'); ?>" class="nav-link <?php echo ($currentPage == 'educational-resources.php') ? 'active' : ''; ?>">Education</a></li>
        </ul>
        
        <?php if ($user_logged_in): ?>
            <!-- Logged in user - Profile dropdown -->
            <div class="profile-dropdown">
                <button class="profile-button" onclick="toggleProfileDropdown()">
                    <div class="profile-avatar">
                        <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                    </div>
                    <span><?php echo htmlspecialchars($user['first_name']); ?></span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="dropdown-content" id="profile-dropdown">
                    <a href="<?php echo url('profile.php'); ?>" class="dropdown-item">
                        <i class="fas fa-user"></i>My Profile
                    </a>
                    <a href="<?php echo url('my-recipes.php'); ?>" class="dropdown-item">
                        <i class="fas fa-utensils"></i>My Recipes
                    </a>
                    <a href="<?php echo url('favorites.php'); ?>" class="dropdown-item">
                        <i class="fas fa-heart"></i>Favorites
                    </a>
                    <a href="<?php echo url('settings.php'); ?>" class="dropdown-item">
                        <i class="fas fa-cog"></i>Settings
                    </a>
                    <div class="dropdown-divider"></div>
                    <form method="POST" action="<?php echo url('auth/logout.php'); ?>" id="logout-form" style="margin: 0;">
                        <a href="#" class="dropdown-item" onclick="document.getElementById('logout-form').submit(); return false;">
                            <i class="fas fa-sign-out-alt"></i>Logout
                        </a>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- Not logged in - Auth buttons -->
            <div class="auth-buttons">
                <a href="<?php echo url('auth/login.php'); ?>" class="auth-btn auth-btn-outline">
                    <i class="fas fa-sign-in-alt"></i>Login
                </a>
                <a href="<?php echo url('auth/register.php'); ?>" class="auth-btn auth-btn-primary">
                    <i class="fas fa-user-plus"></i>Sign Up
                </a>
            </div>
        <?php endif; ?>
    </div>
</nav>

<script>
// Mobile menu toggle
document.getElementById('mobileMenuToggle').addEventListener('click', function() {
    document.getElementById('navMenu').classList.toggle('active');
});

// Close mobile menu when clicking outside
document.addEventListener('click', function(e) {
    const navMenu = document.getElementById('navMenu');
    const mobileToggle = document.getElementById('mobileMenuToggle');
    
    if (!navMenu.contains(e.target) && !mobileToggle.contains(e.target)) {
        navMenu.classList.remove('active');
    }
});

// Navbar scroll effect
window.addEventListener('scroll', function() {
    const navbar = document.querySelector('.navbar');
    if (window.scrollY > 50) {
        navbar.classList.add('scrolled');
    } else {
        navbar.classList.remove('scrolled');
    }
});
</script>
<script src="../assets/js/dropdown.js"></script>