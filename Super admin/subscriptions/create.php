<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Fetch schools for dropdown
$schools = [];
try {
    $stmt = $conn->query("SELECT id, school_name FROM schools WHERE status = 'active' ORDER BY school_name ASC");
    if($stmt) $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {}

// Fetch active plans for dropdown
$activePlans = [];
try {
    $stmt = $conn->query("SELECT plan_name, monthly_price, yearly_price FROM plans WHERE status = 'active' ORDER BY monthly_price ASC");
    if($stmt) $activePlans = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {}

$pageTitle = 'Add Subscription - ShalaHub';
$page = 'subscriptions';
$topbarTitle = 'Add Subscription';
$backUrl = 'index.php';
$breadcrumbs = [
    ['name' => 'Subscriptions', 'url' => 'index.php'],
    ['name' => 'Add New', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
            <?php if(isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                </div>
            <?php endif; ?>

            <div class="max-w-4xl mx-auto bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="bg-emerald-600 px-6 py-4">
                    <h3 class="text-lg font-bold text-white"><i class="fa-solid fa-file-invoice mr-2"></i>New Subscription Details</h3>
                </div>
                
                <form action="save.php" method="POST" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        <!-- Select School -->
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Select School <span class="text-red-500">*</span></label>
                            <select name="school_id" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none bg-white">
                                <option value="">-- Choose a School --</option>
                                <?php foreach($schools as $sch): ?>
                                    <option value="<?php echo $sch['id']; ?>"><?php echo htmlspecialchars($sch['school_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Plan Name -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Plan Name <span class="text-red-500">*</span></label>
                            <select name="plan_name" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none bg-white">
                                <option value="">-- Choose a Plan --</option>
                                <?php foreach($activePlans as $plan): ?>
                                    <option value="<?php echo htmlspecialchars($plan['plan_name']); ?>">
                                        <?php echo htmlspecialchars($plan['plan_name']); ?> 
                                        (₹<?php echo $plan['monthly_price']; ?>/mo)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Amount -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Amount (₹) <span class="text-red-500">*</span></label>
                            <input type="number" step="0.01" name="amount" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none" placeholder="e.g. 5000">
                        </div>

                        <!-- Start Date -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Start Date <span class="text-red-500">*</span></label>
                            <input type="date" name="start_date" value="<?php echo date('Y-m-d'); ?>" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none">
                        </div>

                        <!-- End Date -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">End Date <span class="text-red-500">*</span></label>
                            <input type="date" name="end_date" value="<?php echo date('Y-m-d', strtotime('+1 year')); ?>" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none">
                        </div>

                    </div>

                    <div class="mt-8 flex justify-end space-x-4 border-t border-gray-100 pt-6">
                        <a href="index.php" class="px-6 py-2 border border-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-50 transition-colors">Cancel</a>
                        <button type="submit" class="px-6 py-2 bg-emerald-600 text-white font-semibold rounded-lg hover:bg-emerald-700 shadow-md transition-colors flex items-center">
                            <i class="fa-solid fa-floppy-disk mr-2"></i> Create Subscription
                        </button>
                    </div>
                </form>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
