<?php
session_start();
require 'db.php';

// Require login
if (empty($_SESSION['user_id'])) {
    header('Location: login.php'); 
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? '';

// Fetch user bookings
$stmt = $pdo->prepare("
    SELECT t.id AS ticket_id, t.ticket_code, t.zone_name, t.seat_number, 
           e.name AS event_name, e.event_date
    FROM tickets t
    JOIN events e ON t.event_id = e.id
    WHERE t.user_id = ?
    ORDER BY e.event_date ASC
");
$stmt->execute([$user_id]);
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Dashboard - My Bookings</title>
    <style>
        body { font-family: Arial; background-color: #f4f4f4; padding: 20px; }
        h1 { text-align: center; }
        table { margin: auto; border-collapse: collapse; width: 80%; background: white; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
        th { background-color: #007bff; color: white; }
        a { text-decoration: none; color: #007bff; }
        .top-links { text-align: center; margin-bottom: 20px; }
    </style>
</head>
<body>

<div class="top-links">
    Hello, <?= htmlspecialchars($user_name) ?> | 
    <a href="index.php">Home</a> | 
    <a href="logout.php">Logout</a>
</div>

<h1>My Bookings</h1>

<?php if (empty($tickets)): ?>
    <p style="text-align:center;">You have no bookings yet.</p>
<?php else: ?>
    <table>
        <tr>
            <th>Ticket ID</th>
            <th>Event</th>
            <th>Date</th>
            <th>Zone</th>
            <th>Seat Number</th>
            <th>Ticket Code</th>
        </tr>
        <?php foreach ($tickets as $t): ?>
        <tr>
            <td><?= htmlspecialchars($t['ticket_id']) ?></td>
            <td><?= htmlspecialchars($t['event_name']) ?></td>
            <td><?= htmlspecialchars($t['event_date']) ?></td>
            <td><?= htmlspecialchars($t['zone_name']) ?></td>
            <td><?= htmlspecialchars($t['seat_number']) ?></td>
            <td><?= htmlspecialchars($t['ticket_code']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

</body>
</html>
