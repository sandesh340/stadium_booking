<?php
// Database connection for Stadium Booking System
$host = 'localhost';
$user = 'root';       // default XAMPP username
$pass = '';           // leave empty unless set a password
$dbname = 'stadium_booking';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // echo "Database connected successfully!"; // uncomment to test
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
