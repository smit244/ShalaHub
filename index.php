<?php
session_start();
$http_host = $_SERVER['HTTP_HOST'];
$host_no_port = explode(':', $http_host)[0];

// Define what is considered the "Main Domain"
$is_main_domain = ($host_no_port === 'localhost' || $host_no_port === 'shalahub.com' || $host_no_port === 'www.shalahub.com' || filter_var($host_no_port, FILTER_VALIDATE_IP));

// If accessed via a specific school's subdomain or custom domain, redirect to Student Portal
if (!$is_main_domain) {
    header("Location: /shalahub/student/login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShalaHub - Welcome</title>
    <!-- PWA Setup -->
    <link rel="manifest" href="/shalahub/manifest.php">
    <meta name="theme-color" content="#4f46e5">
    <link rel="stylesheet" href="/shalahub/assets/css/pwa-mobile.css">
    <script src="/shalahub/assets/js/pwa-app.js" defer></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Outfit', sans-serif; background: #f8fafc; }
        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.08);
        }
        .role-btn {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .role-btn:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px -5px rgba(79, 70, 229, 0.3);
            border-color: #4f46e5;
        }
        .gradient-text {
            background: linear-gradient(135deg, #4f46e5 0%, #ec4899 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .blob {
            position: absolute;
            filter: blur(80px);
            z-index: -1;
            opacity: 0.6;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center relative overflow-hidden">
    <!-- Background Blobs -->
    <div class="blob bg-indigo-300 w-96 h-96 rounded-full top-[-10%] left-[-10%]"></div>
    <div class="blob bg-pink-300 w-96 h-96 rounded-full bottom-[-10%] right-[-10%]"></div>

    <div class="glass-card w-full max-w-xl mx-4 p-8 sm:p-12 rounded-3xl relative z-10 text-center">
        <div class="w-20 h-20 bg-indigo-600 rounded-2xl mx-auto mb-6 flex items-center justify-center shadow-lg shadow-indigo-500/30">
            <i class="fa-solid fa-graduation-cap text-4xl text-white"></i>
        </div>
        
        <h1 class="text-4xl font-bold text-gray-900 mb-2">Welcome to <span class="gradient-text">ShalaHub</span></h1>
        <p class="text-gray-500 mb-10 text-lg">Select your portal to continue</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <a href="/shalahub/school-admin/login.php" class="role-btn flex items-center p-4 bg-white border-2 border-indigo-50 rounded-2xl group text-left">
                <div class="w-12 h-12 rounded-xl bg-indigo-50 flex items-center justify-center text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white transition-colors mr-4">
                    <i class="fa-solid fa-school text-xl"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900">School Admin</h3>
                    <p class="text-xs text-gray-500 mt-1">Manage your institution</p>
                </div>
            </a>

            <a href="/shalahub/teacher/login.php" class="role-btn flex items-center p-4 bg-white border-2 border-indigo-50 rounded-2xl group text-left">
                <div class="w-12 h-12 rounded-xl bg-blue-50 flex items-center justify-center text-blue-600 group-hover:bg-blue-600 group-hover:text-white transition-colors mr-4">
                    <i class="fa-solid fa-chalkboard-user text-xl"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900">Teacher</h3>
                    <p class="text-xs text-gray-500 mt-1">Access classes & marks</p>
                </div>
            </a>

            <a href="/shalahub/student/login.php" class="role-btn flex items-center p-4 bg-white border-2 border-indigo-50 rounded-2xl group text-left">
                <div class="w-12 h-12 rounded-xl bg-green-50 flex items-center justify-center text-green-600 group-hover:bg-green-600 group-hover:text-white transition-colors mr-4">
                    <i class="fa-solid fa-user-graduate text-xl"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900">Student / Parent</h3>
                    <p class="text-xs text-gray-500 mt-1">View academic progress</p>
                </div>
            </a>

            <a href="/shalahub/office-executive/login.php" class="role-btn flex items-center p-4 bg-white border-2 border-indigo-50 rounded-2xl group text-left">
                <div class="w-12 h-12 rounded-xl bg-orange-50 flex items-center justify-center text-orange-600 group-hover:bg-orange-600 group-hover:text-white transition-colors mr-4">
                    <i class="fa-solid fa-file-invoice text-xl"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900">Office Executive</h3>
                    <p class="text-xs text-gray-500 mt-1">Finance & administration</p>
                </div>
            </a>
        </div>

        <div class="mt-8 pt-8 border-t border-gray-100">
            <a href="/shalahub/Super admin/login.php" class="text-sm text-gray-400 hover:text-indigo-600 transition-colors font-medium">
                <i class="fa-solid fa-shield-halved mr-1"></i> Super Admin Portal
            </a>
        </div>
    </div>
</body>
</html>