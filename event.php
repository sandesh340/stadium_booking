<?php
session_start();
require 'db.php';

// Require login to book
$user_name = $_SESSION['user_name'] ?? '';
$user_id = $_SESSION['user_id'] ?? null;

// Get event ID from URL (optional)
$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch event details
if ($event_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$event_id]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$event) {
        die("Event not found!");
    }

    // Fetch seat zones for this event (assume same zones for all events)
    $zones_stmt = $pdo->query("SELECT * FROM seat_zones");
    $zones = $zones_stmt->fetchAll(PDO::FETCH_ASSOC);

} else {
    // If no event selected, list upcoming events
    $stmt = $pdo->query("SELECT * FROM events ORDER BY event_date ASC");
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Events - Online Stadium Booking</title>
    <style>
        body { font-family: Arial; background-color: #f4f4f4; margin:0; padding:0; }
        header { background: #007bff; color:white; padding:15px 0; text-align:center; }
        nav a { color:white; margin:0 15px; text-decoration:none; font-weight:bold; }
        nav a:hover { text-decoration: underline; }
        .container { width: 90%; max-width: 1000px; margin: 20px auto; }
        h2 { color: #007bff; }
        .event-list, .zone-list { display:flex; flex-wrap: wrap; gap: 20px; }
        .event-card, .zone-card { background:white; padding: 15px; border-radius:8px; box-shadow:0 0 10px rgba(0,0,0,0.1); flex:1 1 250px; }
        .btn { display:inline-block; padding:8px 15px; background:#007bff; color:white; border-radius:5px; text-decoration:none; }
        .btn:hover { background:#0056b3; }
        footer { background:#333; color:white; padding:20px 0; text-align:center; margin-top:40px; }
        footer a { color: #ffcc00; text-decoration:none; margin:0 10px; }
        footer a:hover { text-decoration: underline; }
    </style>
</head>
<body>

<header>
    <nav>
        <a href="index.php">Home</a>
        <a href="events.php">Events</a>
        <a href="about.php">About Us</a>
        <a href="contact.php">Contact Us</a>
        <?php if($user_name): ?>
            <a href="dashboard.php">Dashboard (<?= htmlspecialchars($user_name) ?>)</a>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </nav>
</header>

<div class="container">

<?php if($event_id == 0): ?>
    <h2>Upcoming Events</h2>
    <div class="event-list">
        <?php foreach($events as $e): ?>
            <div class="event-card">
                <h3><?= htmlspecialchars($e['name']) ?></h3>
                <p><strong>Date:</strong> <?= htmlspecialchars($e['event_date']) ?></p>
                <a class="btn" href="events.php?id=<?= $e['id'] ?>">View & Book</a>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <h2>Book Tickets for: <?= htmlspecialchars($event['name']) ?> (<?= htmlspecialchars($event['event_date']) ?>)</h2>

    <?php if(!$user_id): ?>
        <p>Please <a href="login.php">login</a> to book tickets.</p>
    <?php else: ?>
        <div class="zone-list">
            <?php foreach($zones as $z): ?>
                <div class="zone-card">
                    <h3><?= htmlspecialchars($z['zone_name']) ?></h3>
                    <p><strong>Available Seats:</strong> <?= $z['available_seats'] ?></p>
                    <?php if($z['available_seats'] > 0): ?>
                        <form method="post" action="reserve.php">
                            <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
                            <input type="hidden" name="zone_id" value="<?= $z['id'] ?>">
                            <button class="btn" type="submit">Book Now</button>
                        </form>
                    <?php else: ?>
                        <p style="color:red; font-weight:bold;">Sold Out</p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

</div>

<footer>
    &copy; <?= date('Y') ?> Online Stadium Booking. All rights reserved.<br>
    <a href="index.php">Home</a> | 
    <a href="events.php">Events</a> | 
    <a href="about.php">About Us</a> | 
    <a href="contact.php">Contact Us</a><br>
    <span>Video/Photo Demo Section Coming Soon!</span>
</footer>

</body>
</html>
