<?php
// seller_register.php
// Handles the registration process for new seller accounts.
session_start();
require_once 'db_connect.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Collect and sanitize input
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $company_name = trim($_POST['company_name'] ?? '');
    $gst_number = trim($_POST['gst_number'] ?? ''); // Assuming 15-digit alphanumeric Indian GST/other standard tax ID

    // 2. Simple Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password) || empty($company_name) || empty($gst_number)) {
        $message = "Please fill in all required fields.";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters long.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format.";
    } else {
        try {
            // 3. Check if email already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetchColumn() > 0) {
                $message = "This email is already registered. Please login or use a different email.";
            } else {
                // 4. Hash password and define fixed user parameters
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $user_type = 'Seller';
                $initial_status = 'Pending'; // Admin must approve the seller

                // 5. Insert new seller into the database
                $stmt = $pdo->prepare("
                    INSERT INTO users (first_name, last_name, email, password_hash, user_type, company_name, gst_number, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $first_name,
                    $last_name,
                    $email,
                    $hashed_password,
                    $user_type,
                    $company_name,
                    $gst_number,
                    $initial_status
                ]);

                // 6. Success message and redirect (or display success page)
                $message = "Registration successful! Your account is now **Pending Approval**. You will be able to log in once an administrator approves your seller account.";
                
                // Clear form data after successful registration
                unset($first_name, $last_name, $email, $company_name, $gst_number);

            }
        } catch (PDOException $e) {
            // Log the error (optional: to a file) and show a generic message
            error_log("Seller registration error: " . $e->getMessage());
            $message = "An unexpected error occurred. Please try again later.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Registration - BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        /* Style for the pending message */
        .pending-box {
            background-color: #fffbeb;
            border-color: #fcd34d;
            color: #b45309;
        }
    </style>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen">

    <div class="w-full max-w-2xl bg-white p-10 rounded-xl shadow-2xl border border-gray-100">
        <div class="text-center">
            <h1 class="text-4xl font-extrabold text-indigo-700">Join BulkBuy24</h1>
            <p class="mt-2 text-xl text-gray-600">Seller Account Registration</p>
            <p class="mt-1 text-sm text-gray-400">Your first step to scale your business internationally.</p>
        </div>

        <?php if ($message): ?>
            <?php 
                // Determine alert type
                $alert_class = strpos($message, 'successful') !== false ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700';
                $icon = strpos($message, 'successful') !== false ? '✅' : '❌';
            ?>
            <div class="<?= $alert_class ?> border px-4 py-3 rounded-lg mt-6 text-sm font-medium flex items-center shadow-sm" role="alert">
                <span class="mr-2 text-xl"><?= $icon ?></span>
                <p><?= htmlspecialchars($message) ?></p>
            </div>
        <?php endif; ?>

        <form class="mt-8 space-y-6" method="POST" action="seller_register.php">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- First Name -->
                <div>
                    <label for="first_name" class="block text-sm font-medium text-gray-700 mb-1">First Name</label>
                    <input id="first_name" name="first_name" type="text" required 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 transition duration-150"
                           value="<?= htmlspecialchars($first_name ?? '') ?>">
                </div>
                <!-- Last Name -->
                <div>
                    <label for="last_name" class="block text-sm font-medium text-gray-700 mb-1">Last Name</label>
                    <input id="last_name" name="last_name" type="text" required 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 transition duration-150"
                           value="<?= htmlspecialchars($last_name ?? '') ?>">
                </div>
            </div>

            <!-- Email -->
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                <input id="email" name="email" type="email" autocomplete="email" required 
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 transition duration-150"
                       value="<?= htmlspecialchars($email ?? '') ?>">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Password -->
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password (min 8 chars)</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 transition duration-150">
                </div>
                <!-- Confirm Password -->
                <div>
                    <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                    <input id="confirm_password" name="confirm_password" type="password" required 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 transition duration-150">
                </div>
            </div>

            <div class="pt-4 border-t border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800 mb-3">Company Details</h3>
                <!-- Company Name -->
                <div>
                    <label for="company_name" class="block text-sm font-medium text-gray-700 mb-1">Company Name</label>
                    <input id="company_name" name="company_name" type="text" required 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 transition duration-150"
                           value="<?= htmlspecialchars($company_name ?? '') ?>">
                </div>
                <!-- GST Number / Tax ID -->
                <div class="mt-4">
                    <label for="gst_number" class="block text-sm font-medium text-gray-700 mb-1">GST Number / Tax ID</label>
                    <input id="gst_number" name="gst_number" type="text" required 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 transition duration-150"
                           value="<?= htmlspecialchars($gst_number ?? '') ?>">
                </div>
            </div>

            <!-- Submit Button -->
            <div>
                <button type="submit" 
                        class="w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-md text-lg font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition duration-150">
                    Register as Seller
                </button>
            </div>
        </form>

        <div class="mt-6 text-center">
            <p class="text-sm text-gray-600">
                Already have an account? 
                <a href="seller_login.php" class="font-medium text-indigo-600 hover:text-indigo-500">
                    Sign in here
                </a>
            </p>
        </div>
    </div>
</body>
</html>