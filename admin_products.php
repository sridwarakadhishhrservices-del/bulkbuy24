<?php
session_start();
// This file now defines the PDO connection object: $pdo
include 'db_connect.php'; 

// --- CONFIGURATION ---
// Define the secure directory where images will be stored
$upload_dir = 'uploads/product_images/';
// Allowed file extensions for security
$allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];

// 1. SECURITY CHECK: Ensure user is logged in as an Admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== TRUE) {
    header("Location: admin_login.php");
    exit();
}

$error = '';
$success = '';

// --- A. Handle New Product Creation ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'add_product') {
    // 1. Retrieve and validate core product data
    $name = trim($_POST['name']);
    $description = trim($_POST['description'] ?? '');
    $retail_combo_price = floatval($_POST['retail_combo_price']);   
    $wholesale_price = floatval($_POST['wholesale_price']);         
    $stock_qty = intval($_POST['stock_qty']);               
    $sku = trim($_POST['sku']); 
    $status = trim($_POST['status']);
    $minimum_order_qty = intval($_POST['minimum_order_qty']);

    if (empty($name) || empty($sku)) {
        $error = "Product name and SKU are required.";
    } elseif ($retail_combo_price <= 0 || $wholesale_price <= 0 || $stock_qty < 0 || $minimum_order_qty < 0) {
        $error = "Prices and MOQ must be positive and stock cannot be negative.";
    } else {
        try {
            // 2. Insert core product data into 'products' table using PDO
            $stmt = $pdo->prepare("INSERT INTO products (
                name, description, retail_combo_price, wholesale_price, stock_qty, sku, status, minimum_order_qty
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

            // PDO execute uses an array for parameters, no need for separate bind_param and type definitions
            if ($stmt->execute([
                $name, 
                $description, 
                $retail_combo_price, 
                $wholesale_price, 
                $stock_qty, 
                $sku,
                $status,
                $minimum_order_qty
            ])) {
                // Get the ID of the newly created product!
                $new_product_id = $pdo->lastInsertId(); 
                $upload_count = 0;
                $image_error = '';

                // 3. Handle Image Uploads
                if (isset($_FILES['product_image']) && !empty($_FILES['product_image']['name'][0])) {
                    // Ensure the directory exists
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true); 
                    }

                    $files = $_FILES['product_image'];
                    
                    for ($i = 0; $i < count($files['name']); $i++) {
                        $file_name = $files['name'][$i];
                        $file_tmp = $files['tmp_name'][$i];
                        $file_error = $files['error'][$i];
                        
                        if ($file_error === 0) {
                            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                            if (in_array($file_ext, $allowed_exts)) {
                                $new_file_name = uniqid('img_', true) . '.' . $file_ext;
                                $file_destination = $upload_dir . $new_file_name;

                                if (move_uploaded_file($file_tmp, $file_destination)) {
                                    // 4. Insert image path into the product_images table
                                    $path_to_store = $file_destination;
                                    // Use $pdo for the image insert statement
                                    $stmt_img = $pdo->prepare("INSERT INTO product_images (product_id, image_path, is_main) VALUES (?, ?, ?)");
                                    $is_main = ($upload_count == 0) ? 1 : 0; // Set the first uploaded image as the main image
                                    
                                    if ($stmt_img->execute([$new_product_id, $path_to_store, $is_main])) {
                                        $upload_count++;
                                    }
                                } else {
                                    $image_error .= "Failed to move uploaded file: {$file_name}. ";
                                }
                            } else {
                                $image_error .= "File type not allowed for: {$file_name}. ";
                            }
                        } else {
                            $image_error .= "Upload error for file {$file_name}. Code: {$file_error}. ";
                        }
                    }
                }

                // 5. Final success message with image count
                $success = "New product '{$name}' created successfully (ID: {$new_product_id}).";
                if ($upload_count > 0) {
                    $success .= " {$upload_count} image(s) uploaded.";
                }
                if ($image_error) {
                    $error = "Image upload warnings: " . $image_error;
                }
                // Redirect to the edit page or products list
                header("Location: admin_products.php?success=" . urlencode($success) . (empty($error) ? '' : "&error=" . urlencode($error)));
                exit();

            } else {
                $error = "Error adding new product.";
            }
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}

// --- B. Fetch All Products for Inventory List ---
$products = [];
try {
    // Use $pdo->query for simple SELECT
    $stmt = $pdo->query("SELECT product_id, name, sku, stock_qty, retail_combo_price, wholesale_price, status, minimum_order_qty FROM products ORDER BY product_id DESC");
    
    // PDO::FETCH_ASSOC is default, but we can explicitly use fetchAll
    $products = $stmt->fetchAll(); 
    
} catch (PDOException $e) {
    $error = "Error fetching products: " . $e->getMessage();
}

// NOTE: With PDO, you don't typically close the connection manually in shared scripts like this.

if (isset($_GET['success'])) {
    $success = htmlspecialchars($_GET['success']);
}
if (isset($_GET['error'])) {
    $error = htmlspecialchars($_GET['error']);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - BulkBuy24 Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; }
        .admin-sidebar { background-color: #1f2937; } 
        .admin-link:hover { background-color: #374151; }
        .amber-btn { background-color: #f59e0b; color: white; transition: background-color 0.15s; }
        .amber-btn:hover { background-color: #d97706; }
        .product-table th { background-color: #f3f4f6; }
        .status-active { color: #10b981; font-weight: 600; }
        .status-draft { color: #f59e0b; }
        .status-archived { color: #6b7280; }
    </style>
</head>
<body class="flex min-h-screen">

    <div class="admin-sidebar w-64 p-6 flex flex-col justify-between shadow-xl">
        <div>
            <div class="text-white text-3xl font-extrabold mb-8 border-b border-gray-700 pb-4">
                BB<span class="text-amber-400">24</span> Admin
            </div>
            <nav class="space-y-2">
                <a href="admin_dashboard.php" class="admin-link flex items-center p-3 rounded-lg text-gray-300 hover:text-white">
                    <i data-lucide="layout-dashboard" class="w-5 h-5 mr-3"></i> Dashboard
                </a>
                
                <a href="admin_approve_sellers.php" class="admin-link flex items-center p-3 rounded-lg text-red-400 hover:text-white">
                    <i data-lucide="user-check" class="w-5 h-5 mr-3"></i> Approve Sellers
                </a>
                <a href="admin_approve_products.php" class="admin-link flex items-center p-3 rounded-lg text-orange-400 hover:text-white">
                    <i data-lucide="list-checks" class="w-5 h-5 mr-3"></i> Approve Products
                </a>
                <a href="admin_products.php" class="admin-link flex items-center p-3 rounded-lg text-white font-semibold bg-gray-700/50">
                    <i data-lucide="package" class="w-5 h-5 mr-3"></i> Products
                </a>
                <a href="admin_users.php" class="admin-link flex items-center p-3 rounded-lg text-gray-300 hover:text-white">
                    <i data-lucide="users" class="w-5 h-5 mr-3"></i> Users
                </a>
                <a href="admin_orders.php" class="admin-link flex items-center p-3 rounded-lg text-gray-300 hover:text-white">
                    <i data-lucide="shopping-cart" class="w-5 h-5 mr-3"></i> Orders
                </a>
            </nav>
        </div>
        
        <a href="admin_logout.php" class="flex items-center p-3 rounded-lg text-red-400 hover:bg-gray-700">
            <i data-lucide="log-out" class="w-5 h-5 mr-3"></i> Logout
        </a>
    </div>

    <div class="flex-1 p-10">
        <h1 class="text-4xl font-bold text-gray-800 mb-8 flex items-center">
            <i data-lucide="package" class="w-8 h-8 mr-3 text-indigo-600"></i> 
            Product Inventory Management
        </h1>

        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4 text-sm" role="alert">
                <span class="block sm:inline"><?php echo $success; ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4 text-sm" role="alert">
                <span class="block sm:inline"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>
        
        <div class="bg-white p-6 rounded-lg shadow-xl mb-8 border border-gray-200">
            <h2 class="text-2xl font-semibold text-gray-800 mb-4 flex items-center">
                <i data-lucide="plus-circle" class="w-6 h-6 mr-2 text-amber-500"></i>
                Add New Product
            </h2>
            
            <form action="admin_products.php" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <input type="hidden" name="action" value="add_product">

                <div class="col-span-1">
                    <label for="name" class="block text-sm font-medium text-gray-700">Product Name</label>
                    <input type="text" name="name" id="name" required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>
                <div class="col-span-1">
                    <label for="sku" class="block text-sm font-medium text-gray-700">SKU (Unique Code)</label>
                    <input type="text" name="sku" id="sku" required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>
                <div class="col-span-1">
                    <label for="stock_qty" class="block text-sm font-medium text-gray-700">Stock Quantity</label>
                    <input type="number" name="stock_qty" id="stock_qty" required min="0" value="0" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>

                <div class="col-span-1">
                    <label for="retail_combo_price" class="block text-sm font-medium text-gray-700">Retail Price (B2C)</label>
                    <input type="number" step="0.01" name="retail_combo_price" id="retail_combo_price" required min="0.01" value="0.01" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>
                <div class="col-span-1">
                    <label for="wholesale_price" class="block text-sm font-medium text-gray-700">Wholesale Price (B2B)</label>
                    <input type="number" step="0.01" name="wholesale_price" id="wholesale_price" required min="0.01" value="0.01" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>
                <div class="col-span-1">
                    <label for="minimum_order_qty" class="block text-sm font-medium text-gray-700">Min Order Qty (MOQ)</label>
                    <input type="number" name="minimum_order_qty" id="minimum_order_qty" required min="1" value="1" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>

                <div class="col-span-1">
                    <label for="status" class="block text-sm font-medium text-gray-700">Product Status</label>
                    <select name="status" id="status" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                        <option value="Draft" selected>Draft</option>
                        <option value="Active">Active</option>
                        <option value="Archived">Archived</option>
                    </select>
                </div>

                <div class="col-span-2">
                    <label for="product_image" class="block text-sm font-medium text-gray-700">Product Image(s) (Select Multiple)</label>
                    <input type="file" name="product_image[]" id="product_image" multiple accept=".jpg,.jpeg,.png,.webp" class="mt-1 block w-full text-sm text-gray-500
                        file:mr-4 file:py-2 file:px-4
                        file:rounded-full file:border-0
                        file:text-sm file:font-semibold
                        file:bg-amber-50 file:text-amber-700
                        hover:file:bg-amber-100
                    ">
                </div>
                
                <div class="col-span-3">
                    <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                    <textarea name="description" id="description" rows="2" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2"></textarea>
                </div>

                <div class="col-span-3 pt-4">
                    <button type="submit" class="amber-btn py-2 px-6 rounded-lg font-semibold">
                        <i data-lucide="plus" class="w-4 h-4 mr-2 inline-block"></i> Create & Upload Product
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white p-6 rounded-lg shadow-xl mb-8 border border-gray-200">
            <h2 class="text-2xl font-semibold text-gray-800 mb-4">Current Inventory</h2>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 product-table">
                    <thead>
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">SKU</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Retail Price</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Wholesale Price (MOQ)</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($products)): ?>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($product['product_id']); ?></td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700"><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($product['sku']); ?></td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700"><?php echo htmlspecialchars($product['stock_qty']); ?></td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">$<?php echo number_format(htmlspecialchars($product['retail_combo_price']), 2); ?></td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">$<?php echo number_format(htmlspecialchars($product['wholesale_price']), 2); ?> (MOQ: <?php echo htmlspecialchars($product['minimum_order_qty']); ?>)</td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm <?php echo 'status-' . strtolower($product['status']); ?>"><?php echo htmlspecialchars($product['status']); ?></td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="admin_products_edit.php?id=<?php echo htmlspecialchars($product['product_id']); ?>" class="text-indigo-600 hover:text-indigo-900 flex items-center">
                                            <i data-lucide="edit-3" class="w-4 h-4 mr-1"></i> Edit
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="px-4 py-4 text-center text-sm text-gray-500">No products found. Start by adding a new one above!</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script>
        lucide.createIcons();
    </script>
</body>
</html>