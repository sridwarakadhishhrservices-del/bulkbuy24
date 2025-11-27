<?php
// Use this script to securely hash your plain-text password
$plain_password = "admin123"; 
$hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);
echo "Your secure hash is: " . $hashed_password;
?>