<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

requireLogin();

if (!isset($_GET['booking_id'])) {
    header("Location: index.php");
    exit();
}

$booking_id = $_GET['booking_id'];
$user_id = $_SESSION['user_id'];

// Fetch all ticket details
$stmt = $pdo->prepare("
    SELECT bk.*, 
           p.transaction_id, p.payment_date,
           s.departure_time, s.arrival_time,
           b.bus_name, b.bus_number, b.bus_type, b.seat_layout,
           r.source_city, r.destination_city, r.distance_km, r.estimated_duration,
           u.full_name, u.email, u.phone
    FROM bookings bk
    JOIN payments p ON bk.id = p.booking_id
    JOIN schedules s ON bk.schedule_id = s.id
    JOIN buses b ON s.bus_id = b.id
    JOIN routes r ON s.route_id = r.id
    JOIN users u ON bk.user_id = u.id
    WHERE bk.id = ? AND bk.user_id = ?
");
$stmt->execute([$booking_id, $user_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    die("Ticket not found or access denied.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Ticket | NexBus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f7f6; font-family: 'Arial', sans-serif; }
        .ticket-wrapper { max-width: 800px; margin: 50px auto; }
        .ticket {
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            display: flex;
            position: relative;
        }
        .ticket-left {
            padding: 30px;
            width: 70%;
            border-right: 2px dashed #ddd;
            position: relative;
        }
        .ticket-right {
            padding: 30px;
            width: 30%;
            background: #fafafa;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }
        .ticket-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .brand-logo { color: #ff3366; font-weight: 800; font-size: 1.5rem; }
        .status-badge { background: #d4edda; color: #155724; padding: 5px 15px; border-radius: 20px; font-weight: bold; font-size: 0.9rem; }
        
        .route-info { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .city { font-size: 1.8rem; font-weight: bold; color: #2b2d42; }
        .time { font-size: 1rem; color: #6c757d; }
        .bus-icon { color: #ff3366; font-size: 1.5rem; }
        
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .detail-item label { font-size: 0.8rem; color: #888; text-transform: uppercase; margin-bottom: 0; }
        .detail-item p { font-weight: bold; color: #333; margin-bottom: 0; font-size: 1.1rem; }
        
        .qr-placeholder {
            width: 150px;
            height: 150px;
            margin-bottom: 15px;
        }
        
        /* Cutout semicircles on the border */
        .ticket::before, .ticket::after {
            content: '';
            position: absolute;
            width: 40px; height: 40px;
            background: #f4f7f6;
            border-radius: 50%;
            right: 30%; /* Matches the 70% width of ticket-left */
            transform: translateX(50%);
            box-shadow: inset 0px 5px 10px rgba(0,0,0,0.05);
        }
        .ticket::before { top: -20px; }
        .ticket::after { bottom: -20px; box-shadow: inset 0px -5px 10px rgba(0,0,0,0.05); }

        @media print {
            body { background: white; }
            .no-print { display: none !important; }
            .ticket { box-shadow: none; border: 1px solid #ccc; }
        }
    </style>
</head>
<body>

<div class="container ticket-wrapper">
    
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <a href="index.php" class="btn btn-outline-dark"><i class="fas fa-arrow-left me-2"></i>Back to Home</a>
        <button onclick="window.print()" class="btn btn-primary" style="background: #ff3366; border:none;"><i class="fas fa-download me-2"></i>Download / Print Ticket</button>
    </div>

    <!-- The Ticket -->
    <div class="ticket">
        <div class="ticket-left">
            <div class="ticket-header">
                <div class="brand-logo">NexBus.</div>
                <div class="status-badge"><i class="fas fa-check-circle me-1"></i> CONFIRMED</div>
            </div>
            
            <div class="route-info">
                <div>
                    <div class="time"><?= date('D, d M Y - H:i', strtotime($ticket['departure_time'])) ?></div>
                    <div class="city"><?= htmlspecialchars($ticket['source_city']) ?></div>
                </div>
                <div class="text-center">
                    <i class="fas fa-bus bus-icon"></i>
                    <div style="font-size: 0.8rem; color: #888; border-bottom: 2px dotted #ccc; width: 100px; margin: 5px auto;"></div>
                    <small class="text-muted"><?= htmlspecialchars($ticket['estimated_duration']) ?></small>
                </div>
                <div class="text-end">
                    <div class="time"><?= date('D, d M Y - H:i', strtotime($ticket['arrival_time'])) ?></div>
                    <div class="city"><?= htmlspecialchars($ticket['destination_city']) ?></div>
                </div>
            </div>

            <div class="details-grid">
                <div class="detail-item">
                    <label>Passenger Name</label>
                    <p><?= htmlspecialchars($ticket['full_name']) ?></p>
                </div>
                <div class="detail-item">
                    <label>Seat Number(s)</label>
                    <p style="color: #ff3366;"><?= htmlspecialchars($ticket['seat_numbers']) ?></p>
                </div>
                <div class="detail-item">
                    <label>Bus Details</label>
                    <p><?= htmlspecialchars($ticket['bus_name']) ?> (<?= $ticket['bus_type'] ?>)</p>
                </div>
                <div class="detail-item">
                    <label>Bus PNR / Number</label>
                    <p><?= htmlspecialchars($ticket['bus_number']) ?></p>
                </div>
            </div>
        </div>
        
        <div class="ticket-right">
            <!-- Generate a fake QR Code image using an API -->
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=NEXBUS-<?= $ticket['transaction_id'] ?>" alt="QR Code" class="qr-placeholder">
            
            <div class="detail-item mt-2">
                <label>Booking ID</label>
                <p style="font-size: 0.9rem;">#NEX<?= str_pad($ticket['id'], 6, "0", STR_PAD_LEFT) ?></p>
            </div>
            <div class="detail-item mt-2">
                <label>Total Paid</label>
                <p class="text-success">₹<?= number_format($ticket['total_amount'], 2) ?></p>
            </div>
        </div>
    </div>
    
    <div class="text-center mt-4 text-muted no-print">
        <small><i class="fas fa-info-circle me-1"></i> Please carry a valid ID proof along with this M-Ticket while boarding.</small>
    </div>
</div>

</body>
</html>
