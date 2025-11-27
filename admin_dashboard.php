<?php
session_start();

// 1. SECURITY CHECK: Ensure user is logged in as an Admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== TRUE) {
    // If not logged in, redirect them to the admin login page
    header("Location: admin_login.php");
    exit();
}

// Include your database connection and run any data queries for the dashboard here
include 'db_connect.php'; 

// --- Fetching basic metrics for the dashboard ---
$total_users = 0;
$total_products = 0;
// NEW VARIABLES FOR APPROVALS AND ORDERS
$pending_sellers = 0; 
$pending_products = 0;
$total_orders = 0; 

// Check if the database connection variable ($pdo) is an object before running queries
// NOTE: I am keeping this PDO logic since it was in your original dashboard file,
// even though your Products/Users files use MySQLi ($conn). We need to verify 
// db_connect.php defines $pdo or change this to use $conn/mysqli functions.
// For now, I leave the database logic as you provided it in this file.
if (isset($pdo) && is_object($pdo)) {
    // Fetch Total Users
    $result_users = $pdo->query("SELECT COUNT(user_id) AS total FROM users");
    if ($result_users) {
        $total_users = $result_users->fetch(PDO::FETCH_ASSOC)['total'];
    }

    // Fetch Active Products (Assuming approved products are active)
    $result_products = $pdo->query("SELECT COUNT(product_id) AS total FROM products WHERE approval_status = 'Approved'");
    if ($result_products) {
        $total_products = $result_products->fetch(PDO::FETCH_ASSOC)['total'];
    }

    // Fetch Pending Sellers (Assuming status is 'Pending' or similar for new sellers)
    $result_pending_sellers = $pdo->query("SELECT COUNT(user_id) AS total FROM users WHERE user_type = 'Seller' AND status != 'Active'");
    if ($result_pending_sellers) {
        $pending_sellers = $result_pending_sellers->fetch(PDO::FETCH_ASSOC)['total'];
    }
    
    // Fetch Pending Products (from products table where approval_status='Pending')
    $result_pending_products = $pdo->query("SELECT COUNT(product_id) AS total FROM products WHERE approval_status = 'Pending'");
    if ($result_pending_products) {
        $pending_products = $result_pending_products->fetch(PDO::FETCH_ASSOC)['total'];
    }

    // Fetch Total Orders (For display purposes)
    $result_total_orders = $pdo->query("SELECT COUNT(order_id) AS total FROM orders");
    if ($result_total_orders) {
        $total_orders = $result_total_orders->fetch(PDO::FETCH_ASSOC)['total'];
    }
}
// If using MySQLi for consistency with other files, you might close $conn here, 
// but since the original used $pdo, I omit closing the connection for now.


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - BulkBuy24 Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; }
        .admin-sidebar { background-color: #1f2937; } /* Dark Gray */
        .admin-link:hover { background-color: #374151; }
        .stat-card { background-color: white; border-left: 4px solid #f59e0b; } /* Amber border */
        .danger-card { border-left: 4px solid #dc2626; } /* Red border for urgency */
    </style>
</head>
<body class="flex min-h-screen">

    <div class="admin-sidebar w-64 p-6 flex flex-col justify-between shadow-xl">
        <div>
            <div class="text-white text-3xl font-extrabold mb-8 border-b border-gray-700 pb-4">
                BB<span class="text-amber-400">24</span> Admin
            </div>
            <nav class="space-y-2">
                <a href="admin_dashboard.php" class="admin-link flex items-center p-3 rounded-lg text-white font-semibold bg-gray-700/50">
                    <i data-lucide="layout-dashboard" class="w-5 h-5 mr-3"></i> Dashboard
                </a>
                
                <a href="admin_approve_sellers.php" class="admin-link flex items-center p-3 rounded-lg text-red-400 hover:text-white">
                    <i data-lucide="user-check" class="w-5 h-5 mr-3"></i> Approve Sellers <span class="ml-auto bg-red-600 text-xs font-bold px-2 py-0.5 rounded-full"><?php echo $pending_sellers; ?></span>
                </a>
                <a href="admin_approve_products.php" class="admin-link flex items-center p-3 rounded-lg text-orange-400 hover:text-white">
                    <i data-lucide="list-checks" class="w-5 h-5 mr-3"></i> Approve Products <span class="ml-auto bg-orange-600 text-xs font-bold px-2 py-0.5 rounded-full"><?php echo $pending_products; ?></span>
                </a>
                
                <a href="admin_products.php" class="admin-link flex items-center p-3 rounded-lg text-gray-300 hover:text-white">
                    <i data-lucide="package" class="w-5 h-5 mr-3"></i> Products
                </a>
                <a href="admin_users.php" class="admin-link flex items-center p-3 rounded-lg text-gray-300 hover:text-white">
                    <i data-lucide="users" class="w-5 h-5 mr-3"></i> Users
                </a>
                <a href="admin_orders.php" class="admin-link flex items-center p-3 rounded-lg text-gray-300 hover:text-white">
                    <i data-lucide="shopping-cart" class="w-5 h-5 mr-3"></i> Orders
                </a>
            </nav>
        </div>
        
        <a href="admin_logout.php" class="flex items-center p-3 rounded-lg text-red-400 hover:bg-gray-700">
            <i data-lucide="log-out" class="w-5 h-5 mr-3"></i> Logout
        </a>
    </div>

    <div class="flex-1 p-10">
        <h1 class="text-4xl font-bold text-gray-800 mb-8">Admin Dashboard</h1>

        <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-12">
            
            <div class="stat-card danger-card p-6 rounded-lg shadow-md flex justify-between items-center">
                <div>
                    <p class="text-sm font-medium text-gray-500">Pending Sellers</p>
                    <p class="text-3xl font-extrabold text-red-600 mt-1"><?php echo number_format($pending_sellers); ?></p>
                </div>
                <i data-lucide="user-check" class="w-10 h-10 text-red-500 opacity-50"></i>
            </div>
            
            <div class="stat-card border-l-4 border-orange-500 p-6 rounded-lg shadow-md flex justify-between items-center">
                <div>
                    <p class="text-sm font-medium text-gray-500">Pending Products</p>
                    <p class="text-3xl font-extrabold text-orange-600 mt-1"><?php echo number_format($pending_products); ?></p>
                </div>
                <i data-lucide="list-checks" class="w-10 h-10 text-orange-500 opacity-50"></i>
            </div>
            
            <div class="stat-card p-6 rounded-lg shadow-md flex justify-between items-center border-l-4 border-indigo-500">
                <div>
                    <p class="text-sm font-medium text-gray-500">Total Orders</p>
                    <p class="text-3xl font-extrabold text-gray-900 mt-1"><?php echo number_format($total_orders); ?></p>
                </div>
                <i data-lucide="shopping-cart" class="w-10 h-10 text-indigo-500 opacity-50"></i>
            </div>
            
            <div class="stat-card p-6 rounded-lg shadow-md flex justify-between items-center">
                <div>
                    <p class="text-sm font-medium text-gray-500">Total Users</p>
                    <p class="text-3xl font-extrabold text-gray-900 mt-1"><?php echo number_format($total_users); ?></p>
                </div>
                <i data-lucide="users" class="w-10 h-10 text-amber-500 opacity-50"></i>
            </div>

            <div class="stat-card p-6 rounded-lg shadow-md flex justify-between items-center">
                <div>
                    <p class="text-sm font-medium text-gray-500">Active Products</p>
                    <p class="text-3xl font-extrabold text-gray-900 mt-1"><?php echo number_format($total_products); ?></p>
                </div>
                <i data-lucide="package" class="w-10 h-10 text-amber-500 opacity-50"></i>
            </div>
            
        </div>

        <h2 class="text-2xl font-semibold text-gray-800 mb-4">Quick Actions</h2>
        <div class="flex space-x-4">
            <a href="admin_approve_sellers.php" class="flex items-center bg-red-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-red-700 transition shadow-lg">
                <i data-lucide="user-check" class="w-5 h-5 mr-2"></i> Review Sellers (<?php echo $pending_sellers; ?>)
            </a>
            <a href="admin_approve_products.php" class="flex items-center bg-orange-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-orange-700 transition shadow-lg">
                <i data-lucide="list-checks" class="w-5 h-5 mr-2"></i> Review Products (<?php echo $pending_products; ?>)
            </a>
            <a href="admin_orders.php" class="flex items-center bg-gray-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-gray-700 transition shadow-lg">
                <i data-lucide="shopping-cart" class="w-5 h-5 mr-2"></i> View All Orders
            </a>
        </div>
    </div>

    <script>
        // Initialize Lucide Icons
        lucide.createIcons();
    </script>
</body>
</html>