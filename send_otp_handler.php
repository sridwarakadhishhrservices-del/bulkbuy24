<?php
session_start();
include 'db_connect.php';

// Check if we have the necessary user information from forgot_password.php
if (!isset($_SESSION['reset_user_id']) || !isset($_SESSION['reset_identifier']) || !isset($_GET['type'])) {
    header("Location: forgot_password.php?error=session_expired");
    exit();
}

$user_id = $_SESSION['reset_user_id'];
$identifier = $_SESSION['reset_identifier'];
$type = $_GET['type']; // 'mobile' or 'email'

// --- SIMULATION FUNCTION: REPLACE WITH REAL SMS/EMAIL API ---
function send_verification_code($destination, $code, $type) {
    if ($type === 'mobile') {
        // *** REAL WORLD: Connect to Twilio/Msg91/etc. API here ***
        // Example: $sms_api->send($destination, "Your BulkBuy24 verification code is: {$code}");
        error_log("SIMULATED SMS SENT to {$destination}. Code: {$code}");
        return true;
    } elseif ($type === 'email') {
        // *** REAL WORLD: Use PHPMailer or similar email library here ***
        // Example: mail($destination, "OTP Reset", "Your code is: {$code}");
        error_log("SIMULATED EMAIL SENT to {$destination}. Code: {$code}");
        return true;
    }
    return false;
}
// -----------------------------------------------------------------

// 1. Generate a 6-digit OTP
$otp_code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

// 2. Calculate Expiration Time (e.g., 5 minutes from now)
$expires_at = date('Y-m-d H:i:s', strtotime('+5 minutes'));

// 3. Store the OTP in the database
// We first delete any existing unverified OTPs for this user
$conn->query("DELETE FROM otp_codes WHERE user_id = {$user_id} AND expires_at > NOW()");

$stmt = $conn->prepare("INSERT INTO otp_codes (user_id, otp_code, expires_at) VALUES (?, ?, ?)");
$stmt->bind_param("iss", $user_id, $otp_code, $expires_at);

if ($stmt->execute()) {
    // 4. Simulate sending the code
    send_verification_code($identifier, $otp_code, $type);
    
    // 5. Redirect to the verification page
    $_SESSION['otp_sent'] = TRUE;
    header("Location: verify_otp.php?sent_to={$type}");
    exit();
} else {
    // Database insert failed
    header("Location: forgot_password.php?error=db_fail");
    exit();
}

$stmt->close();
$conn->close();
?>