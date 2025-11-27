<?php
// seller_login.php
// Handles the login process for registered seller accounts.
session_start();
require_once 'db_connect.php';

$message = '';

// Check if a user is already logged in (redirect them away from login)
if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'Seller') {
    header("Location: seller_dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Collect and sanitize input
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $message = "Please enter both email and password.";
    } else {
        try {
            // 2. Fetch user data (specifically sellers)
            $stmt = $pdo->prepare("
                SELECT user_id, password_hash, status, first_name 
                FROM users 
                WHERE email = ? AND user_type = 'Seller'
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // 3. Verify password
                if (password_verify($password, $user['password_hash'])) {
                    
                    // 4. Check Seller Status
                    if ($user['status'] === 'Active') {
                        // Success! Account is approved.
                        $_SESSION['user_id'] = $user['user_id'];
                        $_SESSION['user_type'] = 'Seller';
                        $_SESSION['user_name'] = $user['first_name'];
                        
                        // Redirect to the Seller Dashboard
                        header("Location: seller_dashboard.php");
                        exit();
                    } elseif ($user['status'] === 'Pending') {
                        // Account registered but waiting for Admin approval
                        $message = "Your account is **Pending Approval**. An administrator will review your details shortly.";
                    } elseif ($user['status'] === 'Suspended') {
                        // Account was active but is now suspended
                        $message = "Your account has been **Suspended**. Please contact the administrator for assistance.";
                    } else {
                        // Should not happen, but a catch-all for unknown status
                        $message = "Your account status is currently being reviewed. Please try again later or contact support.";
                    }
                    
                } else {
                    // Password incorrect
                    $message = "Invalid email or password.";
                }
            } else {
                // Email not found or not a seller account
                $message = "Invalid email or password.";
            }
        } catch (PDOException $e) {
            error_log("Seller login error: " . $e->getMessage());
            $message = "An unexpected error occurred during login. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Login - BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen">

    <div class="w-full max-w-md bg-white p-8 md:p-10 rounded-xl shadow-2xl border border-gray-100">
        <div class="text-center">
            <h1 class="text-4xl font-extrabold text-indigo-700">Welcome Back!</h1>
            <p class="mt-2 text-xl text-gray-600">Seller Account Login</p>
        </div>

        <?php if ($message): ?>
            <?php 
                // Set appropriate classes based on the message content
                $is_success_or_pending = strpos($message, 'Pending Approval') !== false;
                $is_suspended = strpos($message, 'Suspended') !== false;
                $alert_class = $is_success_or_pending ? 'bg-yellow-100 border-yellow-400 text-yellow-700' : ($is_suspended ? 'bg-red-100 border-red-400 text-red-700' : 'bg-red-100 border-red-400 text-red-700');
                $icon = $is_success_or_pending ? '⌛' : '⚠️';
            ?>
            <div class="<?= $alert_class ?> border px-4 py-3 rounded-lg mt-6 text-sm font-medium flex items-center shadow-sm" role="alert">
                <span class="mr-2 text-xl"><?= $icon ?></span>
                <p><?= htmlspecialchars($message) ?></p>
            </div>
        <?php endif; ?>

        <form class="mt-8 space-y-6" method="POST" action="seller_login.php">
            
            <!-- Email -->
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                <input id="email" name="email" type="email" autocomplete="email" required 
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 transition duration-150"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required 
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 transition duration-150">
            </div>

            <!-- Submit Button -->
            <div>
                <button type="submit" 
                        class="w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-md text-lg font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition duration-150">
                    Sign in
                </button>
            </div>
        </form>

        <div class="mt-6 text-center">
            <p class="text-sm text-gray-600">
                New to BulkBuy24? 
                <a href="seller_register.php" class="font-medium text-indigo-600 hover:text-indigo-500">
                    Register a Seller Account
                </a>
            </p>
            <p class="text-xs text-gray-400 mt-2">
                <a href="admin_login.php" class="hover:text-gray-500">
                    Admin Login
                </a>
            </p>
        </div>
    </div>
</body>
</html>