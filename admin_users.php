<?php
session_start();
// Include the database connection file. $pdo is defined here.
include 'db_connect.php'; 

// 1. SECURITY CHECK: Ensure user is logged in as an Admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== TRUE) {
    header("Location: admin_login.php");
    exit();
}

$error = '';
$success = '';
$users = [];

// --- NEW CODE: Fetch Pending Counts for Sidebar Alerts ---
$pending_sellers = 0; 
$pending_products = 0;

try {
    // Fetch Pending Sellers (User_type = 'Seller' and status != 'Active')
    $stmt_sellers = $pdo->query("SELECT COUNT(user_id) AS total FROM users WHERE user_type = 'Seller' AND status != 'Active'");
    if ($stmt_sellers) {
        $pending_sellers = $stmt_sellers->fetch(PDO::FETCH_ASSOC)['total'];
    }

    // Fetch Pending Products (approval_status = 'Pending')
    $stmt_products = $pdo->query("SELECT COUNT(product_id) AS total FROM products WHERE approval_status = 'Pending'");
    if ($stmt_products) {
        $pending_products = $stmt_products->fetch(PDO::FETCH_ASSOC)['total'];
    }
} catch (PDOException $e) {
    // Optionally log the error, but don't stop the page load
    // $error = "Dashboard count error: " . $e->getMessage();
}
// --- END NEW CODE ---


// --- A. Fetch All Users for Display ---
try {
    // Use PDO to fetch all users
    $stmt = $pdo->query("SELECT user_id, first_name, last_name, email, user_type, company_name, status FROM users ORDER BY user_id DESC");
    $users = $stmt->fetchAll();

} catch (PDOException $e) {
    // Handle database errors gracefully
    $error = "Could not fetch users: " . $e->getMessage();
}

if (isset($_GET['success'])) {
    $success = htmlspecialchars($_GET['success']);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - BulkBuy24 Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; }
        .admin-sidebar { background-color: #1f2937; } 
        .admin-link:hover { background-color: #374151; }
        .amber-btn { background-color: #f59e0b; color: white; transition: background-color 0.15s; }
        .amber-btn:hover { background-color: #d97706; }
    </style>
</head>
<body class="flex min-h-screen">

    <div class="admin-sidebar w-64 p-6 flex flex-col justify-between shadow-xl">
        <div>
            <div class="text-white text-3xl font-extrabold mb-8 border-b border-gray-700 pb-4">
                BB<span class="text-amber-400">24</span> Admin
            </div>
            <nav class="space-y-2">
                <a href="admin_dashboard.php" class="admin-link flex items-center p-3 rounded-lg text-gray-300 hover:text-white">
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
                <a href="admin_users.php" class="admin-link flex items-center p-3 rounded-lg text-white font-semibold bg-gray-700/50">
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
        <h1 class="text-4xl font-bold text-gray-800 mb-8">User Management</h1>
        <p class="text-gray-500 mb-6">View, edit, or suspend user accounts, including Business and Admin profiles.</p>

        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4 text-sm" role="alert">
                <span class="block sm:inline"><?php echo $success; ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4 text-sm" role="alert">
                <span class="block sm:inline"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <div class="bg-white p-6 rounded-lg shadow-xl border border-gray-200 overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User Name</th>
                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Company</th>
                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($users)): ?>
                        <tr><td colspan="7" class="px-6 py-4 text-center text-gray-500">No users found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($user['user_id']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-semibold"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($user['email']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-indigo-600 font-medium"><?php echo htmlspecialchars($user['user_type']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($user['company_name'] ?? 'N/A'); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php 
                                $status_color = ($user['status'] == 'Active') ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
                                ?>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_color; ?>">
                                    <?php echo htmlspecialchars($user['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                <a href="admin_users_edit.php?id=<?php echo $user['user_id']; ?>" class="text-indigo-600 hover:text-indigo-900 transition">Edit</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
    <script>
        // Initialize Lucide Icons
        lucide.createIcons();
    </script>
</body>
</html>