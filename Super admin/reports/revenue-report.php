<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$startDate = $_GET['start_date'] ?? date('Y-m-01'); // Default to start of this month
$endDate = $_GET['end_date'] ?? date('Y-m-t'); // Default to end of this month

$transactions = [];
$totalRevenue = 0;

try {
    $query = "SELECT sub.*, sch.school_name, p.plan_name 
              FROM subscriptions sub 
              LEFT JOIN schools sch ON sub.school_id = sch.id 
              LEFT JOIN plans p ON sub.plan_id = p.id 
              WHERE sub.amount > 0 AND DATE(sub.created_at) >= :start_date AND DATE(sub.created_at) <= :end_date
              ORDER BY sub.created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':start_date', $startDate);
    $stmt->bindParam(':end_date', $endDate);
    $stmt->execute();
    
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($transactions as $t) {
        $totalRevenue += $t['amount'];
    }
} catch (PDOException $e) {
    $error = "Error fetching revenue data: " . $e->getMessage();
}

$pageTitle = 'Revenue Report - ShalaHub';
$page = 'reports'; 
$topbarTitle = 'Revenue Report';
$breadcrumbs = [
    ['name' => 'Reports', 'url' => ''],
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
                    <h3 class="text-2xl font-bold text-gray-900">Revenue Report</h3>
                    <p class="text-sm text-gray-500 mt-1">Detailed revenue by date range</p>
                </div>
                <div class="mt-4 md:mt-0 flex space-x-3">
                    <button onclick="window.print()" class="bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-print mr-2"></i> Print
                    </button>
                    <a href="export-excel.php?type=revenue&start_date=<?php echo $startDate; ?>&end_date=<?php echo $endDate; ?>" class="bg-gray-900 hover:bg-black text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-download mr-2"></i> Export CSV
                    </a>
                </div>
            </div>

            <!-- Filter Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
                <form method="GET" action="revenue-report.php" class="flex flex-col md:flex-row items-end gap-4">
                    <div class="flex-1 w-full">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Start Date</label>
                        <input type="date" name="start_date" value="<?php echo htmlspecialchars($startDate); ?>" class="w-full bg-gray-50 border border-gray-200 text-gray-800 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
                    </div>
                    <div class="flex-1 w-full">
                        <label class="block text-xs font-bold text-gray-700 mb-1">End Date</label>
                        <input type="date" name="end_date" value="<?php echo htmlspecialchars($endDate); ?>" class="w-full bg-gray-50 border border-gray-200 text-gray-800 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
                    </div>
                    <div class="w-full md:w-auto">
                        <button type="submit" class="w-full md:w-auto bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 px-6 rounded-lg transition-colors">
                            Filter
                        </button>
                    </div>
                </form>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm">
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Total Period Revenue</p>
                    <h4 class="text-3xl font-black text-emerald-600">₹<?php echo number_format($totalRevenue, 2); ?></h4>
                </div>
                <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm">
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Total Transactions</p>
                    <h4 class="text-3xl font-black text-blue-600"><?php echo count($transactions); ?></h4>
                </div>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100 text-gray-500 text-xs font-semibold uppercase tracking-wider">
                                <th class="px-6 py-4">Transaction ID</th>
                                <th class="px-6 py-4">School</th>
                                <th class="px-6 py-4">Plan</th>
                                <th class="px-6 py-4">Amount</th>
                                <th class="px-6 py-4">Date</th>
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
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                        <p class="text-sm font-medium">No transactions found for this period.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
