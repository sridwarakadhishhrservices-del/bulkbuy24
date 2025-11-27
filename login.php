<?php
// Start the session to store user data (like their ID and type)
session_start();

// Include the database connection. This should define the PDO object as $pdo.
require_once 'db_connect.php'; // Changed to require_once for crucial includes

$error = '';
// Initialize email variable to retain value in the form
$email = ''; 

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Trim and sanitize inputs
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? ''; 

    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
        try {
            // 1. Prepare the SQL statement using the correct PDO object: $pdo
            $stmt = $pdo->prepare("SELECT user_id, user_type, password_hash FROM users WHERE email = ? AND status = 'Active'");
            
            // Execute the statement, passing the email as a parameter
            $stmt->execute([$email]);
            
            // Fetch the user data
            $user = $stmt->fetch(); // <-- PDO fetch is used

            if ($user) {
                // IMPORTANT SECURITY FIX:
                // Since your DB stores passwords as plain text ('mmm', 'admin123'), 
                // we must TEMPORARILY use direct comparison ($password === $user['password_hash']).
                // >>> You MUST update the database to use HASHED PASSWORDS for security. <<<
                if ($password === $user['password_hash']) { // <-- TEMPORARY INSECURE FIX

                    // 2. Login Successful! Store key data in the session
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['user_type'] = $user['user_type'];
                    $_SESSION['logged_in'] = TRUE;

                    // 3. Redirect based on user type
                    if ($user['user_type'] == 'Business') {
                        header("Location: buybusiness.php");
                    } else {
                        // All other non-Business types (Individual, Seller) go here
                        header("Location: buyindividual.php");
                    }
                    exit(); 
                } else {
                    // Password incorrect
                    $error = "Invalid email or password.";
                }
            } else {
                // User not found or not active
                $error = "Invalid email or password.";
            }
        } catch (PDOException $e) {
            // Log database errors instead of showing them to the user
            error_log("User Login Error: " . $e->getMessage());
            $error = "A database error occurred. Please try again.";
        }
    }
}
// Removed the incorrect MySQLi close logic
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in to BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        /* Styles to match your design aesthetic */
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { 
            font-family: 'Inter', sans-serif; 
            background-color: #f3f4f6; /* Light gray background */
        }
        
        /* Custom button style to match the purple in the screenshot */
        .primary-btn { 
            background-color: #4f46e5; 
            color: white; 
            transition: background-color 0.15s;
        }
        .primary-btn:hover { 
            background-color: #4338ca; /* Slightly darker on hover */
        }
        .card-shadow {
            /* Mimics the soft shadow of the card in your screenshot */
            box-shadow: 0 10px 25px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen">
    <div class="w-full max-w-sm bg-white p-8 rounded-xl card-shadow">
        
        <h2 class="text-3xl font-bold text-center text-gray-800 mb-2">Sign in to BulkBuy24</h2>
        <p class="text-center text-gray-500 text-sm mb-8">Access your Wholesale or Premium Retail account.</p>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4 text-sm" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="space-y-4">
            
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                <input type="email" id="email" name="email" required 
                       class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500 shadow-sm"
                       placeholder=""
                       value="<?= htmlspecialchars($email) ?>">
            </div>
            
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input type="password" id="password" name="password" required 
                       class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500 shadow-sm"
                       placeholder="">
            </div>

            <div class="text-sm text-right">
                <a href="forgot_password.php" class="font-medium text-indigo-600 hover:text-indigo-500">
                    Forgot your password?
                </a>
            </div>

            <button type="submit" class="w-full primary-btn py-2.5 rounded-md text-base font-semibold">
                Sign in
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-500">
            Not a member? 
            <a href="register.php" class="font-medium text-indigo-600 hover:text-indigo-500">
                Register a new account
            </a>
        </p>
    </div>
</body>
</html>