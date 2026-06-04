<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$transactions = [];
$totalRevenue = 0;

try {
    // Fetch all subscription payments (assuming amount is stored in subscriptions)
    $query = "SELECT sub.*, sch.school_name, p.plan_name 
              FROM subscriptions sub 
              LEFT JOIN schools sch ON sub.school_id = sch.id 
              LEFT JOIN plans p ON sub.plan_id = p.id 
              WHERE sub.amount > 0 
              ORDER BY sub.created_at DESC";
    $stmt = $conn->query($query);
    if($stmt) {
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach($transactions as $t) {
            $totalRevenue += $t['amount'];
        }
    }
} catch (PDOException $e) {
    $error = "Error fetching revenue data: " . $e->getMessage();
}

$pageTitle = 'Revenue Overview - ShalaHub';
$page = 'revenue'; // Set page for active sidebar highlight
$topbarTitle = 'Revenue';
$breadcrumbs = [
    ['name' => 'Revenue', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 md:p-8">
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <div>
                    <h3 class="text-2xl font-bold text-gray-900">Revenue Overview</h3>
                    <p class="text-sm text-gray-500 mt-1">Track all your subscription payments</p>
                </div>
                <div class="mt-4 md:mt-0 flex space-x-3">
                    <a href="monthly.php" class="bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow-sm">
                        Monthly
                    </a>
                    <a href="yearly.php" class="bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow-sm">
                        Yearly
                    </a>
                    <a href="export.php" class="bg-gray-900 hover:bg-black text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-download mr-2"></i> Export
                    </a>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
                <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                    <h4 class="text-lg font-bold text-gray-800">Total Revenue Collected</h4>
                    <span class="text-2xl font-black text-emerald-600">₹<?php echo number_format($totalRevenue, 2); ?></span>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-white border-b border-gray-100 text-gray-500 text-xs font-semibold uppercase tracking-wider">
                                <th class="px-6 py-4">Transaction ID</th>
                                <th class="px-6 py-4">School</th>
                                <th class="px-6 py-4">Plan</th>
                                <th class="px-6 py-4">Amount</th>
                                <th class="px-6 py-4">Date</th>
                                <th class="px-6 py-4 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <?php if (count($transactions) > 0): ?>
                                <?php foreach ($transactions as $t): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-6 py-4 font-mono font-medium text-gray-600">
                                            #TRX-<?php echo str_pad($t['id'], 6, '0', STR_PAD_LEFT); ?>
                                        </td>
                                        <td class="px-6 py-4 font-bold text-gray-800">
                                            <?php echo htmlspecialchars($t['school_name'] ?? 'Unknown'); ?>
                                        </td>
                                        <td class="px-6 py-4 text-gray-600">
                                            <?php echo htmlspecialchars($t['plan_name'] ?? 'Custom'); ?>
                                        </td>
                                        <td class="px-6 py-4 font-bold text-gray-900">
                                            ₹<?php echo number_format($t['amount'], 2); ?>
                                        </td>
                                        <td class="px-6 py-4 text-gray-500 text-xs font-medium">
                                            <?php echo date('d M Y, h:i A', strtotime($t['created_at'])); ?>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-[10px] font-bold bg-green-50 text-green-700 border border-green-200 uppercase tracking-wider">
                                                Paid
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                                        <i class="fa-solid fa-receipt text-3xl mb-3 text-gray-300"></i>
                                        <p class="text-sm font-medium">No transactions found.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
