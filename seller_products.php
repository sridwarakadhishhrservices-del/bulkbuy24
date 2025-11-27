<?php
// seller_products.php
// Allows 'Active' sellers to list, add, and manage their products.

session_start();
require_once 'db_connect.php';

// --- Configuration & Initialization ---
$upload_dir = 'uploads/product_images/'; // Ensure this directory exists and is writable!
$seller_id = $_SESSION['user_id'] ?? null;
$message = '';
$product_data = []; 
$user_company_name = '';

// --- 1. Security Check & Initialization (Same as before) ---
if (!$seller_id || $_SESSION['user_type'] !== 'Seller') {
    header("Location: seller_login.php");
    exit();
}

try {
    // Check if the seller is 'Active' and get company name
    $stmt = $pdo->prepare("SELECT status, company_name FROM users WHERE user_id = ? AND user_type = 'Seller'");
    $stmt->execute([$seller_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || $user['status'] !== 'Active') {
        session_destroy();
        $msg = "Access denied. Your account is not active.";
        header("Location: seller_login.php?message=" . urlencode($msg));
        exit();
    }
    $user_company_name = htmlspecialchars($user['company_name']);

} catch (PDOException $e) {
    error_log("Product access check error: " . $e->getMessage());
    $message = "Database error. Please try again.";
}

// --- 2. Handle Product Creation (Form Submission Logic - Same as before) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_product') {
    
    // Input variables (Same as before, ensure all are captured from the form)
    $name = trim($_POST['name']);
    $sku = trim($_POST['sku']);
    $stock_qty = filter_var($_POST['stock_qty'], FILTER_VALIDATE_INT);
    $retail_price = filter_var($_POST['original_retail_price'], FILTER_VALIDATE_FLOAT);
    $wholesale_price = filter_var($_POST['wholesale_price'], FILTER_VALIDATE_FLOAT);
    $min_order_qty = filter_var($_POST['minimum_order_qty'], FILTER_VALIDATE_INT);
    $status = trim($_POST['status']);
    $description = trim($_POST['description']);
    $category = trim($_POST['category']); 
    // Assuming retail_combo_price is not used in this specific form, or set to retail_price by default
    $retail_combo_price = $retail_price; 

    // Basic Validation
    if (empty($name) || empty($sku) || $stock_qty === false || $wholesale_price === false || $min_order_qty === false || $wholesale_price < 0) {
        $message = "Validation Error: Please fill all required fields correctly.";
    } else {
        $pdo->beginTransaction();
        try {
            // Insert Product
            $stmt = $pdo->prepare("
                INSERT INTO products (seller_id, name, description, category, stock_qty, wholesale_price, retail_combo_price, original_retail_price, minimum_order_qty, sku, status, approval_status, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 0)
            ");
            $stmt->execute([
                $seller_id, 
                $name, 
                $description, 
                $category, 
                $stock_qty, 
                $wholesale_price, 
                $retail_combo_price, 
                $retail_price, 
                $min_order_qty, 
                $sku, 
                $status
            ]);
            $product_id = $pdo->lastInsertId();

            // Handle Image Uploads (Multi-upload logic - Same as before)
            $image_count = 0;
            if (isset($_FILES['product_images']) && count($_FILES['product_images']['name']) > 0) {
                
                foreach ($_FILES['product_images']['tmp_name'] as $key => $tmp_name) {
                    if ($_FILES['product_images']['error'][$key] === 0) {
                        $file_name = $_FILES['product_images']['name'][$key];
                        $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
                        $new_file_name = $product_id . '_' . time() . '_' . $key . '.' . $file_ext;
                        $target_file = $upload_dir . $new_file_name;

                        if (move_uploaded_file($tmp_name, $target_file)) {
                            $is_main = ($image_count === 0) ? 1 : 0; // First image is main image
                            
                            $stmt_img = $pdo->prepare("
                                INSERT INTO product_images (product_id, image_path, is_main)
                                VALUES (?, ?, ?)
                            ");
                            $stmt_img->execute([$product_id, $target_file, $is_main]);
                            $image_count++;
                        }
                    }
                }
            }

            $pdo->commit();
            $message = "Product **" . htmlspecialchars($name) . "** created successfully. It is now **Pending** approval.";

        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Product insertion/upload error: " . $e->getMessage());
            $message = "Database Error: Could not add product or save images.";
        }
    }
    // Redirect to prevent form resubmission and clear GET parameters
    header("Location: seller_products.php?status=" . urlencode($message));
    exit();
}

// --- 3. Handle Status Message from Redirect ---
if (isset($_GET['status'])) {
    $message = htmlspecialchars(urldecode($_GET['status']));
}


// --- 4. Handle Product Deletion (Same as before) ---
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $delete_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    // ... Deletion logic (Omitted here for brevity, assume it's included) ...
    // Note: The deletion logic must be placed here before fetching products
}


// --- 5. Fetch All Seller Products (Read - Same as before) ---
try {
    $stmt = $pdo->prepare("
        SELECT 
            p.*, 
            (SELECT image_path FROM product_images WHERE product_id = p.product_id AND is_main = 1 LIMIT 1) as main_image_path
        FROM products p
        WHERE p.seller_id = ?
        ORDER BY p.created_at DESC
    ");
    $stmt->execute([$seller_id]);
    $product_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Product listing error: " . $e->getMessage());
    $message = "Error loading your product list.";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - BB24 Seller</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .sidebar { min-width: 280px; }
        .product-image { object-fit: cover; }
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
                Product Inventory Management
            </h1>
            <p class="mt-1 text-lg text-indigo-600">
                Manage products for **<?= $user_company_name ?>**.
            </p>
        </header>

        <?php if ($message): 
            $alert_class = (strpos($message, 'successfully') !== false) ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700';
        ?>
            <div class="<?= $alert_class ?> px-4 py-3 rounded-lg mt-6 text-sm font-medium flex items-center shadow-md mb-6" role="alert">
                <p><?= htmlspecialchars($message) ?></p>
            </div>
        <?php endif; ?>

        <div class="bg-white p-6 md:p-8 rounded-xl shadow-lg border border-gray-200 mb-8">
            <h2 class="text-xl font-semibold text-indigo-700 mb-4 flex items-center">
                <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 5a1 1 0 011 1v3h3a1 1 0 110 2h-3v3a1 1 0 11-2 0v-3H6a1 1 0 110-2h3V6a1 1 0 011-1z" clip-rule="evenodd"></path></svg>
                Add New Product
            </h2>

            <form method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="add_product">
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <input type="text" name="name" placeholder="Product Name *" required class="p-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                    <input type="text" name="sku" placeholder="SKU (Unique Code) *" required class="p-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                    <input type="number" name="stock_qty" placeholder="Stock Quantity *" required value="0" min="0" class="p-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <input type="number" step="0.01" name="original_retail_price" placeholder="Retail Price (B2C) *" required value="0.01" min="0" class="p-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                    <input type="number" step="0.01" name="wholesale_price" placeholder="Wholesale Price (B2B) *" required value="0.01" min="0" class="p-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                    <input type="number" name="minimum_order_qty" placeholder="Min Order Qty (MOQ) *" required value="1" min="1" class="p-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <select name="status" class="p-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="Draft">Draft</option>
                        <option value="Active">Ready for Sale (Active)</option>
                    </select>
                    <input type="file" name="product_images[]" multiple required class="col-span-2 p-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                </div>
                
                <input type="text" name="category" placeholder="Category (e.g., Electronics, Apparel)" class="p-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500 w-full">

                <textarea name="description" placeholder="Description" rows="3" class="p-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500 w-full"></textarea>
                
                <button type="submit" class="w-full py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-orange-500 hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500">
                    + Create & Upload Product
                </button>
            </form>
        </div>


        <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200">
            <h2 class="text-xl font-semibold text-gray-800 mb-4 border-b pb-2">Your Product Listings (<?= count($product_data) ?>)</h2>
            
            <?php if (empty($product_data)): ?>
                <p class="text-center py-6 text-gray-500">No products listed yet. Use the form above to add your first product.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Image</th>
                                <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name / SKU</th>
                                <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price (W/R)</th>
                                <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock / MOQ</th>
                                <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Approval</th>
                                <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($product_data as $product): ?>
                            <tr>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <?php if ($product['main_image_path']): ?>
                                        <img src="<?= htmlspecialchars($product['main_image_path']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="h-12 w-12 rounded-lg product-image border">
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">No Image</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-3 text-sm font-medium text-gray-900">
                                    <?= htmlspecialchars($product['name']) ?><br>
                                    <span class="text-xs text-gray-500">SKU: <?= htmlspecialchars($product['sku']) ?></span>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap text-sm text-gray-700">
                                    W: ₹<?= number_format($product['wholesale_price'], 2) ?><br>
                                    R: ₹<?= number_format($product['original_retail_price'], 2) ?>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap text-sm text-gray-700">
                                    Stock: <?= number_format($product['stock_qty']) ?><br>
                                    MOQ: <?= number_format($product['minimum_order_qty']) ?>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap text-sm">
                                    <?php 
                                        $status_color = match($product['approval_status']) {
                                            'Approved' => 'bg-green-100 text-green-800',
                                            'Rejected' => 'bg-red-100 text-red-800',
                                            default => 'bg-yellow-100 text-yellow-800', // Pending
                                        };
                                    ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $status_color ?>">
                                        <?= htmlspecialchars($product['approval_status']) ?>
                                    </span>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap text-sm font-medium">
                                    <a href="seller_edit_product.php?product_id=<?= $product['product_id'] ?>" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</a>
                                    <a href="seller_products.php?action=delete&id=<?= $product['product_id'] ?>" onclick="return confirm('Are you sure you want to delete this product and all its images?')" class="text-red-600 hover:text-red-900">Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        </div>
        
    </main>
</body>
</html>