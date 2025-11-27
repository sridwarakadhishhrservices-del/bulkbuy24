<?php
// seller_profile.php
// Allows an 'Active' seller to view and update their company profile information.

session_start();
require_once 'db_connect.php';

// --- 1. Security Check & Initialization ---
$seller_id = $_SESSION['user_id'] ?? null;
$message = '';
$user_data = [];

if (!$seller_id || $_SESSION['user_type'] !== 'Seller') {
    header("Location: seller_login.php");
    exit();
}

// --- 2. Handle Form Submission (UPDATE Logic) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    
    // 2a. Sanitize and Validate Input
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $mobile_number = trim($_POST['mobile_number']);
    $company_name = trim($_POST['company_name']);
    $gst_number = trim($_POST['gst_number']);
    
    // Basic validation
    if (empty($first_name) || empty($company_name) || empty($mobile_number)) {
        $message = "Validation Error: First Name, Company Name, and Mobile Number are required.";
    } else {
        try {
            // 2b. Prepare UPDATE statement
            // NOTE: We don't allow updating email or password on this page for security reasons.
            $stmt = $pdo->prepare("
                UPDATE users 
                SET 
                    first_name = ?, 
                    last_name = ?, 
                    mobile_number = ?, 
                    company_name = ?, 
                    gst_number = ?
                WHERE 
                    user_id = ? AND user_type = 'Seller'
            ");

            // 2c. Execute UPDATE
            $stmt->execute([
                $first_name,
                $last_name,
                $mobile_number,
                $company_name,
                $gst_number,
                $seller_id // Security check
            ]);

            $message = "Profile updated successfully!";

        } catch (PDOException $e) {
            error_log("Profile update error: " . $e->getMessage());
            $message = "Database Error: Could not update profile.";
        }
    }
}

// --- 3. Fetch Current Profile Data (Always run after submission) ---
try {
    $stmt = $pdo->prepare("
        SELECT 
            user_id, first_name, last_name, email, mobile_number, 
            company_name, gst_number, status, created_at 
        FROM users 
        WHERE user_id = ? AND user_type = 'Seller'
    ");
    $stmt->execute([$seller_id]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

    // Final access check (though done initially, this ensures we have fresh data)
    if (!$user_data || $user_data['status'] !== 'Active') {
        session_destroy();
        $msg = "Access denied. Your account is not active.";
        header("Location: seller_login.php?message=" . urlencode($msg));
        exit();
    }

} catch (PDOException $e) {
    error_log("Profile fetch error: " . $e->getMessage());
    $message = "Error loading user data.";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Profile - BB24 Seller</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .sidebar { min-width: 280px; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col md:flex-row">

    <aside class="sidebar bg-indigo-800 text-white flex flex-col p-6 shadow-xl w-full md:w-auto">
        <div class="text-3xl font-extrabold mb-10 text-center text-indigo-200 hidden md:block">
            BB24 Seller
        </div>
        <div class="space-y-4 flex-grow md:space-y-2">
            <a href="seller_dashboard.php" class="flex items-center p-3 rounded-lg hover:bg-indigo-700 transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11v10a1 1 0 001 1h3m-6 4h-2m2 0h-2"></path></svg>
                Dashboard
            </a>
            <a href="seller_products.php" class="flex items-center p-3 rounded-lg hover:bg-indigo-700 transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0h2m4 0h2m-6 0h6"></path></svg>
                Manage Products
            </a>
            <a href="seller_orders.php" class="flex items-center p-3 rounded-lg hover:bg-indigo-700 transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                View Orders
            </a>
            <a href="seller_reports.php" class="flex items-center p-3 rounded-lg hover:bg-indigo-700 transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 4h4c0 1.657-1.343 3-3 3s-3-1.343-3-3z"></path></svg>
                Sales Reports
            </a>
            <a href="seller_profile.php" class="flex items-center p-3 rounded-lg bg-indigo-700 font-semibold transition duration-150">
                 <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0h4"></path></svg>
                My Profile
            </a>
        </div>
        <a href="logout.php" class="mt-8 flex items-center p-3 rounded-lg text-red-300 hover:bg-indigo-900 transition duration-150 border border-red-300">
            <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            Logout
        </a>
    </aside>

    <main class="flex-1 p-4 md:p-8 overflow-y-auto">
        
        <header class="mb-6">
            <h1 class="text-3xl md:text-4xl font-extrabold text-gray-900">
                Seller Profile & Company Details
            </h1>
            <p class="mt-1 text-lg text-indigo-600">
                Update your contact and company information.
            </p>
        </header>

        <?php if ($message): 
            $alert_class = (strpos($message, 'successfully') !== false) ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700';
        ?>
            <div class="<?= $alert_class ?> px-4 py-3 rounded-lg mt-6 text-sm font-medium flex items-center shadow-md mb-6" role="alert">
                <p><?= htmlspecialchars($message) ?></p>
            </div>
        <?php endif; ?>

        <div class="bg-white p-6 md:p-8 rounded-xl shadow-lg border border-gray-200 max-w-3xl">
            <form method="POST" action="seller_profile.php" class="space-y-6">
                <input type="hidden" name="action" value="update_profile">

                <h2 class="text-xl font-semibold text-gray-800 border-b pb-3 mb-4">Company Information</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="company_name" class="block text-sm font-medium text-gray-700">Company Name <span class="text-red-500">*</span></label>
                        <input type="text" name="company_name" id="company_name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border" 
                               value="<?= htmlspecialchars($user_data['company_name'] ?? '') ?>">
                    </div>

                    <div>
                        <label for="gst_number" class="block text-sm font-medium text-gray-700">GST Number</label>
                        <input type="text" name="gst_number" id="gst_number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border" 
                               value="<?= htmlspecialchars($user_data['gst_number'] ?? '') ?>">
                    </div>
                </div>

                <h2 class="text-xl font-semibold text-gray-800 border-b pb-3 mb-4 pt-4">Contact Person Details</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="first_name" class="block text-sm font-medium text-gray-700">First Name <span class="text-red-500">*</span></label>
                        <input type="text" name="first_name" id="first_name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border" 
                               value="<?= htmlspecialchars($user_data['first_name'] ?? '') ?>">
                    </div>
                    
                    <div>
                        <label for="last_name" class="block text-sm font-medium text-gray-700">Last Name</label>
                        <input type="text" name="last_name" id="last_name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border" 
                               value="<?= htmlspecialchars($user_data['last_name'] ?? '') ?>">
                    </div>
                    
                    <div>
                        <label for="mobile_number" class="block text-sm font-medium text-gray-700">Mobile Number <span class="text-red-500">*</span></label>
                        <input type="text" name="mobile_number" id="mobile_number" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border" 
                               value="<?= htmlspecialchars($user_data['mobile_number'] ?? '') ?>">
                    </div>
                    
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700">Email Address (Cannot be changed)</label>
                        <input type="email" name="email" id="email" disabled class="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 shadow-sm p-2 border" 
                               value="<?= htmlspecialchars($user_data['email'] ?? '') ?>">
                    </div>
                </div>

                <div class="pt-5">
                    <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition duration-150">
                        Save Profile Changes
                    </button>
                </div>

                <div class="pt-4 border-t border-gray-200 text-xs text-gray-500">
                    <p>Status: **<?= htmlspecialchars($user_data['status'] ?? 'N/A') ?>** (Only Active sellers can update profile)</p>
                    <p>Member Since: **<?= date('Y-m-d', strtotime($user_data['created_at'] ?? 'now')) ?>**</p>
                </div>
            </form>
        </div>

    </main>
</body>
</html>