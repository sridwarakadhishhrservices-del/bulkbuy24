<?php
session_start();
include 'db_connect.php'; 

// 1. SECURITY CHECK: Ensure user is logged in and is the correct user type
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== TRUE) {
    header("Location: login.php");
    exit();
}

// User type for pricing and minimum order logic
$user_type = $_SESSION['user_type'] ?? 'Individual'; 

$errors = []; // Array to store multiple error messages
$cart_items_for_checkout = [];
$cart_total = 0;

// Check if the cart is empty first
if (empty($_SESSION['cart'])) {
    // If cart is empty, redirect to cart with an error
    header("Location: cart.php?error=" . urlencode("Your cart is empty. Please add items before checking out."));
    exit();
}

// --- CART VALIDATION & STOCK CHECK ---
// Fetch all product IDs from the cart to query the database efficiently
$product_ids_in_cart = array_keys($_SESSION['cart']);

if (!empty($product_ids_in_cart)) {
    $placeholders = implode(',', array_fill(0, count($product_ids_in_cart), '?'));
    $types = str_repeat('i', count($product_ids_in_cart));

    // Fetch details including stock_qty, and current prices
    $stmt = $conn->prepare("SELECT product_id, name, retail_combo_price, wholesale_price, stock_qty FROM products WHERE product_id IN ($placeholders)");
    $stmt->bind_param($types, ...$product_ids_in_cart);
    $stmt->execute();
    $result = $stmt->get_result();

    $db_products = [];
    while ($row = $result->fetch_assoc()) {
        $db_products[$row['product_id']] = $row;
    }
    $stmt->close();

    foreach ($_SESSION['cart'] as $product_id => $item) {
        if (!isset($db_products[$product_id])) {
            // Product no longer exists in database, remove from cart
            unset($_SESSION['cart'][$product_id]);
            $errors[] = "Item '{$item['name']}' is no longer available and was removed from your cart.";
            continue; // Skip to next item
        }

        $db_product = $db_products[$product_id];
        $requested_quantity = (int)($item['quantity'] ?? 0);
        $available_stock = (int)($db_product['stock_qty'] ?? 0);
        
        // Determine the correct price based on user type
        $current_price = ($user_type == 'Business') ? 
                         (float)($db_product['wholesale_price'] ?? 0.00) : 
                         (float)($db_product['retail_combo_price'] ?? 0.00);

        // Check if quantity is valid
        if ($requested_quantity <= 0) {
            unset($_SESSION['cart'][$product_id]);
            $errors[] = "Quantity for '{$item['name']}' is invalid and was removed.";
            continue;
        }

        // Check stock availability
        if ($requested_quantity > $available_stock) {
            $errors[] = "Sorry, we only have {$available_stock} units of '{$db_product['name']}' in stock. Please adjust your cart.";
            // Optionally, update the cart quantity to max available if you want to be lenient
            // $_SESSION['cart'][$product_id]['quantity'] = $available_stock; 
            // This is generally better to let the user decide on the cart page.
        }

        // Add validated item to a new array for checkout processing
        // Ensure to use current prices from DB, not potentially outdated ones in session
        $item['current_price'] = $current_price;
        $item['quantity'] = $requested_quantity; // Use the validated quantity
        $item['subtotal'] = $current_price * $requested_quantity;
        $cart_total += $item['subtotal'];
        $cart_items_for_checkout[] = $item;
    }
}

// Specific check for Individual user's minimum order value
if ($user_type === 'Individual' && $cart_total < 5000) {
    $errors[] = "Individual orders require a minimum total of ₹5,000 to proceed to checkout. Your current total is ₹" . number_format($cart_total, 2);
}


// If there are any errors, redirect back to the cart page with consolidated error messages
if (!empty($errors)) {
    // Join all errors with a specific delimiter (e.g., "|") and encode for URL
    $error_message_param = urlencode(implode('||', $errors));
    header("Location: cart.php?error=" . $error_message_param);
    exit();
}

$conn->close();

// --- If we reach here, all checks passed. Proceed to checkout display. ---
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; }
        .primary-btn { background-color: #f59e0b; color: white; transition: background-color 0.15s; }
        .primary-btn:hover { background-color: #d97706; }
    </style>
</head>
<body class="p-8">

    <div class="max-w-4xl mx-auto bg-white p-8 rounded-lg shadow-xl">
        <div class="flex justify-between items-center mb-6 border-b pb-4">
            <h1 class="text-4xl font-bold text-gray-800 flex items-center">
                <i data-lucide="wallet" class="w-10 h-10 mr-3 text-indigo-600"></i> Checkout
            </h1>
            <a href="cart.php" class="text-indigo-600 hover:text-indigo-800 font-medium flex items-center">
                <i data-lucide="arrow-left" class="w-4 h-4 mr-1"></i> Back to Cart
            </a>
        </div>

        <h2 class="text-2xl font-semibold text-gray-700 mb-6">Order Summary</h2>
        
        <div class="space-y-4 mb-8">
            <?php foreach ($cart_items_for_checkout as $item): ?>
                <div class="flex justify-between items-center border-b border-gray-100 pb-3">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-gray-100 rounded mr-3 flex items-center justify-center">
                            <i data-lucide="package" class="w-6 h-6 text-gray-500"></i>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900"><?php echo htmlspecialchars($item['name']); ?></p>
                            <p class="text-sm text-gray-500">₹<?php echo number_format($item['current_price'], 2); ?> x <?php echo $item['quantity']; ?></p>
                        </div>
                    </div>
                    <span class="font-semibold text-lg text-gray-800">₹<?php echo number_format($item['subtotal'], 2); ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="flex justify-between items-center text-2xl font-bold text-gray-900 border-t pt-4">
            <span>Order Total:</span>
            <span class="text-indigo-600">₹<?php echo number_format($cart_total, 2); ?></span>
        </div>

        <p class="text-gray-600 mt-8 text-center">
            This is a placeholder for the full checkout process. You would typically add forms for shipping address, payment details here.
        </p>

        <button class="primary-btn w-full py-3 rounded-lg font-semibold text-lg text-center mt-6 flex items-center justify-center">
            <i data-lucide="credit-card" class="w-6 h-6 mr-2"></i> Confirm Payment
        </button>

    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>