<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/auth_helper.php';

if (check_auto_login('admin')) {
    header("Location: dashboard.php");
    exit;
}

if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}
$theme_color = '#000000'; // Super Admin gets a dark elegant theme
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Login - SchoolOS</title>
    <link rel="icon" type="image/png" href="/schoolos/assets/images/schoolos_logo_new.png">
    <link rel="shortcut icon" href="/schoolos/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
        :root {
            --theme-color: <?php echo $theme_color; ?>;
        }
        body { 
            font-family: 'Inter', sans-serif; 
            background: #0f1115;
        }
        .apple-glass {
            background: rgba(20, 22, 27, 0.5);
            backdrop-filter: blur(40px) saturate(200%);
            -webkit-backdrop-filter: blur(40px) saturate(200%);
            border: 1px solid rgba(255, 255, 255, 0.12);
            box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.6), inset 0 1px 1px rgba(255, 255, 255, 0.1);
            border-radius: 32px;
        }
        .apple-input {
            background: rgba(0, 0, 0, 0.4) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            border-radius: 16px !important;
            padding: 16px 20px !important;
            font-size: 17px !important;
            width: 100% !important;
            color: white !important;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.3) !important;
        }
        .apple-input::placeholder {
            color: rgba(255, 255, 255, 0.4) !important;
        }
        .apple-input:focus {
            background: rgba(0, 0, 0, 0.6) !important;
            outline: none !important;
            border-color: #0A84FF !important;
            box-shadow: 0 0 0 4px rgba(10, 132, 255, 0.25), 0 10px 15px -3px rgba(0,0,0,0.3) !important;
            transform: translateY(-1px) !important;
        }
        .apple-btn {
            background: linear-gradient(135deg, #0A84FF, #5E5CE6);
            color: #ffffff;
            border-radius: 20px;
            padding: 16px;
            font-size: 17px;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 10px 20px -5px rgba(10, 132, 255, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .apple-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 25px -5px rgba(10, 132, 255, 0.5);
        }
        .apple-btn:active {
            transform: scale(0.97);
        }
        .orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(100px);
            opacity: 0.6;
            z-index: 0;
            pointer-events: none;
            animation: float 25s infinite alternate cubic-bezier(0.4, 0, 0.2, 1);
        }
        @keyframes float {
            0% { transform: translate(0, 0) scale(1) rotate(0deg); }
            33% { transform: translate(40px, -60px) scale(1.1) rotate(15deg); }
            66% { transform: translate(-40px, 40px) scale(0.9) rotate(-15deg); }
            100% { transform: translate(0, 0) scale(1) rotate(0deg); }
        }
    </style>

    <!-- Apple Glassmorphism Premium UI Override -->
    <link rel="stylesheet" href="/schoolos/assets/css/apple-glass-theme.css">
    <script src="/schoolos/assets/js/apple-glass-ui.js" defer></script>
</head>
<body class="flex items-center justify-center min-h-screen relative overflow-hidden">
    
    <div class="orb" style="top: -10%; left: -10%; width: 50vw; height: 50vw; background-color: #0A84FF;"></div>
    <div class="orb" style="bottom: -10%; right: -10%; width: 60vw; height: 60vw; background-color: #5E5CE6; animation-delay: -5s;"></div>
    <div class="orb" style="top: 40%; left: 30%; width: 40vw; height: 40vw; background-color: #BF5AF2; opacity: 0.4; animation-delay: -10s;"></div>

    <div class="apple-glass p-8 md:p-10 w-full max-w-md relative z-10 mx-4">
        <div class="text-center mb-10">
            <div class="w-20 h-20 rounded-[24px] flex items-center justify-center mx-auto mb-6 bg-[#2C2C2E] shadow-xl border border-white/10">
                <i class="fa-solid fa-crown text-4xl text-white"></i>
            </div>
            <h1 class="text-[28px] font-bold text-white tracking-tight">Super Admin</h1>
            <p class="text-gray-400 mt-2 text-[15px]">Sign in to SchoolOS master control</p>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-500/20 backdrop-blur-md border border-red-500/50 text-red-200 p-4 mb-6 rounded-2xl text-sm font-medium">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-500/20 backdrop-blur-md border border-green-500/50 text-green-200 p-4 mb-6 rounded-2xl text-sm font-medium">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <form action="controllers/AuthController.php" method="POST" autocomplete="off" class="space-y-5">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="login">
            
            <div>
                <input type="email" name="email" class="apple-input" placeholder="Master Email" required autocomplete="off">
            </div>

            <div>
                <input type="password" name="password" class="apple-input" placeholder="Password" required autocomplete="new-password">
            </div>

                        <div class="flex items-center justify-between px-1 pt-1 pb-2">
                <label class="flex items-center cursor-pointer group">
                      <div class="relative flex items-center">
                          <input type="checkbox" name="remember" class="peer sr-only">
                          <div class="w-5 h-5 rounded-md border-2 border-gray-500 peer-checked:bg-white peer-checked:border-white transition-all flex items-center justify-center">
                              <i class="fa-solid fa-check text-black text-[10px] opacity-0 peer-checked:opacity-100"></i>
                          </div>
                      </div>
                      <span class="ml-3 text-[15px] font-medium text-gray-400 group-hover:text-gray-200 transition-colors">Remember me</span>
                  </label>
            </div>

            <button type="submit" class="apple-btn mt-2">
                Sign In
            </button>
        </form>

        <div class="mt-6 pt-4 border-t border-gray-800 text-center flex items-center justify-between text-xs font-medium text-gray-400">
            <a href="forgot-password.php" class="hover:text-white transition-colors">Forgot Password?</a>
            <a href="/schoolos/portals.php" class="text-blue-400 hover:text-blue-300 font-semibold flex items-center space-x-1">
                <i class="fa-solid fa-arrows-rotate mr-1"></i>
                <span>Switch Portal</span>
            </a>
        </div>
    </div>
</body>
</html>
