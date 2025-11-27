<?php
// admin_approve_sellers.php
// This file allows the Admin to view, activate, or suspend registered Seller accounts.
session_start();
require_once 'db_connect.php';

// --- SECURITY CHECK ---
// Ensure the user is logged in AND is an Admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== TRUE) {
    header("Location: admin_login.php");
    exit();
}

$message = '';
$error = '';

// --- Handle Activation/Suspension Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'], $_POST['action_type'])) {
    $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $action_type = filter_input(INPUT_POST, 'action_type', FILTER_SANITIZE_STRING);

    if ($user_id && in_array($action_type, ['Activate', 'Suspend'])) {
        // Determine the status to set in the users.status column
        $new_status = ($action_type === 'Activate') ? 'Active' : 'Suspended';

        try {
            // Update the status for the specific Seller. Explicitly check user_type = 'Seller' for safety.
            $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE user_id = ? AND user_type = 'Seller'");
            $stmt->execute([$new_status, $user_id]);
            $message = "Seller ID $user_id has been successfully **$new_status**!";
        } catch (PDOException $e) {
            $error = "Error updating database: " . $e->getMessage();
        }
    } else {
        $error = "Invalid action or user ID provided.";
    }
}

// --- Fetch Pending Counts for Sidebar Alerts ---
$pending_sellers = 0; 
$pending_products = 0;

try {
    $stmt_sellers = $pdo->query("SELECT COUNT(user_id) AS total FROM users WHERE user_type = 'Seller' AND status != 'Active'");
    if ($stmt_sellers) {
        $pending_sellers = $stmt_sellers->fetch(PDO::FETCH_ASSOC)['total'];
    }

    $stmt_products = $pdo->query("SELECT COUNT(product_id) AS total FROM products WHERE approval_status = 'Pending'");
    if ($stmt_products) {
        $pending_products = $stmt_products->fetch(PDO::FETCH_ASSOC)['total'];
    }
} catch (PDOException $e) {
    // Log sidebar count error, but let the main page load
    error_log("Sidebar count error: " . $e->getMessage());
}

// --- Fetch Sellers for Management ---
$seller_list = [];
try {
    // Select all user details for 'Seller' accounts to show for management
    $stmt = $pdo->query("
        SELECT 
            user_id, 
            first_name, 
            last_name, 
            email, 
            company_name, 
            gst_number, 
            status,
            created_at
        FROM users
        WHERE user_type = 'Seller'
        ORDER BY created_at DESC
    ");
    $seller_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Seller fetch error: " . $e->getMessage());
    $error = "Could not fetch seller list.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Approval - BulkBuy24 Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; }
        .admin-sidebar { background-color: #1f2937; } 
        .admin-link:hover { background-color: #374151; }
        .action-btn { transition: all 0.15s; }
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
                
                <a href="admin_approve_sellers.php" class="admin-link flex items-center p-3 rounded-lg text-white font-semibold bg-red-800/80">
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
        <h1 class="text-4xl font-bold text-gray-800 mb-2">Seller Approval & Management</h1>
        <p class="text-gray-500 mb-8">Review details and set the status for all registered seller accounts.</p>

        <?php if ($message || $error): ?>
            <?php 
                // Determine alert styling
                $alert_class = $error ? 'bg-red-100 border-red-400 text-red-700' : 
                               (strpos($message, 'Active') !== false ? 'bg-green-100 border-green-400 text-green-700' : 
                               'bg-blue-100 border-blue-400 text-blue-700');
                $alert_text = $error ?: $message;
            ?>
            <div class="<?= $alert_class ?> border px-4 py-3 rounded-lg mb-6 text-sm font-medium shadow-sm" role="alert">
                <span class="block sm:inline"><?= htmlspecialchars($alert_text) ?></span>
            </div>
        <?php endif; ?>

        <div class="bg-white p-6 rounded-lg shadow-xl border border-gray-200 overflow-x-auto">
            <?php if (empty($seller_list)): ?>
                <div class="p-12 text-center border-4 border-dashed border-gray-300 rounded-lg">
                    <i data-lucide="user-plus" class="w-10 h-10 text-gray-400 mx-auto mb-3"></i>
                    <p class="text-2xl font-semibold text-gray-600">No Seller Accounts Found</p>
                    <p class="mt-2 text-gray-500">All new sellers will appear here for review.</p>
                </div>
            <?php else: ?>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID / Name</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Company / GST</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 bg-gray-50 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($seller_list as $seller): ?>
                        <tr class="<?= $seller['status'] === 'Pending' ? 'bg-yellow-50' : '' ?>">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">#<?= $seller['user_id'] ?>: **<?= htmlspecialchars($seller['first_name'] . ' ' . $seller['last_name']) ?>**</div>
                                <div class="text-xs text-gray-500">Joined: <?= date('Y-m-d', strtotime($seller['created_at'])) ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900"><?= htmlspecialchars($seller['company_name'] ?: 'N/A') ?></div>
                                <div class="text-xs text-gray-500 italic"><?= htmlspecialchars($seller['gst_number'] ?: 'No GST') ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-indigo-600">
                                <?= htmlspecialchars($seller['email']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php 
                                    $color = match($seller['status']) {
                                        'Active' => 'bg-green-100 text-green-800',
                                        'Suspended' => 'bg-red-100 text-red-800',
                                        default => 'bg-yellow-100 text-yellow-800', // Pending
                                    };
                                ?>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $color ?>">
                                    <?= htmlspecialchars($seller['status']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex justify-end space-x-2">
                                    <?php if ($seller['status'] !== 'Active'): ?>
                                    <form action="admin_approve_sellers.php" method="POST" onsubmit="return confirm('Activate this seller? This will grant them full platform access.');">
                                        <input type="hidden" name="user_id" value="<?= $seller['user_id'] ?>">
                                        <input type="hidden" name="action_type" value="Activate">
                                        <button type="submit" class="action-btn text-white bg-green-600 hover:bg-green-700 font-medium py-1.5 px-4 rounded-lg shadow-md">
                                            <i data-lucide="check" class="w-4 h-4 inline mr-1"></i> Activate
                                        </button>
                                    </form>
                                    <?php endif; ?>

                                    <?php if ($seller['status'] !== 'Suspended'): ?>
                                    <form action="admin_approve_sellers.php" method="POST" onsubmit="return confirm('Are you sure you want to SUSPEND this seller? They will lose access.');">
                                        <input type="hidden" name="user_id" value="<?= $seller['user_id'] ?>">
                                        <input type="hidden" name="action_type" value="Suspend">
                                        <button type="submit" class="action-btn text-white bg-red-600 hover:bg-red-700 font-medium py-1.5 px-4 rounded-lg shadow-md">
                                            <i data-lucide="ban" class="w-4 h-4 inline mr-1"></i> Suspend
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    </div>
    <script>
        // Initialize Lucide Icons
        lucide.createIcons();
    </script>
</body>
</html>