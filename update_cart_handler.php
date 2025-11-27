<?php
session_start();
include 'db_connect.php'; // Needed for checking MOQ and stock

// 1. SECURITY CHECK
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== TRUE) {
    header("Location: login.php");
    exit();
}

// 2. INPUT VALIDATION
if (!isset($_POST['product_id']) || !isset($_POST['quantity']) || !is_numeric($_POST['product_id']) || !is_numeric($_POST['quantity'])) {
    header("Location: cart.php?error=invalid_input");
    exit();
}

$product_id = intval($_POST['product_id']);
$new_quantity = intval($_POST['quantity']);
$user_type = $_SESSION['user_type'];

if ($new_quantity <= 0) {
    // Treat quantity 0 or less as a request to remove the item
    header("Location: remove_from_cart_handler.php?product_id={$product_id}");
    exit();
}

// 3. DETERMINE WHICH CART TO USE
if ($user_type === 'Business') {
    $cart_key = 'wholesale_cart';
} else {
    $cart_key = 'retail_cart';
}

if (!isset($_SESSION[$cart_key][$product_id])) {
    header("Location: cart.php?error=item_not_in_cart");
    exit();
}

// 4. FETCH MOQ AND STOCK FROM DB (Validation Check)
$stmt = $conn->prepare("SELECT minimum_order_qty, stock_qty FROM products WHERE product_id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

$moq = $product['minimum_order_qty'] ?? 1; // Default to 1
$stock_qty = $product['stock_qty'];

// 5. VALIDATION: Check MOQ (Business Only) and Stock Limit
if ($user_type === 'Business' && $new_quantity < $moq) {
    $conn->close();
    header("Location: cart.php?error=moq_update_failed");
    exit();
} elseif ($new_quantity > $stock_qty) {
    $conn->close();
    header("Location: cart.php?error=stock_exceeded");
    exit();
}

// 6. UPDATE THE CART QUANTITY
$_SESSION[$cart_key][$product_id]['quantity'] = $new_quantity;

$conn->close();

// Success: Redirect back to the cart page
header("Location: cart.php?status=quantity_updated");
exit();
?>