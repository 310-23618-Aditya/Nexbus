<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

requireLogin();

// If coming from the booking page, we should have POST data
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['schedule_id']) && isset($_POST['selected_seats']) && !isset($_POST['process_payment'])) {
    $schedule_id = $_POST['schedule_id'];
    $selected_seats = $_POST['selected_seats']; // Comma separated string e.g., "S1,S2"
    
    // Fetch schedule to get the base fare
    $stmt = $pdo->prepare("SELECT base_fare FROM schedules WHERE id = ?");
    $stmt->execute([$schedule_id]);
    $schedule = $stmt->fetch();
    
    if (!$schedule) {
        die("Invalid Schedule.");
    }
    
    $seats_array = explode(',', $selected_seats);
    $total_seats = count($seats_array);
    
    // Handle coupon values from booking.php
    $total_amount = isset($_POST['total_amount']) ? floatval($_POST['total_amount']) : ($total_seats * $schedule['base_fare']);
    $discount_amount = isset($_POST['discount_amount']) ? floatval($_POST['discount_amount']) : 0.0;
    $applied_coupon = isset($_POST['applied_coupon']) ? sanitizeInput($_POST['applied_coupon']) : '';
    
} elseif (isset($_POST['process_payment'])) {
    // Handling the actual payment submission
    $schedule_id = $_POST['schedule_id'];
    $selected_seats = $_POST['selected_seats'];
    $total_amount = $_POST['total_amount'];
    $total_seats = count(explode(',', $selected_seats));
    $user_id = $_SESSION['user_id'];
    
    try {
        // Start a database transaction
        $pdo->beginTransaction();
        
        // 1. Insert into bookings table
        $stmt = $pdo->prepare("INSERT INTO bookings (user_id, schedule_id, seat_numbers, total_seats, total_amount, booking_status) VALUES (?, ?, ?, ?, ?, 'Confirmed')");
        $stmt->execute([$user_id, $schedule_id, $selected_seats, $total_seats, $total_amount]);
        $booking_id = $pdo->lastInsertId();
        
        // 2. Insert into payments table (Fake Transaction ID)
        $transaction_id = 'TXN' . strtoupper(uniqid());
        $stmt = $pdo->prepare("INSERT INTO payments (booking_id, transaction_id, payment_method, amount, payment_status) VALUES (?, ?, 'Credit Card', ?, 'Success')");
        $stmt->execute([$booking_id, $transaction_id, $total_amount]);
        
        // Commit transaction
        $pdo->commit();
        
        // --- SEND EMAIL NOTIFICATION ---
        try {
            // Fetch user and route details for the email
            $stmt = $pdo->prepare("
                SELECT u.email, u.full_name, r.source_city, r.destination_city, s.departure_time 
                FROM users u 
                JOIN schedules s ON s.id = ? 
                JOIN routes r ON r.id = s.route_id 
                WHERE u.id = ?
            ");
            $stmt->execute([$schedule_id, $user_id]);
            $email_data = $stmt->fetch();
            
            if ($email_data && !empty($email_data['email'])) {
                $to = $email_data['email'];
                $subject = "NexBus Ticket Confirmation - #" . str_pad($booking_id, 6, "0", STR_PAD_LEFT);
                
                $message = "
                <html>
                <head>
                    <title>Your NexBus Ticket</title>
                </head>
                <body style='font-family: Arial, sans-serif; color: #333;'>
                    <h2>Booking Confirmed!</h2>
                    <p>Dear {$email_data['full_name']},</p>
                    <p>Thank you for booking with NexBus. Your payment of <strong>₹" . number_format($total_amount, 2) . "</strong> was successful (Transaction ID: $transaction_id).</p>
                    <hr>
                    <h3>Journey Details:</h3>
                    <ul>
                        <li><strong>Route:</strong> {$email_data['source_city']} to {$email_data['destination_city']}</li>
                        <li><strong>Departure:</strong> " . date('d M Y - h:i A', strtotime($email_data['departure_time'])) . "</li>
                        <li><strong>Seats Booked:</strong> $selected_seats ($total_seats Seats)</li>
                    </ul>
                    <hr>
                    <p>You can view your ticket anytime in your <a href='http://localhost:8888/nexbus/profile.php'>NexBus Profile</a>.</p>
                    <p>Safe travels!</p>
                </body>
                </html>
                ";
                
                // Always set content-type when sending HTML email
                $headers = "MIME-Version: 1.0" . "\r\n";
                $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                $headers .= "From: no-reply@nexbus.com" . "\r\n";
                
                // Use @ to suppress warnings if SMTP is not configured locally
                @mail($to, $subject, $message, $headers);
            }
        } catch (Exception $mailEx) {
            // Silently fail email sending so it doesn't interrupt the booking flow
        }
        // -------------------------------
        
        // Redirect to ticket page
        header("Location: ticket.php?booking_id=" . $booking_id);
        exit();
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        die("Payment Processing Failed: " . $e->getMessage());
    }
} else {
    // If accessed without form data, redirect to home
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Payment | NexBus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="css/style.css" rel="stylesheet">
    <style>
        .payment-card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border: none;
            overflow: hidden;
        }
        .payment-header {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .loader-overlay {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(255,255,255,0.9);
            z-index: 9999;
            display: none;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
    </style>
</head>
<body class="bg-light">

<?php include 'includes/navbar.php'; ?>

<!-- Fake Payment Loading Overlay -->
<div class="loader-overlay" id="paymentLoader">
    <div class="spinner-border text-success" role="status" style="width: 3rem; height: 3rem;">
        <span class="visually-hidden">Loading...</span>
    </div>
    <h4 class="mt-3 text-success">Processing Payment...</h4>
    <p class="text-muted">Please do not refresh the page</p>
</div>

<div class="container" style="margin-top: 100px; margin-bottom: 50px;">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card payment-card">
                <div class="payment-header">
                    <i class="fas fa-lock fa-3x mb-3"></i>
                    <h3>Secure Checkout</h3>
                    <p class="mb-0">Amount to pay: <strong>₹<?= number_format($total_amount, 2) ?></strong></p>
                </div>
                <div class="card-body p-4">
                    <!-- Price Breakdown Receipt -->
                    <div class="bg-light p-3 rounded-3 mb-4 border border-dashed">
                        <h6 class="fw-bold mb-3 text-dark"><i class="fas fa-receipt me-1 text-success"></i> Payment Summary</h6>
                        <div class="d-flex justify-content-between mb-2 text-muted small">
                            <span>Base Fare (<?= $total_seats ?> Seat<?= $total_seats > 1 ? 's' : '' ?>)</span>
                            <span>₹<?= number_format($total_seats * $schedule['base_fare'], 2) ?></span>
                        </div>
                        <?php if ($discount_amount > 0): ?>
                            <div class="d-flex justify-content-between mb-2 text-success small fw-bold">
                                <span>Discount (Coupon: <?= htmlspecialchars($applied_coupon) ?>)</span>
                                <span>- ₹<?= number_format($discount_amount, 2) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between mb-2 text-muted small">
                            <span>Taxes & Fees (5%)</span>
                            <span>₹<?= number_format(($total_seats * $schedule['base_fare'] - $discount_amount) * 0.05, 2) ?></span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between fw-bold text-dark fs-5">
                            <span>Amount to Pay</span>
                            <span>₹<?= number_format($total_amount, 2) ?></span>
                        </div>
                    </div>

                    <h5 class="mb-4 text-center text-muted">Enter Card Details (Demo Only)</h5>
                    
                    <form action="payment.php" method="POST" id="checkoutForm">
                        <input type="hidden" name="process_payment" value="1">
                        <input type="hidden" name="schedule_id" value="<?= htmlspecialchars($schedule_id) ?>">
                        <input type="hidden" name="selected_seats" value="<?= htmlspecialchars($selected_seats) ?>">
                        <input type="hidden" name="total_amount" value="<?= htmlspecialchars($total_amount) ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">Name on Card</label>
                            <input type="text" class="form-control" id="cardName" value="<?= htmlspecialchars($_SESSION['name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Card Number</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="far fa-credit-card"></i></span>
                                <input type="text" class="form-control" id="cardNumber" placeholder="1234 5678 9101 1121" maxlength="19" required>
                            </div>
                        </div>
                        <div class="row mb-4">
                            <div class="col-6">
                                <label class="form-label">Expiry Date</label>
                                <input type="text" class="form-control" id="cardExpiry" placeholder="MM/YY" maxlength="5" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">CVV</label>
                                <input type="password" class="form-control" id="cardCvv" placeholder="123" maxlength="3" required>
                            </div>
                        </div>
                        
                        <button type="button" onclick="simulatePayment()" class="btn btn-success w-100 py-3 fw-bold fs-5 shadow-sm">Pay ₹<?= number_format($total_amount, 2) ?></button>
                    </form>
                    
                    <div class="text-center mt-4">
                        <small class="text-muted"><i class="fas fa-shield-alt me-1 text-success"></i> Payments are 100% secure and encrypted.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
// Format card number with spaces
document.getElementById('cardNumber').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    let formattedValue = '';
    for (let i = 0; i < value.length; i++) {
        if (i > 0 && i % 4 === 0) formattedValue += ' ';
        formattedValue += value[i];
    }
    e.target.value = formattedValue;
});

// Format expiry date with slash
document.getElementById('cardExpiry').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    if (value.length >= 2) {
        value = value.substring(0, 2) + '/' + value.substring(2, 4);
    }
    e.target.value = value;
});

// Validate CVV to be numbers only
document.getElementById('cardCvv').addEventListener('input', function(e) {
    e.target.value = e.target.value.replace(/\D/g, '');
});

function simulatePayment() {
    const name = document.getElementById('cardName').value;
    const number = document.getElementById('cardNumber').value.replace(/\s/g, '');
    const expiry = document.getElementById('cardExpiry').value;
    const cvv = document.getElementById('cardCvv').value;

    if (!name || number.length < 16 || expiry.length < 5 || cvv.length < 3) {
        alert("Please fill in all card details correctly.");
        return;
    }

    // Validate expiry date logic (e.g. month <= 12)
    const month = parseInt(expiry.substring(0, 2));
    if (month > 12 || month < 1) {
        alert("Invalid expiry month.");
        return;
    }

    const loader = document.getElementById('paymentLoader');
    const loaderText = loader.querySelector('h4');
    loader.style.display = 'flex';
    
    loaderText.textContent = "Connecting to Bank...";

    setTimeout(() => {
        loaderText.textContent = "Verifying Details...";
    }, 1500);

    setTimeout(() => {
        loaderText.textContent = "Processing Payment...";
    }, 3000);

    setTimeout(() => {
        loaderText.classList.remove('text-success');
        loaderText.style.color = '#28a745';
        loaderText.textContent = "Payment Successful!";
        setTimeout(() => {
            document.getElementById('checkoutForm').submit();
        }, 500);
    }, 4500);
}
</script>

</body>
</html>
