<?php
session_start();
include 'db_connect.php';

$error = '';
$success = '';

// Check for verification
if (!isset($_SESSION['reset_user_id']) || !isset($_SESSION['otp_verified'])) {
    header("Location: forgot_password.php?error=unauthorized_reset");
    exit();
}

$user_id = $_SESSION['reset_user_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        // NOTE: We continue using the raw password for consistency with your existing login.php
        // MANDATORY: In a production environment, use $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $new_hash = $new_password; 

        // 1. Update the password in the database
        $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
        $stmt->bind_param("si", $new_hash, $user_id);

        if ($stmt->execute()) {
            // 2. Clear reset session variables and redirect to login
            unset($_SESSION['reset_user_id']);
            unset($_SESSION['reset_identifier']);
            unset($_SESSION['otp_verified']);
            
            // Redirect with a success message
            header("Location: login.php?status=password_reset");
            exit();
        } else {
            $error = "Failed to update password. Please try again.";
        }
        $stmt->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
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
        <h2 class="text-3xl font-bold text-center text-gray-800 mb-2">Set New Password</h2>
        <p class="text-center text-gray-500 text-sm mb-8">Enter your new password below.</p>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4 text-sm" role="alert">
                <span class="block sm:inline"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="space-y-6">
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">New Password (Min 6 characters)</label>
                <input type="password" id="password" name="password" required 
                    class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
            </div>
            
            <div>
                <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required 
                    class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
            </div>

            <button type="submit" class="w-full primary-btn py-2.5 rounded-md text-base font-semibold">
                Reset Password
            </button>
        </form>
    </div>
</body>
</html>