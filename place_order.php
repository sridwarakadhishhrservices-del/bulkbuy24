<?php
session_start();
include 'db_connect.php'; 

// 1. SECURITY CHECK & DATA PREP
if (!isset($_SESSION['user_id']) || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$cart_items = $_SESSION['cart'];

// Retrieve final details from a successful checkout POST (or assume stored in session/database if not posted)
// For this script, we assume checkout.php POSTed the total and final choices.
// In a real system, these would likely be confirmed from session or fetched from DB user profile.
$total_amount = $_POST['final_total'] ?? 0; // The validated total from checkout
$payment_method = $_POST['payment_method'] ?? 'COD'; // COD, Card, etc.
$shipping_address = $_POST['shipping_address'] ?? ''; // Final address used
$order_type = $_SESSION['user_type'] === 'Business' ? 'Wholesale_B2B' : 'Retail_B2C'; 

if ($total_amount <= 0 || empty($shipping_address)) {
    // If essential data is missing, redirect back to checkout
    header("Location: checkout.php?error=Missing order details.");
    exit();
}

// 2. START TRANSACTION
// This ensures all database operations succeed or fail together.
$conn->begin_transaction();
$order_successful = false;
$new_order_id = 0;

try {
    // --- 3. INSERT INTO ORDERS TABLE (Order Header) ---
    $query_order = "INSERT INTO orders (user_id, order_type, total_amount, shipping_address, payment_method, status) VALUES (?, ?, ?, ?, ?, 'Pending')";
    $stmt_order = $conn->prepare($query_order);
    $stmt_order->bind_param("isdss", $user_id, $order_type, $total_amount, $shipping_address, $payment_method);
    
    if (!$stmt_order->execute()) {
        throw new Exception("Failed to create order header: " . $stmt_order->error);
    }
    
    $new_order_id = $conn->insert_id;
    $stmt_order->close();

    // --- 4. INSERT INTO ORDER_ITEMS AND UPDATE PRODUCT STOCK ---
    $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_at_order) VALUES (?, ?, ?, ?)");
    $stmt_stock = $conn->prepare("UPDATE products SET stock_qty = stock_qty - ? WHERE product_id = ? AND stock_qty >= ?");

    foreach ($cart_items as $product_id => $item) {
        $quantity = $item['quantity'];
        $price = $item['price']; // This is the price per unit (retail or wholesale)

        // A. Insert Order Item
        $stmt_item->bind_param("iiid", $new_order_id, $product_id, $quantity, $price);
        if (!$stmt_item->execute()) {
            throw new Exception("Failed to insert order item for product ID: {$product_id}");
        }

        // B. Reduce Stock Qty (Ensure enough stock before reduction)
        $stmt_stock->bind_param("iii", $quantity, $product_id, $quantity);
        if (!$stmt_stock->execute()) {
            throw new Exception("Failed to execute stock update for product ID: {$product_id}");
        }
        
        // C. Check if stock was actually reduced (i.e., a row was updated)
        if ($stmt_stock->affected_rows === 0) {
             throw new Exception("Stock check failed for product ID: {$product_id}. Item out of stock or negative stock attempted.");
        }
    }

    $stmt_item->close();
    $stmt_stock->close();

    // --- 5. COMMIT TRANSACTION & FINALIZE ---
    $conn->commit();
    $order_successful = true;

} catch (Exception $e) {
    // --- 6. ROLLBACK TRANSACTION ---
    $conn->rollback();
    $error = "Order failed: " . $e->getMessage();
    $order_successful = false;
}

$conn->close();

// --- 7. REDIRECT USER ---
if ($order_successful) {
    // Clear the cart on success
    unset($_SESSION['cart']); 
    
    // Redirect to order details with success message
    $success_msg = "Your order (#{$new_order_id}) has been placed successfully! You will receive an email confirmation shortly.";
    header("Location: order_details.php?id={$new_order_id}&success=" . urlencode($success_msg));
    exit();
} else {
    // Redirect back to checkout with error
    header("Location: checkout.php?error=" . urlencode($error));
    exit();
}
?>