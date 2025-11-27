<?php
// seller_dashboard.php
// The main management hub for approved sellers.
session_start();
require_once 'db_connect.php';

// --- Security Check & Redirection ---

// 1. Check if the user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Seller') {
    // If not logged in as a seller, redirect to the login page
    header("Location: seller_login.php");
    exit();
}

// 2. Fetch the full user record to verify status (always re-verify on dashboard access)
try {
    $stmt = $pdo->prepare("SELECT status, company_name FROM users WHERE user_id = ? AND user_type = 'Seller'");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        // User ID mismatch or corrupted session
        session_destroy();
        header("Location: seller_login.php?error=reauth");
        exit();
    }

    $seller_status = $user['status'];
    $company_name = htmlspecialchars($user['company_name']);
    $seller_name = htmlspecialchars($_SESSION['user_name']);

    // 3. Final Status Check
    if ($seller_status !== 'Active') {
        // If Pending or Suspended, destroy session and redirect to login with appropriate message
        $message = ($seller_status === 'Pending') ? 'Your account is pending admin approval.' : 'Your account is suspended.';
        session_destroy();
        header("Location: seller_login.php?message=" . urlencode($message));
        exit();
    }

} catch (PDOException $e) {
    error_log("Seller dashboard load error: " . $e->getMessage());
    // Fallback on database error
    session_destroy();
    header("Location: seller_login.php?error=db_error");
    exit();
}

// --- Dashboard Logic (Placeholder for future data) ---

// Placeholder data for dashboard summary
$total_products = 42;
$open_orders = 15;
$lifetime_sales = 985000.55;
$latest_order_id = 1001;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Dashboard - <?= $company_name ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .sidebar { min-width: 280px; }
        .card { transition: transform 0.2s, box-shadow 0.2s; }
        .card:hover { transform: translateY(-3px); box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05); }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex">

    <!-- Sidebar -->
    <aside class="sidebar bg-indigo-800 text-white flex flex-col p-6 shadow-xl">
        <div class="text-3xl font-extrabold mb-10 text-center text-indigo-200">
            BB24 Seller
        </div>

        <div class="space-y-4 flex-grow">
            <!-- Navigation Links -->
            <a href="seller_dashboard.php" class="flex items-center p-3 rounded-lg bg-indigo-700 font-semibold transition duration-150">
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
        </div>
        
        <!-- Logout -->
        <a href="logout.php" class="mt-8 flex items-center p-3 rounded-lg text-red-300 hover:bg-indigo-900 transition duration-150 border border-red-300">
            <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            Logout
        </a>
    </aside>

    <!-- Main Content Area -->
    <main class="flex-1 p-8 overflow-y-auto">
        
        <!-- Header -->
        <header class="mb-8">
            <h1 class="text-4xl font-extrabold text-gray-900">
                Dashboard
            </h1>
            <p class="mt-2 text-xl text-indigo-600">
                Welcome, **<?= $seller_name ?>** from **<?= $company_name ?>**.
            </p>
        </header>

        <!-- Analytics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
            
            <!-- Total Products -->
            <div class="card bg-white p-6 rounded-xl shadow-lg border border-gray-200">
                <p class="text-sm font-medium text-gray-500">Total Products Listed</p>
                <p class="text-4xl font-bold text-gray-900 mt-1"><?= $total_products ?></p>
                <div class="text-sm text-green-500 mt-2">
                    <span class="font-semibold">+5 new this week</span>
                </div>
            </div>

            <!-- Open Orders -->
            <div class="card bg-white p-6 rounded-xl shadow-lg border border-gray-200">
                <p class="text-sm font-medium text-gray-500">New / Open Orders</p>
                <p class="text-4xl font-bold text-gray-900 mt-1 text-red-600"><?= $open_orders ?></p>
                <div class="text-sm text-orange-500 mt-2">
                    <span class="font-semibold">Urgent action needed</span>
                </div>
            </div>

            <!-- Lifetime Sales -->
            <div class="card bg-white p-6 rounded-xl shadow-lg border border-gray-200">
                <p class="text-sm font-medium text-gray-500">Lifetime Sales Revenue</p>
                <p class="text-4xl font-bold text-gray-900 mt-1">₹<?= number_format($lifetime_sales, 2) ?></p>
                <div class="text-sm text-blue-500 mt-2">
                    <span class="font-semibold">B2B platform success</span>
                </div>
            </div>

            <!-- Latest Order -->
            <div class="card bg-white p-6 rounded-xl shadow-lg border border-gray-200">
                <p class="text-sm font-medium text-gray-500">Latest Order ID</p>
                <p class="text-4xl font-bold text-gray-900 mt-1">#<?= $latest_order_id ?></p>
                <div class="text-sm text-gray-500 mt-2">
                    <span class="font-semibold">Received 2 hours ago</span>
                </div>
            </div>
        </div>

        <!-- Quick Actions Section -->
        <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200">
            <h2 class="text-2xl font-semibold text-gray-800 mb-4 border-b pb-2">Quick Actions</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <a href="seller_products.php" class="text-center p-4 rounded-lg bg-indigo-50 hover:bg-indigo-100 transition duration-150 border border-indigo-200">
                    <svg class="w-8 h-8 mx-auto text-indigo-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <p class="text-sm font-medium text-indigo-700">Add New Product</p>
                </a>
                <a href="seller_orders.php?status=new" class="text-center p-4 rounded-lg bg-yellow-50 hover:bg-yellow-100 transition duration-150 border border-yellow-200">
                    <svg class="w-8 h-8 mx-auto text-yellow-700 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.405L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                    <p class="text-sm font-medium text-yellow-700">Process New Orders</p>
                </a>
                <a href="seller_profile.php" class="text-center p-4 rounded-lg bg-green-50 hover:bg-green-100 transition duration-150 border border-green-200">
                    <svg class="w-8 h-8 mx-auto text-green-700 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37h.001z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <p class="text-sm font-medium text-green-700">Update Profile</p>
                </a>
                <a href="seller_support.php" class="text-center p-4 rounded-lg bg-blue-50 hover:bg-blue-100 transition duration-150 border border-blue-200">
                    <svg class="w-8 h-8 mx-auto text-blue-700 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9.247a3.75 3.75 0 100 5.506M15.772 9.247a3.75 3.75 0 110 5.506M11.999 15h.001M11 11h2l-.5-3h-1l-.5 3z"></path></svg>
                    <p class="text-sm font-medium text-blue-700">Contact Support</p>
                </a>
            </div>
        </div>
        
    </main>
</body>
</html>