<?php
session_start();
include 'db_connect.php';

// 1. SECURITY CHECK (Ensure user is logged in)
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== TRUE) {
    header("Location: login.php");
    exit();
}

// 2. INPUT VALIDATION
if (!isset($_POST['product_id']) || !isset($_POST['quantity']) || !is_numeric($_POST['product_id']) || !is_numeric($_POST['quantity'])) {
    // Redirect back to index or a gentle error page
    header("Location: index.php?error=invalid_input");
    exit();
}

$product_id = intval($_POST['product_id']);
$quantity = intval($_POST['quantity']);
$user_type = $_SESSION['user_type'];

// 3. DETERMINE WHICH CART AND PRICE TO USE
if ($user_type === 'Business') {
    $cart_key = 'wholesale_cart';
    $price_column = 'wholesale_price';
    $redirect_page = 'buybusiness.php';

    // IMPORTANT: Clear the other cart to prevent mixing orders
    unset($_SESSION['retail_cart']); 

} else { // Individual or Admin (Admin acts as Individual here)
    $cart_key = 'retail_cart';
    $price_column = 'retail_combo_price'; // Assuming retail_combo_price is the main B2C price
    $redirect_page = 'buyindividual.php';
    
    // IMPORTANT: Clear the other cart to prevent mixing orders
    unset($_SESSION['wholesale_cart']); 
}

// 4. FETCH PRODUCT DATA AND PRICE
$stmt = $conn->prepare("SELECT name, {$price_column}, minimum_order_qty, stock_qty FROM products WHERE product_id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: index.php?error=product_not_found");
    exit();
}

$product = $result->fetch_assoc();
$price_at_order = $product[$price_column];
$moq = $product['minimum_order_qty'];
$stock_qty = $product['stock_qty'];

// 5. VALIDATION: Check MOQ (only for Business users) and Stock
if ($user_type === 'Business' && $quantity < $moq) {
    header("Location: {$redirect_page}?error=moq_not_met&id={$product_id}");
    exit();
}

if ($quantity > $stock_qty) {
    header("Location: {$redirect_page}?error=out_of_stock&id={$product_id}");
    exit();
}

// 6. INITIALIZE OR UPDATE THE CORRECT CART
if (!isset($_SESSION[$cart_key])) {
    $_SESSION[$cart_key] = [];
}

$_SESSION[$cart_key][$product_id] = [
    'product_id' => $product_id,
    'name' => $product['name'],
    'quantity' => $quantity,
    'price_at_order' => $price_at_order
];

$stmt->close();
$conn->close();

// 7. SUCCESS: Redirect back to the relevant product listing page
header("Location: {$redirect_page}?status=added_to_cart");
exit();
?>