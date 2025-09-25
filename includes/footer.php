    <!-- Universal Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div>
                <h3>FoodFusion</h3>
                <p>Bringing culinary enthusiasts together to share, learn, and celebrate the art of cooking.</p>
                <div class="social-links">
                    <a href="#" class="social-link" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-link" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-link" aria-label="X (Twitter)"><i class="fab fa-x-twitter"></i></a>
                    <a href="#" class="social-link" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                    <a href="#" class="social-link" aria-label="Pinterest"><i class="fab fa-pinterest"></i></a>
                </div>
            </div>
            <div>
                <h3>Quick Links</h3>
                <ul class="footer-links">
                    <li><a href="recipes.php">Recipe Collection</a></li>
                    <li><a href="community.php">Community</a></li>
                    <li><a href="culinary-resources.php">Culinary Resources</a></li>
                    <li><a href="educational-resources.php">Education</a></li>
                    <li><a href="about.php">About Us</a></li>
                </ul>
            </div>
            <div>
                <h3>Support</h3>
                <ul class="footer-links">
                    <li><a href="contact.php">Contact Us</a></li>
                    <li><a href="privacy.php">Privacy Policy</a></li>
                    <li><a href="terms.php">Terms of Service</a></li>
                    <li><a href="cookies.php">Cookie Policy</a></li>
                    <li><a href="help.php">FAQ</a></li>
                </ul>
            </div>
            <div>
                <h3>Newsletter</h3>
                <p>Subscribe to get the latest recipes and cooking tips delivered to your inbox.</p>
                <div style="margin-top: var(--spacing-lg);">
                    <?php if (isset($user_logged_in) && !$user_logged_in): ?>
                        <button class="btn btn-primary" onclick="openSignupModal()">Subscribe Now</button>
                    <?php else: ?>
                        <button class="btn btn-primary" onclick="alert('Newsletter feature coming soon!')">Subscribe Now</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> FoodFusion. All rights reserved. Made with <i class="fas fa-heart" style="color: var(--accent-primary);" aria-hidden="true"></i> for food lovers.</p>
        </div>
    </footer>

    <!-- Cookie Banner -->
    <div class="cookie-banner" id="cookie-banner" role="dialog" aria-label="Cookie consent">
        <div class="cookie-content">
            <p>We use cookies to enhance your experience. By continuing, you consent to our use of cookies.</p>
            <div>
                <a href="cookies.php" class="btn btn-secondary">Learn More</a>
                <button class="btn btn-primary" onclick="acceptCookies()">Accept All</button>
            </div>
        </div>
    </div>

    <!-- Signup Modal (if not logged in) -->
    <?php if (isset($user_logged_in) && !$user_logged_in): ?>
    <div class="modal" id="signup-modal" role="dialog" aria-modal="true" aria-labelledby="signup-title">
        <div class="modal-content">
            <button class="modal-close" onclick="closeSignupModal()" aria-label="Close">&times;</button>
            <h2 id="signup-title">Join FoodFusion</h2>
            <p>Ready to share your culinary adventures? Join our community of passionate food lovers!</p>
            <div style="display:flex;gap:var(--spacing-lg);justify-content:center;flex-wrap:wrap;">
                <a href="auth/register.php" class="btn btn-primary">Sign Up Now</a>
                <button class="btn btn-secondary" onclick="closeSignupModal()">Maybe Later</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Theme System JavaScript -->
    <script src="assets/js/theme.js"></script>
    
    <!-- Universal JavaScript -->
    <script>
        // Universal functionality for all pages
        document.addEventListener('DOMContentLoaded', function() {
            // Hide page loader
            const loader = document.getElementById('page-loader');
            if (loader) {
                setTimeout(() => {
                    loader.classList.add('hidden');
                    document.body.classList.add('loaded');
                }, 300);
            }
            
            // Cookie banner functionality
            if (!localStorage.getItem('cookiesAccepted')) {
                const cookieBanner = document.getElementById('cookie-banner');
                if (cookieBanner) {
                    setTimeout(() => {
                        cookieBanner.style.display = 'block';
                    }, 1000);
                }
            }
            
            // Auto-show signup modal for guests (once per session)
            <?php if (isset($user_logged_in) && !$user_logged_in): ?>
            if (!sessionStorage.getItem('signupModalShown')) {
                setTimeout(() => {
                    openSignupModal();
                    sessionStorage.setItem('signupModalShown', 'true');
                }, 30000); // Show after 30 seconds
            }
            <?php endif; ?>
            
            // Initialize tooltips
            initializeTooltips();
            
            // Initialize smooth scrolling
            initializeSmoothScrolling();
        });
        
        // Cookie acceptance
        function acceptCookies() {
            localStorage.setItem('cookiesAccepted', 'true');
            const banner = document.getElementById('cookie-banner');
            if (banner) {
                banner.style.display = 'none';
            }
        }
        
        // Signup modal functions
        function openSignupModal() {
            const modal = document.getElementById('signup-modal');
            if (modal) {
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        }
        
        function closeSignupModal() {
            const modal = document.getElementById('signup-modal');
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = '';
            }
        }
        
        // Initialize tooltips
        function initializeTooltips() {
            const tooltipElements = document.querySelectorAll('[data-tooltip]');
            tooltipElements.forEach(element => {
                element.addEventListener('mouseenter', showTooltip);
                element.addEventListener('mouseleave', hideTooltip);
            });
        }
        
        function showTooltip(event) {
            const text = event.target.getAttribute('data-tooltip');
            if (!text) return;
            
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = text;
            tooltip.style.cssText = `
                position: absolute;
                background: var(--primary-text);
                color: white;
                padding: var(--spacing-sm) var(--spacing-md);
                border-radius: var(--radius-md);
                font-size: 0.875rem;
                white-space: nowrap;
                z-index: var(--z-tooltip);
                pointer-events: none;
                opacity: 0;
                transition: opacity 0.2s ease;
            `;
            
            document.body.appendChild(tooltip);
            
            const rect = event.target.getBoundingClientRect();
            const tooltipRect = tooltip.getBoundingClientRect();
            
            tooltip.style.left = rect.left + (rect.width / 2) - (tooltipRect.width / 2) + 'px';
            tooltip.style.top = rect.top - tooltipRect.height - 8 + 'px';
            
            setTimeout(() => tooltip.style.opacity = '1', 10);
            
            event.target._tooltip = tooltip;
        }
        
        function hideTooltip(event) {
            const tooltip = event.target._tooltip;
            if (tooltip) {
                tooltip.style.opacity = '0';
                setTimeout(() => {
                    if (tooltip.parentNode) {
                        tooltip.parentNode.removeChild(tooltip);
                    }
                }, 200);
                delete event.target._tooltip;
            }
        }
        
        // Smooth scrolling
        function initializeSmoothScrolling() {
            const links = document.querySelectorAll('a[href^="#"]');
            links.forEach(link => {
                link.addEventListener('click', function(e) {
                    const href = this.getAttribute('href');
                    if (href === '#') return;
                    
                    const target = document.querySelector(href);
                    if (target) {
                        e.preventDefault();
                        const offsetTop = target.offsetTop - 100; // Account for fixed header
                        window.scrollTo({
                            top: offsetTop,
                            behavior: 'smooth'
                        });
                    }
                });
            });
        }
        
        // Global error handler
        window.addEventListener('error', function(e) {
            console.error('JavaScript error:', e.error);
            // In production, you might want to send this to your error tracking service
        });
        
        // Close modals on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeSignupModal();
            }
        });
        
        // Close modals on backdrop click
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                closeSignupModal();
            }
        });
    </script>
    
    <!-- Page-specific JavaScript -->
    <?php if (isset($additionalJS) && is_array($additionalJS)): ?>
        <?php foreach ($additionalJS as $js): ?>
            <script src="<?php echo htmlspecialchars($js); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Inline JavaScript for page-specific functionality -->
    <?php if (isset($inlineJS)): ?>
        <script><?php echo $inlineJS; ?></script>
    <?php endif; ?>
</body>
</html>