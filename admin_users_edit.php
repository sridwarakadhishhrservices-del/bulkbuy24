<?php
session_start();
include 'db_connect.php';

// 1. SECURITY CHECK: Ensure user is logged in as an Admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== TRUE) {
    header("Location: admin_login.php");
    exit();
}

$error = '';
$success = '';
$user = null;
$user_id = 0;

// --- A. Handle User Update (when the form is submitted) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update') {
    $user_id = intval($_POST['user_id']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $user_type = trim($_POST['user_type']);
    $status = trim($_POST['status']);
    $company_name = trim($_POST['company_name']);
    $gst_number = trim($_POST['gst_number']);
    
    // Basic validation
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error = "First Name, Last Name, and Email are required.";
    } elseif ($user_id <= 0) {
        $error = "Invalid user ID.";
    } else {
        // SQL UPDATE Query
        $stmt = $conn->prepare("UPDATE users SET 
            first_name = ?, 
            last_name = ?, 
            email = ?, 
            user_type = ?, 
            status = ?, 
            company_name = ?,
            gst_number = ?
            WHERE user_id = ?");

        $stmt->bind_param("sssssssi", 
            $first_name, 
            $last_name, 
            $email, 
            $user_type, 
            $status, 
            $company_name, 
            $gst_number, 
            $user_id);
        
        if ($stmt->execute()) {
            $success = "User profile for {$first_name} {$last_name} (ID: {$user_id}) updated successfully!";
            // Redirect to the edit page to show fresh data and success message
            header("Location: admin_users_edit.php?id={$user_id}&success=" . urlencode($success));
            exit();
        } else {
            $error = "Error updating user: " . $conn->error;
        }
        $stmt->close();
    }
}

// --- B. Fetch User Data (Initial Load and after update) ---
// Use POST ID if available (after a failed update), otherwise use GET ID from URL
if (isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
} elseif (isset($_GET['id'])) {
    $user_id = intval($_GET['id']);
}

// Check if a valid ID was found
if ($user_id > 0) {
    $stmt = $conn->prepare("SELECT user_id, first_name, last_name, email, user_type, company_name, gst_number, status FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
    } else {
        $error = "User not found or invalid ID.";
    }
    $stmt->close();
} else {
    // If we're here after a failed POST, $error is already set. If we're here on initial GET with no ID:
    if (empty($error)) {
        $error = "No user ID specified for editing.";
    }
}


if (isset($_GET['success'])) {
    $success = htmlspecialchars($_GET['success']);
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - BulkBuy24 Admin</title>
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
                <a href="admin_products.php" class="admin-link flex items-center p-3 rounded-lg text-gray-300 hover:text-white">
                    <i data-lucide="package" class="w-5 h-5 mr-3"></i> Products
                </a>
                <a href="admin_users.php" class="admin-link flex items-center p-3 rounded-lg text-white font-semibold bg-gray-700/50">
                    <i data-lucide="users" class="w-5 h-5 mr-3"></i> Users
                </a>
                <a href="#" class="admin-link flex items-center p-3 rounded-lg text-gray-300 hover:text-white">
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
            <i data-lucide="user-cog" class="w-8 h-8 mr-3 text-indigo-600"></i> 
            Edit User: <?php echo htmlspecialchars($user['first_name'] ?? 'N/A') . ' ' . htmlspecialchars($user['last_name'] ?? ''); ?>
        </h1>
        <p class="text-gray-500 mb-6">Modify account type, status, and details for User ID: <?php echo $user_id; ?></p>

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

        <?php if ($user): // Only display the form if user data was successfully fetched ?>
        <div class="bg-white p-6 rounded-lg shadow-xl mb-10 border border-gray-200">
            <h2 class="text-2xl font-semibold text-gray-800 mb-4">Account Details</h2>
            
            <form action="admin_users_edit.php" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user['user_id']); ?>">

                <div class="col-span-1">
                    <label for="first_name" class="block text-sm font-medium text-gray-700">First Name</label>
                    <input type="text" name="first_name" id="first_name" required value="<?php echo htmlspecialchars($user['first_name']); ?>" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>
                <div class="col-span-1">
                    <label for="last_name" class="block text-sm font-medium text-gray-700">Last Name</label>
                    <input type="text" name="last_name" id="last_name" required value="<?php echo htmlspecialchars($user['last_name']); ?>" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>
                <div class="col-span-2">
                    <label for="email" class="block text-sm font-medium text-gray-700">Email Address</label>
                    <input type="email" name="email" id="email" required value="<?php echo htmlspecialchars($user['email']); ?>" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>

                <div class="col-span-1">
                    <label for="user_type" class="block text-sm font-medium text-gray-700">User Type</label>
                    <select name="user_type" id="user_type" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                        <option value="Individual" <?php echo ($user['user_type'] == 'Individual') ? 'selected' : ''; ?>>Individual (Retail)</option>
                        <option value="Business" <?php echo ($user['user_type'] == 'Business') ? 'selected' : ''; ?>>Business (Wholesale)</option>
                        <option value="Admin" <?php echo ($user['user_type'] == 'Admin') ? 'selected' : ''; ?>>Admin (Full Access)</option>
                    </select>
                </div>
                <div class="col-span-1">
                    <label for="status" class="block text-sm font-medium text-gray-700">Account Status</label>
                    <select name="status" id="status" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                        <option value="Active" <?php echo ($user['status'] == 'Active') ? 'selected' : ''; ?>>Active</option>
                        <option value="Suspended" <?php echo ($user['status'] == 'Suspended') ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>
                
                <div class="col-span-1">
                    <label for="company_name" class="block text-sm font-medium text-gray-700">Company Name</label>
                    <input type="text" name="company_name" id="company_name" value="<?php echo htmlspecialchars($user['company_name'] ?? ''); ?>" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>
                <div class="col-span-1">
                    <label for="gst_number" class="block text-sm font-medium text-gray-700">GST Number</label>
                    <input type="text" name="gst_number" id="gst_number" value="<?php echo htmlspecialchars($user['gst_number'] ?? ''); ?>" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                </div>
                
                <div class="col-span-2 flex space-x-4 pt-4">
                    <button type="submit" class="amber-btn py-2 px-6 rounded-lg font-semibold">
                        <i data-lucide="save" class="w-4 h-4 mr-2 inline-block"></i> Save User Changes
                    </button>
                    <a href="admin_users.php" class="gray-btn py-2 px-6 rounded-lg font-semibold flex items-center">
                        <i data-lucide="undo" class="w-4 h-4 mr-2 inline-block"></i> Go Back to Users
                    </a>
                </div>
            </form>
        </div>
        <?php endif; ?>

    </div>
    <script>
        // Initialize Lucide Icons
        lucide.createIcons();
    </script>
</body>
</html>