<?php
/*
Template Name: Landing Page
*/

get_header(); ?>



<main class="site-main">
    <div class="scroll-section" data-section="hero">
        <?php include 'herosection.php'; ?>
    </div>
    <div class="scroll-section" data-section="about">
        <?php include 'aboutsection.php'; ?>
    </div>
    <div class="scroll-section" data-section="events">
        <link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/eventpage.css">
        <div class="container">
            <?php include 'eventsection.php'; ?>
        </div>
    </div>
    <div class="scroll-section" data-section="communities">
        <?php include 'communitysection.php'; ?>
    </div>
    <div class="scroll-section" data-section="faq">
        <div class="container">
            <?php include 'faqSection.php'; ?>
        </div>
    </div>
</main>

<style>
.scroll-section {
    opacity: 0;
    transform: translateY(60px) scale(0.95);
    transition: all 1s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    will-change: transform, opacity;
}
.scroll-section.visible {
    opacity: 1;
    transform: translateY(0) scale(1);
}
.scroll-section:nth-child(even) {
    transform: translateY(60px) translateX(-30px) scale(0.95);
}
.scroll-section:nth-child(even).visible {
    transform: translateY(0) translateX(0) scale(1);
}
@media (max-width: 768px) {
    .scroll-section {
        transform: translateY(40px) scale(0.98);
    }
    .scroll-section:nth-child(even) {
        transform: translateY(40px) scale(0.98);
    }
}
@media (prefers-reduced-motion: reduce) {
    .scroll-section {
        transition: opacity 0.3s ease;
        transform: none;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sections = document.querySelectorAll('.scroll-section');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry, index) => {
            if (entry.isIntersecting) {
                setTimeout(() => {
                    entry.target.classList.add('visible');
                }, index * 100);
            }
        });
    }, {
        threshold: window.innerWidth < 768 ? 0.05 : 0.15,
        rootMargin: window.innerWidth < 768 ? '0px 0px -20px 0px' : '0px 0px -80px 0px'
    });
    
    sections.forEach(section => {
        observer.observe(section);
    });
});
</script>



<?php get_footer(); ?>