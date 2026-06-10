<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/auth_helper.php';

if (check_auto_login('office_executive')) {
    header("Location: dashboard.php");
    exit;
}

if (isset($_SESSION['office_executive_id'])) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Office Executive Login - Shalahub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            background: linear-gradient(135deg, #fff1f3 0%, #fef2f2 30%, #f0fdf4 70%, #ecfdf5 100%);
            min-height: 100vh;
        }
        .wm-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 193, 209, 0.3);
        }
        .wm-btn {
            background: linear-gradient(135deg, #ff3b5c, #e11d48);
            transition: all 0.3s ease;
        }
        .wm-btn:hover {
            background: linear-gradient(135deg, #e11d48, #be123c);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(225, 29, 72, 0.4);
        }
        .wm-input:focus {
            border-color: #ff3b5c;
            box-shadow: 0 0 0 3px rgba(255, 59, 92, 0.1);
        }
        /* Floating watermelon seeds animation */
        .seed {
            position: fixed;
            width: 8px;
            height: 12px;
            background: #1e1e1e;
            border-radius: 50% 50% 50% 50% / 60% 60% 40% 40%;
            opacity: 0.06;
            animation: floatSeed 15s ease-in-out infinite;
        }
        @keyframes floatSeed {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            33% { transform: translateY(-30px) rotate(120deg); }
            66% { transform: translateY(15px) rotate(240deg); }
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen relative overflow-hidden">

    <!-- Decorative seeds -->
    <div class="seed" style="top: 15%; left: 10%; animation-delay: 0s;"></div>
    <div class="seed" style="top: 70%; left: 85%; animation-delay: 3s;"></div>
    <div class="seed" style="top: 40%; left: 75%; animation-delay: 6s;"></div>
    <div class="seed" style="top: 80%; left: 20%; animation-delay: 9s;"></div>
    <div class="seed" style="top: 25%; left: 60%; animation-delay: 12s;"></div>

    <!-- Decorative circles -->
    <div class="fixed top-[-80px] right-[-80px] w-64 h-64 bg-gradient-to-br from-red-200/30 to-pink-200/20 rounded-full blur-3xl"></div>
    <div class="fixed bottom-[-60px] left-[-60px] w-48 h-48 bg-gradient-to-br from-green-200/30 to-emerald-200/20 rounded-full blur-3xl"></div>

    <div class="wm-card p-8 rounded-2xl shadow-xl w-full max-w-md relative z-10">
        <div class="text-center mb-8">
            <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg shadow-red-200" style="background: linear-gradient(135deg, #ff3b5c, #e11d48);">
                <i class="fa-solid fa-user-tie text-3xl text-white"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-900">Office Portal</h1>
            <p class="text-gray-500 mt-1">Sign in to your office executive account</p>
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

        <form action="controllers/AuthController.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="login">
            
            <div class="mb-5">
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address / ID</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa-regular fa-envelope text-gray-400"></i>
                    </div>
                    <input type="email" id="email" name="email" class="wm-input pl-10 w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:outline-none transition-all" placeholder="office@yourschool.com" required>
                </div>
            </div>

            <div class="mb-6">
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa-solid fa-lock text-gray-400"></i>
                    </div>
                    <input type="password" id="password" name="password" class="wm-input pl-10 w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:outline-none transition-all" placeholder="••••••••" required>
                </div>
            </div>
            <div class="mb-6 flex items-center justify-between">
                <div class="flex items-center">
                    <input type="checkbox" id="remember" name="remember" class="w-4 h-4 text-[#ff3b5c] bg-gray-100 border-gray-300 rounded focus:ring-[#ff3b5c]">
                    <label for="remember" class="ml-2 text-sm font-medium text-gray-700">Remember me</label>
                </div>
            </div>

            <button type="submit" class="wm-btn w-full text-white font-semibold py-2.5 rounded-xl shadow-lg">
                <i class="fa-solid fa-right-to-bracket mr-2"></i>Sign In
            </button>
        </form>

        <div class="mt-6 text-center text-sm text-gray-500">
            Having trouble logging in? <a href="#" class="text-blue-600 hover:underline font-medium">Contact School Admin</a><br>
            <a href="../forgot-password.php" class="text-blue-600 hover:underline font-medium mt-2 inline-block">Forgot Password?</a>
        </div>
        
        <!-- Watermelon stripe accent -->
        <div class="absolute bottom-0 left-0 right-0 h-1 rounded-b-2xl overflow-hidden">
            <div class="h-full" style="background: linear-gradient(90deg, #ff3b5c 0%, #ff3b5c 40%, #ffffff 40%, #ffffff 45%, #22c55e 45%, #22c55e 100%);"></div>
        </div>
    </div>

</body>
</html>
