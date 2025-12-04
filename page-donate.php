<?php 
/*
Template Name: Donate Page
*/
get_header();
?>
<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/donate-page.css">

<main class="donate-page">
    <div class="container" style="padding-top: 100px; padding-bottom: 60px;">
        <!-- Payment Method Selection -->
        <section class="payment-selection">
            <div class="selection-container">
                <h1>Support Our IT Startup</h1>
                <p>We're a small IT startup working to create new and exciting tech solutions. Your donation helps us improve our services, reach more people, and build a better future with technology. Thank you for supporting our journey!</p>
                
                <h2 style="margin-top: 3rem; margin-bottom: 1rem; color: #ffffff;">Choose Payment Method</h2>
                <p style="margin-bottom: 2rem;">Select your preferred payment option to make a donation</p>
                
                <div class="payment-methods">
                    <div class="payment-option" onclick="selectPayment('mpesa')">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/1/15/M-PESA_LOGO-01.svg" alt="M-Pesa" class="payment-logo">
                        <h3>M-Pesa</h3>
                        <p>Pay with your mobile money</p>
                    </div>
                    
                    <div class="payment-option" onclick="selectPayment('paypal')">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/b/b5/PayPal.svg" alt="PayPal" class="payment-logo">
                        <h3>PayPal</h3>
                        <p>Pay with PayPal or card</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- PayPal Integration -->
        <section id="paypal-section" class="paypal-integration" style="display: none;">
            <div class="paypal-container">
                <h2>Complete Your Donation</h2>
                <p>You will be redirected to PayPal to complete your donation securely.</p>
                <div id="paypal-container-Z2RY8BGQDRRTG" style="margin: 2rem auto; max-width: 300px;"></div>
                <button class="btn btn-secondary" onclick="hidePayPal()">Back to Payment Options</button>
            </div>
        </section>
    </div>
</main>

<script>
function selectPayment(method) {
    if (method === 'mpesa') {
        alert('M-Pesa integration coming soon!');
    } else if (method === 'paypal') {
        showPayPal();
    }
}

function showPayPal() {
    document.querySelector('.payment-selection').style.display = 'none';
    document.getElementById('paypal-section').style.display = 'block';
}

function hidePayPal() {
    document.getElementById('paypal-section').style.display = 'none';
    document.querySelector('.payment-selection').style.display = 'block';
}

// Auto-load PayPal script
document.addEventListener('DOMContentLoaded', function() {
    const script = document.createElement('script');
    script.src = 'https://www.paypal.com/sdk/js?client-id=BAAt6Ct8Z44czdEtY7nrkcNol6IjtRhaCrmilNRlPCsgq155kUW2BPdF1JzWJViBO-BqLhBj8GNMffwmvY&components=hosted-buttons&disable-funding=venmo&currency=USD';
    script.onload = function() {
        paypal.HostedButtons({
            hostedButtonId: "Z2RY8BGQDRRTG",
        }).render("#paypal-container-Z2RY8BGQDRRTG");
    };
    document.head.appendChild(script);
});
</script>

<?php get_footer(); ?>