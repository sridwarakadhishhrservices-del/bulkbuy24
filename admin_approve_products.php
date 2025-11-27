<?php
// admin_approve_products.php
// This file is used by the Admin to review and manage products uploaded by Sellers.
session_start();
require_once 'db_connect.php';

// --- SECURITY CHECK ---
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== TRUE) {
    header("Location: admin_login.php");
    exit();
}

$message = '';
$error = '';

// --- Handle Approval/Rejection Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'], $_POST['action_type'])) {
    $product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $action_type = filter_input(INPUT_POST, 'action_type', FILTER_SANITIZE_STRING);

    if ($product_id && in_array($action_type, ['Approve', 'Reject'])) {
        $new_status = ($action_type === 'Approve') ? 'Approved' : 'Rejected';

        try {
            // Prepare and execute the update statement to change the status
            $stmt = $pdo->prepare("UPDATE products SET approval_status = ? WHERE product_id = ?");
            $stmt->execute([$new_status, $product_id]);
            $message = "Product ID $product_id has been successfully **$new_status**!";
        } catch (PDOException $e) {
            $error = "Error updating database: " . $e->getMessage();
        }
    } else {
         $error = "Invalid action or product ID provided.";
    }
}

// --- Fetch Pending Counts for Sidebar Alerts ---
$pending_sellers = 0; 
$pending_product_count = 0; // <<< FIX: Using new variable for the count

try {
    $stmt_sellers = $pdo->query("SELECT COUNT(user_id) AS total FROM users WHERE user_type = 'Seller' AND status != 'Active'");
    if ($stmt_sellers) {
        $pending_sellers = $stmt_sellers->fetch(PDO::FETCH_ASSOC)['total'];
    }

    $stmt_products_count = $pdo->query("SELECT COUNT(product_id) AS total FROM products WHERE approval_status = 'Pending'");
    if ($stmt_products_count) {
        $pending_product_count = $stmt_products_count->fetch(PDO::FETCH_ASSOC)['total']; // <<< FIX: Storing count here
    }
} catch (PDOException $e) {
    error_log("Sidebar count error: " . $e->getMessage());
}

// --- Fetch Products Pending Approval (The Array/List of Products) ---
$pending_products = [];
try {
    // Select products where the status is 'Pending' or 'Rejected'
    $stmt = $pdo->query("
        SELECT 
            p.product_id, 
            p.name, 
            p.description, 
            p.created_at,
            u.first_name, 
            u.last_name, 
            u.email,
            p.approval_status
        FROM products p
        JOIN users u ON p.seller_id = u.user_id
        WHERE p.approval_status IN ('Pending', 'Rejected') 
        ORDER BY p.created_at DESC
    ");
    $pending_products = $stmt->fetchAll(PDO::FETCH_ASSOC); // $pending_products is the list (array)
} catch (PDOException $e) {
    error_log("Product fetch error: " . $e->getMessage());
    $error = "Could not fetch pending products.";
}

// Helper function to shorten long descriptions for the table view
function shortenText($text, $maxLength = 100) {
    if (strlen($text) > $maxLength) {
        return substr($text, 0, $maxLength) . '...';
    }
    return $text;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Approval - BulkBuy24 Admin</title>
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
                
                <a href="admin_approve_sellers.php" class="admin-link flex items-center p-3 rounded-lg text-red-400 hover:text-white">
                    <i data-lucide="user-check" class="w-5 h-5 mr-3"></i> Approve Sellers <span class="ml-auto bg-red-600 text-xs font-bold px-2 py-0.5 rounded-full"><?php echo $pending_sellers; ?></span>
                </a>
                
                <a href="admin_approve_products.php" class="admin-link flex items-center p-3 rounded-lg text-white font-semibold bg-orange-800/80">
                    <i data-lucide="list-checks" class="w-5 h-5 mr-3"></i> Approve Products <span class="ml-auto bg-orange-600 text-xs font-bold px-2 py-0.5 rounded-full"><?php echo $pending_product_count; ?></span>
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
        <h1 class="text-4xl font-bold text-gray-800 mb-2">Product Review & Approval</h1>
        <p class="text-gray-500 mb-8">Review products submitted by sellers before making them visible on the marketplace.</p>

        <?php if ($message || $error): ?>
            <?php 
                // Determine alert styling
                $alert_class = $error ? 'bg-red-100 border-red-400 text-red-700' : 
                               (strpos($message, 'Approved') !== false ? 'bg-green-100 border-green-400 text-green-700' : 
                               'bg-blue-100 border-blue-400 text-blue-700');
                $alert_text = $error ?: $message;
            ?>
            <div class="<?= $alert_class ?> border px-4 py-3 rounded-lg mb-6 text-sm font-medium shadow-sm" role="alert">
                <span class="block sm:inline"><?= htmlspecialchars($alert_text) ?></span>
            </div>
        <?php endif; ?>

        <?php if (empty($pending_products)): ?>
            <div class="bg-white p-12 text-center border-4 border-dashed border-gray-300 rounded-lg shadow-xl">
                <i data-lucide="check-circle" class="w-10 h-10 text-green-500 mx-auto mb-3"></i>
                <p class="text-2xl font-semibold text-gray-600">🎉 All Pending Products Reviewed!</p>
                <p class="mt-2 text-gray-500">There are no products currently waiting for your approval.</p>
            </div>
        <?php else: ?>
            <div class="bg-white p-6 rounded-lg shadow-xl border border-gray-200 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Seller</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 bg-gray-50 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($pending_products as $product): ?>
                        <tr class="<?= $product['approval_status'] === 'Pending' ? 'bg-yellow-50' : 'bg-red-50' ?>">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">**<?= htmlspecialchars($product['name']) ?>**</div>
                                <div class="text-xs text-gray-500">ID: <?= $product['product_id'] ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <div class="text-sm"><?= htmlspecialchars($product['first_name'] . ' ' . $product['last_name']) ?></div>
                                <div class="text-xs text-gray-500"><?= htmlspecialchars($product['email']) ?></div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600 max-w-xs">
                                <?= htmlspecialchars(shortenText($product['description'], 70)) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php 
                                    $status = htmlspecialchars($product['approval_status']);
                                    $color = match($status) {
                                        'Approved' => 'bg-green-100 text-green-800',
                                        'Rejected' => 'bg-red-100 text-red-800',
                                        default => 'bg-yellow-100 text-yellow-800', // Pending
                                    };
                                ?>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $color ?>">
                                    <?= $status ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex justify-end space-x-2">
                                    <form action="admin_approve_products.php" method="POST" onsubmit="return confirm('Are you sure you want to approve this product?');">
                                        <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                                        <input type="hidden" name="action_type" value="Approve">
                                        <button type="submit" 
                                                class="action-btn px-4 py-1.5 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-lg shadow-md">
                                            <i data-lucide="check" class="w-4 h-4 inline mr-1"></i> Approve
                                        </button>
                                    </form>

                                    <?php if ($product['approval_status'] !== 'Rejected'): ?>
                                    <form action="admin_approve_products.php" method="POST" onsubmit="return confirm('Are you sure you want to reject this product?');">
                                        <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                                        <input type="hidden" name="action_type" value="Reject">
                                        <button type="submit" 
                                                class="action-btn px-4 py-1.5 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg shadow-md">
                                            <i data-lucide="x" class="w-4 h-4 inline mr-1"></i> Reject
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <script>
        // Initialize Lucide Icons
        lucide.createIcons();
    </script>
</body>
</html>