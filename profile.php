<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

// Strictly require user login
requireLogin();

$user_id = $_SESSION['user_id'];
$cancel_success = "";
$cancel_error = "";

// Handle ticket cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking_id'])) {
    $cancel_id = intval($_POST['cancel_booking_id']);
    
    try {
        // Start transaction to ensure atomicity
        $pdo->beginTransaction();
        
        // 1. Verify booking ownership and status
        $stmt = $pdo->prepare("SELECT id, booking_status FROM bookings WHERE id = ? AND user_id = ?");
        $stmt->execute([$cancel_id, $user_id]);
        $booking = $stmt->fetch();
        
        if ($booking && $booking['booking_status'] === 'Confirmed') {
            // 2. Set booking status to Cancelled
            $stmt = $pdo->prepare("UPDATE bookings SET booking_status = 'Cancelled' WHERE id = ?");
            $stmt->execute([$cancel_id]);
            
            // 3. Set payment status to Refunded
            $stmt = $pdo->prepare("UPDATE payments SET payment_status = 'Refunded' WHERE booking_id = ?");
            $stmt->execute([$cancel_id]);
            
            $pdo->commit();
            $cancel_success = "Ticket #NEX" . str_pad($cancel_id, 6, "0", STR_PAD_LEFT) . " cancelled successfully. Your refund has been initiated!";
        } else {
            $pdo->rollBack();
            $cancel_error = "Unable to cancel this ticket. It might already be cancelled or cannot be processed.";
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        $cancel_error = "Cancellation failed: " . $e->getMessage();
    }
}

// Fetch user profile details
try {
    $stmt = $pdo->prepare("SELECT full_name, email, phone, created_at FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_profile = $stmt->fetch();
    
    // Extract initials for avatar display
    $name_parts = explode(' ', $user_profile['full_name']);
    $initials = strtoupper(substr($name_parts[0], 0, 1) . (isset($name_parts[1]) ? substr($name_parts[1], 0, 1) : ''));
} catch (PDOException $e) {
    die("Error loading user profile: " . $e->getMessage());
}

// Fetch all bookings for the user
try {
    $stmt = $pdo->prepare("
        SELECT bk.id, bk.seat_numbers, bk.total_amount, bk.booking_status, bk.created_at,
               s.departure_time, s.arrival_time,
               b.bus_name, b.bus_number, b.bus_type,
               r.source_city, r.destination_city
        FROM bookings bk
        JOIN schedules s ON bk.schedule_id = s.id
        JOIN buses b ON s.bus_id = b.id
        JOIN routes r ON s.route_id = r.id
        WHERE bk.user_id = ?
        ORDER BY s.departure_time DESC
    ");
    $stmt->execute([$user_id]);
    $all_bookings = $stmt->fetchAll();
    
    // Categorize bookings
    $upcoming_bookings = [];
    $past_bookings = [];
    $current_time = date('Y-m-d H:i:s');
    
    foreach ($all_bookings as $booking) {
        if ($booking['booking_status'] === 'Confirmed' && $booking['departure_time'] > $current_time) {
            $upcoming_bookings[] = $booking;
        } else {
            $past_bookings[] = $booking;
        }
    }
} catch (PDOException $e) {
    $upcoming_bookings = [];
    $past_bookings = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings Dashboard | NexBus</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom redBus Style CSS -->
    <link href="css/style.css" rel="stylesheet">
    <style>
        .profile-container {
            margin-top: 120px;
            margin-bottom: 60px;
        }
        .empty-state {
            padding: 50px 20px;
            text-align: center;
            background: white;
            border-radius: 16px;
            border: 1px solid var(--border-color);
        }
    </style>
</head>
<body class="bg-light">

<!-- Navbar -->
<?php include 'includes/navbar.php'; ?>

<div class="container profile-container">
    
    <!-- Status Alerts -->
    <?php if ($cancel_success): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($cancel_success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($cancel_error): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($cancel_error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Profile Panel (Left) -->
        <div class="col-lg-4 mb-4">
            <div class="card profile-card">
                <div class="profile-card-header">
                    <div class="profile-avatar"><?= $initials ?></div>
                    <h4 class="fw-bold mb-1 text-white"><?= htmlspecialchars($user_profile['full_name']) ?></h4>
                    <span class="badge bg-danger rounded-pill px-3 py-2 mt-2">Verified Member</span>
                </div>
                <div class="card-body p-4">
                    <div class="mb-3 d-flex align-items-center">
                        <i class="fas fa-envelope text-muted fs-5 me-3"></i>
                        <div>
                            <small class="text-muted d-block" style="font-size:0.75rem;">Email Address</small>
                            <span class="fw-bold"><?= htmlspecialchars($user_profile['email']) ?></span>
                        </div>
                    </div>
                    <div class="mb-3 d-flex align-items-center">
                        <i class="fas fa-phone-alt text-muted fs-5 me-3"></i>
                        <div>
                            <small class="text-muted d-block" style="font-size:0.75rem;">Phone Number</small>
                            <span class="fw-bold"><?= htmlspecialchars($user_profile['phone']) ?></span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center border-top pt-3 mt-3">
                        <i class="fas fa-calendar-alt text-muted fs-5 me-3"></i>
                        <div>
                            <small class="text-muted d-block" style="font-size:0.75rem;">Customer Since</small>
                            <span class="fw-bold text-dark"><?= date('F Y', strtotime($user_profile['created_at'])) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bookings Panel (Right) -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4 flex-wrap gap-3">
                    <h3 class="fw-bold text-dark mb-0"><i class="fas fa-ticket-alt me-2 text-danger"></i> My Journeys</h3>
                    <!-- Nav Tabs -->
                    <div class="nav nav-tabs border-0" id="booking-tabs" role="tablist">
                        <button class="booking-tab-btn active" id="upcoming-tab" data-bs-toggle="tab" data-bs-target="#upcoming" type="button" role="tab"><i class="fas fa-hourglass-start me-1"></i> Upcoming</button>
                        <button class="booking-tab-btn ms-2" id="history-tab" data-bs-toggle="tab" data-bs-target="#history" type="button" role="tab"><i class="fas fa-history me-1"></i> Past & Cancelled</button>
                    </div>
                </div>

                <div class="tab-content" id="booking-tabs-content">
                    <!-- Upcoming Journeys Tab -->
                    <div class="tab-pane fade show active" id="upcoming" role="tabpanel">
                        <?php if (empty($upcoming_bookings)): ?>
                            <div class="empty-state">
                                <img src="https://cdn-icons-png.flaticon.com/512/2083/2083161.png" width="80" class="opacity-25 mb-3" alt="No bookings">
                                <h5 class="fw-bold text-muted">No Upcoming Bookings Found</h5>
                                <p class="text-muted small">Ready to explore? Search for buses and start booking today!</p>
                                <a href="index.php" class="btn btn-primary-custom mt-2">Search Buses</a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($upcoming_bookings as $b): ?>
                                <div class="card booking-card">
                                    <div class="card-body p-4">
                                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                                            <div>
                                                <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-2 rounded-pill"><i class="fas fa-check-circle me-1"></i> Confirmed</span>
                                                <small class="text-muted ms-2">Booking ID: #NEX<?= str_pad($b['id'], 6, "0", STR_PAD_LEFT) ?></small>
                                            </div>
                                            <div class="text-danger fw-bold fs-5 mt-2 mt-sm-0">₹<?= number_format($b['total_amount'], 2) ?></div>
                                        </div>

                                        <div class="row align-items-center mb-3">
                                            <div class="col-md-5">
                                                <small class="text-muted d-block">ROUTE</small>
                                                <strong class="fs-5"><?= htmlspecialchars($b['source_city']) ?> <i class="fas fa-arrow-right mx-1 text-muted fs-6"></i> <?= htmlspecialchars($b['destination_city']) ?></strong>
                                            </div>
                                            <div class="col-md-4 mt-2 mt-md-0">
                                                <small class="text-muted d-block">DEPARTURE</small>
                                                <strong><?= date('D, d M Y - H:i', strtotime($b['departure_time'])) ?></strong>
                                            </div>
                                            <div class="col-md-3 mt-2 mt-md-0">
                                                <small class="text-muted d-block">SEAT(S)</small>
                                                <span class="text-primary fw-bold"><?= htmlspecialchars($b['seat_numbers']) ?></span>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center border-top pt-3 flex-wrap gap-2">
                                            <small class="text-muted"><i class="fas fa-bus-alt me-1"></i> <?= htmlspecialchars($b['bus_name']) ?> (<?= htmlspecialchars($b['bus_type']) ?>)</small>
                                            <div class="d-flex gap-2">
                                                <a href="ticket.php?booking_id=<?= $b['id'] ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3"><i class="fas fa-file-invoice me-1"></i> View Ticket</a>
                                                <!-- Secure Cancel Form -->
                                                <form action="profile.php" method="POST" onsubmit="return confirmCancellation('#NEX<?= str_pad($b['id'], 6, '0', STR_PAD_LEFT) ?>')">
                                                    <input type="hidden" name="cancel_booking_id" value="<?= $b['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3"><i class="fas fa-trash-alt me-1"></i> Cancel Ticket</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Past & Cancelled Tab -->
                    <div class="tab-pane fade" id="history" role="tabpanel">
                        <?php if (empty($past_bookings)): ?>
                            <div class="empty-state">
                                <i class="fas fa-history text-muted fs-1 opacity-25 mb-3"></i>
                                <h5 class="fw-bold text-muted">No History Found</h5>
                                <p class="text-muted small">You don't have any past journeys or cancelled bookings.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($past_bookings as $b): ?>
                                <?php 
                                    $is_cancelled = ($b['booking_status'] === 'Cancelled');
                                    $badge_class = $is_cancelled ? 'danger' : 'secondary';
                                    $badge_text = $is_cancelled ? 'Cancelled' : 'Completed';
                                    $card_opacity = $is_cancelled ? 'opacity-75' : '';
                                ?>
                                <div class="card booking-card <?= $card_opacity ?>" style="background: #fdfdfd;">
                                    <div class="card-body p-4">
                                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                                            <div>
                                                <span class="badge bg-<?= $badge_class ?> bg-opacity-10 text-<?= $badge_class ?> fw-bold px-3 py-2 rounded-pill"><i class="fas <?= $is_cancelled ? 'fa-times-circle' : 'fa-check-circle' ?> me-1"></i> <?= $badge_text ?></span>
                                                <small class="text-muted ms-2">Booking ID: #NEX<?= str_pad($b['id'], 6, "0", STR_PAD_LEFT) ?></small>
                                            </div>
                                            <div class="text-secondary fw-bold fs-5 mt-2 mt-sm-0">₹<?= number_format($b['total_amount'], 2) ?></div>
                                        </div>

                                        <div class="row align-items-center mb-3">
                                            <div class="col-md-5">
                                                <small class="text-muted d-block">ROUTE</small>
                                                <strong class="text-muted"><?= htmlspecialchars($b['source_city']) ?> &rarr; <?= htmlspecialchars($b['destination_city']) ?></strong>
                                            </div>
                                            <div class="col-md-4 mt-2 mt-md-0">
                                                <small class="text-muted d-block">DEPARTURE</small>
                                                <span class="text-muted"><?= date('D, d M Y - H:i', strtotime($b['departure_time'])) ?></span>
                                            </div>
                                            <div class="col-md-3 mt-2 mt-md-0">
                                                <small class="text-muted d-block">SEAT(S)</small>
                                                <span class="text-muted"><?= htmlspecialchars($b['seat_numbers']) ?></span>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center border-top pt-3 flex-wrap gap-2">
                                            <small class="text-muted"><i class="fas fa-bus-alt me-1"></i> <?= htmlspecialchars($b['bus_name']) ?> (<?= htmlspecialchars($b['bus_type']) ?>)</small>
                                            <?php if (!$is_cancelled): ?>
                                                <a href="ticket.php?booking_id=<?= $b['id'] ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3"><i class="fas fa-file-invoice me-1"></i> View Ticket</a>
                                            <?php else: ?>
                                                <span class="text-danger small fw-bold"><i class="fas fa-undo me-1"></i> Refund Refunded to Bank</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include Footer -->
<?php include 'includes/footer.php'; ?>

<script>
    function confirmCancellation(bookingId) {
        return confirm("Are you sure you want to cancel booking " + bookingId + "? This will release your selected seats and initiate an immediate refund.");
    }
</script>

</body>
</html>
