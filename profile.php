<?php
session_start();
include 'db_connect.php'; 

// 1. SECURITY CHECK: Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_data = [];
$error = '';
$success = '';

// --- A. Handle Profile Update POST Request ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    // Sanitize and validate inputs
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $shipping_address = trim($_POST['shipping_address']);
    $company_name = trim($_POST['company_name'] ?? ''); // Optional for Individuals
    
    // Basic validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($shipping_address)) {
        $error = "All required fields must be filled.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Build the update query based on user type (retrieved later)
        if ($_SESSION['user_type'] === 'Business') {
            $query = "UPDATE users SET first_name = ?, last_name = ?, email = ?, company_name = ?, shipping_address = ? WHERE user_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("sssssi", $first_name, $last_name, $email, $company_name, $shipping_address, $user_id);
        } else {
            $query = "UPDATE users SET first_name = ?, last_name = ?, email = ?, shipping_address = ? WHERE user_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ssssi", $first_name, $last_name, $email, $shipping_address, $user_id);
        }

        if ($stmt->execute()) {
            $success = "Your profile details have been updated successfully!";
            // Update session email in case it was changed
            $_SESSION['email'] = $email;
        } else {
            $error = "Failed to update profile: " . $stmt->error;
        }
        $stmt->close();
    }
}


// --- B. Fetch Current User Data (Needed for initial form population) ---
$query_fetch = "SELECT * FROM users WHERE user_id = ?";
$stmt_fetch = $conn->prepare($query_fetch);
$stmt_fetch->bind_param("i", $user_id);
$stmt_fetch->execute();
$result_fetch = $stmt_fetch->get_result();

if ($result_fetch->num_rows > 0) {
    $user_data = $result_fetch->fetch_assoc();
} else {
    // Should not happen if user is logged in, but handle error just in case
    $error = "Could not retrieve user data.";
}

$stmt_fetch->close();
$conn->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; }
        .input-style {
            @apply w-full p-3 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 transition duration-150;
        }
        .label-style {
            @apply block text-sm font-medium text-gray-700 mb-1;
        }
    </style>
</head>
<body class="p-8">

    <div class="max-w-3xl mx-auto">
        <h1 class="text-4xl font-bold text-gray-800 mb-8 flex items-center">
            <i data-lucide="user" class="w-8 h-8 mr-3 text-indigo-600"></i> My Account Profile
        </h1>
        
        <a href="index.php" class="text-indigo-600 hover:text-indigo-800 font-medium mb-6 inline-flex items-center">
            <i data-lucide="arrow-left" class="w-4 h-4 mr-1"></i> Back to Home
        </a>

        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4 text-sm" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6 text-sm" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <div class="bg-white p-8 rounded-xl shadow-2xl border border-gray-200">
            <h2 class="text-2xl font-semibold text-gray-800 mb-6 border-b pb-4">Personal & Shipping Details</h2>
            
            <form method="POST" action="profile.php" class="space-y-6">
                <input type="hidden" name="update_profile" value="1">

                <!-- User Type Display -->
                <div class="mb-6">
                    <span class="px-4 py-1.5 inline-flex text-sm leading-5 font-bold rounded-full 
                        <?php echo ($user_data['user_type'] === 'Business') ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800'; ?>">
                        Account Type: <?php echo htmlspecialchars($user_data['user_type'] ?? 'Individual'); ?>
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="first_name" class="label-style">First Name</label>
                        <input type="text" name="first_name" id="first_name" required value="<?php echo htmlspecialchars($user_data['first_name'] ?? ''); ?>" class="input-style">
                    </div>
                    <div>
                        <label for="last_name" class="label-style">Last Name</label>
                        <input type="text" name="last_name" id="last_name" required value="<?php echo htmlspecialchars($user_data['last_name'] ?? ''); ?>" class="input-style">
                    </div>
                </div>

                <div>
                    <label for="email" class="label-style">Email Address (Login ID)</label>
                    <input type="email" name="email" id="email" required value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" class="input-style">
                </div>

                <!-- Company Name (Conditional for Business Users) -->
                <?php if ($user_data['user_type'] === 'Business'): ?>
                <div>
                    <label for="company_name" class="label-style">Company Name</label>
                    <input type="text" name="company_name" id="company_name" value="<?php echo htmlspecialchars($user_data['company_name'] ?? ''); ?>" class="input-style">
                </div>
                <?php endif; ?>
                
                <div>
                    <label for="shipping_address" class="label-style">Default Shipping Address</label>
                    <textarea name="shipping_address" id="shipping_address" rows="4" required class="input-style resize-none"><?php echo htmlspecialchars($user_data['shipping_address'] ?? ''); ?></textarea>
                    <p class="text-xs text-gray-500 mt-1">This address will be pre-filled during checkout.</p>
                </div>

                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 rounded-lg shadow-lg transition duration-200 ease-in-out flex items-center justify-center">
                    <i data-lucide="save" class="w-5 h-5 mr-2"></i> Save Profile Changes
                </button>
            </form>
            
            <div class="mt-8 pt-6 border-t border-gray-200">
                <h3 class="text-xl font-semibold mb-4 text-gray-800">Password Management</h3>
                <p class="text-sm text-gray-600 mb-4">For security, you must manage your password separately.</p>
                <!-- NOTE: Password change functionality requires separate logic (current system only handles login/register). -->
                <a href="logout.php" class="inline-flex items-center text-red-600 hover:text-red-800 font-medium">
                    <i data-lucide="log-out" class="w-5 h-5 mr-1"></i> Log Out
                </a>
            </div>
        </div>

    </div>
    <script>
        // Initialize Lucide Icons
        lucide.createIcons();
    </script>
</body>
</html>
