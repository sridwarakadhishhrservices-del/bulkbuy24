<?php
session_start();
include 'db_connect.php';

// 1. SECURITY CHECK
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== TRUE) {
    header("Location: login.php");
    exit();
}

// 2. DETERMINE WHICH CART TO LOAD based on user type
$user_type = $_SESSION['user_type'];

if ($user_type === 'Business') {
    $cart_key = 'wholesale_cart';
    $page_title = "Your Wholesale Order Cart";
    $continue_shopping_link = "buybusiness.php";
    $cart_type_label = "Bulk Order Summary";
    $checkout_btn_text = "Proceed to Bulk Checkout";
    $is_wholesale = true;
} else {
    $cart_key = 'retail_cart';
    $page_title = "Your Retail Shopping Cart";
    $continue_shopping_link = "buyindividual.php";
    $cart_type_label = "Retail Cart Summary";
    $checkout_btn_text = "Proceed to Checkout";
    $is_wholesale = false;
}

// Load the relevant cart data
$current_cart = $_SESSION[$cart_key] ?? [];
$total_amount = 0;

// 3. FETCH FULL PRODUCT DATA FOR ALL ITEMS IN CART (Needed for MOQ, stock limits, and display)
$product_details = [];
if (!empty($current_cart)) {
    // Build a string of product IDs for the SQL IN clause
    $ids = implode(',', array_keys($current_cart)); 
    
    // Fetch relevant data from the products table
    $sql_details = "SELECT product_id, minimum_order_qty, stock_qty FROM products WHERE product_id IN ({$ids})";
    $result_details = $conn->query($sql_details);
    
    while ($detail_row = $result_details->fetch_assoc()) {
        $product_details[$detail_row['product_id']] = $detail_row;
    }
}

// 4. CALCULATE TOTALS
foreach ($current_cart as $product_id => $item) {
    // Calculate line total using the price saved at the time of adding to cart
    $line_total = $item['quantity'] * $item['price_at_order'];
    $total_amount += $line_total;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; }
        /* Using a consistent orange color for cart CTA */
        .primary-btn { background-color: #f97316; color: white; transition: background-color 0.2s; }
        .primary-btn:hover { background-color: #ea580c; }
    </style>
</head>
<body class="antialiased">

    <header class="bg-white border-b border-gray-200 py-4">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <a href="index.php" class="text-2xl font-extrabold text-gray-800">BulkBuy<span class="text-indigo-600">24</span></a>
        </div>
    </header>

    <main class="py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-baseline mb-8">
                <h1 class="text-3xl font-extrabold text-gray-900"><?php echo $page_title; ?></h1>
                <a href="<?php echo $continue_shopping_link; ?>" class="text-indigo-600 hover:text-indigo-800 font-medium flex items-center">
                    <i data-lucide="arrow-left" class="w-4 h-4 mr-1"></i> Continue Shopping
                </a>
            </div>

            <?php if (isset($_GET['error']) && $_GET['error'] === 'moq_update_failed'): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline">The minimum order quantity (MOQ) must be met for this bulk product.</span>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['error']) && $_GET['error'] === 'stock_exceeded'): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline">The requested quantity exceeds available stock.</span>
                </div>
            <?php endif; ?>


            <div class="lg:grid lg:grid-cols-3 lg:gap-12">
                
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-xl shadow-lg p-6 divide-y divide-gray-100">
                    
                        <?php if (empty($current_cart)) : ?>
                            <div class="py-10 text-center">
                                <i data-lucide="shopping-cart" class="w-12 h-12 mx-auto text-gray-400 mb-4"></i>
                                <h2 class="text-xl font-semibold text-gray-700">Your <?php echo $is_wholesale ? 'Bulk Order' : 'Retail Cart'; ?> is Empty</h2>
                                <p class="text-gray-500 mt-2">Time to add some products!</p>
                                <a href="<?php echo $continue_shopping_link; ?>" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 transition">
                                    Start Shopping
                                </a>
                            </div>
                        <?php else : ?>

                            <?php foreach ($current_cart as $product_id => $item) : 
                                $line_total = $item['quantity'] * $item['price_at_order'];
                                // Retrieve product details (MOQ and Stock) for min/max attributes on the input field
                                $product = $product_details[$product_id] ?? ['minimum_order_qty' => 1, 'stock_qty' => 999];
                            ?>
                                <div class="flex items-center py-4">
                                    <div class="flex-shrink-0 w-20 h-20 bg-gray-100 rounded-md flex items-center justify-center">
                                        <i data-lucide="package" class="w-6 h-6 text-gray-500"></i>
                                    </div>
                                    
                                    <div class="ml-4 flex-1">
                                        <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($item['name']); ?></h3>
                                        <p class="text-gray-500 text-sm">
                                            Price: ₹<?php echo number_format($item['price_at_order'], 2); ?> per unit
                                            <?php if ($is_wholesale) : ?>
                                                <span class="text-xs text-red-500 ml-2">(Wholesale Rate)</span>
                                            <?php endif; ?>
                                        </p>
                                        <?php if ($is_wholesale): ?>
                                            <p class="text-xs text-gray-400">MOQ: <?php echo number_format($product['minimum_order_qty']); ?></p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="flex items-center space-x-6">
                                        
                                        <form method="POST" action="update_cart_handler.php" class="flex items-center space-x-2">
                                            <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product_id); ?>">
                                            <label for="qty-<?php echo $product_id; ?>" class="text-sm font-medium text-gray-700 sr-only">Quantity:</label>
                                            <input type="number" 
                                                name="quantity" 
                                                id="qty-<?php echo $product_id; ?>" 
                                                value="<?php echo htmlspecialchars($item['quantity']); ?>"
                                                min="<?php echo $is_wholesale ? ($product['minimum_order_qty'] ?? 1) : 1; ?>"
                                                max="<?php echo htmlspecialchars($product['stock_qty']); ?>"
                                                required 
                                                class="w-16 p-2 border border-gray-300 rounded-md text-center text-base"
                                            >
                                            <button type="submit" class="text-indigo-600 hover:text-indigo-800 text-sm font-medium p-1 rounded-md transition" title="Update Quantity">
                                                Update
                                            </button>
                                        </form>
                                        
                                        <div class="text-right ml-4">
                                            <span class="block text-sm font-medium text-gray-500">Total:</span>
                                            <span class="block text-xl font-extrabold text-orange-600">
                                                ₹<?php echo number_format($line_total, 2); ?>
                                            </span>
                                        </div>

                                        <form method="POST" action="remove_from_cart_handler.php" class="self-start">
                                            <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product_id); ?>">
                                            <button type="submit" class="text-gray-400 hover:text-red-600 p-1 transition" title="Remove Item">
                                                <i data-lucide="x" class="w-5 h-5"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        
                        <?php endif; // End of check if cart is empty ?>

                    </div>
                </div>

                <div class="lg:col-span-1 mt-10 lg:mt-0">
                    <div class="bg-white rounded-xl shadow-lg p-6 sticky top-24 border-t-4 border-orange-500">
                        <h2 class="text-2xl font-bold text-gray-800 mb-4 border-b pb-3"><?php echo $cart_type_label; ?></h2>
                        
                        <div class="space-y-3">
                            <div class="flex justify-between text-lg font-medium text-gray-700">
                                <span>Subtotal:</span>
                                <span>₹<?php echo number_format($total_amount, 2); ?></span>
                            </div>
                            
                            <div class="flex justify-between text-sm text-gray-500">
                                <span>Shipping:</span>
                                <span>Calculated at checkout</span>
                            </div>
                            
                            <div class="flex justify-between text-sm text-gray-500">
                                <span>Taxes (GST):</span>
                                <span>Calculated at checkout</span>
                            </div>

                            <?php if ($is_wholesale) : ?>
                                <div class="text-red-600 pt-2 border-t border-dashed border-gray-300">
                                    <i data-lucide="alert-triangle" class="w-4 h-4 inline-block mr-1"></i>
                                    Wholesale: GST and Shipping will be added.
                                </div>
                            <?php endif; ?>
                            
                            <div class="flex justify-between pt-4 border-t-2 border-gray-200">
                                <span class="text-xl font-extrabold text-gray-900">Total Due:</span>
                                <span class="text-xl font-extrabold text-orange-600">₹<?php echo number_format($total_amount, 2); ?></span>
                            </div>
                        </div>

                        <a href="checkout.php" class="w-full primary-btn font-semibold py-3 mt-6 rounded-lg text-lg flex items-center justify-center shadow-lg hover:shadow-xl transition duration-300">
                            <i data-lucide="lock" class="w-5 h-5 mr-2"></i> <?php echo $checkout_btn_text; ?>
                        </a>

                    </div>
                </div>

            </div>
        </div>
    </main>

    <footer class="bg-gray-800 text-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
                <div>
                    <h4 class="text-2xl font-bold mb-4 text-indigo-400">BulkBuy24</h4>
                    <p class="text-sm text-gray-400">The Hybrid Fashion Market.<br>A Tagnest Solution Project.</p>
                </div>
                <div>
                    <h5 class="text-lg font-semibold mb-4">Quick Links</h5>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="index.html" class="hover:text-indigo-400">Back to Homepage</a></li>
                        <li><a href="#" class="hover:text-indigo-400">My Orders</a></li>
                        <li><a href="#" class="hover:text-indigo-400">Support</a></li>
                    </ul>
                </div>
                <div>
                    <h5 class="text-lg font-semibold mb-4">Get in Touch</h5>
                    <p class="text-sm text-gray-400">info@bulkbuy24.com</p>
                    <p class="text-sm text-gray-400 mt-2">+91 98765 43210</p>
                </div>
                <div>
                    <h5 class="text-lg font-semibold mb-4">Legal</h5>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="#" class="hover:text-indigo-400">Terms of Service</a></li>
                        <li><a href="#" class="hover:text-indigo-400">Privacy Policy</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="mt-12 border-t border-gray-700 pt-8 text-center">
                <p class="text-sm text-gray-400">&copy; 2024 BulkBuy24. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        lucide.createIcons();
    </script>
    
    <?php 
        if (isset($conn)) { $conn->close(); }
    ?>
</body>
</html>