<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/auth_helper.php';
require_once __DIR__ . '/../Super admin/config/database.php';

if (check_auto_login('partner')) {
    header("Location: dashboard.php");
    exit;
}

if (isset($_SESSION['partner_id'])) {
    header("Location: dashboard.php");
    exit;
}
$theme_color = '#0ea5e9'; // Partner portal theme (Sky Blue)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Partner Login - SchoolOS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
        :root {
            --theme-color: <?php echo $theme_color; ?>;
        }
        body { 
            font-family: 'Inter', sans-serif; 
            background: #F4F5F7;
        }
        .apple-glass {
            background: rgba(255, 255, 255, 0.45);
            backdrop-filter: blur(35px) saturate(200%);
            -webkit-backdrop-filter: blur(35px) saturate(200%);
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.6);
            border-radius: 32px;
        }
        .apple-input {
            background: rgba(255, 255, 255, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.9);
            border-radius: 16px;
            padding: 16px 20px;
            font-size: 17px;
            width: 100%;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.02);
            color: #1F2937;
        }
        .apple-input::placeholder {
            color: #9CA3AF;
        }
        .apple-input:focus {
            background: #ffffff;
            outline: none;
            border-color: var(--theme-color);
            box-shadow: 0 0 0 4px color-mix(in srgb, var(--theme-color) 20%, transparent), 0 10px 15px -3px rgba(0,0,0,0.05);
            transform: translateY(-1px);
        }
        .apple-btn {
            background: linear-gradient(135deg, var(--theme-color), color-mix(in srgb, var(--theme-color) 80%, #000));
            color: white;
            border-radius: 20px;
            padding: 16px;
            font-size: 17px;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 10px 20px -5px color-mix(in srgb, var(--theme-color) 60%, transparent);
            border: 1px solid color-mix(in srgb, var(--theme-color) 90%, white);
        }
        .apple-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 25px -5px color-mix(in srgb, var(--theme-color) 70%, transparent);
        }
        .apple-btn:active {
            transform: scale(0.97);
        }
        .orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(90px);
            opacity: 0.5;
            z-index: 0;
            pointer-events: none;
            animation: float 25s infinite alternate cubic-bezier(0.4, 0, 0.2, 1);
        }
        @keyframes float {
            0% { transform: translate(0, 0) scale(1) rotate(0deg); }
            33% { transform: translate(50px, -50px) scale(1.1) rotate(15deg); }
            66% { transform: translate(-30px, 30px) scale(0.9) rotate(-15deg); }
            100% { transform: translate(0, 0) scale(1) rotate(0deg); }
        }
    </style>

    <!-- Apple Glassmorphism Premium UI Override -->
    <link rel="stylesheet" href="/schoolos/assets/css/apple-glass-theme.css">
    <script src="/schoolos/assets/js/apple-glass-ui.js" defer></script>
</head>
<body class="flex items-center justify-center min-h-screen relative overflow-hidden">
    <?php $splash_type = 'partner'; require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/splash_screen.php'; ?>

    <div class="orb" style="top: -10%; left: -10%; width: 50vw; height: 50vw; background-color: var(--theme-color);"></div>
    <div class="orb" style="bottom: -10%; right: -10%; width: 60vw; height: 60vw; background-color: color-mix(in srgb, var(--theme-color) 50%, #5E5CE6); animation-delay: -5s;"></div>
    <div class="orb" style="top: 40%; left: 30%; width: 40vw; height: 40vw; background-color: color-mix(in srgb, var(--theme-color) 40%, #FF2D55); opacity: 0.35; animation-delay: -10s;"></div>

    <div class="apple-glass p-8 md:p-10 w-full max-w-md relative z-10 mx-4">
        <div class="text-center mb-10">
            <div class="w-20 h-20 rounded-[24px] flex items-center justify-center mx-auto mb-6 bg-white shadow-xl">
                <i class="fa-solid fa-handshake text-4xl" style="color: var(--theme-color);"></i>
            </div>
            <h1 class="text-[28px] font-bold text-gray-900 tracking-tight">Partner Portal</h1>
            <p class="text-gray-500 mt-2 text-[15px]">Sign in to your affiliate account</p>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-50/80 backdrop-blur-md border border-red-200 text-red-700 p-4 mb-6 rounded-2xl text-sm font-medium">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-50/80 backdrop-blur-md border border-green-200 text-green-700 p-4 mb-6 rounded-2xl text-sm font-medium">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <form action="controllers/AuthController.php" method="POST" autocomplete="off" class="space-y-5">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="login">
            
            <div>
                <input type="email" name="email" class="apple-input" placeholder="Email Address" required autocomplete="off">
            </div>

            <div class="relative">
                <input type="password" id="password" name="password" class="apple-input pr-12" placeholder="Password" required autocomplete="new-password">
                <div class="absolute inset-y-0 right-0 pr-4 flex items-center cursor-pointer" onclick="togglePassword()">
                    <i id="toggleIcon" class="fa-regular fa-eye text-gray-400 hover:text-gray-600 transition-colors"></i>
                </div>
            </div>

                        <div class="flex items-center justify-between px-1 pt-1 pb-2">
                <label class="flex items-center cursor-pointer group">
                    <div class="relative flex items-center">
                        <input type="checkbox" name="remember" class="peer sr-only">
                        <div class="w-5 h-5 rounded-md border-2 border-gray-300 peer-checked:bg-[var(--theme-color)] peer-checked:border-[var(--theme-color)] transition-all flex items-center justify-center">
                            <i class="fa-solid fa-check text-white text-[10px] opacity-0 peer-checked:opacity-100"></i>
                        </div>
                    </div>
                    <span class="ml-3 text-[15px] font-medium text-gray-600 group-hover:text-gray-900 transition-colors">Remember me</span>
                </label>
            </div>

            <button type="submit" class="apple-btn mt-2">
                Sign In
            </button>
        </form>

        <div class="mt-6 text-center text-xs font-medium space-y-3 flex flex-col">
            <div class="flex items-center justify-between">
                <a href="forgot-password.php" class="text-gray-500 hover:text-[var(--theme-color)] transition-colors">Forgot Password?</a>
                <a href="/schoolos/portals.php" class="text-purple-600 hover:text-purple-800 font-semibold flex items-center space-x-1">
                    <i class="fa-solid fa-arrows-rotate mr-1"></i>
                    <span>Switch Portal</span>
                </a>
            </div>
            <div class="h-px w-full bg-gray-200/50 my-1"></div>
            <p class="text-gray-500">Want to become a partner? <a href="../partner-register.php" class="text-[var(--theme-color)] font-semibold transition-colors ml-1">Apply Now</a></p>
        </div>
    </div>
    
    <script>
        function togglePassword() {
            const passwordField = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>
