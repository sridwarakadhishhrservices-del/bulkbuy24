<?php
session_start();
include 'db_connect.php'; 

// 1. SECURITY CHECK: Ensure ADMIN is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

$order_id = $_GET['id'] ?? 0;
$order_details = null;
$order_items = [];
$customer_details = null;
$error = '';
$success = '';

// Allowed statuses based on your database enum (Screenshot 2025-10-28 091456.jpg)
$allowed_statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Canceled'];

// --- A. Handle Status Update POST Request ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update_status') {
    $new_status = trim($_POST['new_status']);

    if (in_array($new_status, $allowed_statuses) && $order_id > 0) {
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->bind_param("si", $new_status, $order_id);
        
        if ($stmt->execute()) {
            $success = "Order #{$order_id} status updated to '{$new_status}' successfully!";
        } else {
            $error = "Failed to update status: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "Invalid status or order ID provided.";
    }
}


// --- B. Fetch Order, Customer, and Items Data ---
if ($order_id <= 0) {
    $error = "Invalid order ID provided.";
} else {
    // 1. Fetch Order Header details (Order ID, Total, Status, Address, User ID)
    $query_order = "SELECT * FROM orders WHERE order_id = ?";
    $stmt_order = $conn->prepare($query_order);
    $stmt_order->bind_param("i", $order_id);
    $stmt_order->execute();
    $result_order = $stmt_order->get_result();

    if ($result_order->num_rows === 0) {
        $error = "Order not found.";
    } else {
        $order_details = $result_order->fetch_assoc();
        $customer_id = $order_details['user_id'];
        $stmt_order->close();
        
        // 2. Fetch Customer Details
        $query_customer = "SELECT user_id, first_name, last_name, email, user_type, company_name FROM users WHERE user_id = ?";
        $stmt_customer = $conn->prepare($query_customer);
        $stmt_customer->bind_param("i", $customer_id);
        $stmt_customer->execute();
        $result_customer = $stmt_customer->get_result();
        $customer_details = $result_customer->fetch_assoc();
        $stmt_customer->close();

        // 3. Fetch Order Items (Products, Quantity, Price)
        $query_items = "
            SELECT 
                oi.quantity, 
                oi.price_at_order, 
                p.name AS product_name, 
                p.sku,
                p.image_url 
            FROM order_items oi
            JOIN products p ON oi.product_id = p.product_id
            WHERE oi.order_id = ?
        ";
        $stmt_items = $conn->prepare($query_items);
        $stmt_items->bind_param("i", $order_id);
        $stmt_items->execute();
        $result_items = $stmt_items->get_result();

        while ($row = $result_items->fetch_assoc()) {
            $order_items[] = $row;
        }
        $stmt_items->close();
    }
}

$conn->close();

function get_status_class($status) {
    return match ($status) {
        'Delivered' => 'bg-green-100 text-green-800',
        'Shipped' => 'bg-cyan-100 text-cyan-800',
        'Processing' => 'bg-yellow-100 text-yellow-800',
        'Canceled' => 'bg-red-100 text-red-800',
        default => 'bg-gray-100 text-gray-800',
    };
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin: Order #<?php echo htmlspecialchars($order_id); ?> Details</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
        .admin-link { color: #1e3a8a; }
        .admin-link:hover { color: #1e40af; text-decoration: underline; }
        .primary-btn { background-color: #4f46e5; color: white; transition: background-color 0.15s; }
        .primary-btn:hover { background-color: #4338ca; }
    </style>
</head>
<body class="p-8">

    <div class="max-w-6xl mx-auto">
        <h1 class="text-4xl font-extrabold text-gray-900 mb-4 flex items-center">
            <i data-lucide="receipt" class="w-8 h-8 mr-3 text-indigo-600"></i> Order Management
        </h1>
        
        <a href="admin_orders.php" class="admin-link font-medium mb-6 inline-flex items-center">
            <i data-lucide="arrow-left" class="w-4 h-4 mr-1"></i> Back to All Orders
        </a>

        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4 text-sm mt-4" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6 mt-4" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($order_details && $customer_details): ?>
        
        <div class="bg-white p-6 rounded-lg shadow-xl border border-gray-200 mt-6">
             <div class="flex justify-between items-center border-b pb-4 mb-4">
                <h2 class="text-3xl font-semibold text-gray-800">Order #<?php echo htmlspecialchars($order_details['order_id']); ?></h2>
                <div class="text-right">
                    <p class="text-sm font-medium text-gray-500">Placed on</p>
                    <p class="text-lg font-bold text-gray-900"><?php echo date('M d, Y H:i A', strtotime($order_details['order_date'])); ?></p>
                </div>
            </div>

            <div class="grid lg:grid-cols-4 md:grid-cols-2 gap-6">
                
                <!-- Status & Update Panel -->
                <div class="lg:col-span-1 border-r pr-6">
                    <h3 class="text-xl font-semibold mb-3 text-gray-700">Order Status</h3>
                    <div class="mb-4">
                        <span class="inline-flex items-center px-4 py-1.5 text-md font-bold rounded-full 
                            <?php echo get_status_class($order_details['status']); ?>">
                            <?php echo htmlspecialchars($order_details['status']); ?>
                        </span>
                    </div>

                    <form action="admin_orders_details.php?id=<?php echo $order_id; ?>" method="POST" class="space-y-3">
                        <input type="hidden" name="action" value="update_status">
                        <label for="new_status" class="block text-sm font-medium text-gray-700">Change Status To:</label>
                        <select name="new_status" id="new_status" required class="block w-full border border-gray-300 rounded-md shadow-sm p-2 text-gray-700">
                            <?php foreach ($allowed_statuses as $status_option): ?>
                                <option 
                                    value="<?php echo htmlspecialchars($status_option); ?>" 
                                    <?php echo ($order_details['status'] == $status_option) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($status_option); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="primary-btn w-full py-2 rounded-lg font-semibold text-sm">Update Status</button>
                    </form>
                </div>

                <!-- Customer Details -->
                <div class="lg:col-span-1 border-r pr-6">
                    <h3 class="text-xl font-semibold mb-3 text-gray-700">Customer Info</h3>
                    <dl class="space-y-1 text-sm text-gray-700">
                        <div>
                            <dt class="font-medium text-gray-500">Customer ID:</dt>
                            <dd class="font-semibold text-gray-900">#<?php echo htmlspecialchars($customer_details['user_id']); ?></dd>
                        </div>
                        <div>
                            <dt class="font-medium text-gray-500">Name:</dt>
                            <dd><?php echo htmlspecialchars($customer_details['first_name'] . ' ' . $customer_details['last_name']); ?></dd>
                        </div>
                        <div>
                            <dt class="font-medium text-gray-500">Email:</dt>
                            <dd><?php echo htmlspecialchars($customer_details['email']); ?></dd>
                        </div>
                        <div>
                            <dt class="font-medium text-gray-500">Type:</dt>
                            <dd class="font-bold text-indigo-600"><?php echo htmlspecialchars($customer_details['user_type']); ?></dd>
                        </div>
                        <?php if ($customer_details['user_type'] == 'Business'): ?>
                        <div>
                            <dt class="font-medium text-gray-500">Company:</dt>
                            <dd><?php echo htmlspecialchars($customer_details['company_name']); ?></dd>
                        </div>
                        <?php endif; ?>
                    </dl>
                </div>

                <!-- Shipping & Payment -->
                <div class="lg:col-span-1 border-r pr-6">
                    <h3 class="text-xl font-semibold mb-3 text-gray-700">Shipping / Payment</h3>
                    <dl class="space-y-1 text-sm text-gray-700">
                        <div>
                            <dt class="font-medium text-gray-500">Total Amount:</dt>
                            <dd class="text-xl font-extrabold text-green-700">₹<?php echo number_format($order_details['total_amount'], 2); ?></dd>
                        </div>
                        <div>
                            <dt class="font-medium text-gray-500">Payment Method:</dt>
                            <dd><?php echo htmlspecialchars($order_details['payment_method']); ?></dd>
                        </div>
                        <div>
                            <dt class="font-medium text-gray-500">Order Type:</dt>
                            <dd><?php echo htmlspecialchars($order_details['order_type']); ?></dd>
                        </div>
                        <div>
                            <dt class="font-medium text-gray-500">Shipping Address:</dt>
                            <dd class="whitespace-pre-line text-xs mt-1"><?php echo nl2br(htmlspecialchars($order_details['shipping_address'])); ?></dd>
                        </div>
                    </dl>
                </div>

                <!-- Tracking Information Placeholder (Ready for future integration) -->
                <div class="lg:col-span-1">
                    <h3 class="text-xl font-semibold mb-3 text-gray-700">Fulfillment Notes</h3>
                    <div class="bg-gray-50 p-4 rounded-md text-sm text-gray-600 border border-gray-200">
                        <p class="font-medium mb-1">Internal Notes:</p>
                        <textarea class="w-full h-24 p-1 border rounded-md text-xs resize-none" placeholder="Add tracking number, courier info, or fulfillment notes..."></textarea>
                        <p class="text-xs text-gray-400 mt-1">Note: This field does not save in the current system, but is ready for future database integration.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Items Section -->
        <div class="bg-white p-6 rounded-lg shadow-xl border border-gray-200 mt-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-4 border-b pb-3">Items Purchased (<?php echo count($order_items); ?>)</h2>
            <div class="space-y-6">
                <?php foreach ($order_items as $item): ?>
                    <div class="flex items-start space-x-4 border-b pb-4 last:border-b-0 last:pb-0">
                        <img src="<?php echo htmlspecialchars($item['image_url'] ?? 'https://placehold.co/80x80/d1d5db/4b5563?text=N/A'); ?>" 
                            alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                            onerror="this.onerror=null;this.src='https://placehold.co/80x80/d1d5db/4b5563?text=N/A';"
                            class="w-20 h-20 object-cover rounded-md border">
                        <div class="flex-grow">
                            <p class="font-semibold text-lg text-gray-900"><?php echo htmlspecialchars($item['product_name']); ?></p>
                            <p class="text-sm text-gray-500">SKU: <?php echo htmlspecialchars($item['sku']); ?></p>
                            <p class="text-sm text-gray-500">Price at Order: ₹<?php echo number_format($item['price_at_order'], 2); ?> per unit</p>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <p class="text-md font-medium text-gray-700">Quantity: <span class="font-bold"><?php echo htmlspecialchars($item['quantity']); ?></span></p>
                            <p class="text-xl font-extrabold text-indigo-600 mt-1">
                                Total: ₹<?php echo number_format($item['price_at_order'] * $item['quantity'], 2); ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php endif; ?>
    </div>
    <script>
        // Initialize Lucide Icons
        lucide.createIcons();
    </script>
</body>
</html>