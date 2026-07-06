<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Fetch Settings
$stmt = $conn->query("SELECT * FROM partner_commission_settings LIMIT 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$settings) {
    // Fallback if migration missed it
    $settings = ['auto_approve' => 0, 'default_tds_percent' => 5.00, 'minimum_payout' => 1000.00];
}

$stmtSys = $conn->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('razorpay_key', 'razorpay_secret', 'razorpay_status')");
$sys_settings = [];
while ($row = $stmtSys->fetch(PDO::FETCH_ASSOC)) {
    $sys_settings[$row['setting_key']] = $row['setting_value'];
}

$pageTitle = 'Finance Settings - SchoolOS';
$page = 'partner_settings';
$topbarTitle = 'Commission Settings';
$breadcrumbs = [
    ['name' => 'Partners', 'url' => 'index.php'],
    ['name' => 'Settings', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6 md:p-8">
    <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

    <div class="mb-6">
        <h2 class="text-2xl font-bold text-slate-800">Finance & Commission Settings</h2>
        <p class="text-slate-500 text-sm mt-1">Configure global rules for partner payouts and taxes.</p>
    </div>

    <?php if(isset($_SESSION['success'])): ?>
        <div class="bg-emerald-100 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded shadow-sm flex justify-between items-center">
            <p><i class="fa-solid fa-circle-check mr-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
        </div>
    <?php endif; ?>

    <div class="max-w-3xl">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <form action="CommissionController.php" method="POST" class="p-8">
                <input type="hidden" name="action" value="update_settings">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                
                <!-- Auto Approve Toggle -->
                <div class="mb-8 border-b border-slate-100 pb-8">
                    <div class="flex items-start justify-between">
                        <div>
                            <h4 class="text-base font-bold text-slate-800 mb-1">Auto Approval Pipeline</h4>
                            <p class="text-sm text-slate-500 max-w-xl">If enabled, commissions are instantly marked as 'Approved' and added to the Partner's Wallet immediately after a successful subscription conversion.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer mt-1">
                            <input type="checkbox" name="auto_approve" value="1" class="sr-only peer" <?php echo $settings['auto_approve'] ? 'checked' : ''; ?>>
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                        </label>
                    </div>
                    <?php if(!$settings['auto_approve']): ?>
                        <div class="mt-4 bg-amber-50 text-amber-700 p-3 rounded-lg text-sm flex items-start border border-amber-100">
                            <i class="fa-solid fa-triangle-exclamation mt-0.5 mr-2"></i>
                            <p>Currently set to <strong>Manual</strong>. All new commissions will be placed in 'Pending' status and require Finance Manager approval.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Tax Settings -->
                <div class="mb-8 border-b border-slate-100 pb-8 grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div>
                        <h4 class="text-base font-bold text-slate-800 mb-1">TDS Deduction (%)</h4>
                        <p class="text-xs text-slate-500 mb-3">Tax deducted at source before crediting the wallet.</p>
                        <div class="relative">
                            <input type="number" step="0.01" name="default_tds_percent" value="<?php echo floatval($settings['default_tds_percent']); ?>" class="w-full pl-4 pr-10 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 outline-none text-slate-700 font-bold bg-slate-50">
                            <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                                <span class="text-slate-400 font-bold">%</span>
                            </div>
                        </div>
                    </div>
                    <div>
                        <h4 class="text-base font-bold text-slate-800 mb-1">Minimum Payout (₹)</h4>
                        <p class="text-xs text-slate-500 mb-3">Minimum wallet balance required for withdrawal.</p>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <span class="text-slate-400 font-bold">₹</span>
                            </div>
                            <input type="number" step="0.01" name="minimum_payout" value="<?php echo floatval($settings['minimum_payout']); ?>" class="w-full pl-8 pr-4 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 outline-none text-slate-700 font-bold bg-slate-50">
                        </div>
                    </div>
                </div>

                <!-- Razorpay Integration -->
                <div class="mb-8 border-b border-slate-100 pb-8">
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <h4 class="text-base font-bold text-slate-800 mb-1">Razorpay Integration</h4>
                            <p class="text-sm text-slate-500 max-w-xl">Enable automatic direct payouts to partners via Razorpay.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer mt-1">
                            <input type="checkbox" name="razorpay_status" value="active" class="sr-only peer" <?php echo ($sys_settings['razorpay_status'] ?? '') === 'active' ? 'checked' : ''; ?>>
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-500"></div>
                        </label>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Razorpay Key ID</label>
                            <input type="text" name="razorpay_key" value="<?php echo htmlspecialchars($sys_settings['razorpay_key'] ?? ''); ?>" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 outline-none text-slate-700 font-mono bg-slate-50">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Razorpay Key Secret</label>
                            <input type="password" name="razorpay_secret" value="***********************" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 outline-none text-slate-700 font-mono bg-slate-50 text-xs tracking-widest" placeholder="Leave unchanged to keep current secret">
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="bg-gradient-to-r from-sky-500 to-indigo-600 hover:from-sky-600 hover:to-indigo-700 text-white px-8 py-3 rounded-xl font-bold shadow-lg shadow-sky-200 hover:shadow-xl transition-all hover:-translate-y-0.5">
                        <i class="fa-solid fa-floppy-disk mr-2"></i> Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
