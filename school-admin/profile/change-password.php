<?php
$page = 'profile';
$pageTitle = 'Change Password - SchoolOS';
$topbarTitle = 'Change Password';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-[var(--bg-app)] p-6 lg:p-8">
    <div class="max-w-xl mx-auto">

        <!-- Back Link -->
        <div class="mb-6">
            <a href="index.php" class="inline-flex items-center text-[var(--text-muted)] hover:text-indigo-600 transition-colors text-sm font-semibold gap-1.5">
                <i class="fa-solid fa-arrow-left-long"></i> Back to Profile
            </a>
        </div>

        <!-- Form Card -->
        <div class="panel border-0 overflow-hidden">
            <div class="bg-gradient-to-r from-blue-900 to-indigo-950 px-6 lg:px-8 py-5">
                <h3 class="text-lg font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-key"></i> Change Password
                </h3>
                <p class="text-indigo-200/80 text-xs mt-1">Update your password regularly to secure your principal account.</p>
            </div>

            <form action="update-profile.php" method="POST" id="passwordForm" class="p-6 lg:p-8 space-y-6">
                <!-- CSRF and Action details -->
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="action" value="change_password">

                <!-- Alert for validation (JS handled) -->
                <div id="validation-alert" class="hidden bg-rose-50 dark:bg-rose-900/20 border-l-4 border-rose-500 text-rose-800 dark:text-rose-300 p-4 rounded-r-xl shadow-sm text-sm"></div>

                <!-- Current Password -->
                <div>
                    <label class="block text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide mb-2">Current Password <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password" name="current_password" id="current_password" required class="w-full pl-4 pr-10 py-2.5 bg-[var(--bg-app)] border border-[var(--border-color)] rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-[var(--text-main)] font-semibold text-sm transition-all" placeholder="Enter current password">
                        <button type="button" onclick="togglePasswordVisibility('current_password', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-[var(--text-muted)] hover:text-[var(--text-main)]">
                            <i class="fa-solid fa-eye-slash text-xs"></i>
                        </button>
                    </div>
                </div>

                <!-- New Password -->
                <div>
                    <label class="block text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide mb-2">New Password <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password" name="new_password" id="new_password" required oninput="evaluatePasswordStrength(this.value)" class="w-full pl-4 pr-10 py-2.5 bg-[var(--bg-app)] border border-[var(--border-color)] rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-[var(--text-main)] font-semibold text-sm transition-all" placeholder="Enter new password">
                        <button type="button" onclick="togglePasswordVisibility('new_password', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-[var(--text-muted)] hover:text-[var(--text-main)]">
                            <i class="fa-solid fa-eye-slash text-xs"></i>
                        </button>
                    </div>
                    
                    <!-- Strength meter -->
                    <div class="mt-3">
                        <div class="flex items-center justify-between text-[10px] font-bold text-[var(--text-muted)] mb-1">
                            <span>PASSWORD STRENGTH</span>
                            <span id="strength-label">Too Short</span>
                        </div>
                        <div class="h-1.5 w-full bg-[var(--border-color)] rounded-full overflow-hidden">
                            <div id="strength-bar" class="h-full bg-rose-500 transition-all duration-300" style="width: 10%"></div>
                        </div>
                        <p class="text-[10px] text-[var(--text-muted)] mt-1.5">Must be at least 8 characters and contain letters and numbers.</p>
                    </div>
                </div>

                <!-- Confirm New Password -->
                <div>
                    <label class="block text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide mb-2">Confirm New Password <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password" name="confirm_password" id="confirm_password" required class="w-full pl-4 pr-10 py-2.5 bg-[var(--bg-app)] border border-[var(--border-color)] rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-[var(--text-main)] font-semibold text-sm transition-all" placeholder="Confirm new password">
                        <button type="button" onclick="togglePasswordVisibility('confirm_password', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-[var(--text-muted)] hover:text-[var(--text-main)]">
                            <i class="fa-solid fa-eye-slash text-xs"></i>
                        </button>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="mt-8 pt-6 border-t border-[var(--border-color)] flex items-center justify-end gap-3">
                    <a href="index.php" class="px-5 py-2.5 border border-[var(--border-color)] hover:bg-[var(--bg-app)] text-[var(--text-main)] font-semibold rounded-xl text-sm transition-all">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm shadow-md shadow-primary-600/10 hover:shadow-primary-600/20 transition-all flex items-center gap-1.5">
                        <i class="fa-solid fa-key"></i> Update Password
                    </button>
                </div>
            </form>
        </div>

    </div>
</main>

<script>
function togglePasswordVisibility(fieldId, button) {
    const input = document.getElementById(fieldId);
    const icon = button.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    }
}

function evaluatePasswordStrength(password) {
    const bar = document.getElementById('strength-bar');
    const label = document.getElementById('strength-label');
    
    if (password.length === 0) {
        bar.style.width = '0%';
        bar.className = 'h-full bg-slate-200';
        label.innerText = 'Too Short';
        return;
    }
    
    if (password.length < 8) {
        bar.style.width = '25%';
        bar.className = 'h-full bg-rose-500';
        label.innerText = 'Too Short';
        return;
    }
    
    let score = 0;
    if (/[a-z]/.test(password)) score++;
    if (/[A-Z]/.test(password)) score++;
    if (/[0-9]/.test(password)) score++;
    if (/[^A-Za-z0-9]/.test(password)) score++;
    
    if (score <= 1) {
        bar.style.width = '40%';
        bar.className = 'h-full bg-amber-500';
        label.innerText = 'Weak';
    } else if (score === 2) {
        bar.style.width = '70%';
        bar.className = 'h-full bg-blue-500';
        label.innerText = 'Good';
    } else {
        bar.style.width = '100%';
        bar.className = 'h-full bg-emerald-500';
        label.innerText = 'Strong';
    }
}

document.getElementById('passwordForm').addEventListener('submit', function(e) {
    const newPass = document.getElementById('new_password').value;
    const confirmPass = document.getElementById('confirm_password').value;
    const alertBox = document.getElementById('validation-alert');
    
    if (newPass.length < 8) {
        e.preventDefault();
        alertBox.innerText = "Error: New password must be at least 8 characters long.";
        alertBox.classList.remove('hidden');
        return;
    }
    
    if (newPass !== confirmPass) {
        e.preventDefault();
        alertBox.innerText = "Error: Confirm password does not match new password.";
        alertBox.classList.remove('hidden');
        return;
    }
    
    alertBox.classList.add('hidden');
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
