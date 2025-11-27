<?php
session_start();
include 'db_connect.php';

$error = '';
$message = '';
$conn = $conn ?? null; // Ensure $conn is initialized

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $identifier = trim($_POST['identifier']); // Mobile or Email
    
    if (empty($identifier)) {
        $error = "Please enter your mobile number or email address.";
    } else {
        // Determine if it's an email or a mobile number
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $column = 'email';
            $redirect_url = 'send_otp_handler.php?type=email';
        } elseif (preg_match('/^[0-9]{10,15}$/', $identifier)) { // Basic mobile number validation
            $column = 'mobile_number';
            $redirect_url = 'send_otp_handler.php?type=mobile';
        } else {
            $error = "Please enter a valid email or mobile number.";
            $conn->close();
        }

        if (!$error) {
            // Check if user exists and is active
            $stmt = $conn->prepare("SELECT user_id, user_type FROM users WHERE {$column} = ? AND status = 'Active'");
            $stmt->bind_param("s", $identifier);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                
                // Store data temporarily in session before redirecting to OTP sender
                $_SESSION['reset_user_id'] = $user['user_id'];
                $_SESSION['reset_identifier'] = $identifier;

                // Success: Redirect to the handler to send the OTP
                header("Location: {$redirect_url}");
                exit();
            } else {
                $error = "No active account found with that identifier.";
            }
            $stmt->close();
        }
    }
}

if ($conn) { $conn->close(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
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
        <h2 class="text-3xl font-bold text-center text-gray-800 mb-2">Password Reset</h2>
        <p class="text-center text-gray-500 text-sm mb-8">Enter your mobile number or email to receive a verification code.</p>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4 text-sm" role="alert">
                <span class="block sm:inline"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="space-y-6">
            <div>
                <label for="identifier" class="block text-sm font-medium text-gray-700 mb-1">Mobile Number or Email</label>
                <input type="text" id="identifier" name="identifier" required 
                    class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500 shadow-sm"
                    placeholder="e.g., 9876543210 or email@domain.com">
            </div>
            
            <button type="submit" class="w-full primary-btn py-2.5 rounded-md text-base font-semibold">
                Send Verification Code
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-500">
            <a href="login.php" class="font-medium text-indigo-600 hover:text-indigo-500">
                Back to Sign in
            </a>
        </p>
    </div>
</body>
</html>