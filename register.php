<?php
// Start the session (needed after registration for automatic login)
session_start();
include 'db_connect.php'; // Include your database connection

$error = '';
$success = '';

// Initialize variables for pre-filling the form in case of an error
$first_name = '';
$email = '';
$mobile_number = '';
$company_name = '';
$city = '';
$state = '';
$user_type_selected = '';

// 1. Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Sanitize and collect user input
    $first_name = trim($_POST['first_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mobile_number = trim($_POST['mobile_number'] ?? ''); // <--- ADDED MOBILE NUMBER COLLECTION
    $password = $_POST['password'] ?? '';
    $user_type = $_POST['user_type'] ?? ''; // 'Individual' or 'Business'
    $company_name = ($user_type === 'Business') ? trim($_POST['company_name'] ?? '') : NULL;
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    
    $user_type_selected = $user_type; // For remembering radio selection
    
    // Basic validation
    if (empty($first_name) || empty($email) || empty($password) || empty($user_type) || empty($mobile_number) || empty($city) || empty($state)) {
        $error = "Please fill in all required fields (Name, Email, Mobile, Location, Password).";
    } elseif ($user_type === 'Business' && empty($company_name)) {
        $error = "Business accounts must provide a company name.";
    } elseif (!preg_match('/^[0-9]{10,15}$/', $mobile_number)) {
        $error = "Please enter a valid mobile number.";
    } else {
        // NOTE: For simplicity, we are still using raw password storage as in login.php
        // In a live system, you MUST use password_hash($password, PASSWORD_DEFAULT)
        $password_hash = $password; 

        // 2. Check if the email already exists
        $stmt_check = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        
        if ($result_check->num_rows > 0) {
            $error = "An account with this email already exists. Please log in.";
        } else {
            // 3. Insert the new user into the database
            // UPDATED SQL TO INCLUDE mobile_number, city, state
            $stmt_insert = $conn->prepare("INSERT INTO users (first_name, email, mobile_number, password_hash, user_type, company_name, city, state, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Active')"); 
            
            // The parameter types are ssssssss (8 strings)
            $stmt_insert->bind_param("ssssssss", $first_name, $email, $mobile_number, $password_hash, $user_type, $company_name, $city, $state); // <--- ALL 8 FIELDS BOUND
            
            if ($stmt_insert->execute()) {
                // 4. Registration Success! Auto-login the user.
                $_SESSION['user_id'] = $conn->insert_id;
                $_SESSION['user_type'] = $user_type;
                $_SESSION['logged_in'] = TRUE;
                
                // 5. Redirect based on the selected user type
                if ($user_type == 'Business') {
                    header("Location: buybusiness.php");
                } else {
                    header("Location: buyindividual.php");
                }
                exit();
            } else {
                $error = "Registration failed. Please try again. Error: " . $conn->error;
            }
            $stmt_insert->close();
        }
        $stmt_check->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
        .primary-btn { 
            background-color: #4f46e5; 
            color: white; 
            transition: background-color 0.15s;
        }
        .primary-btn:hover { 
            background-color: #4338ca; 
        }
        .card-shadow {
            box-shadow: 0 10px 25px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        /* Custom radio button style for user type selector */
        .radio-btn-group input[type="radio"]:checked + label {
            background-color: #4f46e5; 
            color: white;
            border-color: #4f46e5;
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen">
    <div class="w-full max-w-lg bg-white p-8 rounded-xl shadow-2xl border border-gray-100">
        <h2 class="text-3xl font-bold text-center text-gray-800 mb-2">Create Your Account</h2>
        <p class="text-center text-gray-500 text-sm mb-8">Choose your path: Individual Shopper or Wholesale Business.</p>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4 text-sm" role="alert">
                <span class="block sm:inline"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="space-y-6">
            
            <div class="radio-btn-group">
                <label class="block text-sm font-medium text-gray-700 mb-2">Account Type</label>
                <div class="flex space-x-4">
                    <input type="radio" id="type-individual" name="user_type" value="Individual" class="hidden" required onclick="toggleCompanyField(false)" <?php echo ($user_type_selected == 'Individual' || $user_type_selected == '') ? 'checked' : ''; ?>>
                    <label for="type-individual" class="flex-1 text-center py-3 px-4 border border-gray-300 rounded-lg cursor-pointer transition duration-150 hover:bg-gray-50">
                        Individual Shopper
                    </label>

                    <input type="radio" id="type-business" name="user_type" value="Business" class="hidden" required onclick="toggleCompanyField(true)" <?php echo ($user_type_selected == 'Business') ? 'checked' : ''; ?>>
                    <label for="type-business" class="flex-1 text-center py-3 px-4 border border-gray-300 rounded-lg cursor-pointer transition duration-150 hover:bg-gray-50">
                        Wholesale Business
                    </label>
                </div>
            </div>

            <div id="company-field" class="<?php echo ($user_type_selected == 'Business') ? '' : 'hidden'; ?>">
                <label for="company_name" class="block text-sm font-medium text-gray-700">Company Name</label>
                <input type="text" id="company_name" name="company_name" value="<?php echo htmlspecialchars($company_name ?? ''); ?>"
                        class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
                        <?php echo ($user_type_selected == 'Business') ? 'required' : ''; ?>>
            </div>

            <div>
                <label for="first_name" class="block text-sm font-medium text-gray-700">Your Name</label>
                <input type="text" id="first_name" name="first_name" required value="<?php echo htmlspecialchars($first_name); ?>"
                        class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Email Address</label>
                <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($email); ?>"
                        class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <label for="mobile_number" class="block text-sm font-medium text-gray-700">Mobile Number (For OTP/Verification)</label>
                <input type="tel" id="mobile_number" name="mobile_number" required value="<?php echo htmlspecialchars($mobile_number); ?>"
                        class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="city" class="block text-sm font-medium text-gray-700">City</label>
                    <input type="text" id="city" name="city" required value="<?php echo htmlspecialchars($city); ?>"
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div>
                    <label for="state" class="block text-sm font-medium text-gray-700">State / Region (For GST)</label>
                    <input type="text" id="state" name="state" required value="<?php echo htmlspecialchars($state); ?>"
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                </div>
            </div>
            
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                <input type="password" id="password" name="password" required 
                        class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <button type="submit" class="w-full primary-btn py-3 rounded-lg text-lg font-semibold transition duration-150">
                Register & Get Access
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-500">
            Already have an account? 
            <a href="login.php" class="font-medium text-indigo-600 hover:text-indigo-500">
                Sign in here
            </a>
        </p>
    </div>

    <script>
        // JavaScript to show/hide the Company Name field
        function toggleCompanyField(isBusiness) {
            const companyField = document.getElementById('company-field');
            const companyInput = document.getElementById('company_name');
            
            if (isBusiness) {
                companyField.classList.remove('hidden');
                companyInput.setAttribute('required', 'required');
            } else {
                companyField.classList.add('hidden');
                companyInput.removeAttribute('required');
                companyInput.value = ''; // Clear value if hidden
            }
        }
        
        // Ensure initial state is correct on page load
        document.addEventListener('DOMContentLoaded', () => {
            const isBusiness = document.getElementById('type-business').checked;
            toggleCompanyField(isBusiness);
        });
    </script>
</body>
</html>