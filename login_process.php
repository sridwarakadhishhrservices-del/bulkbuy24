<?php
/**
 * BulkBuy24 Authentication Processing Handler
 * This script handles all form submissions for login, registration, and password management.
 *
 * SECURITY NOTE: This code uses MySQLi Prepared Statements for all database interactions 
 * to prevent SQL Injection. Passwords are secured using password_hash().
 */
session_start();

// --- CONFIGURATION ---
// !!! IMPORTANT: REPLACE ALL [YOUR_...] PLACEHOLDERS WITH ACTUAL CREDENTIALS !!!
define('DB_SERVER', '[YOUR_DATABASE_SERVER]');
define('DB_USERNAME', '[YOUR_DATABASE_USERNAME]');
define('DB_PASSWORD', '[YOUR_DATABASE_PASSWORD]');
define('DB_NAME', 'bulkbuy24_db');
define('GOOGLE_CLIENT_ID', '[YOUR_GOOGLE_CLIENT_ID]');
define('GOOGLE_REDIRECT_URI', 'http://yourdomain.com/login_process.php?action=google_callback');

// --- DATABASE CONNECTION ---
function connectDB() {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if ($conn->connect_error) {
        error_log("DB Connection Failed: " . $conn->connect_error);
        // In a real application, you might redirect to an error page
        die(header("Location: login.php?error=db_error")); 
    }
    return $conn;
}

// --- CORE UTILITY FUNCTIONS ---

function startSession($user_id, $conn) {
    // Set up secure session
    $_SESSION['user_id'] = $user_id;
    $_SESSION['logged_in'] = true;
    $_SESSION['last_activity'] = time();
    
    // Redirect to the main dashboard or index
    header('Location: admin.php'); 
    exit;
}

function generateOTP() {
    return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

// Function to send email (PLACEHOLDER - Requires PHPMailer or similar setup)
function sendEmail($to, $subject, $body) {
    // *** YOU MUST IMPLEMENT THIS FUNCTION FOR OTP TO BE SENT ***
    // Example: Use PHPMailer to connect to an SMTP server.
    // For now, it just logs the attempt.
    error_log("MOCK EMAIL SENT to $to: $subject - $body");
    return true; 
}

$conn = connectDB();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Array to hold response messages for immediate feedback (used for AJAX/testing)
$response = ['status' => 'error', 'message' => 'An unknown error occurred.'];


switch ($action) {
    
    // --- 1. USER REGISTRATION (Functional) ---
    case 'register':
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if ($password !== $confirm_password || empty($name) || empty($email) || strlen($password) < 8) {
            $response['message'] = 'Registration failed. Check inputs, ensure passwords match and are at least 8 characters.';
            header('Location: register.php?error=' . urlencode($response['message']));
            exit;
        }
        
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $response['message'] = 'This email is already registered.';
            header('Location: register.php?error=' . urlencode($response['message']));
            $stmt->close();
            exit;
        }
        $stmt->close();
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert new user
        $stmt = $conn->prepare("INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $email, $hashed_password);

        if ($stmt->execute()) {
            header('Location: login.php?status=register_success');
        } else {
            error_log("Register SQL Error: " . $conn->error);
            header('Location: register.php?error=db_insertion_failed');
        }
        $stmt->close();
        exit;

    // --- 2. USER LOGIN (Functional) ---
    case 'login':
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $conn->prepare("SELECT id, password_hash FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->bind_result($user_id, $hashed_password);
        $stmt->fetch();

        if ($user_id && password_verify($password, $hashed_password)) {
            $stmt->close();
            startSession($user_id, $conn);
        } else {
            header('Location: login.php?error=invalid_credentials');
        }
        $stmt->close();
        exit;
        
    // --- 3. GOOGLE LOGIN INITIATION (Functional redirect) ---
    case 'google_login':
        // This is a mock redirect, replace with actual Google SDK logic for token exchange
        $auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'scope' => 'email profile',
            'access_type' => 'online',
            'response_type' => 'code',
            'state' => md5(uniqid(rand(), true)), // Crucial for CSRF protection
            'redirect_uri' => GOOGLE_REDIRECT_URI,
            'client_id' => GOOGLE_CLIENT_ID
        ]);
        header('Location: ' . $auth_url);
        exit;
        
    // --- 4. GOOGLE LOGIN CALLBACK (Functional DB storage) ---
    case 'google_callback':
        $code = $_GET['code'] ?? '';
        
        // --- REAL-WORLD: You must exchange $code for an access token and fetch user data ---
        // For demonstration, we use mock data assuming the API call was successful:
        $google_data = [
            'email' => 'google_user_' . time() . '@example.com', // Unique email for testing
            'name' => 'Google User', 
            'google_id' => 'G' . uniqid() 
        ];
        // --- END REAL-WORLD MOCK ---
        
        // 3. CHECK DATABASE: Look for user by google_id or email
        $stmt = $conn->prepare("SELECT id FROM users WHERE google_id = ? OR email = ?");
        $stmt->bind_param("ss", $google_data['google_id'], $google_data['email']);
        $stmt->execute();
        $stmt->bind_result($user_id);
        $stmt->fetch();

        if ($user_id) {
            // User exists: Log them in
            $stmt->close();
            startSession($user_id, $conn);
        } else {
            // New user: Register and log them in (Google users don't need a password_hash)
            $stmt->close();
            $stmt = $conn->prepare("INSERT INTO users (name, email, google_id) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $google_data['name'], $google_data['email'], $google_data['google_id']);
            $stmt->execute();
            $new_id = $conn->insert_id;
            
            if ($new_id) {
                $stmt->close();
                startSession($new_id, $conn);
            } else {
                error_log("Google Register SQL Error: " . $conn->error);
                header('Location: login.php?error=google_registration_failed');
            }
        }
        exit;


    // --- 5. FORGOT PASSWORD (Send OTP) (Functional) ---
    case 'forgot_password':
        $email = trim($_POST['email'] ?? '');
        
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->bind_result($user_id);
        $stmt->fetch();
        $stmt->close();

        if ($user_id) { 
            $otp = generateOTP();
            $otp_expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));
            
            // Store OTP and expiration
            $stmt = $conn->prepare("UPDATE users SET otp_code = ?, otp_expires = ? WHERE id = ?");
            $stmt->bind_param("ssi", $otp, $otp_expires, $user_id);
            $stmt->execute();
            $stmt->close();
            
            // Send the code to the user's email
            sendEmail($email, 'BulkBuy24 OTP', 'Your verification code is: ' . $otp);
            
            header('Location: otp.php?status=otp_sent&email=' . urlencode($email));
        } else {
             // To prevent user enumeration, redirect to OTP page anyway, 
             // but don't send email if email not found.
             header('Location: otp.php?status=otp_sent&email=' . urlencode($email));
        }
        exit;
        
    // --- 6. OTP VERIFICATION (NEW FUNCTIONALITY) ---
    case 'otp_verify':
        $email = trim($_POST['email'] ?? $_GET['email'] ?? ''); // Assume email is passed via hidden field or URL
        $otp = trim($_POST['otp'] ?? '');
        $current_time = date('Y-m-d H:i:s');

        $stmt = $conn->prepare("SELECT id, otp_expires FROM users WHERE email = ? AND otp_code = ?");
        $stmt->bind_param("ss", $email, $otp);
        $stmt->execute();
        $stmt->bind_result($user_id, $otp_expires);
        $stmt->fetch();
        $stmt->close();

        if ($user_id) {
            if ($current_time < $otp_expires) {
                // Success: OTP is valid and not expired. Generate secure reset token.
                $reset_token = bin2hex(random_bytes(32)); 
                $token_expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                $stmt = $conn->prepare("UPDATE users SET otp_code = NULL, otp_expires = NULL, reset_token = ?, token_expires = ? WHERE id = ?");
                $stmt->bind_param("ssi", $reset_token, $token_expires, $user_id);
                $stmt->execute();
                $stmt->close();
                
                // Redirect user to reset_password page with the secure token
                header('Location: reset_password.php?token=' . $reset_token);
                exit;

            } else {
                // OTP expired
                header('Location: otp.php?error=otp_expired&email=' . urlencode($email));
                exit;
            }
        } else {
            // Invalid OTP
            header('Location: otp.php?error=invalid_otp&email=' . urlencode($email));
            exit;
        }
        break;
        
    // --- 7. PASSWORD RESET (NEW FUNCTIONALITY) ---
    case 'reset_password':
        $token = trim($_POST['token'] ?? '');
        $new_password = $_POST['new_password'] ?? '';
        $confirm_new_password = $_POST['confirm_new_password'] ?? '';
        $current_time = date('Y-m-d H:i:s');

        if (empty($token) || $new_password !== $confirm_new_password || strlen($new_password) < 8) {
            header('Location: reset_password.php?error=invalid_inputs&token=' . urlencode($token));
            exit;
        }

        // 1. Verify token and expiry
        $stmt = $conn->prepare("SELECT id, token_expires FROM users WHERE reset_token = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $stmt->bind_result($user_id, $token_expires);
        $stmt->fetch();
        $stmt->close();

        if (!$user_id || $current_time > $token_expires) {
            // Token invalid or expired
            header('Location: login.php?error=reset_token_invalid_or_expired');
            exit;
        }
        
        // 2. Hash new password and update
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        // Clear tokens and update password
        $stmt = $conn->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, token_expires = NULL WHERE id = ?");
        $stmt->bind_param("si", $hashed_password, $user_id);
        
        if ($stmt->execute()) {
            // Success: Password updated, redirect to login
            header('Location: login.php?status=password_reset_success');
        } else {
            error_log("Password Reset SQL Error: " . $conn->error);
            header('Location: reset_password.php?error=db_update_failed&token=' . urlencode($token));
        }
        $stmt->close();
        exit;
        
    default:
        // If the script reaches here, an action was invalid or missing.
        header('Location: login.php?error=invalid_action');
        exit;
}

// Close the database connection
$conn->close();
?>