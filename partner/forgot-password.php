<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';

if (isset($_SESSION['partner_id'])) {
    header("Location: dashboard.php");
    exit;
}
$theme_color = '#0ea5e9'; // Sky blue for Partner
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Partner Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="theme-color" content="<?php echo $theme_color; ?>">
    <style>
        :root { --theme-color: <?php echo $theme_color; ?>; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; }
        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 255, 255, 0.6);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.05), 0 0 0 1px rgba(0,0,0,0.02);
        }
        .dynamic-bg { background-color: var(--theme-color); }
        .dynamic-btn {
            background-color: var(--theme-color);
            transition: all 0.3s ease;
        }
        .dynamic-btn:hover {
            filter: brightness(0.9);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px color-mix(in srgb, var(--theme-color) 40%, transparent);
        }
        .dynamic-text { color: var(--theme-color); }
        .dynamic-input:focus {
            border-color: var(--theme-color) !important;
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--theme-color) 15%, transparent);
            outline: none;
        }
        .floating-orb {
            position: fixed; border-radius: 50%; opacity: 0.1; z-index: 0;
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen relative overflow-hidden bg-slate-50">

    <div class="floating-orb" style="top: -10%; left: -10%; width: 50vw; height: 50vw; background-color: var(--theme-color);"></div>
    <div class="floating-orb" style="bottom: -10%; right: -10%; width: 40vw; height: 40vw; background-color: var(--theme-color); animation-delay: -5s;"></div>

    <div class="glass-card p-8 rounded-3xl w-full max-w-md relative z-10 mx-4">
        <div class="text-center mb-8">
            <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 bg-gray-100 text-gray-400 border border-gray-200">
                <i class="fa-solid fa-key text-3xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-900">Forgot Password</h1>
            <p class="text-gray-500 mt-2 text-sm">Enter your email address and we'll send you a link to reset your password.</p>
        </div>

        <div id="errorBox" class="hidden bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded text-sm"></div>
        <div id="successBox" class="hidden bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded text-sm"></div>

        <form id="forgotForm" autocomplete="off">
            <input type="hidden" name="csrf_token" id="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="forgot_password">
            
            <div class="mb-6">
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa-regular fa-envelope text-gray-400"></i>
                    </div>
                    <input type="email" id="email" name="email" class="dynamic-input pl-10 w-full px-4 py-2.5 border border-gray-200 rounded-xl transition-all" placeholder="partner@example.com" required>
                </div>
            </div>

            <button type="submit" id="submitBtn" class="dynamic-btn w-full text-white font-semibold py-2.5 rounded-xl shadow-lg flex items-center justify-center">
                <span id="btnText">Send Reset Link</span>
                <i id="btnSpinner" class="fa-solid fa-circle-notch fa-spin hidden"></i>
            </button>
        </form>

        <div class="mt-6 text-center text-sm text-gray-500">
            Remember your password? <a href="login.php" class="dynamic-text hover:underline font-medium inline-block">Sign In</a>
        </div>
    </div>
    
    <script>
        document.getElementById('forgotForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const btnSpinner = document.getElementById('btnSpinner');
            const errorBox = document.getElementById('errorBox');
            const successBox = document.getElementById('successBox');
            
            btn.disabled = true;
            btnText.classList.add('hidden');
            btnSpinner.classList.remove('hidden');
            errorBox.classList.add('hidden');
            successBox.classList.add('hidden');

            const formData = new FormData(this);

            fetch('controllers/AuthController.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                btn.disabled = false;
                btnText.classList.remove('hidden');
                btnSpinner.classList.add('hidden');
                
                if(data.success) {
                    successBox.textContent = data.message;
                    successBox.classList.remove('hidden');
                    document.getElementById('email').value = '';
                } else {
                    errorBox.textContent = data.message;
                    errorBox.classList.remove('hidden');
                }
                
                if(data.csrf_token) document.getElementById('csrf_token').value = data.csrf_token;
            })
            .catch(error => {
                errorBox.textContent = 'A network error occurred. Please try again.';
                errorBox.classList.remove('hidden');
                btn.disabled = false;
                btnText.classList.remove('hidden');
                btnSpinner.classList.add('hidden');
            });
        });
    </script>
</body>
</html>
