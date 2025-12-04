<?php get_header(); ?>
<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/single-event.css">

<main class="single-event-page">
    <div class="container" style="padding-top: 100px; padding-bottom: 60px;">
        <div class="event-layout" style="justify-content: center;">
            <div class="event-main" style="max-width: 800px; margin: 0 auto;">
                <header class="event-header">
                    <div class="event-details">
                        <h1 class="event-title">Terms of Service</h1>
                        <p>Last updated: <?php echo date('F j, Y'); ?></p>
                    </div>
                </header>
                
                <section class="event-content" style="text-align: left;">
                    <h2>Acceptance of Terms</h2>
                    <p>By using TGK Events, you agree to these terms of service.</p>
                    
                    <h2>Event Submissions</h2>
                    <p>You are responsible for the accuracy of event information. We reserve the right to approve, edit, or reject event submissions.</p>
                    
                    <h2>Community Listings</h2>
                    <p>Community submissions must be tech-related and based in Kenya. We review all submissions before publication.</p>
                    
                    <h2>Prohibited Content</h2>
                    <p>No spam, illegal content, or misleading information. Events must be legitimate tech-related activities.</p>
                    
                    <h2>Intellectual Property</h2>
                    <p>You retain rights to your submitted content. We have the right to display and promote submitted events and communities.</p>
                    
                    <h2>Limitation of Liability</h2>
                    <p>We are not responsible for event cancellations, changes, or issues. Users attend events at their own risk.</p>
                    
                    <h2>Contact</h2>
                    <p>For terms questions, email us at <strong>privacy@test.com</strong></p>
                </section>
            </div>
        </div>
    </div>
</main>

<?php get_footer(); ?>