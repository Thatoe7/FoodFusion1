/**
 * FoodFusion Theme System
 * Handles theme switching and navigation functionality
 */

class ThemeManager {
    constructor() {
        this.currentTheme = localStorage.getItem('theme') || 'light';
        this.themeToggle = document.getElementById('theme-toggle');
        this.init();
    }

    init() {
        // Apply saved theme
        this.applyTheme(this.currentTheme);
        
        // Setup theme toggle event
        if (this.themeToggle) {
            this.themeToggle.addEventListener('click', () => {
                this.toggleTheme();
            });
        }
        
        // Listen for system theme changes
        if (window.matchMedia) {
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
                if (!localStorage.getItem('theme')) {
                    this.applyTheme(e.matches ? 'dark' : 'light');
                }
            });
        }
    }

    toggleTheme() {
        const newTheme = this.currentTheme === 'light' ? 'dark' : 'light';
        this.applyTheme(newTheme);
        this.animateToggle();
    }

    applyTheme(theme) {
        this.currentTheme = theme;
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('theme', theme);
        
        // Update theme toggle button state
        if (this.themeToggle) {
            this.themeToggle.setAttribute('aria-pressed', theme === 'dark');
        }
        
        // Dispatch theme change event
        window.dispatchEvent(new CustomEvent('themechange', { 
            detail: { theme } 
        }));
    }

    animateToggle() {
        if (this.themeToggle) {
            this.themeToggle.style.transform = 'scale(0.9)';
            setTimeout(() => {
                this.themeToggle.style.transform = 'scale(1)';
            }, 150);
        }
    }

    getCurrentTheme() {
        return this.currentTheme;
    }
}

class NavigationManager {
    constructor() {
        this.navbar = document.getElementById('navbar');
        this.mobileToggle = document.getElementById('mobile-nav-toggle');
        this.mobileMenu = document.getElementById('mobile-nav-menu');
        this.profileDropdown = document.getElementById('profile-dropdown');
        this.isScrolled = false;
        this.init();
    }

    init() {
        this.setupScrollEffect();
        this.setupMobileNavigation();
        this.setupClickOutside();
        this.setupKeyboardNavigation();
    }

    setupScrollEffect() {
        let ticking = false;
        
        const updateScrollState = () => {
            const scrolled = window.scrollY > 20;
            
            if (scrolled !== this.isScrolled) {
                this.isScrolled = scrolled;
                if (this.navbar) {
                    this.navbar.classList.toggle('scrolled', scrolled);
                }
            }
            ticking = false;
        };

        window.addEventListener('scroll', () => {
            if (!ticking) {
                requestAnimationFrame(updateScrollState);
                ticking = true;
            }
        });
    }

    setupMobileNavigation() {
        if (this.mobileToggle && this.mobileMenu) {
            this.mobileToggle.addEventListener('click', () => {
                this.toggleMobileMenu();
            });

            // Close mobile menu when clicking on a link
            const mobileLinks = this.mobileMenu.querySelectorAll('.nav-link');
            mobileLinks.forEach(link => {
                link.addEventListener('click', () => {
                    this.closeMobileMenu();
                });
            });
        }
    }

    toggleMobileMenu() {
        const isOpen = this.mobileMenu.classList.contains('show');
        
        if (isOpen) {
            this.closeMobileMenu();
        } else {
            this.openMobileMenu();
        }
    }

    openMobileMenu() {
        this.mobileMenu.classList.add('show');
        this.mobileToggle.classList.add('active');
        this.mobileToggle.setAttribute('aria-expanded', 'true');
        
        // Prevent body scroll when mobile menu is open
        document.body.style.overflow = 'hidden';
        
        // Focus first menu item for accessibility
        const firstLink = this.mobileMenu.querySelector('.nav-link');
        if (firstLink) {
            setTimeout(() => firstLink.focus(), 100);
        }
    }

    closeMobileMenu() {
        this.mobileMenu.classList.remove('show');
        this.mobileToggle.classList.remove('active');
        this.mobileToggle.setAttribute('aria-expanded', 'false');
        
        // Restore body scroll
        document.body.style.overflow = '';
    }

    setupClickOutside() {
        document.addEventListener('click', (e) => {
            // Close mobile menu if clicking outside
            if (this.mobileMenu && 
                this.mobileMenu.classList.contains('show') && 
                !this.mobileMenu.contains(e.target) && 
                !this.mobileToggle.contains(e.target)) {
                this.closeMobileMenu();
            }

            // Close profile dropdown if clicking outside
            if (this.profileDropdown && 
                this.profileDropdown.classList.contains('show') && 
                !e.target.closest('.profile-dropdown')) {
                this.closeProfileDropdown();
            }
        });
    }

    setupKeyboardNavigation() {
        document.addEventListener('keydown', (e) => {
            // Close menus on Escape key
            if (e.key === 'Escape') {
                if (this.mobileMenu && this.mobileMenu.classList.contains('show')) {
                    this.closeMobileMenu();
                    this.mobileToggle.focus();
                }
                
                if (this.profileDropdown && this.profileDropdown.classList.contains('show')) {
                    this.closeProfileDropdown();
                }
            }
        });
    }

    closeProfileDropdown() {
        if (this.profileDropdown) {
            this.profileDropdown.classList.remove('show');
            const profileButton = document.querySelector('.profile-button');
            if (profileButton) {
                profileButton.setAttribute('aria-expanded', 'false');
            }
        }
    }
}

// Profile dropdown functionality (global function for onclick)
function toggleProfileDropdown() {
    const dropdown = document.getElementById('profile-dropdown');
    const button = document.querySelector('.profile-button');
    
    if (dropdown && button) {
        const isOpen = dropdown.classList.contains('show');
        
        if (isOpen) {
            dropdown.classList.remove('show');
            button.setAttribute('aria-expanded', 'false');
        } else {
            dropdown.classList.add('show');
            button.setAttribute('aria-expanded', 'true');
            
            // Focus first dropdown item for accessibility
            const firstItem = dropdown.querySelector('.dropdown-item');
            if (firstItem) {
                setTimeout(() => firstItem.focus(), 100);
            }
        }
    }
}

// Utility functions for smooth animations
class AnimationUtils {
    static fadeIn(element, duration = 300) {
        element.style.opacity = '0';
        element.style.display = 'block';
        
        let start = null;
        const animate = (timestamp) => {
            if (!start) start = timestamp;
            const progress = (timestamp - start) / duration;
            
            element.style.opacity = Math.min(progress, 1);
            
            if (progress < 1) {
                requestAnimationFrame(animate);
            }
        };
        
        requestAnimationFrame(animate);
    }

    static fadeOut(element, duration = 300) {
        let start = null;
        const initialOpacity = parseFloat(getComputedStyle(element).opacity);
        
        const animate = (timestamp) => {
            if (!start) start = timestamp;
            const progress = (timestamp - start) / duration;
            
            element.style.opacity = initialOpacity * (1 - progress);
            
            if (progress >= 1) {
                element.style.display = 'none';
            } else {
                requestAnimationFrame(animate);
            }
        };
        
        requestAnimationFrame(animate);
    }

    static slideUp(element, duration = 300) {
        const height = element.offsetHeight;
        element.style.overflow = 'hidden';
        element.style.height = height + 'px';
        
        let start = null;
        const animate = (timestamp) => {
            if (!start) start = timestamp;
            const progress = (timestamp - start) / duration;
            
            element.style.height = (height * (1 - progress)) + 'px';
            
            if (progress >= 1) {
                element.style.display = 'none';
                element.style.height = '';
                element.style.overflow = '';
            } else {
                requestAnimationFrame(animate);
            }
        };
        
        requestAnimationFrame(animate);
    }

    static slideDown(element, duration = 300) {
        element.style.display = 'block';
        const height = element.scrollHeight;
        element.style.overflow = 'hidden';
        element.style.height = '0px';
        
        let start = null;
        const animate = (timestamp) => {
            if (!start) start = timestamp;
            const progress = (timestamp - start) / duration;
            
            element.style.height = (height * progress) + 'px';
            
            if (progress >= 1) {
                element.style.height = '';
                element.style.overflow = '';
            } else {
                requestAnimationFrame(animate);
            }
        };
        
        requestAnimationFrame(animate);
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    // Initialize theme manager
    window.themeManager = new ThemeManager();
    
    // Initialize navigation manager
    window.navigationManager = new NavigationManager();
    
    // Add loading complete class for animations
    setTimeout(() => {
        document.body.classList.add('loaded');
    }, 100);
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        ThemeManager,
        NavigationManager,
        AnimationUtils,
        toggleProfileDropdown
    };
}