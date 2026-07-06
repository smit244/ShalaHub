<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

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

        <?php if (isset($_SESSION['error'])): ?>
            <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-xl shadow-sm flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-triangle-exclamation text-red-500 text-lg"></i>
                    <p class="text-sm font-medium"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Form Card -->
        <div class="panel border-0 overflow-hidden bg-white shadow-lg rounded-2xl">
            <div class="bg-gradient-to-r from-indigo-900 to-indigo-950 px-6 lg:px-8 py-5">
                <h3 class="text-lg font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-key"></i> Change Password
                </h3>
                <p class="text-indigo-200/80 text-xs mt-1">Update your password regularly to secure your super admin account.</p>
            </div>

            <form action="update-profile.php" method="POST" id="passwordForm" class="p-6 lg:p-8 space-y-6">
                <!-- CSRF and Action details -->
                <input type="hidden" name="action" value="change_password">

                <!-- Alert for validation (JS handled) -->
                <div id="validation-alert" class="hidden bg-rose-50 border-l-4 border-rose-500 text-rose-800 p-4 rounded-r-xl shadow-sm text-sm"></div>

                <!-- Current Password -->
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-2">Current Password <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password" name="current_password" id="current_password" required class="w-full pl-4 pr-10 py-2.5 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-slate-800 font-semibold text-sm transition-all" placeholder="Enter current password">
                    </div>
                </div>

                <!-- New Password -->
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-2">New Password <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password" name="new_password" id="new_password" required class="w-full pl-4 pr-10 py-2.5 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-slate-800 font-semibold text-sm transition-all" placeholder="Enter new password">
                    </div>
                </div>

                <!-- Confirm Password -->
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-2">Confirm New Password <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password" name="confirm_password" id="confirm_password" required class="w-full pl-4 pr-10 py-2.5 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-slate-800 font-semibold text-sm transition-all" placeholder="Confirm new password">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200">
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-4 rounded-xl transition-all shadow-md flex items-center justify-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i> Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
document.getElementById('passwordForm').addEventListener('submit', function(e) {
    const newPwd = document.getElementById('new_password').value;
    const confirmPwd = document.getElementById('confirm_password').value;
    const alertBox = document.getElementById('validation-alert');
    
    if (newPwd !== confirmPwd) {
        e.preventDefault();
        alertBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation mr-2"></i> New passwords do not match';
        alertBox.classList.remove('hidden');
        return;
    }
    
    if (newPwd.length < 6) {
        e.preventDefault();
        alertBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation mr-2"></i> Password must be at least 6 characters long';
        alertBox.classList.remove('hidden');
        return;
    }
    
    alertBox.classList.add('hidden');
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
