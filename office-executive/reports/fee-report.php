<?php
$page = 'reports';
$pageTitle = 'Fee Collection Report - Schoolos';
$topbarTitle = 'Fee Report';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

$total_collected = 0;
$payment_modes = [];
$daily_collections = [];
$recent_payments = [];

if ($conn) {
    try {
        // Total collected in date range
        $stmt = $conn->prepare("SELECT COALESCE(SUM(fp.amount), 0) as total 
            FROM fee_payments fp JOIN students s ON fp.student_id = s.id 
            WHERE s.school_id = :sid AND fp.payment_date BETWEEN :d1 AND :d2");
        $stmt->execute([':sid' => $school_id, ':d1' => $date_from, ':d2' => $date_to]);
        $total_collected = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // By payment mode
        $stmt = $conn->prepare("SELECT fp.payment_mode, COALESCE(SUM(fp.amount), 0) as total, COUNT(*) as cnt
            FROM fee_payments fp JOIN students s ON fp.student_id = s.id 
            WHERE s.school_id = :sid AND fp.payment_date BETWEEN :d1 AND :d2 
            GROUP BY fp.payment_mode ORDER BY total DESC");
        $stmt->execute([':sid' => $school_id, ':d1' => $date_from, ':d2' => $date_to]);
        $payment_modes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Daily collection trend
        $stmt = $conn->prepare("SELECT fp.payment_date, COALESCE(SUM(fp.amount), 0) as total 
            FROM fee_payments fp JOIN students s ON fp.student_id = s.id 
            WHERE s.school_id = :sid AND fp.payment_date BETWEEN :d1 AND :d2 
            GROUP BY fp.payment_date ORDER BY fp.payment_date ASC");
        $stmt->execute([':sid' => $school_id, ':d1' => $date_from, ':d2' => $date_to]);
        $daily_collections = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Recent payments
        $stmt = $conn->prepare("SELECT fp.*, s.first_name, s.last_name, c.class_name 
            FROM fee_payments fp 
            JOIN students s ON fp.student_id = s.id 
            LEFT JOIN classes c ON s.class_id = c.id
            WHERE s.school_id = :sid AND fp.payment_date BETWEEN :d1 AND :d2 
            ORDER BY fp.id DESC LIMIT 50");
        $stmt->execute([':sid' => $school_id, ':d1' => $date_from, ':d2' => $date_to]);
        $recent_payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {}
}

$mode_colors = ['Cash' => 'emerald', 'UPI' => 'indigo', 'Card' => 'amber', 'Bank Transfer' => 'sky', 'Cheque' => 'purple', 'Online' => 'rose'];
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto fade-up">

        <div class="mb-6">
            <a href="index.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Reports</a>
            <h1 class="text-2xl font-bold text-gray-900">Fee Collection Report</h1>
            <p class="text-sm text-gray-500 mt-1">Total collections, payment mode breakdown, and daily trends.</p>
        </div>

        <!-- Date Filter -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-8">
            <form method="GET" class="flex flex-col md:flex-row gap-5 items-end">
                <div class="flex-1">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">From Date</label>
                    <input type="date" name="date_from" value="<?php echo $date_from; ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div class="flex-1">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">To Date</label>
                    <input type="date" name="date_to" value="<?php echo $date_to; ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div>
                    <button type="submit" class="bg-gray-800 text-white px-8 py-2.5 rounded-xl text-sm font-semibold hover:bg-gray-900 transition-colors shadow-sm">
                        <i class="fa-solid fa-filter mr-2"></i> Apply
                    </button>
                </div>
            </form>
        </div>

        <!-- Summary -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-8">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Collected</p>
                <p class="text-3xl font-extrabold text-emerald-600 mt-1">₹<?php echo number_format($total_collected, 2); ?></p>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Transactions</p>
                <p class="text-3xl font-extrabold text-gray-900 mt-1"><?php echo count($recent_payments); ?></p>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Avg. Per Transaction</p>
                <p class="text-3xl font-extrabold text-indigo-600 mt-1">₹<?php echo (count($recent_payments) > 0) ? number_format($total_collected / count($recent_payments), 2) : '0.00'; ?></p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Payment Mode Breakdown -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                    <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-chart-pie text-amber-500 mr-2"></i> By Payment Mode</h3>
                </div>
                <div class="p-6">
                    <?php if (empty($payment_modes)): ?>
                        <p class="text-center text-gray-400 py-4">No transactions in this period.</p>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($payment_modes as $pm): ?>
                            <?php $color = $mode_colors[$pm['payment_mode']] ?? 'gray'; ?>
                            <?php $pct = ($total_collected > 0) ? round(($pm['total'] / $total_collected) * 100) : 0; ?>
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <span class="text-sm font-semibold text-gray-700"><?php echo htmlspecialchars($pm['payment_mode']); ?></span>
                                    <span class="text-sm font-bold text-gray-900">₹<?php echo number_format($pm['total'], 2); ?> <span class="text-xs text-gray-400">(<?php echo $pm['cnt']; ?> txns)</span></span>
                                </div>
                                <div class="w-full bg-gray-100 rounded-full h-3 overflow-hidden">
                                    <div class="h-full bg-<?php echo $color; ?>-500 rounded-full transition-all duration-500" style="width: <?php echo max(2, $pct); ?>%"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Daily Collection Trend -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                    <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-chart-line text-sky-500 mr-2"></i> Daily Collection Trend</h3>
                </div>
                <div class="p-6">
                    <?php if (empty($daily_collections)): ?>
                        <p class="text-center text-gray-400 py-4">No daily data available.</p>
                    <?php else: ?>
                        <?php $max_daily = max(array_column($daily_collections, 'total')); ?>
                        <div class="flex items-end gap-1.5 h-40">
                            <?php foreach ($daily_collections as $dc): ?>
                            <?php $bar_h = ($max_daily > 0) ? round(($dc['total'] / $max_daily) * 100) : 0; ?>
                            <div class="flex-1 flex flex-col items-center group relative">
                                <div class="absolute -top-7 left-1/2 -translate-x-1/2 bg-gray-800 text-white text-[10px] px-2 py-0.5 rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap z-10">
                                    ₹<?php echo number_format($dc['total']); ?>
                                </div>
                                <div class="w-full bg-gradient-to-t from-indigo-500 to-indigo-400 rounded-t transition-all duration-300 hover:from-indigo-600 hover:to-indigo-500 cursor-pointer" style="height: <?php echo max(4, $bar_h); ?>%"></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="flex gap-1.5 mt-1.5">
                            <?php foreach ($daily_collections as $dc): ?>
                            <div class="flex-1 text-center text-[9px] text-gray-400 font-semibold"><?php echo date('d', strtotime($dc['payment_date'])); ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Payments Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-receipt text-indigo-500 mr-2"></i> Transaction Details</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                            <th class="p-4">Receipt No</th>
                            <th class="p-4">Date</th>
                            <th class="p-4">Student</th>
                            <th class="p-4">Class</th>
                            <th class="p-4">Amount</th>
                            <th class="p-4">Mode</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($recent_payments)): ?>
                            <tr><td colspan="6" class="p-8 text-center text-gray-400"><p>No transactions in this period.</p></td></tr>
                        <?php else: ?>
                            <?php foreach ($recent_payments as $p): ?>
                            <tr class="hover:bg-gray-50/50 transition-colors">
                                <td class="p-4 text-sm font-mono font-semibold text-gray-900"><?php echo htmlspecialchars($p['receipt_no']); ?></td>
                                <td class="p-4 text-sm text-gray-500"><?php echo date('d M, Y', strtotime($p['payment_date'])); ?></td>
                                <td class="p-4 font-medium text-gray-900"><?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name']); ?></td>
                                <td class="p-4 text-sm text-gray-500"><?php echo htmlspecialchars($p['class_name'] ?? '-'); ?></td>
                                <td class="p-4 font-bold text-emerald-600">₹<?php echo number_format($p['amount'], 2); ?></td>
                                <td class="p-4 text-sm text-gray-600"><?php echo htmlspecialchars($p['payment_mode']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
