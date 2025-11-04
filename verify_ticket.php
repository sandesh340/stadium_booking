<?php
session_start();
require 'db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ticket_code = trim($_POST['ticket_code']);

    $stmt = $pdo->prepare("
        SELECT t.ticket_code, t.zone_name, t.seat_number, t.is_used, 
               e.name AS event_name, e.event_date
        FROM tickets t
        JOIN events e ON t.event_id = e.id
        WHERE t.ticket_code = ?
        LIMIT 1
    ");
    $stmt->execute([$ticket_code]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($ticket) {
        if ($ticket['is_used']) {
            $message = "Ticket Code {$ticket['ticket_code']} has already been used!";
        } else {
            // Mark ticket as used
            $update = $pdo->prepare("UPDATE tickets SET is_used = 1 WHERE ticket_code = ?");
            $update->execute([$ticket_code]);

            $message = "Ticket Verified!<br>
                        Event: {$ticket['event_name']}<br>
                        Date: {$ticket['event_date']}<br>
                        Zone: {$ticket['zone_name']}<br>
                        Seat: {$ticket['seat_number']}";
        }
    } else {
        $message = "Ticket Code not found!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Ticket Verification</title>
    <style>
        body { font-family: Arial; background-color: #f4f4f4; padding: 30px; }
        form { text-align: center; margin-top: 50px; }
        input[type=text] { padding: 10px; width: 250px; }
        input[type=submit] { padding: 10px 20px; margin-left: 10px; }
        .message { text-align: center; margin-top: 20px; font-size: 18px; color: green; }
        .error { color: red; }
    </style>
</head>
<body>

<h1 style="text-align:center;">Stadium Ticket Verification</h1>

<form method="post" action="">
    <input type="text" name="ticket_code" placeholder="Enter Ticket Code" required>
    <input type="submit" value="Verify">
</form>

<?php if ($message): ?>
    <div class="message <?= strpos($message, 'not found') !== false || strpos($message, 'already') !== false ? 'error' : '' ?>">
        <?= $message ?>
    </div>
<?php endif; ?>

</body>
</html>
