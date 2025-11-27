<?php
// admin_login.php
session_start();

// db_connect.php defines the PDO connection object as $pdo
require_once 'db_connect.php'; 

$error = '';
// Initialize email variable to retain value in the form
$email = ''; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize input
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? ''; 
    
    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
        try {
            // 1. Check for the user AND ensure they are an 'Admin'
            // We must use $pdo here, as defined in db_connect.php
            $stmt = $pdo->prepare("SELECT user_id, user_type, password_hash FROM users WHERE email = ? AND user_type = 'Admin' AND status = 'Active'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // 2. Use password_verify() to check the hashed password
                // THIS REQUIRES A PROPER HASH ($2y$...) IN YOUR DATABASE!
                if (password_verify($password, $user['password_hash'])) { 
                    
                    // 3. Login Successful! Store key data in the Admin session
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['user_type'] = $user['user_type'];
                    $_SESSION['admin_logged_in'] = TRUE;
                    
                    // 4. Redirect
                    header("Location: admin_dashboard.php");
                    exit(); 
                } else {
                    $error = "Invalid email or password.";
                }
            } else {
                // User not found, or they are not designated as 'Admin' or are 'Suspended'
                $error = "Invalid email or password.";
            }
        } catch (PDOException $e) {
            error_log("Admin Login Error: " . $e->getMessage());
            $error = "A database error occurred. Please try again.";
        }
    }
}
// Note: We do not close the PDO connection here; it is generally handled automatically 
// when the script finishes, or we can use it later if needed.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
        .primary-btn { 
            background-color: #f59e0b; 
            color: white; 
            transition: background-color 0.15s; 
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.06);
        } 
        .primary-btn:hover { background-color: #d97706; }
        .card-shadow { box-shadow: 0 10px 25px -3px rgba(0, 0, 0, 0.1); }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen">
    <div class="w-full max-w-sm bg-white p-8 rounded-xl card-shadow border border-gray-200">
        <h2 class="text-3xl font-bold text-center text-gray-800 mb-2">Admin Panel</h2>
        <p class="text-center text-gray-500 text-sm mb-8">Secure access for managing the platform.</p>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg relative mb-4 text-sm" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="space-y-6">
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                <input type="email" id="email" name="email" required 
                        class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 shadow-sm"
                        placeholder="admin@bulkbuy24.com"
                        value="<?= htmlspecialchars($email) ?>">
            </div>
            
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input type="password" id="password" name="password" required 
                        class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 shadow-sm"
                        placeholder="••••••••">
            </div>

            <button type="submit" class="w-full primary-btn py-3 rounded-lg text-base font-semibold">
                Sign in to Admin
            </button>
        </form>
    </div>
</body>
</html>