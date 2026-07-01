<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$subscriptions = [];
try {
    // Join schools to get school_name
    $query = "SELECT sub.*, sch.school_name 
              FROM subscriptions sub 
              LEFT JOIN schools sch ON sub.school_id = sch.id 
              ORDER BY sub.id DESC";
    $stmt = $conn->query($query);
    if($stmt) $subscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching subscriptions: " . $e->getMessage();
}

$pageTitle = 'Manage Subscriptions - SchoolOS';
$page = 'subscriptions';
$topbarTitle = 'Manage Subscriptions';
$breadcrumbs = [
    ['name' => 'Subscriptions', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <!-- Main Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
            
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
            <?php if(isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                </div>
            <?php endif; ?>

            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-800">All Subscriptions</h3>
                <a href="create.php" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2 px-4 rounded-lg shadow-md transition-colors flex items-center">
                    <i class="fa-solid fa-plus mr-2"></i> Add Subscription
                </a>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-200 text-gray-500 text-sm font-semibold uppercase tracking-wider">
                                <th class="px-6 py-4">School</th>
                                <th class="px-6 py-4">Plan Name</th>
                                <th class="px-6 py-4 text-center">Dates</th>
                                <th class="px-6 py-4 text-right">Amount</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (count($subscriptions) > 0): ?>
                                <?php foreach ($subscriptions as $sub): ?>
                                    <tr class="table-row-hover transition-colors">
                                        <td class="px-6 py-4 font-bold text-gray-800">
                                            <?php echo htmlspecialchars($sub['school_name'] ?? 'Unknown School'); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm font-medium text-emerald-600">
                                            <i class="fa-solid fa-tag text-emerald-400 mr-1"></i> <?php echo htmlspecialchars($sub['plan_name']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <p class="text-xs text-gray-500">Start: <?php echo date('d M Y', strtotime($sub['start_date'])); ?></p>
                                            <p class="text-xs font-semibold text-gray-700 mt-1">End: <?php echo date('d M Y', strtotime($sub['end_date'])); ?></p>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <div class="font-bold text-gray-800">₹<?php echo number_format($sub['amount'], 2); ?></div>
                                            <div class="mt-1">
                                                <?php if(($sub['gateway_name'] ?? 'offline') == 'razorpay'): ?>
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800 uppercase tracking-wider">
                                                        <i class="fa-brands fa-cc-amazon-pay mr-1"></i> Razorpay
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-gray-100 text-gray-600 uppercase tracking-wider">
                                                        <i class="fa-solid fa-money-bill mr-1"></i> Offline
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <?php if ($sub['status'] == 'active'): ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                    Active
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-800">
                                                    Expired
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-right text-sm font-medium">
                                            <a href="renew.php?id=<?php echo $sub['id']; ?>" class="text-emerald-600 hover:text-emerald-900 mx-1 bg-emerald-50 hover:bg-emerald-100 p-2 rounded-lg transition-colors" title="Renew">
                                                <i class="fa-solid fa-rotate-right"></i>
                                            </a>
                                            <?php if ($sub['status'] == 'active'): ?>
                                                <a href="expired.php?id=<?php echo $sub['id']; ?>" class="text-red-600 hover:text-red-900 mx-1 bg-red-50 hover:bg-red-100 p-2 rounded-lg transition-colors" title="Cancel / Expire" onclick="return confirm('Are you sure you want to expire this subscription?');">
                                                    <i class="fa-solid fa-ban"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                                        <i class="fa-solid fa-file-invoice text-4xl mb-3 text-gray-300"></i>
                                        <p class="text-lg">No subscriptions found.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
