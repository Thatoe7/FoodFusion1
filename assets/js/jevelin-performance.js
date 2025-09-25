/**
 * FoodFusion - Jevelin Theme Performance Optimizations
 * This file contains performance enhancements for the Jevelin theme
 */

// Performance optimization utilities
const JevelinPerformance = {
    // Debounce function for search and scroll events
    debounce: function(func, wait, immediate) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                timeout = null;
                if (!immediate) func(...args);
            };
            const callNow = immediate && !timeout;
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
            if (callNow) func(...args);
        };
    },

    // Throttle function for scroll events
    throttle: function(func, limit) {
        let inThrottle;
        return function(...args) {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    },

    // Lazy loading for images
    initLazyLoading: function() {
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        if (img.dataset.src) {
                            img.src = img.dataset.src;
                            img.classList.remove('lazy');
                            observer.unobserve(img);
                        }
                    }
                });
            }, {
                rootMargin: '50px 0px',
                threshold: 0.01
            });

            document.querySelectorAll('img[data-src]').forEach(img => {
                img.classList.add('lazy');
                imageObserver.observe(img);
            });
        } else {
            // Fallback for browsers without IntersectionObserver
            document.querySelectorAll('img[data-src]').forEach(img => {
                img.src = img.dataset.src;
            });
        }
    },

    // Optimize scroll animations
    initScrollAnimations: function() {
        const animationObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animated');
                    // Stop observing once animated to improve performance
                    animationObserver.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        });

        document.querySelectorAll('.animate-on-scroll').forEach(el => {
            animationObserver.observe(el);
        });
    },

    // Preload critical resources
    preloadResources: function() {
        const criticalImages = [
            '/images/carbonara.jpg',
            '/images/hero-bg.jpg'
        ];

        criticalImages.forEach(src => {
            const link = document.createElement('link');
            link.rel = 'preload';
            link.as = 'image';
            link.href = src;
            document.head.appendChild(link);
        });
    },

    // Optimize font loading
    optimizeFonts: function() {
        // Use font-display: swap for better performance
        const fontFaces = [
            new FontFace('Inter', 'url(https://fonts.gstatic.com/s/inter/v12/UcCO3FwrK3iLTeHuS_fvQtMwCp50KnMw2boKoduKmMEVuLyfAZ9hiA.woff2)', {
                display: 'swap',
                weight: '400'
            }),
            new FontFace('Poppins', 'url(https://fonts.gstatic.com/s/poppins/v20/pxiEyp8kv8JHgFVrJJfecnFHGPc.woff2)', {
                display: 'swap',
                weight: '600'
            })
        ];

        fontFaces.forEach(font => {
            font.load().then(loadedFont => {
                document.fonts.add(loadedFont);
            }).catch(err => {
                console.warn('Font loading failed:', err);
            });
        });
    },

    // Optimize navbar scroll effects
    initNavbarOptimization: function() {
        const navbar = document.querySelector('.navbar');
        if (!navbar) return;

        let ticking = false;
        let lastScrollY = 0;

        const updateNavbar = () => {
            const scrollY = window.pageYOffset;
            
            if (scrollY > 100 && scrollY > lastScrollY) {
                // Scrolling down
                navbar.style.transform = 'translateY(-100%)';
            } else if (scrollY < lastScrollY || scrollY <= 100) {
                // Scrolling up or at top
                navbar.style.transform = 'translateY(0)';
                
                if (scrollY > 100) {
                    navbar.style.background = 'rgba(255,255,255,0.95)';
                    navbar.style.backdropFilter = 'blur(10px)';
                    navbar.style.boxShadow = '0 2px 20px rgba(0,0,0,0.1)';
                } else {
                    navbar.style.background = 'rgba(255,255,255,1)';
                    navbar.style.backdropFilter = 'none';
                    navbar.style.boxShadow = '0 2px 20px rgba(0,0,0,0.05)';
                }
            }
            
            lastScrollY = scrollY;
            ticking = false;
        };

        const onScroll = () => {
            if (!ticking) {
                requestAnimationFrame(updateNavbar);
                ticking = true;
            }
        };

        window.addEventListener('scroll', onScroll, { passive: true });
    },

    // Optimize search functionality
    initSearchOptimization: function() {
        const searchInputs = document.querySelectorAll('.search-input, .search-bar');
        
        searchInputs.forEach(input => {
            const optimizedSearch = this.debounce((e) => {
                const query = e.target.value.trim();
                
                // Only perform search if query is meaningful
                if (query.length >= 2) {
                    this.performSearch(query);
                }
            }, 300);

            input.addEventListener('input', optimizedSearch);
        });
    },

    // Optimized search function
    performSearch: function(query) {
        // Use requestIdleCallback for non-critical search operations
        if ('requestIdleCallback' in window) {
            requestIdleCallback(() => {
                this.executeSearch(query);
            });
        } else {
            setTimeout(() => this.executeSearch(query), 0);
        }
    },

    executeSearch: function(query) {
        const cards = document.querySelectorAll('.recipe-card, .post-card');
        const lowerQuery = query.toLowerCase();
        
        cards.forEach(card => {
            const title = card.querySelector('.recipe-title, .post-title')?.textContent.toLowerCase() || '';
            const description = card.querySelector('.recipe-description, .post-excerpt')?.textContent.toLowerCase() || '';
            
            const isVisible = title.includes(lowerQuery) || description.includes(lowerQuery);
            card.style.display = isVisible ? 'block' : 'none';
        });
    },

    // Cache management
    initCacheManagement: function() {
        // Simple client-side cache for API responses
        this.cache = new Map();
        this.cacheTimeout = 5 * 60 * 1000; // 5 minutes
    },

    // Get cached data or fetch new
    getCachedData: function(key, fetchFunction) {
        const cached = this.cache.get(key);
        const now = Date.now();
        
        if (cached && (now - cached.timestamp) < this.cacheTimeout) {
            return Promise.resolve(cached.data);
        }
        
        return fetchFunction().then(data => {
            this.cache.set(key, {
                data: data,
                timestamp: now
            });
            return data;
        });
    },

    // Optimize form submissions
    initFormOptimization: function() {
        const forms = document.querySelectorAll('form');
        
        forms.forEach(form => {
            const submitButton = form.querySelector('button[type="submit"], input[type="submit"]');
            
            form.addEventListener('submit', (e) => {
                if (submitButton) {
                    submitButton.disabled = true;
                    submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                    
                    // Re-enable after 5 seconds as fallback
                    setTimeout(() => {
                        submitButton.disabled = false;
                        submitButton.innerHTML = submitButton.dataset.originalText || 'Submit';
                    }, 5000);
                }
            });
        });
    },

    // Initialize all optimizations
    init: function() {
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.initAll());
        } else {
            this.initAll();
        }
    },

    initAll: function() {
        // Initialize all performance optimizations
        this.preloadResources();
        this.optimizeFonts();
        this.initLazyLoading();
        this.initScrollAnimations();
        this.initNavbarOptimization();
        this.initSearchOptimization();
        this.initCacheManagement();
        this.initFormOptimization();
        
        // Add performance monitoring
        if ('performance' in window) {
            window.addEventListener('load', () => {
                setTimeout(() => {
                    const perfData = performance.getEntriesByType('navigation')[0];
                    console.log('Page Load Performance:', {
                        'DOM Content Loaded': perfData.domContentLoadedEventEnd - perfData.domContentLoadedEventStart,
                        'Load Complete': perfData.loadEventEnd - perfData.loadEventStart,
                        'Total Load Time': perfData.loadEventEnd - perfData.fetchStart
                    });
                }, 0);
            });
        }
    }
};

// CSS optimization utilities
const CSSOptimizer = {
    // Remove unused CSS (basic implementation)
    removeUnusedCSS: function() {
        const usedClasses = new Set();
        const elements = document.querySelectorAll('*');
        
        elements.forEach(el => {
            if (el.className) {
                el.className.split(' ').forEach(className => {
                    if (className.trim()) {
                        usedClasses.add(className.trim());
                    }
                });
            }
        });
        
        console.log('Used CSS classes:', usedClasses.size);
    },

    // Critical CSS inlining (for above-the-fold content)
    inlineCriticalCSS: function() {
        const criticalCSS = `
            .navbar { position: fixed; top: 0; width: 100%; z-index: 1020; }
            .hero { padding-top: 80px; }
            .btn-primary { background-color: var(--accent-color); }
        `;
        
        const style = document.createElement('style');
        style.textContent = criticalCSS;
        document.head.insertBefore(style, document.head.firstChild);
    }
};

// Initialize performance optimizations
JevelinPerformance.init();

// Export for use in other scripts
window.JevelinPerformance = JevelinPerformance;
window.CSSOptimizer = CSSOptimizer;