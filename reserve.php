<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php'); 
    exit;
}

// Require login
if (empty($_SESSION['user_id'])) {
    header('Location: login.php'); 
    exit;
}

$user_id = $_SESSION['user_id'];
$zone_id = isset($_POST['zone_id']) ? (int)$_POST['zone_id'] : 0;
$event_id = isset($_POST['event_id']) ? (int)$_POST['event_id'] : 0;

try {
    $pdo->beginTransaction();

    // Lock seat zone row
    $stmt = $pdo->prepare("SELECT available_seats, zone_name FROM seat_zones WHERE id = ? FOR UPDATE");
    $stmt->execute([$zone_id]);
    $zone = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($zone && $zone['available_seats'] > 0) {

        // Count already booked tickets in this zone for this event
        $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE event_id = ? AND zone_name = ?");
        $stmt2->execute([$event_id, $zone['zone_name']]);
        $booked_count = $stmt2->fetchColumn();

        // Assign seat number
        $seat_number = $zone['zone_name'] . '-' . ($booked_count + 1);

        // Generate unique ticket code
        $ticket_code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8)); // 8-char alphanumeric

        // Insert ticket for this user
        $insert = $pdo->prepare("INSERT INTO tickets (event_id, seat_zone_id, user_id, ticket_code, zone_name, seat_number) VALUES (?, ?, ?, ?, ?, ?)");
        $insert->execute([$event_id, $zone_id, $user_id, $ticket_code, $zone['zone_name'], $seat_number]);

        // Update seat count
        $update = $pdo->prepare("UPDATE seat_zones SET available_seats = available_seats - 1 WHERE id = ?");
        $update->execute([$zone_id]);

        $pdo->commit();

        // Fetch event name and date for display
        $stmt3 = $pdo->prepare("SELECT name, event_date FROM events WHERE id = ?");
        $stmt3->execute([$event_id]);
        $event = $stmt3->fetch(PDO::FETCH_ASSOC);

        // Display booking confirmation
        ?>

        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Booking Confirmation</title>
            <style>
                body { font-family: Arial; background-color: #f4f4f4; padding: 30px; text-align: center; }
                .ticket { background: white; display: inline-block; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.2); }
                h1 { color: #007bff; }
                p { font-size: 18px; }
                .print-btn { margin-top: 20px; padding: 10px 20px; font-size: 16px; cursor: pointer; }
            </style>
        </head>
        <body>

        <div class="ticket">
            <h1>Booking Successful!</h1>
            <p><strong>Event:</strong> <?= htmlspecialchars($event['name']) ?></p>
            <p><strong>Date:</strong> <?= htmlspecialchars($event['event_date']) ?></p>
            <p><strong>Zone:</strong> <?= htmlspecialchars($zone['zone_name']) ?></p>
            <p><strong>Seat Number:</strong> <?= htmlspecialchars($seat_number) ?></p>
            <p><strong>Ticket Code:</strong> <?= htmlspecialchars($ticket_code) ?></p>
            <button class="print-btn" onclick="window.print()">Print / Screenshot Ticket</button>
            <p><a href="dashboard.php">Go to Dashboard</a></p>
        </div>

        </body>
        </html>

        <?php
        exit;

    } else {
        $pdo->rollBack();
        echo "<script>alert('Sorry, no seats left!'); window.location.href='event.php?id=$event_id';</script>";
    }

} catch (Exception $e) {
    $pdo->rollBack();
    die("Booking failed: " . $e->getMessage());
}
