<?php
// seller_edit_product.php
// Allows an 'Active' seller to edit the details of their existing products.

session_start();
require_once 'db_connect.php';

// --- 1. Security Check & Redirection ---
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Seller') {
    header("Location: seller_login.php");
    exit();
}

$seller_id = $_SESSION['user_id'];
$product_id = isset($_GET['product_id']) ? filter_var($_GET['product_id'], FILTER_VALIDATE_INT) : null;
$message = '';
$product = false;

// Check if the seller is 'Active' (Copied from seller_reports.php for consistency)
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
    error_log("Edit product access error: " . $e->getMessage());
    $message = "Database error during access check.";
    $product_id = null; // Block further execution if DB fails
}

// --- 2. Fetch Existing Product Data (if valid product_id exists) ---
if ($product_id) {
    try {
        // IMPORTANT: Only fetch the product if it belongs to the logged-in seller!
        $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ? AND seller_id = ?");
        $stmt->execute([$product_id, $seller_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            $message = "Error: Product not found or you do not have permission to edit it.";
            // If the product is not found or unauthorized, clear the ID
            $product_id = null;
        }

    } catch (PDOException $e) {
        error_log("Product fetch error: " . $e->getMessage());
        $message = "Database error. Could not load product data.";
        $product_id = null;
    }
}

// Redirect if product ID is missing or unauthorized
if (!$product_id || !$product) {
    if (!$message) {
        $message = "Invalid product selected for editing.";
    }
    // We redirect to the product list if the fetch failed
    header("Location: seller_products.php?message=" . urlencode($message));
    exit();
}


// --- 3. Handle Form Submission (UPDATE logic) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 3a. Sanitize and Validate Input
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $stock_qty = filter_var($_POST['stock_qty'], FILTER_VALIDATE_INT);
    $wholesale_price = filter_var($_POST['wholesale_price'], FILTER_VALIDATE_FLOAT);
    $retail_combo_price = filter_var($_POST['retail_combo_price'], FILTER_VALIDATE_FLOAT);
    $minimum_order_qty = filter_var($_POST['minimum_order_qty'], FILTER_VALIDATE_INT);
    $is_available_b2c = isset($_POST['is_available_b2c']) ? 1 : 0; // Checkbox

    // Basic validation check
    if (empty($name) || $stock_qty === false || $wholesale_price === false || $minimum_order_qty === false || $stock_qty < 0 || $minimum_order_qty < 1) {
        $message = "Validation Error: Please check required fields (Name, Stock, Wholesale Price, Min Order Qty).";
    } else {
        try {
            // 3b. Prepare UPDATE statement
            $stmt = $pdo->prepare("
                UPDATE products 
                SET 
                    name = ?, 
                    description = ?, 
                    stock_qty = ?, 
                    wholesale_price = ?, 
                    retail_combo_price = ?, 
                    minimum_order_qty = ?, 
                    is_available_b2c = ?
                WHERE 
                    product_id = ? AND seller_id = ?
            ");

            // 3c. Execute UPDATE
            $stmt->execute([
                $name,
                $description,
                $stock_qty,
                $wholesale_price,
                $retail_combo_price,
                $minimum_order_qty,
                $is_available_b2c,
                $product_id, // Target product ID
                $seller_id   // Security check: Ensures only the seller can update their product
            ]);

            $message = "Product **" . htmlspecialchars($name) . "** updated successfully!";
            // Re-fetch product data to update the form fields after successful save
            $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ? AND seller_id = ?");
            $stmt->execute([$product_id, $seller_id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);


        } catch (PDOException $e) {
            error_log("Product update error: " . $e->getMessage());
            $message = "Database Error: Could not update product.";
        }
    }
}
// --- End of PHP Logic ---

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - <?= htmlspecialchars($product['name'] ?? 'Loading...') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .sidebar { min-width: 280px; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col md:flex-row">

    <aside class="sidebar bg-indigo-800 text-white flex flex-col p-6 shadow-xl w-full md:w-auto">
        <div class="text-3xl font-extrabold mb-10 text-center text-indigo-200 hidden md:block">
            BB24 Seller
        </div>
        <div class="space-y-4 flex-grow md:space-y-2">
            <a href="seller_dashboard.php" class="flex items-center p-3 rounded-lg hover:bg-indigo-700 transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11v10a1 1 0 001 1h3m-6 4h-2m2 0h-2"></path></svg>
                Dashboard
            </a>
            <a href="seller_products.php" class="flex items-center p-3 rounded-lg bg-indigo-700 font-semibold transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0h2m4 0h2m-6 0h6"></path></svg>
                Manage Products
            </a>
            <a href="seller_orders.php" class="flex items-center p-3 rounded-lg hover:bg-indigo-700 transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                View Orders
            </a>
            <a href="seller_reports.php" class="flex items-center p-3 rounded-lg hover:bg-indigo-700 transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 4h4c0 1.657-1.343 3-3 3s-3-1.343-3-3z"></path></svg>
                Sales Reports
            </a>
        </div>
        <a href="logout.php" class="mt-8 flex items-center p-3 rounded-lg text-red-300 hover:bg-indigo-900 transition duration-150 border border-red-300">
            <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            Logout
        </a>
    </aside>

    <main class="flex-1 p-4 md:p-8 overflow-y-auto">
        
        <header class="mb-6">
            <h1 class="text-3xl md:text-4xl font-extrabold text-gray-900">
                Edit Product
            </h1>
            <p class="mt-1 text-lg text-indigo-600">
                Modifying **<?= htmlspecialchars($product['name']) ?>** (ID: <?= $product_id ?>)
            </p>
        </header>

        <?php if ($message): 
            $alert_class = (strpos($message, 'successfully') !== false) ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700';
        ?>
            <div class="<?= $alert_class ?> px-4 py-3 rounded-lg mt-6 text-sm font-medium flex items-center shadow-md mb-6" role="alert">
                <p><?= htmlspecialchars($message) ?></p>
            </div>
        <?php endif; ?>

        <div class="bg-white p-6 md:p-8 rounded-xl shadow-lg border border-gray-200 max-w-4xl">
            <form method="POST" action="seller_edit_product.php?product_id=<?= $product_id ?>">
                <div class="space-y-6">

                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Product Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" id="name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 p-2 border" value="<?= htmlspecialchars($product['name']) ?>">
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea name="description" id="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 p-2 border"><?= htmlspecialchars($product['description']) ?></textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        <div>
                            <label for="wholesale_price" class="block text-sm font-medium text-gray-700 mb-1">Wholesale Price (₹) <span class="text-red-500">*</span></label>
                            <input type="number" step="0.01" name="wholesale_price" id="wholesale_price" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 p-2 border" value="<?= htmlspecialchars($product['wholesale_price']) ?>">
                        </div>
                        
                        <div>
                            <label for="retail_combo_price" class="block text-sm font-medium text-gray-700 mb-1">Retail Combo Price (₹)</label>
                            <input type="number" step="0.01" name="retail_combo_price" id="retail_combo_price" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 p-2 border" value="<?= htmlspecialchars($product['retail_combo_price']) ?>">
                        </div>
                        
                        <div>
                            <label for="stock_qty" class="block text-sm font-medium text-gray-700 mb-1">Stock Quantity <span class="text-red-500">*</span></label>
                            <input type="number" name="stock_qty" id="stock_qty" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 p-2 border" value="<?= htmlspecialchars($product['stock_qty']) ?>">
                        </div>

                        <div>
                            <label for="minimum_order_qty" class="block text-sm font-medium text-gray-700 mb-1">Minimum Order Qty <span class="text-red-500">*</span></label>
                            <input type="number" name="minimum_order_qty" id="minimum_order_qty" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 p-2 border" value="<?= htmlspecialchars($product['minimum_order_qty']) ?>">
                        </div>

                    </div>
                    
                    <div class="relative flex items-start pt-4">
                        <div class="flex items-center h-5">
                            <input id="is_available_b2c" name="is_available_b2c" type="checkbox" class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded" 
                                <?= $product['is_available_b2c'] ? 'checked' : '' ?>>
                        </div>
                        <div class="ml-3 text-sm">
                            <label for="is_available_b2c" class="font-medium text-gray-700">Available for B2C Customers?</label>
                            <p class="text-gray-500">Uncheck if this product is only for Wholesale/B2B.</p>
                        </div>
                    </div>

                    <div class="mt-8 flex justify-end space-x-3">
                        <a href="seller_products.php" class="inline-flex justify-center py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition duration-150">
                            Cancel
                        </a>
                        <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition duration-150">
                            Save Changes
                        </button>
                    </div>

                    <div class="pt-4 border-t border-gray-200">
                        <p class="text-xs text-gray-500">SKU: **<?= htmlspecialchars($product['sku']) ?>** | Status: **<?= htmlspecialchars($product['status']) ?>** | Approval Status: **<?= htmlspecialchars($product['approval_status']) ?>**</p>
                    </div>

                </div>
            </form>
        </div>

    </main>
</body>
</html>