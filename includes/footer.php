<?php
/**
 * FoodFusion Footer - Enhanced Dark Theme
 * Consistent footer across all pages matching the recipes.php theme
 */
?>

<!-- Footer -->
<footer class="site-footer">
    <!-- Background Elements -->
    <div class="footer-background">
        <div class="footer-pattern"></div>
        <div class="footer-accent"></div>
    </div>
    
    <div class="footer-container">
        <!-- Main Footer Content -->
        <div class="footer-content">
            <!-- Brand Section -->
            <div class="footer-brand">
                <h3 class="brand-title">FoodFusion</h3>
                <p class="brand-description">Bringing culinary enthusiasts together to share, learn, and celebrate the art of cooking with our modern, elegant platform.</p>
                <div class="newsletter-signup">
                    <p>Stay updated with new recipes</p>
                    <form class="newsletter-form">
                        <input type="email" placeholder="Your email address" class="newsletter-input">
                        <button type="submit" class="newsletter-btn">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="footer-links">
                <h3 class="links-title">Quick Links</h3>
                <div class="links-grid">
                    <div class="link-column">
                        <a href="recipes.php" class="footer-link">
                            <i class="fas fa-utensils"></i>
                            Recipe Collection
                        </a>
                        <a href="community.php" class="footer-link">
                            <i class="fas fa-users"></i>
                            Community Cookbook
                        </a>
                        <a href="culinary-resources.php" class="footer-link">
                            <i class="fas fa-book-open"></i>
                            Culinary Resources
                        </a>
                    </div>
                    <div class="link-column">
                        <a href="about.php" class="footer-link">
                            <i class="fas fa-info-circle"></i>
                            About Us
                        </a>
                        <a href="contact.php" class="footer-link">
                            <i class="fas fa-envelope"></i>
                            Contact
                        </a>
                        <a href="privacy.php" class="footer-link">
                            <i class="fas fa-shield-alt"></i>
                            Privacy Policy
                        </a>
                        <a href="cookies.php" class="footer-link">
                            <i class="fas fa-cookie-bite"></i>
                            Cookie Policy
                        </a>
                    </div>
                </div>
            </div>

            <!-- Connect Section -->
            <div class="footer-connect">
                <h3 class="connect-title">Connect With Us</h3>
                <p class="connect-description">Follow us for daily cooking inspiration and community updates!</p>
                
                <div class="social-links">
                    <a href="#" class="social-link" title="Facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="#" class="social-link" title="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="#" class="social-link" title="Twitter">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="#" class="social-link" title="YouTube">
                        <i class="fab fa-youtube"></i>
                    </a>
                    <a href="#" class="social-link" title="Pinterest">
                        <i class="fab fa-pinterest"></i>
                    </a>
                </div>

                <div class="contact-info">
                    <div class="contact-item">
                        <i class="fas fa-envelope"></i>
                        <span>hello@foodfusion.com</span>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-phone"></i>
                        <span>+44 20 1234 5678</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Bottom -->
        <div class="footer-bottom">
            <div class="footer-bottom-content">
                <div class="copyright">
                    <p>&copy; <?php echo date('Y'); ?> FoodFusion. All rights reserved.</p>
                    <p>Made with <i class="fas fa-heart pulse"></i> for food lovers worldwide</p>
                </div>
                
                <div class="footer-legal">
                    <a href="privacy.php" class="legal-link">Privacy Policy</a>
                    <span class="legal-separator">•</span>
                    <a href="cookies.php" class="legal-link">Cookie Policy</a>
                    <span class="legal-separator">•</span>
                    <a href="terms.php" class="legal-link">Terms of Service</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Scroll to Top Button -->
    <button class="scroll-to-top" id="scrollToTop">
        <i class="fas fa-chevron-up"></i>
    </button>
</footer>

<style>
/* Footer Variables */
:root {
    --primary: #1C1C1C;
    --secondary: #2d2d2d;
    --light: #f5f6fa;
    --dark: #1a1d29;
    --gray: #6b7280;
    --accent: #6C5CE7;
    --accent-light: #8a7eec;
    --card-radius: 15px;
    --transition: all 0.3s ease;
}

/* Footer Base Styles */
.site-footer {
    background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
    color: var(--light);
    position: relative;
    overflow: hidden;
    margin-top: 4rem;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.footer-background {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 0;
}

.footer-pattern {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,%3Csvg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"%3E%3Cg fill="none" fill-rule="evenodd"%3E%3Cg fill="%236C5CE7" fill-opacity="0.05"%3E%3Ccircle cx="30" cy="30" r="2"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E') repeat;
    opacity: 0.5;
}

.footer-accent {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--accent) 0%, var(--accent-light) 100%);
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
    position: relative;
    z-index: 1;
}

/* Footer Content Layout */
.footer-content {
    display: grid;
    grid-template-columns: 2fr 1.5fr 1.5fr;
    gap: 3rem;
    padding: 4rem 0 2rem;
}

@media (max-width: 992px) {
    .footer-content {
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
    }
    
    .footer-brand {
        grid-column: 1 / -1;
    }
}

@media (max-width: 768px) {
    .footer-content {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
}

/* Brand Section */
.footer-brand .brand-title {
    font-family: 'Poppins', sans-serif;
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 1rem;
    background: linear-gradient(135deg, var(--light) 0%, var(--accent) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.brand-description {
    color: rgba(255, 255, 255, 0.8);
    line-height: 1.6;
    margin-bottom: 2rem;
}

.newsletter-signup {
    background: rgba(255, 255, 255, 0.05);
    padding: 1.5rem;
    border-radius: var(--card-radius);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.newsletter-signup p {
    color: rgba(255, 255, 255, 0.7);
    margin-bottom: 1rem;
    font-size: 0.9rem;
}

.newsletter-form {
    display: flex;
    gap: 0.5rem;
}

.newsletter-input {
    flex: 1;
    padding: 0.75rem 1rem;
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.1);
    color: var(--light);
    font-size: 0.9rem;
    transition: var(--transition);
}

.newsletter-input:focus {
    outline: none;
    border-color: var(--accent);
    background: rgba(255, 255, 255, 0.15);
}

.newsletter-input::placeholder {
    color: rgba(255, 255, 255, 0.5);
}

.newsletter-btn {
    padding: 0.75rem 1rem;
    background: var(--accent);
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
}

.newsletter-btn:hover {
    background: var(--accent-light);
    transform: translateY(-2px);
}

/* Links Section */
.footer-links .links-title,
.footer-connect .connect-title {
    font-family: 'Poppins', sans-serif;
    font-size: 1.3rem;
    font-weight: 600;
    margin-bottom: 1.5rem;
    color: var(--light);
    position: relative;
}

.links-title::after,
.connect-title::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 0;
    width: 40px;
    height: 3px;
    background: var(--accent);
    border-radius: 2px;
}

.links-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

@media (max-width: 480px) {
    .links-grid {
        grid-template-columns: 1fr;
    }
}

.footer-link {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: rgba(255, 255, 255, 0.7);
    text-decoration: none;
    padding: 0.5rem 0;
    transition: var(--transition);
    border-radius: 6px;
}

.footer-link:hover {
    color: var(--accent-light);
    transform: translateX(5px);
}

.footer-link i {
    width: 20px;
    text-align: center;
    color: var(--accent);
}

/* Connect Section */
.connect-description {
    color: rgba(255, 255, 255, 0.7);
    margin-bottom: 1.5rem;
    font-size: 0.9rem;
    line-height: 1.5;
}

.social-links {
    display: flex;
    gap: 0.75rem;
    margin-bottom: 2rem;
}

.social-link {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 45px;
    height: 45px;
    background: rgba(255, 255, 255, 0.1);
    color: rgba(255, 255, 255, 0.7);
    border-radius: 50%;
    text-decoration: none;
    transition: var(--transition);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.social-link:hover {
    background: var(--accent);
    color: white;
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(108, 92, 231, 0.3);
}

.contact-info {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.contact-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: rgba(255, 255, 255, 0.7);
    font-size: 0.9rem;
}

.contact-item i {
    color: var(--accent);
    width: 20px;
    text-align: center;
}

/* Footer Bottom */
.footer-bottom {
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    padding: 2rem 0;
}

.footer-bottom-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

@media (max-width: 576px) {
    .footer-bottom-content {
        flex-direction: column;
        text-align: center;
    }
}

.copyright p {
    color: rgba(255, 255, 255, 0.6);
    margin-bottom: 0.25rem;
    font-size: 0.9rem;
}

.copyright .pulse {
    color: var(--accent);
    animation: heartbeat 2s ease-in-out infinite;
}

.footer-legal {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.legal-link {
    color: rgba(255, 255, 255, 0.6);
    text-decoration: none;
    font-size: 0.85rem;
    transition: var(--transition);
}

.legal-link:hover {
    color: var(--accent-light);
}

.legal-separator {
    color: rgba(255, 255, 255, 0.4);
    font-size: 0.8rem;
}

/* Scroll to Top Button */
.scroll-to-top {
    position: fixed;
    bottom: 2rem;
    right: 2rem;
    width: 50px;
    height: 50px;
    background: var(--accent);
    color: white;
    border: none;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: var(--transition);
    opacity: 0;
    visibility: hidden;
    z-index: 1000;
    box-shadow: 0 4px 20px rgba(108, 92, 231, 0.3);
}

.scroll-to-top.visible {
    opacity: 1;
    visibility: visible;
}

.scroll-to-top:hover {
    background: var(--accent-light);
    transform: translateY(-3px);
    box-shadow: 0 6px 25px rgba(108, 92, 231, 0.4);
}

/* Animations */
@keyframes heartbeat {
    0%, 100% { 
        transform: scale(1); 
    }
    50% { 
        transform: scale(1.1); 
    }
}

/* Fade In Animation */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.footer-content > * {
    animation: fadeInUp 0.6s ease forwards;
}

.footer-brand { animation-delay: 0.1s; }
.footer-links { animation-delay: 0.2s; }
.footer-connect { animation-delay: 0.3s; }
</style>

<script>
// Scroll to Top Functionality
document.addEventListener('DOMContentLoaded', function() {
    const scrollToTopBtn = document.getElementById('scrollToTop');
    
    window.addEventListener('scroll', () => {
        if (window.pageYOffset > 300) {
            scrollToTopBtn.classList.add('visible');
        } else {
            scrollToTopBtn.classList.remove('visible');
        }
    });
    
    scrollToTopBtn.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
    
    // Newsletter form submission
    const newsletterForm = document.querySelector('.newsletter-form');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const emailInput = this.querySelector('.newsletter-input');
            const email = emailInput.value.trim();
            
            if (email) {
                // Here you would typically send the email to your server
                alert('Thank you for subscribing to our newsletter!');
                emailInput.value = '';
            }
        });
    }
});
</script>