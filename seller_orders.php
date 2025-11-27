<?php
// seller_orders.php
// Allows 'Active' sellers to view and manage the status of orders containing their products.
session_start();
require_once 'db_connect.php';

// --- Security Check & Redirection ---
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Seller') {
    header("Location: seller_login.php");
    exit();
}

$seller_id = $_SESSION['user_id'];
$message = '';

// Check if the seller is 'Active'
try {
    $stmt = $pdo->prepare("SELECT status, company_name FROM users WHERE user_id = ? AND user_type = 'Seller'");
    $stmt->execute([$seller_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || $user['status'] !== 'Active') {
        session_destroy();
        $msg = "Access denied. Your account is not active.";
        header("Location: seller_login.php?message=" . urlencode($msg));
        exit();
    }
    $company_name = htmlspecialchars($user['company_name']);

} catch (PDOException $e) {
    error_log("Order management access error: " . $e->getMessage());
    $message = "Database error. Please try again.";
}

// --- Order Status Update (U - Update) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $item_id = filter_var($_POST['item_id'] ?? 0, FILTER_VALIDATE_INT);
    $new_status = trim($_POST['new_status'] ?? '');
    
    $allowed_statuses = ['New', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

    if ($item_id && in_array($new_status, $allowed_statuses)) {
        try {
            // 1. Check if the item belongs to a product owned by this seller
            $check_stmt = $pdo->prepare("
                SELECT oi.item_id 
                FROM order_items oi
                JOIN products p ON oi.product_id = p.product_id
                WHERE oi.item_id = ? AND p.seller_id = ?
            ");
            $check_stmt->execute([$item_id, $seller_id]);
            
            if ($check_stmt->rowCount() > 0) {
                // 2. Update the status
                $update_stmt = $pdo->prepare("UPDATE order_items SET status = ?, updated_at = NOW() WHERE item_id = ?");
                $update_stmt->execute([$new_status, $item_id]);
                $message = "✅ Item #{$item_id} status updated to '{$new_status}' successfully.";
            } else {
                $message = "Error: Invalid item ID or you do not have permission to update this item.";
            }

        } catch (PDOException $e) {
            error_log("Order status update error: " . $e->getMessage());
            $message = "Error updating status: Database failure.";
        }
    } else {
        $message = "Error: Invalid input for status update.";
    }
}

// --- Fetch Seller's Order Items (R - Read) ---
$order_items = [];
try {
    // Query to fetch all order items that correspond to this seller's products
    $sql = "
        SELECT 
            oi.*, 
            o.order_date, 
            o.total_amount AS order_total, 
            p.name AS product_name, 
            b.name AS buyer_name,
            b.user_id AS buyer_id
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.order_id
        JOIN products p ON oi.product_id = p.product_id
        JOIN users b ON o.user_id = b.user_id
        WHERE p.seller_id = ?
        ORDER BY o.order_date DESC, oi.order_id DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$seller_id]);
    $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Order fetch error: " . $e->getMessage());
    $message .= " Could not load order list.";
}

// Group items by Order ID for cleaner display (optional but better UX)
$orders_grouped = [];
foreach ($order_items as $item) {
    $order_id = $item['order_id'];
    if (!isset($orders_grouped[$order_id])) {
        $orders_grouped[$order_id] = [
            'order_id' => $order_id,
            'order_date' => $item['order_date'],
            'order_total' => $item['order_total'],
            'buyer_name' => $item['buyer_name'],
            'buyer_id' => $item['buyer_id'],
            'items' => []
        ];
    }
    $orders_grouped[$order_id]['items'][] = $item;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .sidebar { min-width: 280px; }
        .table-scroll { overflow-x: auto; }
        .status-new { @apply bg-red-100 text-red-800; }
        .status-processing { @apply bg-yellow-100 text-yellow-800; }
        .status-shipped { @apply bg-blue-100 text-blue-800; }
        .status-delivered { @apply bg-green-100 text-green-800; }
        .status-cancelled { @apply bg-gray-100 text-gray-500; }
        @media (max-width: 768px) {
            .sidebar { width: 100%; min-width: unset; }
            .flex-col-md { flex-direction: column; }
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col md:flex-row">

    <!-- Sidebar -->
    <aside class="sidebar bg-indigo-800 text-white flex flex-col p-6 shadow-xl w-full md:w-auto">
        <div class="text-3xl font-extrabold mb-10 text-center text-indigo-200 hidden md:block">
            BB24 Seller
        </div>
        <div class="text-2xl font-extrabold mb-4 text-center text-indigo-200 block md:hidden">
            Menu
        </div>

        <div class="space-y-4 flex-grow md:space-y-2">
            <!-- Navigation Links -->
            <a href="seller_dashboard.php" class="flex items-center p-3 rounded-lg hover:bg-indigo-700 transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11v10a1 1 0 001 1h3m-6 4h-2m2 0h-2"></path></svg>
                Dashboard
            </a>
            <a href="seller_products.php" class="flex items-center p-3 rounded-lg hover:bg-indigo-700 transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0h2m4 0h2m-6 0h6"></path></svg>
                Manage Products
            </a>
            <a href="seller_orders.php" class="flex items-center p-3 rounded-lg bg-indigo-700 font-semibold transition duration-150">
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
    <main class="flex-1 p-4 md:p-8 overflow-y-auto">
        
        <!-- Header -->
        <header class="mb-6">
            <h1 class="text-3xl md:text-4xl font-extrabold text-gray-900">
                Order Management
            </h1>
            <p class="mt-1 text-lg text-indigo-600">
                Manage all orders containing products from **<?= $company_name ?>**.
            </p>
        </header>

        <?php if ($message): ?>
            <?php 
                $is_error = strpos($message, 'Error:') !== false || strpos($message, 'Database failure') !== false;
                $alert_class = $is_error ? 'bg-red-100 border-red-400 text-red-700' : 'bg-green-100 border-green-400 text-green-700';
            ?>
            <div class="<?= $alert_class ?> border px-4 py-3 rounded-lg mt-6 text-sm font-medium flex items-center shadow-md mb-6" role="alert">
                <p><?= htmlspecialchars($message) ?></p>
            </div>
        <?php endif; ?>

        <!-- Order List -->
        <div class="space-y-6">
            <?php if (empty($orders_grouped)): ?>
                <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200 text-center py-10 text-gray-500">
                    <svg class="w-12 h-12 mx-auto mb-3 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                    <p class="text-xl font-medium">No Orders Found</p>
                    <p class="text-sm">We'll let you know when new bulk orders come in!</p>
                </div>
            <?php else: ?>
                <?php foreach ($orders_grouped as $order): ?>
                <div class="bg-white rounded-xl shadow-lg border border-gray-200">
                    <!-- Order Header -->
                    <div class="p-4 md:p-6 border-b bg-gray-50 rounded-t-xl grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase">Order ID</p>
                            <p class="text-base font-semibold text-gray-800">#<?= htmlspecialchars($order['order_id']) ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase">Buyer</p>
                            <p class="text-base text-gray-700"><?= htmlspecialchars($order['buyer_name']) ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase">Order Date</p>
                            <p class="text-base text-gray-700"><?= date('M j, Y', strtotime($order['order_date'])) ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase">Buyer ID</p>
                            <p class="text-base text-gray-700 font-mono text-xs truncate" title="<?= htmlspecialchars($order['buyer_id']) ?>">
                                <?= substr(htmlspecialchars($order['buyer_id']), 0, 8) ?>...
                            </p>
                        </div>
                    </div>

                    <!-- Items Table -->
                    <div class="table-scroll p-4 md:p-6">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-2 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Item ID / Product</th>
                                    <th class="px-2 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Qty</th>
                                    <th class="px-2 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unit Price</th>
                                    <th class="px-2 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                    <th class="px-2 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-2 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-100">
                                <?php foreach ($order['items'] as $item): ?>
                                <tr>
                                    <td class="px-2 py-3 text-sm font-medium text-gray-900">
                                        #<?= htmlspecialchars($item['item_id']) ?><br>
                                        <span class="text-indigo-600 text-xs font-normal"><?= htmlspecialchars($item['product_name']) ?></span>
                                    </td>
                                    <td class="px-2 py-3 whitespace-nowrap text-sm text-gray-700">
                                        <?= htmlspecialchars($item['quantity']) ?>
                                    </td>
                                    <td class="px-2 py-3 whitespace-nowrap text-sm text-gray-700">
                                        ₹<?= number_format($item['unit_price'], 2) ?>
                                    </td>
                                    <td class="px-2 py-3 whitespace-nowrap text-sm font-semibold text-gray-800">
                                        ₹<?= number_format($item['quantity'] * $item['unit_price'], 2) ?>
                                    </td>
                                    <td class="px-2 py-3 whitespace-nowrap">
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full status-<?= strtolower($item['status']) ?>">
                                            <?= htmlspecialchars($item['status']) ?>
                                        </span>
                                    </td>
                                    <td class="px-2 py-3 whitespace-nowrap text-sm">
                                        <form method="POST" action="seller_orders.php" class="inline-block">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="item_id" value="<?= htmlspecialchars($item['item_id']) ?>">
                                            
                                            <select name="new_status" class="text-xs border border-gray-300 rounded-lg p-1 mr-2 focus:ring-indigo-500 focus:border-indigo-500">
                                                <option value="New" <?= $item['status'] == 'New' ? 'selected' : '' ?>>New</option>
                                                <option value="Processing" <?= $item['status'] == 'Processing' ? 'selected' : '' ?>>Processing</option>
                                                <option value="Shipped" <?= $item['status'] == 'Shipped' ? 'selected' : '' ?>>Shipped</option>
                                                <option value="Delivered" <?= $item['status'] == 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                                                <option value="Cancelled" <?= $item['status'] == 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                            </select>
                                            
                                            <button type="submit" 
                                                    class="py-1 px-3 text-xs font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition duration-150 shadow-md">
                                                Update
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
    </main>
</body>
</html>