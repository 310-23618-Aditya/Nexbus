<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

// Ensure user is logged in to book a seat
requireLogin();

if (!isset($_GET['schedule_id'])) {
    header("Location: index.php");
    exit();
}

$schedule_id = $_GET['schedule_id'];

// Fetch schedule and bus details
$stmt = $pdo->prepare("
    SELECT s.*, b.bus_name, b.bus_number, b.bus_type, b.seat_layout, b.total_seats, r.source_city, r.destination_city 
    FROM schedules s
    JOIN buses b ON s.bus_id = b.id
    JOIN routes r ON s.route_id = r.id
    WHERE s.id = ?
");
$stmt->execute([$schedule_id]);
$schedule = $stmt->fetch();

if (!$schedule) {
    die("Invalid Schedule ID");
}

// Fetch already booked seats for this schedule
$stmt = $pdo->prepare("SELECT seat_numbers FROM bookings WHERE schedule_id = ? AND booking_status != 'Cancelled'");
$stmt->execute([$schedule_id]);
$bookings = $stmt->fetchAll();

$booked_seats = [];
foreach ($bookings as $b) {
    $seats = explode(',', $b['seat_numbers']);
    foreach ($seats as $seat) {
        $booked_seats[] = trim($seat);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Seats | NexBus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="css/style.css" rel="stylesheet">
    <style>
        .seat-map-container {
            background: #fff;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .bus-layout {
            border: 2px solid #ddd;
            border-radius: 20px;
            padding: 20px;
            position: relative;
        }
        .driver-wheel {
            position: absolute;
            top: 20px;
            right: 30px;
            font-size: 24px;
            color: #ccc;
        }
        .seat-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        .seat-group {
            display: flex;
            gap: 10px;
        }
        .seat {
            width: 45px;
            height: 45px;
            border: 2px solid var(--primary-color);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.2s;
            background: white;
            color: var(--primary-color);
        }
        .sleeper-seat {
            width: 80px;
            height: 40px;
            border-radius: 4px;
        }
        .semi-sleeper-seat {
            height: 55px;
            border-radius: 15px 15px 5px 5px;
        }
        .seat:hover:not(.booked) {
            background: #ffe6eb;
        }
        .seat.selected {
            background: var(--primary-color);
            color: white;
            transform: scale(1.1);
        }
        .seat.booked {
            background: #e9ecef;
            border-color: #ced4da;
            color: #adb5bd;
            cursor: not-allowed;
        }
        .legend-box {
            width: 20px;
            height: 20px;
            border-radius: 4px;
            display: inline-block;
            vertical-align: middle;
            margin-right: 5px;
        }
    </style>
</head>
<body class="bg-light">

<?php include 'includes/navbar.php'; ?>

<div class="container" style="margin-top: 100px; margin-bottom: 50px;">
    <div class="row">
        <!-- Seat Map Column -->
        <div class="col-md-8 mb-4">
            <div class="seat-map-container">
                <h4 class="mb-4 fw-bold">Select Your Seats</h4>
                
                <div class="d-flex justify-content-center mb-4 gap-4">
                    <div><span class="legend-box" style="border: 2px solid var(--primary-color); background: white;"></span> Available</div>
                    <div><span class="legend-box" style="background: var(--primary-color);"></span> Selected</div>
                    <div><span class="legend-box" style="background: #e9ecef; border: 2px solid #ced4da;"></span> Booked</div>
                </div>

                <div class="bus-layout mx-auto" style="max-width: 400px;">
                    <i class="fas fa-steering-wheel driver-wheel"></i>
                    <div class="mt-5 pt-3">
                        <?php 
                        $layout_type = $schedule['seat_layout'];
                        $total_seats = $schedule['total_seats'];
                        $seat_num = 1;

                        if ($layout_type === 'Sleeper') {
                            $deck_seats = ceil($total_seats / 2);
                            
                            echo '<ul class="nav nav-pills justify-content-center mb-4" id="deckTabs" role="tablist">';
                            echo '<li class="nav-item" role="presentation"><button class="nav-link active rounded-pill px-4" data-bs-toggle="pill" data-bs-target="#lowerDeck" type="button">Lower Deck</button></li>';
                            echo '<li class="nav-item" role="presentation"><button class="nav-link rounded-pill px-4 ms-2" data-bs-toggle="pill" data-bs-target="#upperDeck" type="button">Upper Deck</button></li>';
                            echo '</ul>';
                            
                            echo '<div class="tab-content" id="deckTabsContent">';
                            
                            // Lower Deck
                            echo '<div class="tab-pane fade show active" id="lowerDeck" role="tabpanel">';
                            $rows = ceil($deck_seats / 3);
                            for ($i = 0; $i < $rows; $i++) {
                                echo '<div class="seat-row" style="margin-bottom: 25px;">';
                                echo '<div class="seat-group" style="gap: 5px;">';
                                for ($j = 0; $j < 2; $j++) {
                                    if ($seat_num <= $deck_seats) {
                                        $seat_id = "L" . $seat_num;
                                        $class = in_array($seat_id, $booked_seats) ? 'booked' : 'available';
                                        echo "<div class='seat sleeper-seat $class' data-seat='$seat_id'>$seat_id</div>";
                                        $seat_num++;
                                    }
                                }
                                echo '</div>';
                                echo '<div class="seat-group">';
                                if ($seat_num <= $deck_seats) {
                                    $seat_id = "L" . $seat_num;
                                    $class = in_array($seat_id, $booked_seats) ? 'booked' : 'available';
                                    echo "<div class='seat sleeper-seat $class' data-seat='$seat_id'>$seat_id</div>";
                                    $seat_num++;
                                }
                                echo '</div>';
                                echo '</div>';
                            }
                            echo '</div>';
                            
                            // Upper Deck
                            echo '<div class="tab-pane fade" id="upperDeck" role="tabpanel">';
                            $rows = ceil(($total_seats - $deck_seats) / 3);
                            for ($i = 0; $i < $rows; $i++) {
                                echo '<div class="seat-row" style="margin-bottom: 25px;">';
                                echo '<div class="seat-group" style="gap: 5px;">';
                                for ($j = 0; $j < 2; $j++) {
                                    if ($seat_num <= $total_seats) {
                                        $seat_id = "U" . $seat_num;
                                        $class = in_array($seat_id, $booked_seats) ? 'booked' : 'available';
                                        echo "<div class='seat sleeper-seat $class' data-seat='$seat_id'>$seat_id</div>";
                                        $seat_num++;
                                    }
                                }
                                echo '</div>';
                                echo '<div class="seat-group">';
                                if ($seat_num <= $total_seats) {
                                    $seat_id = "U" . $seat_num;
                                    $class = in_array($seat_id, $booked_seats) ? 'booked' : 'available';
                                    echo "<div class='seat sleeper-seat $class' data-seat='$seat_id'>$seat_id</div>";
                                    $seat_num++;
                                }
                                echo '</div>';
                                echo '</div>';
                            }
                            echo '</div>';
                            echo '</div>';
                        } else {
                            // 2+2 layout for Seater & Semi-Sleeper
                            $rows = ceil($total_seats / 4);
                            for ($i = 0; $i < $rows; $i++) {
                                $margin_bottom = ($layout_type === 'Semi-Sleeper') ? '25px' : '15px';
                                echo '<div class="seat-row" style="margin-bottom: '.$margin_bottom.';">';
                                
                                // Left side (2 seats)
                                echo '<div class="seat-group">';
                                for ($j = 0; $j < 2; $j++) {
                                    if ($seat_num <= $total_seats) {
                                        $seat_id = "S" . $seat_num;
                                        $class = in_array($seat_id, $booked_seats) ? 'booked' : 'available';
                                        $extra_class = ($layout_type === 'Semi-Sleeper') ? 'semi-sleeper-seat' : '';
                                        echo "<div class='seat $extra_class $class' data-seat='$seat_id'>$seat_id</div>";
                                        $seat_num++;
                                    }
                                }
                                echo '</div>';

                                // Right side (2 seats)
                                echo '<div class="seat-group">';
                                for ($j = 0; $j < 2; $j++) {
                                    if ($seat_num <= $total_seats) {
                                        $seat_id = "S" . $seat_num;
                                        $class = in_array($seat_id, $booked_seats) ? 'booked' : 'available';
                                        $extra_class = ($layout_type === 'Semi-Sleeper') ? 'semi-sleeper-seat' : '';
                                        echo "<div class='seat $extra_class $class' data-seat='$seat_id'>$seat_id</div>";
                                        $seat_num++;
                                    }
                                }
                                echo '</div>';

                                echo '</div>';
                            }
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Booking Summary Column -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 sticky-top" style="top: 100px;">
                <div class="card-body p-4">
                    <h5 class="fw-bold border-bottom pb-3 mb-3">Journey Details</h5>
                    
                    <div class="mb-3">
                        <small class="text-muted d-block">Route</small>
                        <strong class="fs-5"><?= htmlspecialchars($schedule['source_city']) ?> <i class="fas fa-arrow-right mx-1 text-muted fs-6"></i> <?= htmlspecialchars($schedule['destination_city']) ?></strong>
                    </div>
                    
                    <div class="mb-3">
                        <small class="text-muted d-block">Bus Type</small>
                        <strong><?= htmlspecialchars($schedule['bus_name']) ?> (<?= $schedule['bus_type'] ?>)</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-4">
                        <div>
                            <small class="text-muted d-block">Departure</small>
                            <strong><?= date('d M Y, H:i', strtotime($schedule['departure_time'])) ?></strong>
                        </div>
                    </div>

                    <hr>

                    <form action="payment.php" method="POST" id="bookingForm">
                        <input type="hidden" name="schedule_id" value="<?= $schedule_id ?>">
                        <input type="hidden" name="selected_seats" id="selectedSeatsInput" value="">
                        <input type="hidden" name="total_amount" id="totalAmountInput" value="0">
                        <input type="hidden" name="discount_amount" id="discountAmountInput" value="0">
                        <input type="hidden" name="applied_coupon" id="appliedCouponInput" value="">
                        
                        <div class="mb-3">
                            <label class="form-label text-muted small mb-1">Boarding Point</label>
                            <select name="boarding_point" class="form-select form-select-sm" required>
                                <option value="" disabled selected>Select Boarding Point</option>
                                <option value="Main City Bus Stand - <?= date('H:i', strtotime($schedule['departure_time'])) ?>">Main City Bus Stand - <?= date('H:i', strtotime($schedule['departure_time'])) ?></option>
                                <option value="Highway Toll Plaza - <?= date('H:i', strtotime($schedule['departure_time']. ' + 30 minutes')) ?>">Highway Toll Plaza - <?= date('H:i', strtotime($schedule['departure_time']. ' + 30 minutes')) ?></option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label text-muted small mb-1">Dropping Point</label>
                            <select name="dropping_point" class="form-select form-select-sm" required>
                                <option value="" disabled selected>Select Dropping Point</option>
                                <option value="Central Station - <?= date('H:i', strtotime($schedule['arrival_time'])) ?>">Central Station - <?= date('H:i', strtotime($schedule['arrival_time'])) ?></option>
                                <option value="City Outskirts - <?= date('H:i', strtotime($schedule['arrival_time']. ' - 30 minutes')) ?>">City Outskirts - <?= date('H:i', strtotime($schedule['arrival_time']. ' - 30 minutes')) ?></option>
                            </select>
                        </div>
                        
                        <!-- Coupon Code Section -->
                        <div class="mb-3 mt-4 border-top pt-3">
                            <label class="form-label text-muted small mb-1">Apply Coupon Code</label>
                            <div class="input-group">
                                <input type="text" id="couponInput" class="form-control form-control-sm text-uppercase" placeholder="e.g. FIRST, APP10" disabled>
                                <button type="button" id="applyCouponBtn" class="btn btn-sm btn-outline-danger" disabled>Apply</button>
                            </div>
                            <div id="couponMessage" class="small mt-1" style="display:none;"></div>
                        </div>

                        <div class="mb-3">
                            <span class="text-muted">Selected Seats:</span>
                            <strong id="selectedSeatsDisplay" class="float-end">None</strong>
                        </div>
                        
                        <div class="mb-2">
                            <span class="text-muted small">Base Fare:</span>
                            <span class="float-end small" id="baseFareDisplay">₹0</span>
                        </div>
                        
                        <!-- Discount Row -->
                        <div class="mb-2 text-success" id="discountRow" style="display:none;">
                            <span class="small">Coupon Discount:</span>
                            <span class="float-end small" id="discountDisplay">-₹0</span>
                        </div>
                        
                        <div class="mb-3 border-bottom pb-2">
                            <span class="text-muted small">Taxes & Fees (5%):</span>
                            <span class="float-end small" id="taxesDisplay">₹0</span>
                        </div>
                        
                        <div class="mb-4">
                            <span class="text-muted">Total Amount:</span>
                            <strong class="float-end fs-4 text-primary" id="totalAmountDisplay">₹0</strong>
                        </div>
                        
                        <button type="submit" class="btn btn-primary-custom w-100" id="checkoutBtn" disabled>Proceed to Payment</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
    const baseFare = <?= $schedule['base_fare'] ?>;
    let selectedSeats = [];
    let activeCoupon = '';
    let discountAmount = 0;

    document.querySelectorAll('.seat.available').forEach(seat => {
        seat.addEventListener('click', function() {
            const seatId = this.getAttribute('data-seat');
            
            if (this.classList.contains('selected')) {
                // Deselect
                this.classList.remove('selected');
                selectedSeats = selectedSeats.filter(s => s !== seatId);
            } else {
                // Select (Max 6 seats allowed)
                if (selectedSeats.length >= 6) {
                    alert('You can only select up to 6 seats.');
                    return;
                }
                this.classList.add('selected');
                selectedSeats.push(seatId);
            }
            
            recalculateCoupon();
            updateSummary();
        });
    });

    const couponInput = document.getElementById('couponInput');
    const applyCouponBtn = document.getElementById('applyCouponBtn');
    const couponMessage = document.getElementById('couponMessage');
    const discountRow = document.getElementById('discountRow');
    const discountDisplay = document.getElementById('discountDisplay');

    // Enable/disable Apply button based on seats and input
    couponInput.addEventListener('input', function() {
        applyCouponBtn.disabled = (selectedSeats.length === 0 || this.value.trim() === '');
    });

    applyCouponBtn.addEventListener('click', function() {
        const code = couponInput.value.trim().toUpperCase();
        
        if (code === 'FIRST' || code === 'PRIMO200' || code === 'APP10') {
            activeCoupon = code;
            couponMessage.style.display = 'block';
            couponMessage.className = 'small mt-1 text-success fw-bold';
            couponMessage.innerHTML = `<i class="fas fa-check-circle"></i> Coupon "${code}" applied!`;
            
            recalculateCoupon();
            updateSummary();
        } else {
            couponMessage.style.display = 'block';
            couponMessage.className = 'small mt-1 text-danger fw-bold';
            couponMessage.innerHTML = `<i class="fas fa-times-circle"></i> Invalid Coupon Code.`;
            
            activeCoupon = '';
            discountAmount = 0;
            recalculateCoupon();
            updateSummary();
        }
    });

    function recalculateCoupon() {
        if (selectedSeats.length === 0 || !activeCoupon) {
            discountAmount = 0;
            return;
        }

        const baseTotal = selectedSeats.length * baseFare;
        if (activeCoupon === 'FIRST') {
            discountAmount = Math.min(250, baseTotal);
        } else if (activeCoupon === 'PRIMO200') {
            discountAmount = Math.min(200, baseTotal);
        } else if (activeCoupon === 'APP10') {
            discountAmount = Math.round(baseTotal * 0.10);
        }
    }

    function updateSummary() {
        const selectedSeatsDisplay = document.getElementById('selectedSeatsDisplay');
        const selectedSeatsInput = document.getElementById('selectedSeatsInput');
        const baseFareDisplay = document.getElementById('baseFareDisplay');
        const taxesDisplay = document.getElementById('taxesDisplay');
        const totalAmountDisplay = document.getElementById('totalAmountDisplay');
        const totalAmountInput = document.getElementById('totalAmountInput');
        const discountAmountInput = document.getElementById('discountAmountInput');
        const appliedCouponInput = document.getElementById('appliedCouponInput');
        const checkoutBtn = document.getElementById('checkoutBtn');

        // Toggle coupon input disabled state
        couponInput.disabled = (selectedSeats.length === 0);
        if (selectedSeats.length === 0) {
            couponInput.value = '';
            applyCouponBtn.disabled = true;
            couponMessage.style.display = 'none';
            activeCoupon = '';
            discountAmount = 0;
        } else {
            applyCouponBtn.disabled = (couponInput.value.trim() === '');
        }

        if (selectedSeats.length > 0) {
            selectedSeatsDisplay.textContent = selectedSeats.join(', ');
            selectedSeatsInput.value = selectedSeats.join(',');
            
            const baseTotal = selectedSeats.length * baseFare;
            
            if (discountAmount > 0) {
                discountRow.style.display = 'block';
                discountDisplay.textContent = '-₹' + discountAmount.toLocaleString();
                discountAmountInput.value = discountAmount;
                appliedCouponInput.value = activeCoupon;
            } else {
                discountRow.style.display = 'none';
                discountAmountInput.value = '0';
                appliedCouponInput.value = '';
            }

            const taxableTotal = Math.max(0, baseTotal - discountAmount);
            const taxes = taxableTotal * 0.05; // 5% tax on discounted base
            const finalTotal = taxableTotal + taxes;
            
            baseFareDisplay.textContent = '₹' + baseTotal.toLocaleString();
            taxesDisplay.textContent = '₹' + taxes.toLocaleString();
            totalAmountDisplay.textContent = '₹' + finalTotal.toLocaleString();
            totalAmountInput.value = finalTotal;
            
            checkoutBtn.disabled = false;
        } else {
            selectedSeatsDisplay.textContent = 'None';
            selectedSeatsInput.value = '';
            baseFareDisplay.textContent = '₹0';
            discountRow.style.display = 'none';
            taxesDisplay.textContent = '₹0';
            totalAmountDisplay.textContent = '₹0';
            totalAmountInput.value = '0';
            discountAmountInput.value = '0';
            appliedCouponInput.value = '';
            checkoutBtn.disabled = true;
        }
    }
</script>

</body>
</html>
