// Smart back button functionality - Dark Theme Version
class SmartBackButton {
    constructor() {
        this.originalReferrer = null;
        this.authPages = ['login.php', 'register.php', 'signup.php']; // Auth pages to exclude
        this.init();
    }

    init() {
        // Store the original referrer when the page first loads, but only if it's not an auth page
        if (window.performance && window.performance.navigation.type === window.performance.navigation.TYPE_NAVIGATE) {
            const referrer = document.referrer;
            
            // Only store referrer if it's not from another auth page
            if (referrer && !this.isAuthPage(referrer)) {
                this.originalReferrer = referrer;
                sessionStorage.setItem('auth_original_referrer', referrer);
            } else {
                // If coming from auth page, check if we already have a stored referrer
                this.originalReferrer = sessionStorage.getItem('auth_original_referrer');
            }
        } else {
            // If it's a reload/back navigation, get the stored referrer
            this.originalReferrer = sessionStorage.getItem('auth_original_referrer');
        }
        
        this.createBackButton();
    }

    isAuthPage(url) {
        if (!url) return false;
        
        // Check if URL contains any auth page names
        return this.authPages.some(page => url.includes(page));
    }

    createBackButton() {
        // Only show back button if we have a valid non-auth referrer
        const urlParams = new URLSearchParams(window.location.search);
        const redirectParam = urlParams.get('redirect');
        const hasValidRedirect = redirectParam && this.isValidRedirectUrl(redirectParam) && !this.isAuthPage(redirectParam);
        const hasValidReferrer = this.originalReferrer && 
                                this.originalReferrer !== window.location.href && 
                                this.isInternalUrl(this.originalReferrer) &&
                                !this.isAuthPage(this.originalReferrer);
        
        // Don't show back button if no valid place to go
        if (!hasValidRedirect && !hasValidReferrer) {
            return;
        }
        
        const backButtonHtml = `
            <button type="button" id="smartBackBtn" class="smart-back-button">
                <i class="fas fa-arrow-left"></i>
                <span>Back</span>
            </button>
        `;
        
        // Add CSS for the back button with dark theme
        const style = document.createElement('style');
        style.textContent = `
            .smart-back-button {
                position: fixed;
                top: 2rem;
                left: 2rem;
                background: rgba(255, 255, 255, 0.1);
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.2);
                border-radius: 50px;
                padding: 0.8rem 1.5rem;
                font-family: 'Inter', sans-serif;
                font-weight: 500;
                color: var(--light);
                cursor: pointer;
                transition: all 0.3s ease;
                display: flex;
                align-items: center;
                gap: 0.5rem;
                z-index: 1000;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
                font-size: 0.9rem;
            }
            
            .smart-back-button:hover {
                background: var(--accent);
                color: white;
                transform: translateY(-3px);
                box-shadow: 0 8px 25px rgba(108, 92, 231, 0.4);
                border-color: var(--accent-light);
            }
            
            .smart-back-button:active {
                transform: translateY(-1px);
            }
            
            .smart-back-button i {
                font-size: 0.8rem;
                transition: transform 0.3s ease;
            }
            
            .smart-back-button:hover i {
                transform: translateX(-3px);
            }
            
            @media (max-width: 768px) {
                .smart-back-button {
                    top: 1rem;
                    left: 1rem;
                    padding: 0.6rem 1rem;
                    font-size: 0.8rem;
                }
                
                .smart-back-button span {
                    display: none;
                }
                
                .smart-back-button {
                    width: 45px;
                    height: 45px;
                    border-radius: 50%;
                    padding: 0;
                    justify-content: center;
                }
            }

            /* Animation for button appearance */
            @keyframes slideInFromLeft {
                from {
                    opacity: 0;
                    transform: translateX(-20px);
                }
                to {
                    opacity: 1;
                    transform: translateX(0);
                }
            }

            .smart-back-button {
                animation: slideInFromLeft 0.5s ease-out;
            }
        `;
        
        document.head.appendChild(style);
        
        // Insert the back button into the page
        document.body.insertAdjacentHTML('afterbegin', backButtonHtml);
        
        // Add event listener
        document.getElementById('smartBackBtn').addEventListener('click', () => {
            this.handleBackClick();
        });

        // Add keyboard shortcut (Escape key)
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.handleBackClick();
            }
        });
    }

    handleBackClick() {
        // Add click feedback animation
        const button = document.getElementById('smartBackBtn');
        if (button) {
            button.style.transform = 'scale(0.95)';
            setTimeout(() => {
                button.style.transform = '';
            }, 150);
        }

        // Determine where to go back to
        const urlParams = new URLSearchParams(window.location.search);
        const redirectParam = urlParams.get('redirect');
        
        // Priority order for back navigation:
        // 1. Redirect parameter from URL (if not auth page)
        // 2. Original referrer (stored when page first loaded, if not auth page)
        // 3. Default fallback to home page
        
        setTimeout(() => {
            if (redirectParam && this.isValidRedirectUrl(redirectParam) && !this.isAuthPage(redirectParam)) {
                this.cleanupAndNavigate(redirectParam);
            } else if (this.originalReferrer && 
                       this.originalReferrer !== window.location.href && 
                       this.isInternalUrl(this.originalReferrer) &&
                       !this.isAuthPage(this.originalReferrer)) {
                this.cleanupAndNavigate(this.originalReferrer);
            } else {
                this.cleanupAndNavigate('../index.php');
            }
        }, 200);
    }

    cleanupAndNavigate(url) {
        // Clean up stored referrer before navigating
        sessionStorage.removeItem('auth_original_referrer');
        window.location.href = url;
    }

    isValidRedirectUrl(url) {
        try {
            const redirectUrl = new URL(url, window.location.origin);
            return redirectUrl.origin === window.location.origin;
        } catch {
            // If it's a relative path
            return url.startsWith('/') || url.startsWith('../') || url.startsWith('./');
        }
    }

    isInternalUrl(url) {
        try {
            const referrerUrl = new URL(url);
            return referrerUrl.origin === window.location.origin;
        } catch {
            return false;
        }
    }

    // Clean up stored referrer when user successfully logs in/registers
    static cleanupAfterSuccess() {
        sessionStorage.removeItem('auth_original_referrer');
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    new SmartBackButton();
});

// Also add the back button functionality to the header navigation if needed
function addHeaderBackButton() {
    // Check if we're on an auth page and should show header back button
    const currentPath = window.location.pathname;
    const authPages = ['/login.php', '/register.php', '/signup.php'];
    
    if (authPages.some(page => currentPath.includes(page))) {
        const header = document.querySelector('header');
        if (header) {
            const backButton = document.createElement('a');
            backButton.href = '../index.php';
            backButton.className = 'header-back-button';
            backButton.innerHTML = '<i class="fas fa-arrow-left"></i> Back to Home';
            
            const style = document.createElement('style');
            style.textContent = `
                .header-back-button {
                    display: inline-flex;
                    align-items: center;
                    gap: 0.5rem;
                    color: var(--light);
                    text-decoration: none;
                    font-weight: 500;
                    padding: 0.5rem 1rem;
                    border-radius: 8px;
                    transition: all 0.3s ease;
                    background: rgba(255, 255, 255, 0.1);
                    border: 1px solid rgba(255, 255, 255, 0.2);
                }
                
                .header-back-button:hover {
                    background: var(--accent);
                    color: white;
                    transform: translateY(-2px);
                    box-shadow: 0 4px 15px rgba(108, 92, 231, 0.3);
                }
            `;
            document.head.appendChild(style);
            
            // Insert at the beginning of header
            header.insertBefore(backButton, header.firstChild);
        }
    }
}

// Initialize header back button if needed
document.addEventListener('DOMContentLoaded', addHeaderBackButton);