<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$monthlyRevenue = [];

try {
    $query = "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(amount) as total, COUNT(id) as trx_count 
              FROM subscriptions 
              WHERE amount > 0 
              GROUP BY month 
              ORDER BY month DESC";
    $stmt = $conn->query($query);
    if($stmt) {
        $monthlyRevenue = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $error = "Error fetching data: " . $e->getMessage();
}

$pageTitle = 'Monthly Revenue - ShalaHub';
$page = 'revenue'; 
$topbarTitle = 'Monthly Revenue';
$breadcrumbs = [
    ['name' => 'Revenue', 'url' => 'index.php'],
    ['name' => 'Monthly', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 md:p-8">
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <div>
                    <h3 class="text-2xl font-bold text-gray-900">Monthly Revenue</h3>
                    <p class="text-sm text-gray-500 mt-1">Aggregated revenue per month</p>
                </div>
                <div class="mt-4 md:mt-0 flex space-x-3">
                    <a href="index.php" class="bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow-sm">
                        All Transactions
                    </a>
                    <a href="yearly.php" class="bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow-sm">
                        Yearly
                    </a>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100 text-gray-500 text-xs font-semibold uppercase tracking-wider">
                                <th class="px-6 py-4">Month</th>
                                <th class="px-6 py-4">Transactions Count</th>
                                <th class="px-6 py-4">Total Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <?php if (count($monthlyRevenue) > 0): ?>
                                <?php foreach ($monthlyRevenue as $r): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-6 py-4 font-bold text-gray-800">
                                            <?php echo date('F Y', strtotime($r['month'] . '-01')); ?>
                                        </td>
                                        <td class="px-6 py-4 text-gray-600 font-medium">
                                            <?php echo $r['trx_count']; ?> Transactions
                                        </td>
                                        <td class="px-6 py-4 font-black text-emerald-600 text-lg">
                                            ₹<?php echo number_format($r['total'], 2); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="px-6 py-10 text-center text-gray-500">
                                        <p class="text-sm font-medium">No revenue data found.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
