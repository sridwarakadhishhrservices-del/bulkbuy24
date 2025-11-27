<?php
session_start();
include 'db_connect.php';

$error = '';

// Check if the OTP was successfully sent
if (!isset($_SESSION['reset_user_id']) || !isset($_SESSION['reset_identifier']) || !isset($_SESSION['otp_sent'])) {
    header("Location: forgot_password.php?error=unauthorized_access");
    exit();
}

$user_id = $_SESSION['reset_user_id'];
$identifier = $_SESSION['reset_identifier'];
$sent_to = $_GET['sent_to'] ?? 'mobile/email';
$destination_text = ($sent_to === 'mobile') ? "Mobile: " . substr($identifier, 0, 2) . '*****' . substr($identifier, -3) : "Email: " . substr($identifier, 0, 2) . '*****' . strstr($identifier, '@');


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $entered_otp = trim($_POST['otp']);

    // 1. Check the entered OTP against the database
    $stmt = $conn->prepare("SELECT otp_code FROM otp_codes WHERE user_id = ? AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $db_otp = $result->fetch_assoc()['otp_code'];

        if ($entered_otp === $db_otp) {
            // 2. OTP Verification Success!
            
            // Delete the OTP code to prevent reuse
            $conn->query("DELETE FROM otp_codes WHERE user_id = {$user_id}");

            // Set a new session variable to authorize password reset
            $_SESSION['otp_verified'] = TRUE;
            unset($_SESSION['otp_sent']); // Clear flag

            // Redirect to the password reset form
            header("Location: reset_password.php");
            exit();
        } else {
            $error = "The verification code is incorrect. Please try again.";
        }
    } else {
        $error = "The verification code has expired or is invalid. Please resend the code.";
    }
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
        .primary-btn { background-color: #4f46e5; color: white; transition: background-color 0.15s; }
        .primary-btn:hover { background-color: #4338ca; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen">
    <div class="w-full max-w-sm bg-white p-8 rounded-xl shadow-2xl">
        <h2 class="text-3xl font-bold text-center text-gray-800 mb-2">Verify Code</h2>
        <p class="text-center text-gray-500 text-sm mb-6">
            A 6-digit verification code has been sent to your <?php echo htmlspecialchars($destination_text); ?>.
        </p>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4 text-sm" role="alert">
                <span class="block sm:inline"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="space-y-6">
            <div>
                <label for="otp" class="block text-sm font-medium text-gray-700 mb-1">Enter Verification Code</label>
                <input type="text" id="otp" name="otp" required maxlength="6" pattern="\d{6}"
                    class="mt-1 block w-full px-4 py-3 text-center text-xl tracking-widest border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
            </div>
            
            <button type="submit" class="w-full primary-btn py-2.5 rounded-md text-base font-semibold">
                Verify & Continue
            </button>
        </form>

        <p class="mt-4 text-center text-sm text-gray-500">
            Didn't receive the code? 
            <a href="send_otp_handler.php?resend=true&type=<?php echo $sent_to; ?>" class="font-medium text-indigo-600 hover:text-indigo-500">
                Resend Code
            </a>
        </p>
    </div>
</body>
</html>