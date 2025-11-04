<?php
session_start();
require 'db.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? '';

if(!isset($_GET['id']) || empty($_GET['id'])){
    echo "No event selected.";
    exit();
}

$event_id = (int)$_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$event){
    echo "Event not found!";
    exit();
}

// Seat zones with max seats per zone
$seat_zones = [
    ['id'=>1, 'name'=>'VIP', 'price'=>5000, 'max_seats'=>50],
    ['id'=>2, 'name'=>'Premium', 'price'=>3000, 'max_seats'=>100],
    ['id'=>3, 'name'=>'General', 'price'=>1000, 'max_seats'=>200]
];

// Fetch booked tickets for this event
$booked_tickets = [];
$stmt = $pdo->prepare("SELECT * FROM tickets WHERE event_id=?");
$stmt->execute([$event_id]);
while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
    $booked_tickets[$row['zone_name']][$row['seat_number']] = $row['payment_status'];
}

$success_message = '';
$error = '';

// Handle ticket booking
if(isset($_POST['book_ticket'])){
    $zone_id = (int)$_POST['seat_zone'];
    $zone_name = '';
    $price = 0;
    $max_seats = 0;
    foreach($seat_zones as $zone){
        if($zone['id'] === $zone_id){
            $zone_name = $zone['name'];
            $price = $zone['price'];
            $max_seats = $zone['max_seats'];
            break;
        }
    }

    if(empty($zone_name)){
        $error = "Invalid seat zone selected!";
    } else {
        $booked_count = count($booked_tickets[$zone_name] ?? []);
        if($booked_count >= $max_seats){
            $error = "$zone_name zone fully booked.";
        } else {
            $seat_number = $booked_count + 1;
            $ticket_code = strtoupper(substr(md5(uniqid(rand(), true)), 0, 10));
            $insert = $pdo->prepare("INSERT INTO tickets (user_id, event_id, seat_zone_id, zone_name, ticket_code, seat_number, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $insert->execute([$user_id, $event_id, $zone_id, $zone_name, $ticket_code, $seat_number, 'Pending']);
            $success_message = "Ticket booked successfully! Your Ticket Code: $ticket_code, Seat Number: $seat_number, Zone: $zone_name, Price: Rs $price, Payment: Pending";
            
            // Refresh booked tickets array
            $booked_tickets[$zone_name][$seat_number] = 'Pending';
        }
    }
}

// Handle simulated payment
if(isset($_POST['pay_ticket'])){
    $ticket_id = (int)$_POST['ticket_id'];
    $stmt = $pdo->prepare("SELECT * FROM tickets WHERE id=? AND user_id=? AND payment_status='Pending'");
    $stmt->execute([$ticket_id, $user_id]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
    if($ticket){
        $update = $pdo->prepare("UPDATE tickets SET payment_status='Paid' WHERE id=?");
        $update->execute([$ticket_id]);
        $success_message = "Payment successful for Ticket Code: <strong>{$ticket['ticket_code']}</strong> (Seat: {$ticket['seat_number']}, Zone: {$ticket['zone_name']})";
        $booked_tickets[$ticket['zone_name']][$ticket['seat_number']] = 'Paid';
    } else {
        $error = "Invalid ticket or already paid.";
    }
}

?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Book Event - <?= htmlspecialchars($event['name']) ?></title>
<style>
body { font-family: Arial, sans-serif; background:#f4f4f4; margin:0; padding:0; }
header { background:#007bff; color:white; padding:15px; text-align:center; }
.container { width:90%; max-width:900px; margin:30px auto; background:white; padding:20px; border-radius:10px; box-shadow:0 0 10px rgba(0,0,0,0.1); }
h1,h2 { color:#007bff; }
label { display:block; margin:10px 0 5px; font-weight:bold; }
select, input[type=submit] { padding:10px; width:100%; border-radius:5px; border:1px solid #ccc; }
input[type=submit] { background:#007bff; color:white; font-weight:bold; cursor:pointer; margin-top:10px; }
input[type=submit]:hover { background:#0056b3; }
.success { background:#d4edda; padding:10px; border-radius:5px; color:#155724; margin-bottom:15px; }
.error { background:#f8d7da; padding:10px; border-radius:5px; color:#721c24; margin-bottom:15px; }
.ticket-info { background:#e2e3e5; padding:10px; border-radius:5px; margin:15px 0; }
footer { background:#333; color:white; text-align:center; padding:15px; margin-top:30px; }

/* Seat Map */
.seat-zone { margin:20px 0; }
.zone-title { font-weight:bold; margin-bottom:10px; font-size:18px; color:#007bff; }
.seats { display:grid; grid-template-columns: repeat(auto-fill, 40px); grid-gap:5px; }
.seat { width:35px; height:35px; border-radius:5px; display:flex; align-items:center; justify-content:center; font-size:12px; cursor:pointer; color:white; }
.seat.available { background:green; }
.seat.booked { background:red; cursor:not-allowed; }
.seat:hover.available { background:#28a745; }
</style>
</head>
<body>

<header>
<h1>Book Event: <?= htmlspecialchars($event['name']) ?></h1>
</header>

<div class="container">
<p><strong>Event Date:</strong> <?= htmlspecialchars($event['event_date']) ?></p>

<?php if(!empty($success_message)): ?>
    <div class="success"><?= $success_message ?></div>
<?php endif; ?>
<?php if(!empty($error)): ?>
    <div class="error"><?= $error ?></div>
<?php endif; ?>

<!-- Booking Form -->
<form method="POST">
    <label for="seat_zone">Select Seat Zone:</label>
    <select name="seat_zone" id="seat_zone" required>
        <option value="">-- Select Zone --</option>
        <?php foreach($seat_zones as $zone): ?>
            <option value="<?= $zone['id'] ?>"><?= $zone['name'] ?> (Rs <?= $zone['price'] ?>)</option>
        <?php endforeach; ?>
    </select>

    <input type="submit" name="book_ticket" value="Book Ticket">
</form>

<!-- Seat Map Display -->
<?php foreach($seat_zones as $zone): ?>
<div class="seat-zone">
    <div class="zone-title"><?= $zone['name'] ?> Zone (Max Seats: <?= $zone['max_seats'] ?>)</div>
    <div class="seats">
        <?php for($i=1; $i<=$zone['max_seats']; $i++): 
            $status = isset($booked_tickets[$zone['name']][$i]) ? 'booked' : 'available';
        ?>
            <div class="seat <?= $status ?>" title="Seat <?= $i ?>"><?= $i ?></div>
        <?php endfor; ?>
    </div>
</div>
<?php endforeach; ?>

<!-- Show last booked ticket with Pay Now -->
<?php
$stmt = $pdo->prepare("SELECT * FROM tickets WHERE user_id=? AND event_id=? ORDER BY id DESC LIMIT 1");
$stmt->execute([$user_id, $event_id]);
$last_ticket = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<?php if($last_ticket && $last_ticket['payment_status']=='Pending'): ?>
<div class="ticket-info">
    <p><strong>Ticket Code:</strong> <?= $last_ticket['ticket_code'] ?><br>
       <strong>Seat Number:</strong> <?= $last_ticket['seat_number'] ?><br>
       <strong>Zone:</strong> <?= $last_ticket['zone_name'] ?><br>
       <strong>Price:</strong> Rs <?= $seat_zones[$last_ticket['seat_zone_id']-1]['price'] ?><br>
       <strong>Payment Status:</strong> <?= $last_ticket['payment_status'] ?>
    </p>
    <form method="POST">
        <input type="hidden" name="ticket_id" value="<?= $last_ticket['id'] ?>">
        <input type="submit" name="pay_ticket" value="Pay Now">
    </form>
</div>
<?php elseif($last_ticket && $last_ticket['payment_status']=='Paid'): ?>
<div class="ticket-info">
    <p><strong>Ticket Code:</strong> <?= $last_ticket['ticket_code'] ?><br>
       <strong>Seat Number:</strong> <?= $last_ticket['seat_number'] ?><br>
       <strong>Zone:</strong> <?= $last_ticket['zone_name'] ?><br>
       <strong>Price:</strong> Rs <?= $seat_zones[$last_ticket['seat_zone_id']-1]['price'] ?><br>
       <strong>Payment Status:</strong> Paid ✅
    </p>
</div>
<?php endif; ?>

</div>

<footer>
&copy; <?= date('Y') ?> Online Stadium Booking
</footer>

</body>
</html>
