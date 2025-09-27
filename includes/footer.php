<?php
/**
 * FoodFusion Footer - Jevelin Theme
 * Consistent footer across all pages
 */
?>

<!-- Footer -->
<footer style="background: var(--primary-text, #2C3E50); color: white; padding: 3rem 0 2rem; margin-top: 4rem; position: relative; overflow: hidden;">
    <!-- Background Pattern -->
    <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: url('data:image/svg+xml,%3Csvg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"%3E%3Cg fill="none" fill-rule="evenodd"%3E%3Cg fill="%236C5CE7" fill-opacity="0.05"%3E%3Ccircle cx="30" cy="30" r="2"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E') repeat; z-index: 0;"></div>
    
    <div style="max-width: 1200px; margin: 0 auto; padding: 0 2rem; text-align: center; position: relative; z-index: 1;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem; margin-bottom: 2rem;">
            <div>
                <h3 style="font-family: 'Poppins', sans-serif; margin-bottom: 1rem; background: linear-gradient(135deg, #6C5CE7, #A29BFE); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">FoodFusion</h3>
                <p style="color: #BDC3C7; line-height: 1.6;">Bringing culinary enthusiasts together to share, learn, and celebrate the art of cooking with our modern, elegant platform.</p>
            </div>
            <div>
                <h3 style="font-family: 'Poppins', sans-serif; margin-bottom: 1rem; color: white;">Quick Links</h3>
                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                    <a href="recipes.php" style="color: #BDC3C7; text-decoration: none; transition: all 0.3s ease; padding: 0.25rem 0;">Recipe Collection</a>
                    <a href="community.php" style="color: #BDC3C7; text-decoration: none; transition: all 0.3s ease; padding: 0.25rem 0;">Community Cookbook</a>
                    <a href="culinary-resources.php" style="color: #BDC3C7; text-decoration: none; transition: all 0.3s ease; padding: 0.25rem 0;">Culinary Resources</a>
                    <a href="about.php" style="color: #BDC3C7; text-decoration: none; transition: all 0.3s ease; padding: 0.25rem 0;">About Us</a>
                    <a href="contact.php" style="color: #BDC3C7; text-decoration: none; transition: all 0.3s ease; padding: 0.25rem 0;">Contact</a>
                </div>
            </div>
            <div>
                <h3 style="font-family: 'Poppins', sans-serif; margin-bottom: 1rem; color: white;">Connect</h3>
                <div style="display: flex; justify-content: center; gap: 1rem; margin-bottom: 1rem;">
                    <a href="#" style="color: #BDC3C7; font-size: 1.5rem; text-decoration: none; transition: all 0.3s ease; padding: 0.5rem; border-radius: 50%; background: rgba(108, 92, 231, 0.1);" title="Facebook">
                        <i class="fab fa-facebook"></i>
                    </a>
                    <a href="#" style="color: #BDC3C7; font-size: 1.5rem; text-decoration: none; transition: all 0.3s ease; padding: 0.5rem; border-radius: 50%; background: rgba(108, 92, 231, 0.1);" title="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="#" style="color: #BDC3C7; font-size: 1.5rem; text-decoration: none; transition: all 0.3s ease; padding: 0.5rem; border-radius: 50%; background: rgba(108, 92, 231, 0.1);" title="Twitter">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="#" style="color: #BDC3C7; font-size: 1.5rem; text-decoration: none; transition: all 0.3s ease; padding: 0.5rem; border-radius: 50%; background: rgba(108, 92, 231, 0.1);" title="YouTube">
                        <i class="fab fa-youtube"></i>
                    </a>
                </div>
                <p style="color: #BDC3C7; font-size: 0.9rem;">Follow us for daily cooking inspiration!</p>
            </div>
        </div>
        <div style="border-top: 1px solid #34495E; padding-top: 2rem; color: #BDC3C7;">
            <p>&copy; <?php echo date('Y'); ?> FoodFusion. All rights reserved. Made with <i class="fas fa-heart" style="color: #6C5CE7; animation: heartbeat 2s ease-in-out infinite;"></i> for food lovers.</p>
        </div>
    </div>
</footer>

<!-- Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<style>
/* Footer hover effects */
footer a:hover {
    color: #6C5CE7 !important;
    transform: translateX(5px);
}

footer .fab:hover {
    color: #6C5CE7 !important;
    background: rgba(108, 92, 231, 0.2) !important;
    transform: translateY(-3px);
}

/* Heartbeat animation */
@keyframes heartbeat {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}
</style>
