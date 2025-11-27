<?php
session_start();

// 1. SECURITY CHECK
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== TRUE) {
    header("Location: login.php");
    exit();
}

// 2. INPUT VALIDATION
if (!isset($_POST['product_id']) || !is_numeric($_POST['product_id'])) {
    header("Location: cart.php?error=invalid_product");
    exit();
}

$product_id = intval($_POST['product_id']);
$user_type = $_SESSION['user_type'];

// 3. DETERMINE WHICH CART TO USE (CRITICAL for separate systems)
if ($user_type === 'Business') {
    $cart_key = 'wholesale_cart';
} else {
    $cart_key = 'retail_cart';
}

// 4. REMOVE THE ITEM
if (isset($_SESSION[$cart_key][$product_id])) {
    unset($_SESSION[$cart_key][$product_id]);
    
    // Redirect back to the cart page
    header("Location: cart.php?status=removed&id={$product_id}");
    exit();
} else {
    header("Location: cart.php?error=item_not_in_cart");
    exit();
}
?>