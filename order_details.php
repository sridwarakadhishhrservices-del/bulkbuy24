<?php
session_start();
include 'db_connect.php'; 

// 1. SECURITY CHECK: Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = $_GET['id'] ?? 0;
$order_details = null;
$order_items = [];
$error = isset($_GET['success']) ? '' : ''; // Clear error if coming from a fresh checkout success
$success = $_GET['success'] ?? ''; // Display success message from checkout

if ($order_id <= 0) {
    $error = "Invalid order ID provided.";
} else {
    // A. Fetch Order Header details (Order ID, Total, Status, Address)
    // IMPORTANT: MUST check user_id to prevent users from seeing other people's orders
    $query_order = "SELECT * FROM orders WHERE order_id = ? AND user_id = ?";
    $stmt_order = $conn->prepare($query_order);
    $stmt_order->bind_param("ii", $order_id, $user_id);
    $stmt_order->execute();
    $result_order = $stmt_order->get_result();

    if ($result_order->num_rows === 0) {
        $error = "Order not found or does not belong to your account.";
    } else {
        $order_details = $result_order->fetch_assoc();

        // B. Fetch Order Items (Products, Quantity, Price)
        $query_items = "
            SELECT 
                oi.quantity, 
                oi.price_at_order, 
                p.name AS product_name, 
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
    $stmt_order->close();
}

$conn->close();

function get_status_class($status) {
    return match ($status) {
        'Delivered' => 'bg-green-100 text-green-800',
        'Shipped' => 'bg-cyan-100 text-cyan-800',
        'Processing' => 'bg-yellow-100 text-yellow-800',
        default => 'bg-gray-100 text-gray-800',
    };
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo htmlspecialchars($order_id); ?> Details - BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; }
    </style>
</head>
<body class="p-8">

    <div class="max-w-4xl mx-auto">
        <h1 class="text-3xl font-bold text-gray-800 mb-6">Order Details: #<?php echo htmlspecialchars($order_id); ?></h1>
        
        <a href="order_history.php" class="text-indigo-600 hover:text-indigo-800 font-medium mb-6 inline-flex items-center">
            <i data-lucide="arrow-left" class="w-4 h-4 mr-1"></i> Back to Order History
        </a>

        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4 text-sm" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($order_details): ?>
        <div class="grid md:grid-cols-3 gap-8">
            
            <div class="md:col-span-1 space-y-6">
                <div class="bg-white p-6 rounded-lg shadow-md border border-gray-200">
                    <h2 class="text-xl font-semibold mb-4 text-gray-800 border-b pb-2">Order Summary</h2>
                    <p class="text-sm">
                        <span class="font-medium text-gray-600">Order Date:</span> 
                        <?php echo date('F d, Y', strtotime($order_details['order_date'])); ?>
                    </p>
                    <p class="text-sm mt-1">
                        <span class="font-medium text-gray-600">Total Amount:</span> 
                        <span class="font-bold text-green-600">₹<?php echo number_format($order_details['total_amount'], 2); ?></span>
                    </p>
                    <p class="text-sm mt-1">
                        <span class="font-medium text-gray-600">Payment:</span> 
                        <?php echo htmlspecialchars($order_details['payment_method']); ?>
                    </p>
                </div>

                <div class="bg-white p-6 rounded-lg shadow-md border border-gray-200">
                    <h2 class="text-xl font-semibold mb-4 text-gray-800 border-b pb-2">Shipping Address</h2>
                    <p class="text-gray-700 whitespace-pre-line text-sm"><?php echo nl2br(htmlspecialchars($order_details['shipping_address'])); ?></p>
                </div>
            </div>

            <div class="md:col-span-2 space-y-6">
                
                <div class="bg-white p-6 rounded-lg shadow-md border border-gray-200">
                    <h2 class="text-xl font-semibold mb-4 text-gray-800 border-b pb-2">Current Status</h2>
                    <span class="inline-flex items-center px-3 py-1 text-sm font-bold rounded-full 
                        <?php echo get_status_class($order_details['status']); ?>">
                        <i data-lucide="package" class="w-4 h-4 mr-2"></i>
                        <?php echo htmlspecialchars($order_details['status']); ?>
                    </span>
                </div>

                <div class="bg-white p-6 rounded-lg shadow-md border border-gray-200">
                    <h2 class="text-xl font-semibold mb-4 text-gray-800 border-b pb-2">Items Ordered</h2>
                    <div class="space-y-4">
                        <?php foreach ($order_items as $item): ?>
                        <div class="flex items-center space-x-4 border-b pb-4 last:border-b-0">
                            <img src="<?php echo htmlspecialchars($item['image_url'] ?? 'placeholder.jpg'); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>" class="w-16 h-16 object-cover rounded-md border">
                            <div class="flex-grow">
                                <p class="font-medium text-gray-900"><?php echo htmlspecialchars($item['product_name']); ?></p>
                                <p class="text-sm text-gray-500">Qty: <?php echo htmlspecialchars($item['quantity']); ?></p>
                            </div>
                            <div class="text-right">
                                <p class="font-semibold text-gray-800">₹<?php echo number_format($item['price_at_order'] * $item['quantity'], 2); ?></p>
                                <p class="text-xs text-gray-500">@ ₹<?php echo number_format($item['price_at_order'], 2); ?>/unit</p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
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