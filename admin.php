<?php
session_start();
require 'db.php';

if(!isset($_SESSION['admin_id'])){
    header("Location: admin_login.php");
    exit();
}

// Handle payment verification
if(isset($_GET['verify']) && is_numeric($_GET['verify'])){
    $ticket_id = (int)$_GET['verify'];
    $update = $pdo->prepare("UPDATE tickets SET payment_status='Paid' WHERE id=?");
    $update->execute([$ticket_id]);
    $msg = "Payment verified for Ticket ID: $ticket_id";
}

// Fetch all tickets
$stmt = $pdo->query("
    SELECT t.id, t.ticket_code, t.seat_number, t.zone_name, t.payment_status,
           u.name AS user_name, e.name AS event_name, e.event_date
    FROM tickets t
    JOIN users u ON t.user_id = u.id
    JOIN events e ON t.event_id = e.id
    ORDER BY t.id DESC
");
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin Dashboard</title>
<style>
body { font-family: Arial; background:#f4f4f4; padding:20px; }
h1 { color:#007bff; }
table { border-collapse: collapse; width:100%; background:white; }
th, td { border:1px solid #ccc; padding:8px; text-align:center; }
th { background:#007bff; color:white; }
a { text-decoration:none; color:#007bff; }
.success { color:green; margin-bottom:10px; }
</style>
</head>
<body>

<h1>Admin Dashboard</h1>
<p>Welcome, <?= $_SESSION['admin_username'] ?> | <a href="logout.php">Logout</a></p>

<?php if(isset($msg)) echo "<div class='success'>$msg</div>"; ?>

<table>
    <tr>
        <th>Ticket ID</th>
        <th>Ticket Code</th>
        <th>Seat</th>
        <th>Zone</th>
        <th>User</th>
        <th>Event</th>
        <th>Event Date</th>
        <th>Payment Status</th>
        <th>Action</th>
    </tr>
    <?php foreach($tickets as $t): ?>
    <tr>
        <td><?= $t['id'] ?></td>
        <td><?= $t['ticket_code'] ?></td>
        <td><?= $t['seat_number'] ?></td>
        <td><?= $t['zone_name'] ?></td>
        <td><?= $t['user_name'] ?></td>
        <td><?= $t['event_name'] ?></td>
        <td><?= $t['event_date'] ?></td>
        <td><?= $t['payment_status'] ?></td>
        <td>
            <?php if($t['payment_status']=='Pending'): ?>
                <a href="?verify=<?= $t['id'] ?>">Verify Payment</a>
            <?php else: ?>
                Paid
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>

</body>
</html>
