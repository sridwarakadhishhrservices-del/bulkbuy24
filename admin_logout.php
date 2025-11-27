<?php
session_start();

// Destroy ONLY the Admin session variables
unset($_SESSION['admin_id']);
unset($_SESSION['admin_logged_in']);
session_destroy();

// Redirect the user back to the admin login page
header("Location: admin_login.php");
exit();
?>