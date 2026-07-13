<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}
$partner_id = $_GET['id'];

$database = new Database();
$conn = $database->getConnection();

// Fetch Partner Details
$partner = null;
try {
    $stmt = $conn->prepare("
        SELECT p.*, u.name, u.email, pl.name as level_name, pl.commission_percent, pl.target_schools 
        FROM partners p 
        JOIN users u ON p.user_id = u.id 
        LEFT JOIN partner_levels pl ON p.level_id = pl.id 
        WHERE p.id = :id AND p.deleted_at IS NULL
    ");
    $stmt->execute([':id' => $partner_id]);
    $partner = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e) {}

if (!$partner) {
    header("Location: index.php");
    exit;
}

// Fetch Wallet Balance
$wallet_balance = $partner['wallet_balance'] ?? 0;

// Fetch Schools count (Dummy for now as schools table link isn't fully built)
$total_schools = 0; 
$total_commission = $conn->query("SELECT COALESCE(SUM(amount), 0) FROM partner_commissions WHERE partner_id = " . $partner['id'] . " AND status = 'paid'")->fetchColumn() ?: 0;

$pageTitle = 'Partner Profile - SchoolOS';
$page = 'partners';
$topbarTitle = 'Partner Profile';
$breadcrumbs = [
    ['name' => 'Partners', 'url' => 'index.php'],
    ['name' => htmlspecialchars($partner['partner_id']), 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    
    <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

    <?php if(isset($_SESSION['success'])): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <p><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
        </div>
    <?php endif; ?>

    <div class="flex flex-col md:flex-row gap-6 max-w-7xl mx-auto">
        <!-- Left Sidebar: Profile Card -->
        <div class="w-full md:w-1/3 lg:w-1/4 space-y-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden text-center">
                <div class="bg-slate-900 h-24"></div>
                <div class="px-6 pb-6 relative">
                    <div class="w-24 h-24 mx-auto -mt-12 mb-4 rounded-full border-4 border-white shadow-md bg-gray-100 overflow-hidden flex items-center justify-center">
                        <?php 
                        $initialsUrl = 'https://ui-avatars.com/api/?name=' . urlencode($partner['name']) . '&background=random&color=fff';
                        if($partner['profile_photo']): ?>
                            <img src="/schoolos/uploads/partners/<?php echo htmlspecialchars($partner['profile_photo']); ?>" onerror="this.onerror=null;this.src='<?php echo $initialsUrl; ?>';" class="w-full h-full object-cover">
                        <?php else: ?>
                            <img src="<?php echo $initialsUrl; ?>" class="w-full h-full object-cover">
                        <?php endif; ?>
                    </div>
                    <h2 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($partner['name']); ?></h2>
                    <p class="text-sm font-semibold text-indigo-600 mb-1"><?php echo htmlspecialchars($partner['partner_id']); ?></p>
                    
                    <div class="mt-2">
                        <?php
                            $statusClass = 'bg-gray-100 text-gray-800';
                            if($partner['status'] == 'active') $statusClass = 'bg-green-100 text-green-800';
                            if($partner['status'] == 'inactive') $statusClass = 'bg-red-100 text-red-800';
                            if($partner['status'] == 'suspended') $statusClass = 'bg-orange-100 text-orange-800';
                        ?>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase <?php echo $statusClass; ?>">
                            <?php echo ucfirst($partner['status']); ?>
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-4 mt-6 pt-6 border-t border-gray-100">
                        <div>
                            <p class="text-xs text-gray-500 uppercase font-bold tracking-wider">Level</p>
                            <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($partner['level_name']); ?></p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase font-bold tracking-wider">Comm.</p>
                            <p class="text-sm font-semibold text-gray-800"><?php echo number_format($partner['commission_percent'], 0); ?>%</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h3 class="font-bold text-gray-800 text-sm uppercase tracking-wider">Quick Actions</h3>
                </div>
                <div class="p-2 flex flex-col space-y-1">
                    <a href="edit.php?id=<?php echo $partner['id']; ?>" class="px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-indigo-600 rounded-lg flex items-center transition-colors">
                        <i class="fa-solid fa-pen-to-square w-6 text-center text-gray-400"></i> Edit Profile
                    </a>
                    
                    <form action="controller.php" method="POST" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="partner_id" value="<?php echo $partner['id']; ?>">
                        <input type="hidden" name="new_status" value="<?php echo $partner['status'] === 'active' ? 'suspended' : 'active'; ?>">
                        <button type="submit" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-orange-600 rounded-lg flex items-center transition-colors">
                            <i class="fa-solid fa-power-off w-6 text-center text-gray-400"></i> 
                            <?php echo $partner['status'] === 'active' ? 'Suspend Account' : 'Activate Account'; ?>
                        </button>
                    </form>

                    <form action="controller.php" method="POST" class="m-0" onsubmit="return confirm('Are you sure you want to reset password? An email will be sent.');">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="action" value="reset_password">
                        <input type="hidden" name="partner_id" value="<?php echo $partner['id']; ?>">
                        <button type="submit" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-blue-600 rounded-lg flex items-center transition-colors">
                            <i class="fa-solid fa-key w-6 text-center text-gray-400"></i> Reset Password
                        </button>
                    </form>

                    <form action="controller.php" method="POST" class="m-0 mt-4 border-t border-gray-100 pt-2" onsubmit="return confirm('Are you sure you want to soft delete this partner?');">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="action" value="soft_delete">
                        <input type="hidden" name="partner_id" value="<?php echo $partner['id']; ?>">
                        <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 rounded-lg flex items-center transition-colors">
                            <i class="fa-solid fa-trash w-6 text-center text-red-400"></i> Delete Partner
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Side: Details Tabs -->
        <div class="w-full md:w-2/3 lg:w-3/4">
            <!-- Stats Row -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 flex items-center">
                    <div class="w-12 h-12 rounded-lg bg-emerald-50 text-emerald-500 flex items-center justify-center text-xl mr-4">
                        <i class="fa-solid fa-school"></i>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Total Schools</p>
                        <h3 class="text-xl font-extrabold text-gray-800"><?php echo $total_schools; ?></h3>
                    </div>
                </div>
                <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 flex items-center">
                    <div class="w-12 h-12 rounded-lg bg-indigo-50 text-indigo-500 flex items-center justify-center text-xl mr-4">
                        <i class="fa-solid fa-wallet"></i>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Wallet Balance</p>
                        <h3 class="text-xl font-extrabold text-gray-800">₹<?php echo $wallet_balance; ?></h3>
                    </div>
                </div>
                <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 flex items-center">
                    <div class="w-12 h-12 rounded-lg bg-amber-50 text-amber-500 flex items-center justify-center text-xl mr-4">
                        <i class="fa-solid fa-money-bill-trend-up"></i>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Total Commission</p>
                        <h3 class="text-xl font-extrabold text-gray-800">₹<?php echo $total_commission; ?></h3>
                    </div>
                </div>
            </div>

            <!-- Details Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="border-b border-gray-100 bg-gray-50 flex overflow-x-auto">
                    <button class="px-6 py-4 text-sm font-bold text-indigo-600 border-b-2 border-indigo-600 focus:outline-none whitespace-nowrap">Personal Info</button>
                    <button class="px-6 py-4 text-sm font-bold text-gray-500 border-b-2 border-transparent hover:text-gray-700 focus:outline-none whitespace-nowrap">Business & KYC</button>
                    <button class="px-6 py-4 text-sm font-bold text-gray-500 border-b-2 border-transparent hover:text-gray-700 focus:outline-none whitespace-nowrap">Bank Details</button>
                </div>
                
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8">
                        <div>
                            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Email Address</p>
                            <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($partner['email']); ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Mobile Number</p>
                            <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($partner['mobile']); ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Alternative Mobile</p>
                            <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($partner['alt_mobile'] ?: 'N/A'); ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Gender / DOB</p>
                            <p class="text-sm font-medium text-gray-800">
                                <?php echo htmlspecialchars($partner['gender'] ?: '-'); ?> / 
                                <?php echo $partner['dob'] ? date('d M Y', strtotime($partner['dob'])) : '-'; ?>
                            </p>
                        </div>
                        <div class="col-span-2 pt-4 border-t border-gray-100">
                            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Full Address</p>
                            <p class="text-sm font-medium text-gray-800">
                                <?php echo htmlspecialchars($partner['address'] ?: 'No address provided'); ?><br>
                                <?php echo htmlspecialchars($partner['city']); ?>, <?php echo htmlspecialchars($partner['state']); ?> - <?php echo htmlspecialchars($partner['pin_code']); ?><br>
                                <?php echo htmlspecialchars($partner['country']); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
