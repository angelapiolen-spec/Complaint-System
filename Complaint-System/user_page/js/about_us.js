/**
 * about_us.js - About page functionality
 */

/**
 * Initialize about page interactions
 */
document.addEventListener('DOMContentLoaded', function() {
    // Add hover effects for about sections
    const aboutSections = document.querySelectorAll('.about-section');
    
    aboutSections.forEach(section => {
        section.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
        });
        
        section.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
});
