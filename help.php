<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NexBus Support & Help Center</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom redBus Style CSS -->
    <link href="css/style.css" rel="stylesheet">
    <style>
        .help-header {
            background: var(--redbus-red);
            color: white;
            padding: 80px 0 60px 0;
            text-align: center;
        }
        .help-search {
            max-width: 600px;
            margin: -25px auto 50px auto;
            position: relative;
            z-index: 10;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border-radius: 30px;
            background: white;
            padding: 5px 20px;
            display: flex;
            align-items: center;
        }
        .help-search input {
            border: none;
            width: 100%;
            padding: 15px;
            outline: none;
            font-size: 1.1rem;
        }
        .accordion-button:not(.collapsed) {
            color: var(--redbus-red);
            background-color: #fff5f5;
            box-shadow: inset 0 -1px 0 rgba(0,0,0,.125);
        }
        .contact-card {
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            height: 100%;
        }
    </style>
</head>
<body class="bg-light">

<!-- Navbar -->
<nav class="custom-navbar navbar-expand-lg border-bottom">
    <div class="container d-flex justify-content-between align-items-center">
        <!-- Logo -->
        <a class="navbar-brand brand-text m-0" href="index.php">
            <i class="fas fa-bus-alt"></i> NexBus
        </a>
        
        <!-- Right Links -->
        <div class="d-flex align-items-center">
            <a href="index.php" class="nav-right-link"><i class="fas fa-home"></i> Home</a>
            <?php if(isLoggedIn()): ?>
                <a href="<?= isAdmin() ? 'admin/dashboard.php' : 'profile.php' ?>" class="nav-right-link"><i class="fas fa-list"></i> My Bookings</a>
            <?php else: ?>
                <a href="login.php" class="nav-right-link"><i class="fas fa-user"></i> Login to view bookings</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="help-header">
    <div class="container">
        <h1 class="fw-bold mb-3">Hello, how can we help you?</h1>
        <p class="fs-5 opacity-75">Find answers to your questions or get in touch with our team.</p>
    </div>
</div>

<div class="container">
    <div class="help-search">
        <i class="fas fa-search text-muted fs-4"></i>
        <input type="text" id="faqSearch" placeholder="Type your question here (e.g. Cancel ticket)">
    </div>

    <div class="row mb-5">
        <div class="col-md-8 mx-auto">
            <h3 class="fw-bold mb-4">Frequently Asked Questions</h3>
            
            <div class="accordion" id="faqAccordion">
                
                <div class="accordion-item border-0 border-bottom">
                    <h2 class="accordion-header">
                        <button class="accordion-button fw-bold fs-5" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                            How do I cancel my bus ticket online?
                        </button>
                    </h2>
                    <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                        <div class="accordion-body text-muted">
                            To cancel your ticket, go to the <strong>My Bookings</strong> section (accessible from the top right navigation if you are logged in). Locate your upcoming journey and click the "Cancel Ticket" button. Your refund will be processed according to the cancellation policy of the specific bus operator.
                        </div>
                    </div>
                </div>

                <div class="accordion-item border-0 border-bottom">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold fs-5" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                            I missed my bus. Am I eligible for a refund?
                        </button>
                    </h2>
                    <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body text-muted">
                            NexBus provides a 100% refund if the bus is missed due to either NexBus or its partner company's fault. However, if the bus is missed due to any other reason not directly related to NexBus no refund is provided.
                        </div>
                    </div>
                </div>

                <div class="accordion-item border-0 border-bottom">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold fs-5" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                            Do I need to carry a printed copy of my ticket?
                        </button>
                    </h2>
                    <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body text-muted">
                            No, it is not mandatory to carry a printed copy. You can simply show the <strong>M-Ticket</strong> (sent to your email or SMS) along with a valid government-issued photo ID (Aadhar, PAN, Driving License, etc.) to the bus conductor before boarding.
                        </div>
                    </div>
                </div>

                <div class="accordion-item border-0 border-bottom">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold fs-5" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                            How can I use the Promo Codes?
                        </button>
                    </h2>
                    <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body text-muted">
                            While completing your booking on the Payment page, you will see an option to "Apply Offer Code". Enter any of the codes found on our homepage (e.g., FIRST, PRIMO200) to receive an instant discount on your total fare.
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Contact Support -->
    <div class="row mb-5 pb-5">
        <div class="col-12 text-center mb-4">
            <h3 class="fw-bold">Still need help?</h3>
            <p class="text-muted">Our customer support team is available 24/7 to assist you.</p>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="contact-card bg-white">
                <i class="fas fa-phone-alt fs-1 text-danger mb-3"></i>
                <h5 class="fw-bold">Call Us</h5>
                <p class="text-muted mb-0">1800-103-4400</p>
                <small class="text-muted">Available 24/7</small>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="contact-card bg-white">
                <i class="fas fa-envelope fs-1 text-danger mb-3"></i>
                <h5 class="fw-bold">Email Us</h5>
                <p class="text-muted mb-0">support@nexbus.com</p>
                <small class="text-muted">We reply within 24 hours</small>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="contact-card bg-white">
                <i class="fas fa-comments fs-1 text-danger mb-3"></i>
                <h5 class="fw-bold">Live Chat</h5>
                <p class="text-muted mb-0">Chat with Raya</p>
                <small class="text-muted">Instant virtual assistance</small>
            </div>
        </div>
    </div>

</div>

<?php include 'includes/footer.php'; ?>

<!-- Bootstrap JS for Accordion to work -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Simple filter for FAQ search
    document.getElementById('faqSearch').addEventListener('keyup', function() {
        let filter = this.value.toLowerCase();
        let items = document.querySelectorAll('.accordion-item');
        
        items.forEach(function(item) {
            let text = item.querySelector('.accordion-button').textContent.toLowerCase();
            if (text.includes(filter)) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    });
</script>

</body>
</html>
