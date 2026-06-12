<?php
session_start();

$pageTitle = 'Feature Disabled - ShalaHub';

// Theme configuration
$themeColor = $_SESSION['theme_color'] ?? '#4f46e5';

// Optional: check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']) || isset($_SESSION['student_id']) || isset($_SESSION['teacher_id']) || isset($_SESSION['office_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: <?php echo htmlspecialchars($themeColor); ?>;
        }
    </style>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen">
    <div class="max-w-lg w-full p-8 bg-white rounded-3xl shadow-xl text-center border border-gray-100">
        
        <div class="w-24 h-24 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-6">
            <i class="fa-solid fa-ban text-4xl text-red-500"></i>
        </div>

        <h1 class="text-2xl font-extrabold text-gray-900 mb-2">Feature Not Available</h1>
        
        <p class="text-gray-500 mb-8 leading-relaxed">
            This module has been disabled for your school by the Super Administrator. You do not have access to view this page.
        </p>

        <div class="flex flex-col space-y-3">
            <button onclick="history.back()" class="w-full py-3 px-4 bg-[var(--primary-color)] hover:opacity-90 text-white font-bold rounded-xl transition-all shadow-md flex items-center justify-center">
                <i class="fa-solid fa-arrow-left mr-2"></i> Go Back
            </button>
            <?php if ($isLoggedIn): ?>
                <a href="/shalahub/index.php" class="w-full py-3 px-4 border border-gray-300 text-gray-700 font-bold rounded-xl hover:bg-gray-50 transition-all">
                    Return to Dashboard
                </a>
            <?php endif; ?>
        </div>
        
    </div>
</body>
</html>
