<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../Super admin/config/database.php';

if (isset($_SESSION['partner_id'])) {
    header("Location: dashboard.php");
    exit;
}

$token = $_GET['token'] ?? '';
if (empty($token)) {
    header("Location: login.php");
    exit;
}

$db = new Database();
$conn = $db->getConnection();

// Verify token
$stmt = $conn->prepare("SELECT user_id FROM partner_password_resets WHERE token = ? AND expires_at > NOW()");
$stmt->execute([$token]);
if ($stmt->rowCount() === 0) {
    die("Invalid or expired password reset link. Please request a new one.");
}

$theme_color = '#0ea5e9';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Partner Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --theme-color: <?php echo $theme_color; ?>; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; }
        .glass-card { background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(24px); border: 1px solid rgba(255, 255, 255, 0.6); box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.05), 0 0 0 1px rgba(0,0,0,0.02); }
        .dynamic-btn { background-color: var(--theme-color); transition: all 0.3s ease; }
        .dynamic-btn:hover { filter: brightness(0.9); transform: translateY(-2px); box-shadow: 0 10px 25px -5px color-mix(in srgb, var(--theme-color) 40%, transparent); }
        .dynamic-input:focus { border-color: var(--theme-color) !important; box-shadow: 0 0 0 3px color-mix(in srgb, var(--theme-color) 15%, transparent); outline: none; }
        
        .strength-meter { height: 4px; border-radius: 2px; transition: all 0.3s ease; }
        .strength-weak { background-color: #ef4444; width: 33%; }
        .strength-medium { background-color: #eab308; width: 66%; }
        .strength-strong { background-color: #22c55e; width: 100%; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen bg-slate-50 relative overflow-hidden">
    
    <div class="glass-card p-8 rounded-3xl w-full max-w-md relative z-10 mx-4">
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-gray-900">Create New Password</h1>
            <p class="text-gray-500 mt-2 text-sm">Your new password must be at least 8 characters and contain a mix of letters, numbers, and symbols.</p>
        </div>

        <div id="errorBox" class="hidden bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded text-sm"></div>
        <div id="successBox" class="hidden bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded text-sm"></div>

        <form id="resetForm" autocomplete="off">
            <input type="hidden" name="csrf_token" id="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            
            <div class="mb-5">
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                <div class="relative">
                    <input type="password" id="password" name="password" class="dynamic-input w-full px-4 py-2.5 border border-gray-200 rounded-xl transition-all" required onkeyup="checkStrength(this.value)">
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center cursor-pointer" onclick="toggleVisibility('password', 'icon1')">
                        <i id="icon1" class="fa-regular fa-eye text-gray-400"></i>
                    </div>
                </div>
                <div class="w-full bg-gray-200 h-1 mt-2 rounded">
                    <div id="strengthBar" class="strength-meter w-0 bg-gray-200"></div>
                </div>
                <p id="strengthText" class="text-xs text-gray-500 mt-1">Too short</p>
            </div>

            <div class="mb-6">
                <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                <div class="relative">
                    <input type="password" id="password_confirmation" name="password_confirmation" class="dynamic-input w-full px-4 py-2.5 border border-gray-200 rounded-xl transition-all" required>
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center cursor-pointer" onclick="toggleVisibility('password_confirmation', 'icon2')">
                        <i id="icon2" class="fa-regular fa-eye text-gray-400"></i>
                    </div>
                </div>
            </div>

            <button type="submit" id="submitBtn" class="dynamic-btn w-full text-white font-semibold py-2.5 rounded-xl shadow-lg flex items-center justify-center">
                <span id="btnText">Reset Password</span>
                <i id="btnSpinner" class="fa-solid fa-circle-notch fa-spin hidden"></i>
            </button>
        </form>
    </div>

    <script>
        function toggleVisibility(id, iconId) {
            const input = document.getElementById(id);
            const icon = document.getElementById(iconId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        function checkStrength(password) {
            let strength = 0;
            if (password.length >= 8) strength += 1;
            if (password.match(/(?=.*[0-9])/)) strength += 1;
            if (password.match(/(?=.*[a-z])(?=.*[A-Z])/)) strength += 1;
            if (password.match(/(?=.*[!@#$%^&*])/)) strength += 1;

            const bar = document.getElementById('strengthBar');
            const text = document.getElementById('strengthText');
            
            bar.className = 'strength-meter';
            if (password.length === 0) {
                bar.style.width = '0';
                text.textContent = 'Too short';
            } else if (strength < 2) {
                bar.classList.add('strength-weak');
                text.textContent = 'Weak';
                text.style.color = '#ef4444';
            } else if (strength === 3) {
                bar.classList.add('strength-medium');
                text.textContent = 'Medium';
                text.style.color = '#eab308';
            } else if (strength >= 4) {
                bar.classList.add('strength-strong');
                text.textContent = 'Strong';
                text.style.color = '#22c55e';
            }
        }

        document.getElementById('resetForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const pass = document.getElementById('password').value;
            const confirm = document.getElementById('password_confirmation').value;
            const errorBox = document.getElementById('errorBox');
            
            if(pass !== confirm) {
                errorBox.textContent = 'Passwords do not match.';
                errorBox.classList.remove('hidden');
                return;
            }

            // Client side policy check
            const policyRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*])[A-Za-z\d!@#$%^&*]{8,}$/;
            if (!policyRegex.test(pass)) {
                errorBox.textContent = 'Password must be at least 8 characters long and contain uppercase, lowercase, numbers, and symbols.';
                errorBox.classList.remove('hidden');
                return;
            }

            const btn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const btnSpinner = document.getElementById('btnSpinner');
            const successBox = document.getElementById('successBox');
            
            btn.disabled = true;
            btnText.classList.add('hidden');
            btnSpinner.classList.remove('hidden');
            errorBox.classList.add('hidden');
            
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
                    this.style.display = 'none';
                    successBox.innerHTML = `${data.message} <br><br> <a href="login.php" class="underline font-bold">Go to Login</a>`;
                    successBox.classList.remove('hidden');
                } else {
                    errorBox.textContent = data.message;
                    errorBox.classList.remove('hidden');
                    if(data.csrf_token) document.getElementById('csrf_token').value = data.csrf_token;
                }
            })
            .catch(error => {
                errorBox.textContent = 'A network error occurred.';
                errorBox.classList.remove('hidden');
                btn.disabled = false;
                btnText.classList.remove('hidden');
                btnSpinner.classList.add('hidden');
            });
        });
    </script>
</body>
</html>
