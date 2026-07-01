<?php
session_start();
$reason = $_GET['reason'] ?? 'expired';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Suspended - SchoolOS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl border border-gray-100 p-8 text-center">
        
        <div class="w-20 h-20 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center mx-auto mb-6 text-4xl">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        
        <h1 class="text-2xl font-black text-gray-900 mb-2">Account Suspended</h1>
        
        <?php if ($reason == 'expired'): ?>
            <p class="text-gray-500 mb-6">Your school's free trial or subscription has expired. Please renew your subscription to restore access.</p>
            
            <?php if (isset($_SESSION['school_admin_id'])): ?>
                <div class="bg-indigo-50 border border-indigo-100 rounded-lg p-4 mb-6 text-left">
                    <p class="text-sm text-indigo-800 font-medium mb-3">As a School Admin, you can still access the billing portal to make a payment.</p>
                    <a href="/schoolos/school-admin/subscription/index.php" class="block w-full text-center bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-lg transition-colors">
                        Go to Billing Portal
                    </a>
                </div>
            <?php else: ?>
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-6 text-sm text-gray-600 text-left">
                    <i class="fa-solid fa-circle-info mr-2 text-blue-500"></i> Please contact your School Administrator to resolve this issue.
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <p class="text-gray-500 mb-6">Your school account has been deactivated by the Super Administrator.</p>
            <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-6 text-sm text-gray-600 text-left">
                <i class="fa-solid fa-circle-info mr-2 text-blue-500"></i> Please contact support if you believe this is an error.
            </div>
        <?php endif; ?>

        <?php
            $login_url = "/schoolos/school-admin/login.php"; // Default fallback
            if (isset($_SESSION['teacher_id'])) {
                $login_url = "/schoolos/teacher/controllers/AuthController.php?action=logout";
            } elseif (isset($_SESSION['student_id'])) {
                $login_url = "/schoolos/student/controllers/AuthController.php?action=logout";
            } elseif (isset($_SESSION['office_executive_id'])) {
                $login_url = "/schoolos/office-executive/controllers/AuthController.php?action=logout";
            } elseif (isset($_SESSION['school_admin_id'])) {
                $login_url = "/schoolos/school-admin/controllers/AuthController.php?action=logout";
            }
        ?>
        <div class="border-t border-gray-100 pt-6 mt-2">
            <a href="<?php echo $login_url; ?>" class="text-gray-500 hover:text-gray-900 font-medium text-sm transition-colors">
                <i class="fa-solid fa-arrow-left mr-1"></i> Return to Login
            </a>
        </div>
        
    </div>
</body>
</html>
