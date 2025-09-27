<?php 
// Get the current page name
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!-- Navigation -->
<nav class="navbar" id="navbar">
    <div class="nav-container">
        <a href="index.php" class="nav-logo">
            <i class="fas fa-utensils" style="margin-right: 8px; color: var(--accent-color);"></i>
            FoodFusion
        </a>
        
        <ul class="nav-menu">
            <li><a href="index.php" class="nav-link <?php echo ($currentPage == 'index.php') ? 'active' : ''; ?>">Home</a></li>
            <li><a href="about.php" class="nav-link <?php echo ($currentPage == 'about.php') ? 'active' : ''; ?>">About</a></li>
            <li><a href="recipes.php" class="nav-link <?php echo ($currentPage == 'recipes.php') ? 'active' : ''; ?>">Recipes</a></li>
            <li><a href="community.php" class="nav-link <?php echo ($currentPage == 'community.php') ? 'active' : ''; ?>">Community</a></li>
            <li><a href="culinary-resources.php" class="nav-link <?php echo ($currentPage == 'culinary-resources.php') ? 'active' : ''; ?>">Resources</a></li>
            <li><a href="contact.php" class="nav-link <?php echo ($currentPage == 'contact.php') ? 'active' : ''; ?>">Contact</a></li>
        </ul>
        
        <?php if ($user_logged_in): ?>
            <!-- Logged in user - Profile dropdown -->
            <div class="profile-dropdown">
                <button class="profile-button" onclick="toggleProfileDropdown()" aria-expanded="false" aria-haspopup="true">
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
                        <button type="submit" class="dropdown-item" style="width: 100%; border: none; background: none; cursor: pointer;">
                            <i class="fas fa-sign-out-alt"></i>Logout
                        </button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- Not logged in - Auth buttons -->
            <div class="flex gap-3">
                <a href="auth/login.php" class="btn btn-ghost">Login</a>
                <a href="auth/register.php" class="btn btn-primary">Sign Up</a>
            </div>
        <?php endif; ?>
        
        <!-- Mobile menu button -->
        <button class="mobile-menu-btn hidden" id="mobile-menu-btn" onclick="toggleMobileMenu()" aria-label="Toggle mobile menu">
            <i class="fas fa-bars"></i>
        </button>
    </div>
    
    <!-- Mobile menu -->
    <div class="mobile-menu hidden" id="mobile-menu">
        <div class="mobile-menu-content">
            <a href="index.php" class="mobile-nav-link <?php echo ($currentPage == 'index.php') ? 'active' : ''; ?>">Home</a>
            <a href="about.php" class="mobile-nav-link <?php echo ($currentPage == 'about.php') ? 'active' : ''; ?>">About</a>
            <a href="recipes.php" class="mobile-nav-link <?php echo ($currentPage == 'recipes.php') ? 'active' : ''; ?>">Recipes</a>
            <a href="community.php" class="mobile-nav-link <?php echo ($currentPage == 'community.php') ? 'active' : ''; ?>">Community</a>
            <a href="culinary-resources.php" class="mobile-nav-link <?php echo ($currentPage == 'culinary-resources.php') ? 'active' : ''; ?>">Resources</a>
            <a href="contact.php" class="mobile-nav-link <?php echo ($currentPage == 'contact.php') ? 'active' : ''; ?>">Contact</a>
            
            <?php if (!$user_logged_in): ?>
                <div class="mobile-auth-buttons">
                    <a href="auth/login.php" class="btn btn-ghost">Login</a>
                    <a href="auth/register.php" class="btn btn-primary">Sign Up</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<style>
/* Mobile Menu Styles */
.mobile-menu-btn {
    display: none;
    background: none;
    border: none;
    font-size: var(--text-xl);
    color: var(--text-primary);
    cursor: pointer;
    padding: var(--space-2);
    border-radius: var(--radius-md);
    transition: var(--transition-fast);
}

.mobile-menu-btn:hover {
    background-color: var(--bg-secondary);
    color: var(--accent-color);
}

.mobile-menu {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background-color: var(--white);
    border-top: 1px solid var(--border-light);
    box-shadow: 0 4px 20px var(--shadow-medium);
    transform: translateY(-100%);
    opacity: 0;
    visibility: hidden;
    transition: var(--transition-normal);
}

.mobile-menu.show {
    transform: translateY(0);
    opacity: 1;
    visibility: visible;
}

.mobile-menu-content {
    padding: var(--space-4);
    display: flex;
    flex-direction: column;
    gap: var(--space-2);
}

.mobile-nav-link {
    display: block;
    padding: var(--space-3) var(--space-4);
    color: var(--text-primary);
    text-decoration: none;
    border-radius: var(--radius-md);
    transition: var(--transition-fast);
    font-weight: 500;
}

.mobile-nav-link:hover,
.mobile-nav-link.active {
    background-color: var(--bg-secondary);
    color: var(--accent-color);
}

.mobile-auth-buttons {
    margin-top: var(--space-4);
    padding-top: var(--space-4);
    border-top: 1px solid var(--border-light);
    display: flex;
    flex-direction: column;
    gap: var(--space-2);
}

@media (max-width: 768px) {
    .nav-menu {
        display: none;
    }
    
    .mobile-menu-btn {
        display: block;
    }
    
    .flex.gap-3 {
        display: none;
    }
}
</style>

<script>
// Navbar scroll effect
window.addEventListener('scroll', function() {
    const navbar = document.getElementById('navbar');
    if (window.scrollY > 50) {
        navbar.classList.add('scrolled');
    } else {
        navbar.classList.remove('scrolled');
    }
});

// Profile dropdown functionality
function toggleProfileDropdown() {
    const dropdown = document.getElementById('profile-dropdown');
    const button = document.querySelector('.profile-button');
    const isOpen = dropdown.classList.contains('show');
    
    // Close all dropdowns
    document.querySelectorAll('.dropdown-content').forEach(dd => dd.classList.remove('show'));
    
    // Toggle current dropdown
    if (!isOpen) {
        dropdown.classList.add('show');
        button.setAttribute('aria-expanded', 'true');
    } else {
        button.setAttribute('aria-expanded', 'false');
    }
}

// Mobile menu functionality
function toggleMobileMenu() {
    const mobileMenu = document.getElementById('mobile-menu');
    const isOpen = mobileMenu.classList.contains('show');
    
    if (isOpen) {
        mobileMenu.classList.remove('show');
    } else {
        mobileMenu.classList.add('show');
    }
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('.profile-dropdown')) {
        document.querySelectorAll('.dropdown-content').forEach(dd => dd.classList.remove('show'));
        document.querySelectorAll('.profile-button').forEach(btn => btn.setAttribute('aria-expanded', 'false'));
    }
    
    if (!e.target.closest('.mobile-menu-btn') && !e.target.closest('.mobile-menu')) {
        document.getElementById('mobile-menu').classList.remove('show');
    }
});

// Close mobile menu on window resize
window.addEventListener('resize', function() {
    if (window.innerWidth > 768) {
        document.getElementById('mobile-menu').classList.remove('show');
    }
});
</script>