<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/auth_helper.php';

if (check_auto_login('super_admin')) {
    header("Location: dashboard.php");
    exit;
}

if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}
$theme_color = '#4f46e5'; // Default indigo for Super Admin
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Login - Schoolos</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* PWA Setup */
    </style>
    <link rel="manifest" href="/schoolos/manifest.php?start=super-admin&v=1.1">
    <meta name="theme-color" content="<?php echo $theme_color; ?>">
    <link rel="stylesheet" href="/schoolos/assets/css/pwa-mobile.css">
    <script src="/schoolos/assets/js/pwa-app.js" defer></script>
    <style>
        :root {
            --theme-color: <?php echo $theme_color; ?>;
        }
        body { 
            font-family: 'Inter', sans-serif; 
            background: #f8fafc;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 255, 255, 0.6);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.05), 0 0 0 1px rgba(0,0,0,0.02);
        }
        .dynamic-bg {
            background-color: var(--theme-color);
        }
        .dynamic-btn {
            background-color: var(--theme-color);
            transition: all 0.3s ease;
        }
        .dynamic-btn:hover {
            filter: brightness(0.9);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px color-mix(in srgb, var(--theme-color) 40%, transparent);
        }
        .dynamic-text {
            color: var(--theme-color);
        }
        .dynamic-input:focus {
            border-color: var(--theme-color) !important;
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--theme-color) 15%, transparent);
            outline: none;
        }
        .floating-orb {
            position: fixed;
            border-radius: 50%;
            opacity: 0.1;
            z-index: 0;
        }
        @keyframes float {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(50px, -50px) scale(1.1); }
            66% { transform: translate(-30px, 30px) scale(0.9); }
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen relative overflow-hidden bg-slate-50">

    <!-- Decorative Orbs -->
    <div class="floating-orb" style="top: -10%; left: -10%; width: 50vw; height: 50vw; background-color: var(--theme-color);"></div>
    <div class="floating-orb" style="bottom: -10%; right: -10%; width: 40vw; height: 40vw; background-color: var(--theme-color); animation-delay: -5s;"></div>

    <div class="glass-card p-8 rounded-3xl w-full max-w-md relative z-10 mx-4">
        <div class="text-center mb-8">
            <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 dynamic-bg text-white shadow-lg" style="box-shadow: 0 10px 25px -5px color-mix(in srgb, var(--theme-color) 40%, transparent);">
                <i class="fa-solid fa-crown text-3xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-900">Super Admin Portal</h1>
            <p class="text-gray-500 mt-1">Sign in to Super Admin Panel</p>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded text-sm">
                <?php 
                    echo $_SESSION['error']; 
                    unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded text-sm">
                <?php 
                    echo $_SESSION['success']; 
                    unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>

        <form action="controllers/AuthController.php" method="POST" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="login">
            
            <div class="mb-5">
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa-regular fa-envelope text-gray-400"></i>
                    </div>
                    <input type="email" id="email" name="email" class="dynamic-input pl-10 w-full px-4 py-2.5 border border-gray-200 rounded-xl transition-all" placeholder="admin@schoolos.com" required autocomplete="off">
                </div>
            </div>

            <div class="mb-6">
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa-solid fa-lock text-gray-400"></i>
                    </div>
                    <input type="password" id="password" name="password" class="dynamic-input pl-10 w-full px-4 py-2.5 border border-gray-200 rounded-xl transition-all" placeholder="••••••••" required autocomplete="new-password">
                </div>
            </div>
            <div class="mb-6 flex items-center justify-between">
                <div class="flex items-center">
                    <input type="checkbox" id="remember" name="remember" class="w-4 h-4 text-indigo-600 bg-gray-100 border-gray-300 rounded" style="accent-color: var(--theme-color);">
                    <label for="remember" class="ml-2 text-sm font-medium text-gray-700">Remember me</label>
                </div>
            </div>

            <button type="submit" class="dynamic-btn w-full text-white font-semibold py-2.5 rounded-xl shadow-lg">
                <i class="fa-solid fa-right-to-bracket mr-2"></i>Sign In
            </button>
        </form>

        <div class="mt-6 text-center text-sm text-gray-500">
            Don't have an account? <a href="register.php" class="dynamic-text hover:underline font-medium">Register here</a><br>
            <a href="../forgot-password.php" class="dynamic-text hover:underline font-medium mt-2 inline-block">Forgot Password?</a>
        </div>
        
        <!-- Theme Accent Line -->
        <div class="absolute bottom-0 left-0 right-0 h-1.5 rounded-b-3xl dynamic-bg opacity-80"></div>
    </div>
</body>
</html>
