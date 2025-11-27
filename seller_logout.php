<?php
// seller_logout.php
session_start();

// Unset all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to the seller login page
header("Location: seller_login.php");
exit();
?>