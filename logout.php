<?php
session_start();

// Destroy all session data
session_unset();
session_destroy();

// Determine where to redirect
// ?redirect=admin_login.php for admin
// ?redirect=index.php for user
$redirect = 'index.php'; // default redirect
if(isset($_GET['redirect'])){
    $redirect = $_GET['redirect'];
}

// Redirect to the proper page
header("Location: $redirect");
exit();
