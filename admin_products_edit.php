<?php
session_start();
include 'db_connect.php'; // Include your database connection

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
$product = null; // Variable to hold the product's current data
$images = [];    // Variable to hold all associated product images

// --- C. Handle Image Deletion ---
if (isset($_POST['delete_image_id'])) {
    $img_id = intval($_POST['delete_image_id']);
    $product_id = intval($_POST['product_id']);

    // 1. Get image path for file removal
    $stmt = $conn->prepare("SELECT image_path FROM product_images WHERE img_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $img_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $image_to_delete = $result->fetch_assoc();
    $stmt->close();

    if ($image_to_delete) {
        $full_path = $image_to_delete['image_path'];
        
        // 2. Delete the file from the server (Security check added: only deletes if path contains the upload directory)
        if (file_exists($full_path) && strpos($full_path, $upload_dir) !== false) {
            unlink($full_path); // Physically remove file
        }

        // 3. Delete the record from the database
        $stmt = $conn->prepare("DELETE FROM product_images WHERE img_id = ?");
        $stmt->bind_param("i", $img_id);
        if ($stmt->execute()) {
            $success = "Image deleted successfully.";
        } else {
            $error = "Database error during image deletion.";
        }
        $stmt->close();
        
        // Redirect to prevent form resubmission
        header("Location: admin_products_edit.php?id={$product_id}&success=" . urlencode($success));
        exit();
    } else {
        $error = "Image not found for deletion.";
    }
}


// --- A. Handle Product Data Update and Image Upload ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $product_id = intval($_POST['product_id']);
    
    // --- A-1. Handle Product Details Update ---
    if ($_POST['action'] == 'update_details') {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $retail_combo_price = floatval($_POST['retail_combo_price']);    
        $wholesale_price = floatval($_POST['wholesale_price']);          
        $stock_qty = intval($_POST['stock_qty']);                        
        $sku = trim($_POST['sku']); 
        $status = trim($_POST['status']);
        $minimum_order_qty = intval($_POST['minimum_order_qty']); // Added MOQ

        // Basic validation
        if (empty($name) || empty($sku)) {
            $error = "Product name and SKU are required.";
        } elseif ($retail_combo_price <= 0 || $wholesale_price <= 0 || $stock_qty < 0 || $minimum_order_qty < 0) {
            $error = "Prices and MOQ must be positive and stock cannot be negative.";
        } else {
            // SQL UPDATE Query
            $stmt = $conn->prepare("UPDATE products SET 
                name = ?, 
                description = ?, 
                retail_combo_price = ?, 
                wholesale_price = ?, 
                stock_qty = ?, 
                sku = ?,
                status = ?,
                minimum_order_qty = ? 
                WHERE product_id = ?");

            $stmt->bind_param("ssddissii", 
                $name, 
                $description, 
                $retail_combo_price, 
                $wholesale_price, 
                $stock_qty, 
                $sku,
                $status,
                $minimum_order_qty,
                $product_id);
            
            if ($stmt->execute()) {
                $success = "Product '{$name}' (ID: {$product_id}) updated successfully!";
            } else {
                $error = "Error updating product details: " . $conn->error;
            }
            $stmt->close();
        }
    } 
    
    // --- A-2. Handle Image Upload ---
    elseif ($_POST['action'] == 'upload_images') {
        // Create the directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true); 
        }

        if (isset($_FILES['product_image']) && !empty($_FILES['product_image']['name'][0])) {
            $files = $_FILES['product_image'];
            $upload_count = 0;
            $failed_uploads = 0;

            for ($i = 0; $i < count($files['name']); $i++) {
                $file_name = $files['name'][$i];
                $file_tmp = $files['tmp_name'][$i];
                $file_size = $files['size'][$i];
                $file_error = $files['error'][$i];
                
                // Get file extension and validate
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                if ($file_error === 0) {
                    if (in_array($file_ext, $allowed_exts)) {
                        // Create a unique file name
                        $new_file_name = uniqid('img_', true) . '.' . $file_ext;
                        $file_destination = $upload_dir . $new_file_name;

                        if (move_uploaded_file($file_tmp, $file_destination)) {
                            // Insert image path into the product_images table
                            $path_to_store = $file_destination; // Store the full path for easy deletion
                            $stmt = $conn->prepare("INSERT INTO product_images (product_id, image_path, is_main) VALUES (?, ?, 0)");
                            $stmt->bind_param("is", $product_id, $path_to_store);
                            
                            if ($stmt->execute()) {
                                $upload_count++;
                            } else {
                                $failed_uploads++;
                            }
                            $stmt->close();

                        } else {
                            $failed_uploads++;
                            $error = "Failed to move uploaded file: {$file_name}.";
                        }
                    } else {
                        $failed_uploads++;
                        $error = "File type not allowed for: {$file_name}. Only " . implode(', ', $allowed_exts) . " are permitted.";
                    }
                } else {
                    $failed_uploads++;
                    $error = "Error during upload for file {$file_name}. Error code: {$file_error}";
                }
            }

            if ($upload_count > 0) {
                $success = "Successfully uploaded {$upload_count} image(s).";
            }
            if ($failed_uploads > 0) {
                 $error = ($success ? $success . " However, " : "") . " {$failed_uploads} image(s) failed to upload due to errors: " . $error;
                 $success = ''; // Clear success if there are errors, or handle as combined message
            }
        } else {
             $error = "No files selected for upload.";
        }
    }
    
    // After any POST action, redirect to the edit page to show fresh data and success/error message
    if (!empty($success) || !empty($error)) {
        $message = empty($error) ? "&success=" . urlencode($success) : "&error=" . urlencode($error);
        header("Location: admin_products_edit.php?id={$product_id}{$message}");
        exit();
    }
}


// --- B. Fetch Product Data (Initial Load and after update) ---
$product_id = 0;
// Use POST ID if available (after a failed update), otherwise use GET ID from URL
if (isset($_POST['product_id'])) {
    $product_id = intval($_POST['product_id']);
} elseif (isset($_GET['id'])) {
    $product_id = intval($_GET['id']);
}

// Handle GET messages
if (isset($_GET['success'])) {
    $success = htmlspecialchars($_GET['success']);
}
if (isset($_GET['error'])) {
    $error = htmlspecialchars($_GET['error']);
}


// Check if a valid ID was found
if ($product_id > 0) {
    // 1. Fetch main product details
    $stmt = $conn->prepare("SELECT * FROM products WHERE product_id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $product = $result->fetch_assoc();
    } else {
        $error = "Product not found or invalid ID.";
    }
    $stmt->close();
    
    // 2. Fetch all associated images for the gallery display
    $stmt = $conn->prepare("SELECT img_id, image_path, is_main FROM product_images WHERE product_id = ? ORDER BY is_main DESC, uploaded_at ASC");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $images = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

} else {
    $error = "No product ID specified for editing.";
}


$conn->close();

// Stop execution and show error if product data couldn't be loaded
if (!$product && $error) {
    // Continue to HTML to display error message
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - BulkBuy24 Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; }
        .admin-sidebar { background-color: #1f2937; } 
        .admin-link:hover { background-color: #374151; }
        .amber-btn { background-color: #f59e0b; color: white; transition: background-color 0.15s; }
        .amber-btn:hover { background-color: #d97706; }
        .gray-btn { background-color: #6b7280; color: white; transition: background-color 0.15s; }
        .gray-btn:hover { background-color: #4b5563; }
        .red-btn { background-color: #ef4444; color: white; transition: background-color 0.15s; }
        .red-btn:hover { background-color: #dc2626; }
        .image-thumb {
            width: 100px; 
            height: 100px; 
            object-fit: cover; 
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.1s;
        }
        .image-thumb:hover {
            transform: scale(1.05);
        }
    </style>
</head>
<body class="flex min-h-screen">

    <!-- Sidebar unchanged -->
    <div class="admin-sidebar w-64 p-6 flex flex-col justify-between shadow-xl">
        <div>
            <div class="text-white text-3xl font-extrabold mb-8 border-b border-gray-700 pb-4">
                BB<span class="text-amber-400">24</span> Admin
            </div>
            <nav class="space-y-2">
                <a href="admin_dashboard.php" class="admin-link flex items-center p-3 rounded-lg text-gray-300 hover:text-white">
                    <i data-lucide="layout-dashboard" class="w-5 h-5 mr-3"></i> Dashboard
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
            <i data-lucide="pencil" class="w-8 h-8 mr-3 text-indigo-600"></i> 
            Edit Product: <?php echo htmlspecialchars($product['name'] ?? 'Loading...'); ?>
        </h1>
        <p class="text-gray-500 mb-6">Modify the details for Product ID: <?php echo $product_id; ?></p>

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

        <?php if ($product): // Only display the form if product data was successfully fetched ?>
        
        <!-- ============================================== -->
        <!-- 1. PRODUCT DETAILS FORM -->
        <!-- ============================================== -->
        <div class="bg-white p-6 rounded-lg shadow-xl mb-8 border border-gray-200">
            <h2 class="text-2xl font-semibold text-gray-800 mb-4">Core Product Details</h2>
            
            <form action="admin_products_edit.php" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <input type="hidden" name="action" value="update_details">
                <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['product_id']); ?>">

                <div class="col-span-1">
                    <label for="name" class="block text-sm font-medium text-gray-700">Product Name</label>
                    <input type="text" name="name" id="name" required value="<?php echo htmlspecialchars($product['name']); ?>" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>
                
                <div class="col-span-1">
                    <label for="sku" class="block text-sm font-medium text-gray-700">SKU (Unique Code)</label>
                    <input type="text" name="sku" id="sku" required value="<?php echo htmlspecialchars($product['sku'] ?? ''); ?>" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>
                
                <div class="col-span-1">
                    <label for="stock_qty" class="block text-sm font-medium text-gray-700">Stock Quantity (stock_qty)</label>
                    <input type="number" name="stock_qty" id="stock_qty" required value="<?php echo htmlspecialchars($product['stock_qty']); ?>" min="0" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>

                <div class="col-span-1">
                    <label for="retail_combo_price" class="block text-sm font-medium text-gray-700">Retail Price (B2C)</label>
                    <input type="number" step="0.01" name="retail_combo_price" id="retail_combo_price" required value="<?php echo htmlspecialchars($product['retail_combo_price']); ?>" min="0.01" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>
                
                <div class="col-span-1">
                    <label for="wholesale_price" class="block text-sm font-medium text-gray-700">Wholesale Price (B2B)</label>
                    <input type="number" step="0.01" name="wholesale_price" id="wholesale_price" required value="<?php echo htmlspecialchars($product['wholesale_price']); ?>" min="0.01" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>
                
                <div class="col-span-1">
                    <label for="minimum_order_qty" class="block text-sm font-medium text-gray-700">Min Order Qty (MOQ)</label>
                    <input type="number" name="minimum_order_qty" id="minimum_order_qty" required value="<?php echo htmlspecialchars($product['minimum_order_qty']); ?>" min="0" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>
                
                <div class="col-span-1">
                    <label for="status" class="block text-sm font-medium text-gray-700">Product Status</label>
                    <select name="status" id="status" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                        <option value="Active" <?php echo ($product['status'] == 'Active') ? 'selected' : ''; ?>>Active</option>
                        <option value="Draft" <?php echo ($product['status'] == 'Draft') ? 'selected' : ''; ?>>Draft</option>
                        <option value="Archived" <?php echo ($product['status'] == 'Archived') ? 'selected' : ''; ?>>Archived</option>
                    </select>
                </div>

                <div class="col-span-3">
                    <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                    <textarea name="description" id="description" rows="3" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2"><?php echo htmlspecialchars($product['description']); ?></textarea>
                </div>
                
                <div class="col-span-3 flex space-x-4 pt-4">
                    <button type="submit" class="amber-btn py-2 px-6 rounded-lg font-semibold">
                        <i data-lucide="save" class="w-4 h-4 mr-2 inline-block"></i> Save Details
                    </button>
                    <a href="admin_products.php" class="gray-btn py-2 px-6 rounded-lg font-semibold flex items-center">
                        <i data-lucide="undo" class="w-4 h-4 mr-2 inline-block"></i> Go Back to Products
                    </a>
                </div>
            </form>
        </div>
        
        <!-- ============================================== -->
        <!-- 2. IMAGE UPLOAD FORM -->
        <!-- ============================================== -->
        <div class="bg-white p-6 rounded-lg shadow-xl mb-8 border border-gray-200">
            <h2 class="text-2xl font-semibold text-gray-800 mb-4 flex items-center">
                <i data-lucide="image" class="w-6 h-6 mr-2 text-indigo-600"></i>
                Product Images (Gallery)
            </h2>
            <p class="text-sm text-gray-500 mb-4">Upload new images (JPG, PNG, WEBP). You can select multiple files at once.</p>

            <form action="admin_products_edit.php" method="POST" enctype="multipart/form-data" class="flex flex-col space-y-4 border-b pb-6 mb-6">
                <input type="hidden" name="action" value="upload_images">
                <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['product_id']); ?>">
                
                <div>
                    <label for="product_image" class="block text-sm font-medium text-gray-700">Select Image(s) to Upload</label>
                    <input type="file" name="product_image[]" id="product_image" multiple accept=".jpg,.jpeg,.png,.webp" class="mt-1 block w-full text-sm text-gray-500
                        file:mr-4 file:py-2 file:px-4
                        file:rounded-full file:border-0
                        file:text-sm file:font-semibold
                        file:bg-amber-50 file:text-amber-700
                        hover:file:bg-amber-100
                    ">
                </div>
                
                <button type="submit" class="amber-btn py-2 px-6 rounded-lg font-semibold w-full md:w-auto">
                    <i data-lucide="upload" class="w-4 h-4 mr-2 inline-block"></i> Upload New Image(s)
                </button>
            </form>
            
            <!-- Existing Images Display -->
            <h3 class="text-xl font-medium text-gray-700 mb-4">Current Gallery Images (<?php echo count($images); ?>)</h3>
            <?php if (!empty($images)): ?>
                <div class="flex flex-wrap gap-4">
                    <?php foreach ($images as $img): ?>
                        <div class="relative group border-2 p-1 rounded-lg <?php echo $img['is_main'] ? 'border-indigo-500 shadow-md' : 'border-gray-200'; ?>">
                            <img src="<?php echo htmlspecialchars($img['image_path']); ?>" alt="Product Image" class="image-thumb" 
                                onerror="this.onerror=null; this.src='https://placehold.co/100x100/9ca3af/ffffff?text=No+Image';">
                            
                            <?php if ($img['is_main']): ?>
                                <span class="absolute top-0 right-0 bg-indigo-500 text-white text-xs px-2 py-0.5 rounded-bl-lg font-bold">MAIN</span>
                            <?php endif; ?>
                            
                            <div class="absolute inset-0 bg-black bg-opacity-50 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity rounded-lg">
                                <!-- Delete Form -->
                                <form action="admin_products_edit.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this image?');">
                                    <input type="hidden" name="delete_image_id" value="<?php echo $img['img_id']; ?>">
                                    <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                    <button type="submit" class="red-btn p-2 rounded-full shadow-lg" title="Delete Image">
                                        <i data-lucide="trash-2" class="w-5 h-5"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-gray-500 italic">No images have been uploaded yet. Upload one above!</p>
            <?php endif; ?>
        </div>

        <?php endif; ?>

    </div>
    <script>
        // Initialize Lucide Icons
        lucide.createIcons();
    </script>
</body>
</html>