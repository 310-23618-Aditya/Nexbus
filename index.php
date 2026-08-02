<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

// Fetch all unique cities for datalist
try {
    $stmt = $pdo->query("SELECT DISTINCT source_city AS city FROM routes UNION SELECT DISTINCT destination_city FROM routes ORDER BY city ASC");
    $all_cities = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $all_cities = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NexBus - Book Bus Tickets Online</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom redBus Style CSS -->
    <link href="css/style.css" rel="stylesheet">
</head>
<body>

<!-- Top Top Banner -->
<div class="bg-light text-center py-2 border-bottom" style="font-size: 0.85rem; font-weight: 600;">
    <span class="text-danger"><i class="fas fa-gift"></i> Get 10% Discount</span> Use code APP10 on app <button class="btn btn-sm btn-outline-danger ms-3 rounded-pill px-3">Install App</button>
</div>

<!-- Navbar -->
<nav class="custom-navbar navbar-expand-lg">
    <div class="container d-flex justify-content-between align-items-center">
        <!-- Logo -->
        <a class="navbar-brand brand-text m-0" href="index.php">
            <i class="fas fa-bus-alt"></i> NexBus
        </a>

        <!-- Center Icons -->
        <div class="d-none d-lg-flex align-items-center">
            <a href="index.php" class="nav-link active">
                <i class="fas fa-bus"></i>
                Bus tickets
            </a>
            <a href="#" class="nav-link" onclick="alert('Train booking feature coming soon!')">
                <i class="fas fa-train"></i>
                Train tickets
            </a>
            <a href="#" class="nav-link" onclick="alert('Hotel booking feature coming soon!')">
                <i class="fas fa-hotel"></i>
                Hotels
            </a>
        </div>

        <!-- Right Links -->
        <div class="d-flex align-items-center flex-wrap">
            <a href="<?= isLoggedIn() ? (isAdmin() ? 'admin/dashboard.php' : 'profile.php') : 'login.php' ?>" class="nav-right-link"><i class="fas fa-list"></i> Bookings</a>
            <a href="help.php" class="nav-right-link"><i class="fas fa-question-circle"></i> Help</a>
            
            <?php if(isLoggedIn()): ?>
                <a href="<?= isAdmin() ? 'admin/dashboard.php' : 'profile.php' ?>" class="nav-right-link"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['name']) ?></a>
                <a href="logout.php" class="nav-right-link text-danger"><i class="fas fa-sign-out-alt"></i></a>
            <?php else: ?>
                <a href="login.php" class="nav-right-link"><i class="fas fa-user"></i> Account</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="hero-section text-center">
    <div class="container">
        <h1 class="hero-title">India's No. 1 online<br>bus ticket booking site</h1>
    </div>
</section>

<!-- Search Widget -->
<div class="container search-widget-container">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-11">
            <form action="search.php" method="GET">
                <div class="search-widget">
                    <datalist id="cityList">
                        <?php foreach($all_cities as $city): ?>
                            <option value="<?= htmlspecialchars($city) ?>">
                        <?php endforeach; ?>
                    </datalist>
                    
                    <div class="search-input-group">
                        <i class="fas fa-city search-icon"></i>
                        <div class="search-content w-100">
                            <label>From</label>
                            <input type="text" name="source" list="cityList" placeholder="Mumbai, Delhi" autocomplete="off" required>
                        </div>
                        <div class="swap-btn" onclick="swapLocations()"><i class="fas fa-exchange-alt"></i></div>
                    </div>
                    
                    <div class="search-input-group">
                        <i class="fas fa-city search-icon"></i>
                        <div class="search-content w-100">
                            <label>To</label>
                            <input type="text" name="destination" list="cityList" placeholder="Pune, Bangalore" autocomplete="off" required>
                        </div>
                    </div>
                    
                    <div class="search-input-group">
                        <i class="fas fa-calendar-alt search-icon"></i>
                        <div class="search-content w-100 d-flex justify-content-between align-items-center flex-wrap">
                            <div>
                                <label>Date of Journey</label>
                                <input type="text" name="date" placeholder="Select Date" onfocus="(this.type='date')" required style="font-size: 1.1rem; max-width: 150px;">
                            </div>
                            <div class="mt-2 mt-md-0 d-none d-md-block">
                                <span class="badge rounded-pill bg-light text-dark border p-2 px-3" onclick="setToday()" style="cursor:pointer;">Today</span>
                                <span class="badge rounded-pill bg-danger text-white border-danger p-2 px-3 ms-1" onclick="setTomorrow()" style="cursor:pointer;">Tomorrow</span>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-search-hero">SEARCH BUSES</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="py-5"></div> <!-- Spacer -->

<!-- Offers Section -->
<section class="py-4">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <h2 class="section-title mb-0">Offers for you</h2>
            <a href="#" class="text-primary text-decoration-none fw-bold mt-2 mt-md-0">View more</a>
        </div>
        
        <div class="mb-4">
            <button class="btn btn-sm rounded-pill px-4 filter-btn btn-danger active" data-filter="all">All</button>
            <button class="btn btn-sm rounded-pill px-4 ms-2 filter-btn btn-outline-secondary" data-filter="bus">Bus</button>
            <button class="btn btn-sm rounded-pill px-4 ms-2 filter-btn btn-outline-secondary" data-filter="train">Train</button>
        </div>

        <div class="row" id="offersContainer">
            <div class="col-12 col-md-6 col-lg-3 mb-4 offer-item" data-category="bus">
                <div class="offer-card offer-bg-1">
                    <div>
                        <span class="offer-badge">Bus</span>
                        <h4 class="offer-title">Save up to Rs 250 on bus tickets</h4>
                        <p class="small text-white-50 mb-2">Valid till 31 May</p>
                        <div class="offer-code-box"><i class="fas fa-tag"></i> FIRST</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3 mb-4 offer-item" data-category="bus">
                <div class="offer-card offer-bg-2">
                    <div>
                        <span class="offer-badge text-dark">Bus</span>
                        <h4 class="offer-title text-dark">Save up to Rs 200 on Primo.</h4>
                        <p class="small text-dark mb-2 opacity-75">Valid till 31 May</p>
                        <div class="offer-code-box"><i class="fas fa-tag"></i> PRIMO200</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3 mb-4 offer-item" data-category="train">
                <div class="offer-card offer-bg-3">
                    <div>
                        <span class="offer-badge">Train</span>
                        <h4 class="offer-title">Save up to Rs 300 on IRCTC Trains</h4>
                        <p class="small text-white-50 mb-2">Valid till 31 May</p>
                        <div class="offer-code-box"><i class="fas fa-tag"></i> FESTIVE300</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3 mb-4 offer-item" data-category="bus">
                <div class="offer-card bg-light border text-dark">
                    <div>
                        <span class="offer-badge bg-secondary text-white">Bus</span>
                        <h4 class="offer-title">Save up to Rs 100 on NueGo</h4>
                        <p class="small text-muted mb-2">Valid till 31 May</p>
                        <div class="offer-code-box"><i class="fas fa-tag"></i> NUEGO10</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Govt Buses Section -->
<section class="py-5">
    <div class="container">
        <h2 class="section-title">Government Buses</h2>
        <div class="row g-4 mt-2">
            <div class="col-12 col-md-6 col-lg-3">
                <div class="govt-bus-card">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/4/4b/APSRTC_Logo.png" class="govt-logo" alt="APSRTC">
                    <h5 class="fw-bold d-inline-block">APSRTC</h5> <span class="govt-rating"><i class="fas fa-star"></i> 3.85</span>
                    <p class="small text-muted mt-2">1539 services including Garuda Plus and more</p>
                    <div class="mt-4 pt-3 border-top text-danger fw-bold small">24*7 customer service</div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="govt-bus-card">
                    <img src="https://upload.wikimedia.org/wikipedia/en/e/ee/TSRTC_Logo.png" class="govt-logo" alt="TSRTC">
                    <h5 class="fw-bold d-inline-block">TGSRTC</h5> <span class="govt-rating"><i class="fas fa-star"></i> 3.71</span>
                    <p class="small text-muted mt-2">1450 services including Garuda Plus and more</p>
                    <div class="mt-4 pt-3 border-top text-danger fw-bold small">24*7 customer service</div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="govt-bus-card">
                    <img src="https://upload.wikimedia.org/wikipedia/en/2/23/Kerala_State_Road_Transport_Corporation_logo.png" class="govt-logo" alt="KSRTC">
                    <h5 class="fw-bold d-inline-block">KERALA RTC</h5> <span class="govt-rating"><i class="fas fa-star"></i> 3.85</span>
                    <p class="small text-muted mt-2">940 services including Swift, AC Multiaxle and more</p>
                    <div class="mt-4 pt-3 border-top text-danger fw-bold small">24*7 customer service</div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="govt-bus-card">
                    <img src="https://cdn-icons-png.flaticon.com/512/1043/1043326.png" class="govt-logo" alt="KTCL">
                    <h5 class="fw-bold d-inline-block">KTCL</h5> <span class="govt-rating"><i class="fas fa-star"></i> 3.83</span>
                    <p class="small text-muted mt-2">60 services including Volvo Bus, AC/Non AC and more</p>
                    <div class="mt-4 pt-3 border-top text-danger fw-bold small">24*7 customer service</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials -->
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="section-title">Testimonials</h2>
        <p class="text-muted">Hear from our satisfied customers in their own words</p>
        
        <div class="row mt-4 g-4">
            <div class="col-12 col-md-4">
                <div class="testimonial-box">
                    <p class="fs-5">All things great. One of the best bus services.</p>
                    <div class="mt-4">
                        <strong class="d-block">Shashibhushan Nayak</strong>
                        <small class="text-muted">NexBus customer since 2017</small>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="testimonial-box">
                    <p class="fs-5">Best on-time service with comfortable seats.</p>
                    <div class="mt-4">
                        <strong class="d-block">Amol Bodhare</strong>
                        <small class="text-muted">NexBus customer since 2015</small>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="testimonial-box">
                    <p class="fs-5">Incredible Journey. Safest and comfortable.</p>
                    <div class="mt-4">
                        <strong class="d-block">Suresh Kumar</strong>
                        <small class="text-muted">NexBus customer since 2016</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- App Banner -->
<section class="py-5">
    <div class="container">
        <div class="app-banner">
            <div class="app-banner-content row align-items-center">
                <div class="col-12 col-md-6 text-center text-md-start">
                    <h2 class="fw-bold mb-3">Grab 10% off now</h2>
                    <p class="fs-5 mb-0">Download App to unlock offer!</p>
                </div>
                <div class="col-12 col-md-6 mt-4 mt-md-0">
                    <div class="d-flex justify-content-center justify-content-md-end align-items-center gap-4">
                        <div>
                            <div class="mb-3">
                                <span class="fs-4 fw-bold"><i class="fas fa-star text-white"></i> 4.6</span><br>
                                <small>10 crore+ Downloads</small>
                            </div>
                            <div>
                                <span class="fs-4 fw-bold"><i class="fas fa-star text-white"></i> 4.7</span><br>
                                <small>1.5 crore+ Downloads</small>
                            </div>
                        </div>
                        <div>
                            <!-- Fake QR Code -->
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=DownloadNexBus" class="bg-white p-2 rounded" alt="QR">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- SEO Text -->
<section class="py-5 border-top">
    <div class="container seo-text">
        <h2 class="fw-bold text-dark fs-4 mb-4">NexBus: India's Leading Online Bus Booking Platform</h2>
        <p>NexBus is India's leading bus ticket booking platform for over 18 years and 56+ million satisfied users. It offers a seamless online ticket booking experience for millions of people.</p>
        <p>With 5200+ bus operators and 730000+ routes on NexBus, you can easily find buses to your destination. You can check the best price with exclusive discounts and offers when booking train or bus tickets.</p>
        
        <h3>Why Choose NexBus for Bus Booking?</h3>
        <p>Below are some reasons to choose NexBus for booking bus tickets.</p>
        <ul>
            <li><strong>Free Cancellation</strong> - Cancel bus tickets without paying cancellation charges.</li>
            <li><strong>Flexi Ticket</strong> - Select a Flexi ticket to modify your travel date at least 8 hours before departure.</li>
            <li><strong>Earn Rewards</strong> - Refer your friend and get INR 100 in your NexBus wallet after they complete their first trip.</li>
            <li><strong>Booking for Women</strong> - Access exclusive deals for women travellers, view the number of women on your bus, enjoy priority helplines, and find buses preferred by women.</li>
            <li><strong>Primo Services</strong> - Select top-rated bus operators that offer timely and customer-friendly Primo services.</li>
            <li><strong>24/7 Customer Support</strong> - Receive 24/7 customer service for any assistance related to bookings.</li>
        </ul>
    </div>
</section>

<!-- Include Footer -->
<?php include 'includes/footer.php'; ?>

<!-- Script to handle interactions -->
<script>
    function swapLocations() {
        let from = document.querySelector('input[name="source"]');
        let to = document.querySelector('input[name="destination"]');
        let temp = from.value;
        from.value = to.value;
        to.value = temp;
    }

    function setToday() {
        let today = new Date().toISOString().split('T')[0];
        document.querySelector('input[name="date"]').value = today;
    }

    function setTomorrow() {
        let tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        document.querySelector('input[name="date"]').value = tomorrow.toISOString().split('T')[0];
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Set minimum date
        var today = new Date().toISOString().split('T')[0];
        document.querySelector('input[name="date"]').setAttribute('min', today);

        // Filter Functionality
        const filterBtns = document.querySelectorAll('.filter-btn');
        const offerItems = document.querySelectorAll('.offer-item');

        filterBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                // Remove active classes
                filterBtns.forEach(b => {
                    b.classList.remove('btn-danger', 'active');
                    b.classList.add('btn-outline-secondary');
                });
                
                // Add active class to clicked
                btn.classList.remove('btn-outline-secondary');
                btn.classList.add('btn-danger', 'active');

                const filter = btn.getAttribute('data-filter');

                offerItems.forEach(item => {
                    if (filter === 'all' || item.getAttribute('data-category') === filter) {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        });
    });
</script>

</body>
</html>
