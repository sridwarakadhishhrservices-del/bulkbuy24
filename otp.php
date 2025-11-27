<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OTP Verification - BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f1f5f9; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen bg-gray-50">
    <div class="w-full max-w-md p-8 space-y-6 bg-white rounded-xl shadow-2xl border border-gray-100">
        <div class="text-center">
            <h1 class="text-3xl font-extrabold text-gray-900">Verify Your Account</h1>
            <p class="mt-2 text-sm text-gray-600">A 6-digit code has been sent to your email.</p>
        </div>
        
        <!-- OTP Form -->
        <form class="space-y-4" action="login_process.php" method="POST">
            <input type="hidden" name="action" value="otp_verify">
            <!-- PHP: You might pass the user ID or email via a hidden field here -->
            <input type="hidden" name="user_identifier" value="[USER_EMAIL_OR_ID]"> 
            
            <div>
                <label for="otp" class="block text-sm font-medium text-gray-700 text-center">Enter 6-Digit Code</label>
                <input type="text" id="otp" name="otp" required maxlength="6" 
                       class="mt-1 block w-40 mx-auto text-center px-3 py-3 border-2 border-gray-300 text-2xl rounded-md shadow-lg focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 transition duration-150">
            </div>

            <button type="submit" 
                    class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition duration-150">
                Verify Code
            </button>
        </form>

        <p class="mt-4 text-center text-sm text-gray-600">
            Didn't receive the code?
            <a href="#" class="font-medium text-indigo-600 hover:text-indigo-500">
                Resend Code
            </a>
        </p>
    </div>
</body>
</html>
