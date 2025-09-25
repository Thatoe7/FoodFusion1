<?php
require_once 'includes/session.php'; // starts session + security
require_once 'includes/db_connect.php';
date_default_timezone_set('Asia/Yangon');

$pdo = getDB();

$pdo = getDB();

$user = getCurrentUser();
$user_logged_in = isLoggedIn();

// One-time welcome
$show_welcome = $_SESSION['show_welcome'] ?? false;
if ($show_welcome) {
    unset($_SESSION['show_welcome']);
}

// Helpers
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function excerpt($text, $len = 160) {
    $t = trim(strip_tags((string)$text));
    return mb_strlen($t) > $len ? mb_substr($t, 0, $len) . '…' : $t;
}
function time_ago($ts) {
    $dt = new DateTime(is_numeric($ts) ? '@'.$ts : $ts);
    $diff = (new DateTime())->getTimestamp() - $dt->getTimestamp();
    if ($diff < 60) return $diff . 's ago';
    if ($diff < 3600) return floor($diff/60) . 'm ago';
    if ($diff < 86400) return floor($diff/3600) . 'h ago';
    if ($diff < 7*86400) return floor($diff/86400) . 'd ago';
    return $dt->format('M j, Y');
}
function total_minutes($prep, $cook) {
    $p = (int)$prep; $c = (int)$cook;
    return max(0, $p + $c);
}

// Fetch dynamic content
try {
    // Featured recipes (latest)
    $stmt = $pdo->query("
        SELECT recipe_id, title, description, image_url, cuisine_type, dietary_type, difficulty, servings, prep_time, cook_time, created_at
        FROM Recipes
        ORDER BY created_at DESC
        LIMIT 6
    ");
    $featuredRecipes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Upcoming events
    $stmt = $pdo->prepare("
        SELECT event_id, title, description, event_date, image_url
        FROM Events
        WHERE event_date >= CURDATE()
        ORDER BY event_date ASC
        LIMIT 6
    ");
    $stmt->execute();
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Community highlights (latest with comments count)
    $stmt = $pdo->query("
        SELECT p.post_id, p.title, p.content, p.created_at,
               u.first_name, u.last_name,
               COUNT(c.comment_id) AS comments_count
        FROM Community_Posts p
        JOIN Users u ON u.user_id = p.user_id
        LEFT JOIN Comments c ON c.post_id = p.post_id
        GROUP BY p.post_id
        ORDER BY p.created_at DESC
        LIMIT 6
    ");
    $communityPosts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Stats for fun counters
    $stats = [];
    foreach (['Users','Recipes','Community_Posts','Comments'] as $tbl) {
        $stats[$tbl] = (int)$pdo->query("SELECT COUNT(*) FROM {$tbl}")->fetchColumn();
    }
} catch (Exception $e) {
    // In production, log this
    $featuredRecipes = $featuredRecipes ?? [];
    $events = $events ?? [];
    $communityPosts = $communityPosts ?? [];
    $stats = $stats ?? ['Users'=>0,'Recipes'=>0,'Community_Posts'=>0,'Comments'=>0];
}

// For JS to know login state (do not expose sensitive info)
$isLoggedInFlag = $user_logged_in ? 'true' : 'false';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodFusion - Discover Culinary Excellence</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <!-- Font Awesome Free 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- Theme System CSS -->
    <link rel="stylesheet" href="assets/css/theme.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/index.css">
</head>
<body>
<?php if ($show_welcome && $user_logged_in): ?>
    <div class="welcome-alert" id="welcome-alert" role="alert" aria-live="polite">
        <button class="close-btn" onclick="document.getElementById('welcome-alert').remove()" aria-label="Close welcome alert">&times;</button>
        <strong>Welcome to FoodFusion, <?php echo h($user['first_name']); ?>!</strong>
        <p>Your account has been created successfully. Start exploring recipes and connecting with fellow food enthusiasts!</p>
    </div>
<?php endif; ?>
<?php require_once 'includes/header.php'; ?>

<!-- Hero -->
<section class="hero" aria-labelledby="hero-title">
    <div class="hero-container">
        <?php if ($user_logged_in): ?>
            <h1 id="hero-title">Welcome back, <?php echo h($user['first_name']); ?>!</h1>
            <p>Ready to discover new recipes and share your culinary creations with our community?</p>
            <div class="hero-cta">
                <a href="recipes/create.php" class="btn btn-primary">Share Recipe</a>
                <a href="recipes.php" class="btn btn-outline">Browse Recipes</a>
            </div>
        <?php else: ?>
            <h1 id="hero-title">Discover Culinary Excellence</h1>
            <p>Join our vibrant community of food enthusiasts, share recipes, and explore culinary traditions from around the world.</p>
            <div class="hero-cta">
                <button class="btn btn-primary" onclick="openSignupModal()">Join Community</button>
                <a href="recipes.php" class="btn btn-outline">Explore Recipes</a>
            </div>
        <?php endif; ?>

        <!-- Search with suggestions -->
        <div class="search-container">
            <i class="fas fa-search search-icon" aria-hidden="true"></i>
            <input type="text" class="search-bar" id="search-bar" placeholder="Search recipes, ingredients, cuisines..." aria-label="Search recipes">
            <div class="suggestions" id="suggestions" role="listbox" aria-label="Search suggestions"></div>
        </div>

        <!-- Fun stats -->
        <div class="stats section-container" aria-label="Site statistics">
            <div class="stat"><div class="num"><?php echo number_format($stats['Recipes']); ?></div><div class="label">Recipes</div></div>
            <div class="stat"><div class="num"><?php echo number_format($stats['Users']); ?></div><div class="label">Foodies</div></div>
            <div class="stat"><div class="num"><?php echo number_format($stats['Community_Posts']); ?></div><div class="label">Community Posts</div></div>
            <div class="stat"><div class="num"><?php echo number_format($stats['Comments']); ?></div><div class="label">Comments</div></div>
        </div>
    </div>
</section>

<!-- Featured Recipes -->
<section class="section-container" aria-labelledby="featured-title" style="padding: 40px 0;">
    <div class="section-header">
        <h2 id="featured-title">Featured Recipes</h2>
        <p>Discover our most popular and trending recipes from the community</p>
    </div>
    <div class="recipe-grid">
        <?php if (!$featuredRecipes): ?>
            <p style="text-align:center; color: var(--secondary-text); grid-column: 1 / -1;">No recipes yet. Be the first to share one!</p>
            <article class="recipe-card call-to-action-card" onclick="location.href='recipes.php'" role="button" tabindex="0" aria-label="View all recipes" style="grid-column: 1 / -1; margin-top: 1rem;">
                <div class="recipe-content" style="text-align: center; justify-content: center; height: 100%;">
                    <h3 class="recipe-title" style="font-size: 1.5rem; margin-bottom: 0.5rem; color: var(--accent-color);">
                        View All Recipes
                    </h3>
                    <p class="recipe-description" style="margin-bottom: 1rem;">
                        Can't find what you're looking for? Explore our full collection!
                    </p>
                    <div style="font-size: 2.5rem; color: var(--accent-color);">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </article>
        <?php else: foreach ($featuredRecipes as $r):
            $img = $r['image_url'] ?: 'images/placeholder-recipe.jpg';
            $minutes = total_minutes($r['prep_time'], $r['cook_time']);
            ?>
            <article class="recipe-card" onclick="location.href='recipe-detail.php?id=<?php echo (int)$r['recipe_id']; ?>'" role="button" tabindex="0" aria-label="<?php echo h($r['title']); ?>">
                <div class="recipe-image">
                    <img src="<?php echo h($img); ?>" alt="<?php echo h($r['title']); ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover;">
                </div>
                <div class="recipe-content">
                    <h3 class="recipe-title"><?php echo h($r['title']); ?></h3>
                    <p class="recipe-description"><?php echo h(excerpt($r['description'],50)); ?></p>
                    <div class="recipe-tags">
                        <?php if (!empty($r['cuisine_type'])): ?><span class="tag"><?php echo h($r['cuisine_type']); ?></span><?php endif; ?>
                        <?php if ($minutes): ?><span class="tag"><?php echo $minutes; ?> mins</span><?php endif; ?>
                        <?php if (!empty($r['difficulty'])): ?><span class="tag difficulty"><?php echo h($r['difficulty']); ?></span><?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
            <article class="recipe-card call-to-action-card" onclick="location.href='recipes.php'" role="button" tabindex="0" aria-label="View all recipes" style="width: 200%; margin-top: 1rem;">
                <div class="recipe-content" style="text-align: center; justify-content: center; height: 100%;">
                    <h3 class="recipe-title" style="font-size: 1.5rem; margin-bottom: 0.5rem; color: var(--accent-color);">
                        View All Recipes
                    </h3>
                    <p class="recipe-description" style="margin-bottom: 1rem;">
                        Can't find what you're looking for? Explore our full collection!
                    </p>
                    <div style="font-size: 2.5rem; color: var(--accent-color);">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </article>
        <?php endif; ?>
    </div>
</section>

<!-- Events Section - Modern Carousel -->
<section class="events-showcase" aria-labelledby="events-title">
    <div class="events-container">
        <div class="events-header">
            <div class="header-content">
                <h2 id="events-title">Upcoming Events</h2>
                <p>Join exclusive culinary experiences crafted by master chefs</p>
            </div>
            <div class="header-controls">
                <button class="view-all-btn" onclick="location.href='events.php'">
                    View All Events
                    <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </div>
        
        <?php if (!empty($events)): ?>
        <div class="events-carousel-container">
            <div class="carousel-viewport" id="events-viewport">
                <div class="carousel-track" id="events-track">
                    <?php foreach ($events as $index => $e): 
                        $dateObj = DateTime::createFromFormat('Y-m-d', $e['event_date']);
                        $day = $dateObj ? $dateObj->format('d') : '';
                        $month = $dateObj ? $dateObj->format('M') : '';
                        $year = $dateObj ? $dateObj->format('Y') : '';
                        $time = $dateObj ? $dateObj->format('g:i A') : '';
                        $dayName = $dateObj ? $dateObj->format('l') : '';
                        
                        // Generate gradient backgrounds if no image
                        $gradients = [
                            'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                            'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
                            'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
                            'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)',
                            'linear-gradient(135deg, #fa709a 0%, #fee140 100%)',
                            'linear-gradient(135deg, #30cfd0 0%, #330867 100%)'
                        ];
                        $defaultGradient = $gradients[$index % count($gradients)];
                    ?>
                    <div class="event-card-wrapper" data-index="<?php echo $index; ?>">
                        <article class="event-card">
                            <div class="card-visual">
                                <?php if (!empty($e['image_url'])): ?>
                                    <img src="<?php echo h($e['image_url']); ?>" alt="<?php echo h($e['title']); ?>" class="event-image">
                                <?php else: ?>
                                    <div class="event-pattern" style="background: <?php echo $defaultGradient; ?>;">
                                        <div class="pattern-overlay"></div>
                                        <i class="fas fa-utensils event-icon"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="date-float">
                                    <div class="date-month"><?php echo h($month); ?></div>
                                    <div class="date-day"><?php echo h($day); ?></div>
                                </div>
                                
                                <div class="event-category">Workshop</div>
                            </div>
                            
                            <div class="card-content">
                                <div class="content-main">
                                    <h3 class="event-name"><?php echo h($e['title']); ?></h3>
                                    <p class="event-desc"><?php echo h(excerpt($e['description'], 100)); ?></p>
                                </div>
                                
                                <div class="event-details">
                                    <div class="detail-item">
                                        <i class="far fa-calendar"></i>
                                        <span><?php echo h($dayName); ?>, <?php echo h($month . ' ' . $day); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="far fa-clock"></i>
                                        <span><?php echo h($time ?: '10:00 AM'); ?></span>
                                    </div>
                                </div>
                                
                                <div class="card-footer">
                                    <div class="event-spots">
                                        <div class="spots-indicator">
                                            <span class="spot-count">12</span> spots left
                                        </div>
                                    </div>
                                    <button class="register-btn" onclick="location.href='event.php?id=<?php echo (int)$e['event_id']; ?>'">
                                        Register Now
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Modern Navigation -->
            <button class="nav-btn nav-prev" id="nav-prev" aria-label="Previous">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
            </button>
            <button class="nav-btn nav-next" id="nav-next" aria-label="Next">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 18 15 12 9 6"></polyline>
                </svg>
            </button>
            
            <!-- Progress Indicator -->
            <div class="carousel-progress">
                <div class="progress-bar" id="progress-bar"></div>
            </div>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">
                <i class="far fa-calendar-times"></i>
            </div>
            <h3>No upcoming events</h3>
            <p>We're planning something special. Check back soon!</p>
            <button class="btn btn-outline" onclick="location.href='newsletter.php'">
                Get Notified
            </button>
        </div>
        <?php endif; ?>
    </div>
</section>
<!-- Community -->
<section class="community-section" aria-labelledby="community-title">
    <div class="section-container">
        <div class="section-header">
            <h2 id="community-title">Community Highlights</h2>
            <p>See what our community is cooking and sharing</p>
        </div>
        <div class="community-list">
            <?php if (!$communityPosts): ?>
                <p style="text-align:center; color: var(--secondary-text);">No posts yet. Start the conversation!</p>
            <?php else: foreach ($communityPosts as $p): 
                $initial = strtoupper(substr($p['first_name'], 0, 1));
                ?>
                <article class="post-card">
                    <div class="post-header">
                        <div class="post-avatar" aria-hidden="true"><?php echo h($initial); ?></div>
                        <div>
                            <div style="font-weight:600;"><?php echo h($p['first_name'] . ' ' . $p['last_name']); ?></div>
                            <div class="post-time" style="color:var(--secondary-text); font-size:0.9rem;"><?php echo h(time_ago($p['created_at'])); ?> • <?php echo (int)$p['comments_count']; ?> comments</div>
                        </div>
                    </div>
                    <h3 class="post-title" style="font-size:1.05rem; margin-bottom:0.35rem;"><?php echo h($p['title']); ?></h3>
                    <p class="post-excerpt" style="color:var(--secondary-text);"><?php echo h(excerpt($p['content'])); ?></p>
                </article>
            <?php endforeach; endif; ?>
        </div>
        <div style="text-align:center; margin-top: 1.5rem;">
            <a href="community.php" class="btn btn-primary">View All Posts</a>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="footer">
    <div class="footer-container">
        <div>
            <h3>FoodFusion</h3>
            <p>Bringing culinary enthusiasts together to share, learn, and celebrate the art of cooking.</p>
            <div class="social-links">
                <a href="#" class="social-link" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                <a href="#" class="social-link" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                <a href="#" class="social-link" aria-label="X"><i class="fab fa-x-twitter"></i></a>
                <a href="#" class="social-link" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
            </div>
        </div>
        <div>
            <h3>Quick Links</h3>
            <ul class="footer-links">
                <li><a href="recipes.php">Recipe Collection</a></li>
                <li><a href="community.php">Community Cookbook</a></li>
                <li><a href="resources.php">Culinary Resources</a></li>
                <li><a href="about.php">About Us</a></li>
            </ul>
        </div>
        <div>
            <h3>Support</h3>
            <ul class="footer-links">
                <li><a href="contact.php">Contact Us</a></li>
                <li><a href="privacy.php">Privacy Policy</a></li>
                <li><a href="cookies.php">Cookie Policy</a></li>
                <li><a href="#">FAQ</a></li>
            </ul>
        </div>
        <div>
            <h3>Newsletter</h3>
            <p>Subscribe to get the latest recipes and cooking tips delivered to your inbox.</p>
            <div style="margin-top: 1rem;">
                <button class="btn btn-primary" onclick="openSignupModal()">Subscribe Now</button>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> FoodFusion. All rights reserved. Made with <i class="fas fa-heart" style="color: var(--accent-color);" aria-hidden="true"></i> for food lovers.</p>
    </div>
</footer>

<!-- Cookie Banner -->
<div class="cookie-banner" id="cookie-banner" role="dialog" aria-label="Cookie consent">
    <div class="cookie-content">
        <p>We use cookies to enhance your experience. By continuing, you consent to our use of cookies.</p>
        <div>
            <a href="cookies.php" class="btn btn-outline">Learn More</a>
            <button class="btn btn-primary" onclick="acceptCookies()">Accept All</button>
        </div>
    </div>
</div>

<!-- Signup Modal -->
<div class="modal" id="signup-modal" role="dialog" aria-modal="true" aria-labelledby="signup-title">
    <div class="modal-content">
        <button class="modal-close" onclick="closeSignupModal()" aria-label="Close">&times;</button>
        <h2 id="signup-title">Join FoodFusion</h2>
        <p>Ready to share your culinary adventures? Join our community of passionate food lovers!</p>
        <div style="display:flex;gap:1rem;justify-content:center;">
            <a href="auth/register.php" class="btn btn-primary">Sign Up Now</a>
            <button class="btn btn-outline" onclick="closeSignupModal()">Maybe Later</button>
        </div>
    </div>
</div>

<!-- Theme System JavaScript -->
<script src="assets/js/theme.js"></script>

<script>
    // Login state to avoid nagging guests repeatedly
    const userLoggedIn = <?php echo $isLoggedInFlag; ?>;

    // Cookie banner
    document.addEventListener('DOMContentLoaded', () => {
        if (!localStorage.getItem('cookiesAccepted')) {
            document.getElementById('cookie-banner').style.display = 'block';
        }
    });
    function acceptCookies() {
        localStorage.setItem('cookiesAccepted', 'true');
        document.getElementById('cookie-banner').style.display = 'none';
    }

    // Profile dropdown
    function toggleProfileDropdown() {
        const dd = document.getElementById('profile-dropdown');
        const expanded = dd.classList.toggle('show');
        document.querySelector('.profile-button').setAttribute('aria-expanded', expanded ? 'true' : 'false');
    }
    window.addEventListener('click', (e) => {
        if (!e.target.closest('.profile-dropdown')) {
            const dd = document.getElementById('profile-dropdown');
            dd && dd.classList.remove('show');
        }
    });

    // Signup modal
    function openSignupModal() { document.getElementById('signup-modal').style.display = 'flex'; }
    function closeSignupModal() { document.getElementById('signup-modal').style.display = 'none'; }
    // Auto show once for guests after 20s
    setTimeout(() => {
        if (!userLoggedIn && !localStorage.getItem('signupModalShown')) {
            openSignupModal();
            localStorage.setItem('signupModalShown', 'true');
        }
    }, 20000);

    // Search: enter-to-search
    const searchBar = document.getElementById('search-bar');
    searchBar.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            const q = searchBar.value.trim();
            if (q) window.location.href = 'recipes.php?search=' + encodeURIComponent(q);
        }
    });

    // Search: typeahead suggestions (lightweight)
    const suggestionsBox = document.getElementById('suggestions');
    let activeIndex = -1;
    let items = [];

    function showSuggestions(list) {
        if (!list.length) {
            suggestionsBox.style.display = 'none';
            return;
        }
        items = list;
        suggestionsBox.innerHTML = list.map((s, i) =>
            `<div class="suggestion-item" role="option" data-index="${i}" data-id="${s.id}">${s.title}</div>`
        ).join('');
        suggestionsBox.style.display = 'block';
    }

    function fetchSuggestions(q) {
        if (q.length < 2) { suggestionsBox.style.display = 'none'; return; }
        fetch('api/search_suggestions.php?q=' + encodeURIComponent(q))
            .then(r => r.json())
            .then(data => showSuggestions(data))
            .catch(() => suggestionsBox.style.display = 'none');
    }

    let debounceTimer;
    searchBar.addEventListener('input', (e) => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => fetchSuggestions(e.target.value.trim()), 200);
    });

    suggestionsBox.addEventListener('click', (e) => {
        const item = e.target.closest('.suggestion-item');
        if (!item) return;
        const id = item.getAttribute('data-id');
        if (id) window.location.href = 'recipe.php?id=' + id;
    });

    searchBar.addEventListener('keydown', (e) => {
        const children = [...suggestionsBox.querySelectorAll('.suggestion-item')];
        if (!children.length) return;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIndex = (activeIndex + 1) % children.length;
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIndex = (activeIndex - 1 + children.length) % children.length;
        } else if (e.key === 'Enter' && activeIndex >= 0) {
            e.preventDefault();
            children[activeIndex].click();
            return;
        } else {
            return;
        }
        children.forEach(el => el.classList.remove('active'));
        children[activeIndex].classList.add('active');
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.search-container')) {
            suggestionsBox.style.display = 'none';
        }
    });

    // Navbar scroll effect
    window.addEventListener('scroll', () => {
        const navbar = document.querySelector('.navbar');
        if (window.scrollY > 100) {
            navbar.style.background = 'rgba(255,255,255,0.95)';
            navbar.style.backdropFilter = 'blur(10px)';
        } else {
            navbar.style.background = 'var(--primary-bg)';
            navbar.style.backdropFilter = 'none';
        }
    });

        // Modern Events Carousel Controller
// Modern Events Carousel Controller - Simple & Reliable
class EventsCarousel {
    constructor() {
        this.track = document.getElementById('events-track');
        this.viewport = document.getElementById('events-viewport');
        this.prevBtn = document.getElementById('nav-prev');
        this.nextBtn = document.getElementById('nav-next');
        this.progressBar = document.getElementById('progress-bar');
        
        if (!this.track) return;
        
        this.cards = this.track.querySelectorAll('.event-card-wrapper');
        this.currentIndex = 0;
        this.cardsPerView = this.getCardsPerView();
        this.maxIndex = Math.max(0, this.cards.length - this.cardsPerView);
        
        // Simple throttling - only one animation at a time
        this.isAnimating = false;
        this.pendingDirection = null;
        this.animationDuration = 600;
        
        this.init();
    }
    
    init() {
        this.setupEventListeners();
        this.updateView();
        this.setupAutoplay();
        this.setupTouchEvents();
        this.observeCards();
    }
    
    getCardsPerView() {
        const width = window.innerWidth;
        if (width <= 768) return 1;
        if (width <= 1200) return 2;
        return 3;
    }
    
    // Simple, reliable navigation
    next() {
        if (this.isAnimating) {
            // Store the last click direction to execute after current animation
            this.pendingDirection = 'next';
            return;
        }
        
        if (this.currentIndex >= this.maxIndex) return;
        
        this.currentIndex++;
        this.animate();
    }
    
    prev() {
        if (this.isAnimating) {
            // Store the last click direction to execute after current animation
            this.pendingDirection = 'prev';
            return;
        }
        
        if (this.currentIndex <= 0) return;
        
        this.currentIndex--;
        this.animate();
    }
    
    animate() {
        if (this.isAnimating) return;
        
        this.isAnimating = true;
        
        // Calculate transform
        const gap = 24;
        const cardWidth = 100 / this.cardsPerView;
        const offset = -this.currentIndex * (cardWidth + gap/this.cards.length);
        
        // Apply smooth transition
        this.track.style.transition = `transform ${this.animationDuration}ms cubic-bezier(0.25, 0.46, 0.45, 0.94)`;
        this.track.style.transform = `translateX(${offset}%)`;
        
        // Update UI immediately
        this.updateView();
        
        // Reset after animation completes
        setTimeout(() => {
            this.isAnimating = false;
            this.track.style.transition = '';
            
            // Execute pending click if there was one
            if (this.pendingDirection) {
                const direction = this.pendingDirection;
                this.pendingDirection = null;
                
                // Small delay to prevent overwhelming animations
                setTimeout(() => {
                    if (direction === 'next') {
                        this.next();
                    } else {
                        this.prev();
                    }
                }, 50);
            }
        }, this.animationDuration);
    }
    
    updateView() {
        // Update navigation buttons
        this.prevBtn.classList.toggle('disabled', this.currentIndex === 0);
        this.nextBtn.classList.toggle('disabled', this.currentIndex === this.maxIndex);
        
        // Update progress bar
        const progress = ((this.currentIndex + this.cardsPerView) / this.cards.length) * 100;
        this.progressBar.style.width = `${Math.min(progress, 100)}%`;
    }
    
    setupEventListeners() {
        // Simple click handlers with disabled state check
        this.prevBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            if (!this.prevBtn.classList.contains('disabled')) {
                this.prev();
            }
        });
        
        this.nextBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            if (!this.nextBtn.classList.contains('disabled')) {
                this.next();
            }
        });
        
        // Handle resize
        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                this.cardsPerView = this.getCardsPerView();
                this.maxIndex = Math.max(0, this.cards.length - this.cardsPerView);
                this.currentIndex = Math.min(this.currentIndex, this.maxIndex);
                
                // Force immediate update without animation
                this.track.style.transition = '';
                const gap = 24;
                const cardWidth = 100 / this.cardsPerView;
                const offset = -this.currentIndex * (cardWidth + gap/this.cards.length);
                this.track.style.transform = `translateX(${offset}%)`;
                this.updateView();
            }, 250);
        });
        
        // Keyboard navigation
        document.addEventListener('keydown', (e) => {
            if (e.target.closest('.search-bar')) return;
            
            if (e.key === 'ArrowLeft') {
                e.preventDefault();
                this.prev();
            }
            if (e.key === 'ArrowRight') {
                e.preventDefault();
                this.next();
            }
        });
    }
    
    setupAutoplay() {
        let interval;
        
        const startAutoplay = () => {
            interval = setInterval(() => {
                // Don't autoplay if currently animating or have pending actions
                if (this.isAnimating || this.pendingDirection) {
                    return;
                }
                
                if (this.currentIndex === this.maxIndex) {
                    this.currentIndex = 0;
                } else {
                    this.currentIndex++;
                }
                this.animate();
            }, 3600);
        };
        
        const stopAutoplay = () => clearInterval(interval);
        
        // Start autoplay
        startAutoplay();
        
        // Pause on hover
        this.viewport?.addEventListener('mouseenter', stopAutoplay);
        this.viewport?.addEventListener('mouseleave', startAutoplay);
        
        // Pause on focus
        this.track?.addEventListener('focusin', stopAutoplay);
        this.track?.addEventListener('focusout', startAutoplay);
    }
    
    setupTouchEvents() {
        let startX = 0;
        let currentX = 0;
        let isDragging = false;
        
        const handleStart = (e) => {
            // Don't start drag if currently animating
            if (this.isAnimating) return;
            
            isDragging = true;
            startX = e.type.includes('mouse') ? e.clientX : e.touches[0].clientX;
        };
        
        const handleMove = (e) => {
            if (!isDragging || this.isAnimating) return;
            currentX = e.type.includes('mouse') ? e.clientX : e.touches[0].clientX;
        };
        
        const handleEnd = () => {
            if (!isDragging || this.isAnimating) return;
            isDragging = false;
            
            const diff = startX - currentX;
            const threshold = 50;
            
            if (Math.abs(diff) > threshold) {
                if (diff > 0) {
                    this.next();
                } else {
                    this.prev();
                }
            }
        };
        
        // Touch events
        this.viewport?.addEventListener('touchstart', handleStart, { passive: true });
        this.viewport?.addEventListener('touchmove', handleMove, { passive: true });
        this.viewport?.addEventListener('touchend', handleEnd);
        
        // Mouse events
        this.viewport?.addEventListener('mousedown', handleStart);
        this.viewport?.addEventListener('mousemove', handleMove);
        this.viewport?.addEventListener('mouseup', handleEnd);
        this.viewport?.addEventListener('mouseleave', handleEnd);
    }
    
    observeCards() {
        if (!window.IntersectionObserver) return;
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '50px'
        });
        
        this.cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = `opacity 0.6s ease ${index * 0.1}s, transform 0.6s ease ${index * 0.1}s`;
            observer.observe(card);
        });
    }
}

    // Initialize carousel when DOM is ready
    document.addEventListener('DOMContentLoaded', () => {
        new EventsCarousel();
    });
</script>
</body>
</html>