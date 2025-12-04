<?php 
// Set proper HTTP status
status_header(404);
nocache_headers();
get_header(); 
?>

<main class="error-page" style="min-height: 80vh; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #0f1419 0%, #1a202c 100%);">
    <div class="container" style="text-align: center; color: white;">
        <div style="max-width: 600px; margin: 0 auto;">
            <h1 style="font-size: 8rem; font-weight: bold; color: #ff9900; margin: 0; text-shadow: 0 0 20px rgba(255, 153, 0, 0.3);">404</h1>
            <h2 style="font-size: 2.5rem; margin: 1rem 0; color: #ffffff;">Page Not Found</h2>
            <p style="font-size: 1.2rem; color: #cbd5e0; margin: 2rem 0; line-height: 1.6;">
                The page you're looking for doesn't exist or has been moved.
            </p>
            
            <div style="margin: 3rem 0;">
                <a href="<?php echo home_url(); ?>" class="btn btn-primary" style="display: inline-block; background: #ff9900; color: white; padding: 1rem 2rem; border-radius: 8px; text-decoration: none; font-weight: 600; margin: 0.5rem; transition: all 0.3s ease;">
                    <i class="fas fa-home"></i> Go Home
                </a>
                <a href="<?php echo home_url('/events'); ?>" class="btn btn-outline" style="display: inline-block; border: 2px solid #ff9900; color: #ff9900; padding: 1rem 2rem; border-radius: 8px; text-decoration: none; font-weight: 600; margin: 0.5rem; transition: all 0.3s ease;">
                    <i class="fas fa-calendar"></i> Browse Events
                </a>
                <a href="<?php echo home_url('/community'); ?>" class="btn btn-outline" style="display: inline-block; border: 2px solid #ff9900; color: #ff9900; padding: 1rem 2rem; border-radius: 8px; text-decoration: none; font-weight: 600; margin: 0.5rem; transition: all 0.3s ease;">
                    <i class="fas fa-users"></i> Join Communities
                </a>
            </div>
            
            <div style="margin-top: 3rem; padding: 2rem; background: rgba(255, 255, 255, 0.1); border-radius: 12px; backdrop-filter: blur(10px);">
                <h3 style="color: #ff9900; margin-bottom: 1rem;">Quick Links</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; text-align: left;">
                    <a href="<?php echo home_url('/submit'); ?>" style="color: #cbd5e0; text-decoration: none; padding: 0.5rem; border-radius: 6px; transition: all 0.3s ease;">
                        <i class="fas fa-plus-circle" style="color: #ff9900; margin-right: 0.5rem;"></i>
                        Submit Event
                    </a>
                    <a href="<?php echo home_url('/track'); ?>" style="color: #cbd5e0; text-decoration: none; padding: 0.5rem; border-radius: 6px; transition: all 0.3s ease;">
                        <i class="fas fa-search" style="color: #ff9900; margin-right: 0.5rem;"></i>
                        Track Event
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(255, 153, 0, 0.3);
}
.btn-outline:hover {
    background: #ff9900;
    color: white;
}
</style>

<?php get_footer(); ?>