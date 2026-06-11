<?php
$page = 'finance_reports';
$pageTitle = 'Financial Reports - Shalahub';
$topbarTitle = 'Financial Reporting & Analytics';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$database = new Database();
$conn = $database->getConnection();

$report_type = $_GET['report_type'] ?? 'profit_loss';
$from_date = $_GET['from_date'] ?? date('Y-m-01'); // First day of current month
$to_date = $_GET['to_date'] ?? date('Y-m-d'); // Today

$data = [];
$totals = ['income' => 0, 'expense' => 0, 'salary' => 0, 'net' => 0];

if ($report_type == 'income') {
    $stmt = $conn->prepare("SELECT i.date, i.title, i.amount, c.name as category FROM income_transactions i LEFT JOIN income_categories c ON i.category_id = c.id WHERE i.school_id = :sid AND i.date BETWEEN :fdate AND :tdate ORDER BY i.date ASC");
    $stmt->execute([':sid' => $school_id, ':fdate' => $from_date, ':tdate' => $to_date]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($data as $row) $totals['income'] += $row['amount'];
} 
elseif ($report_type == 'expense') {
    $stmt = $conn->prepare("SELECT e.date, e.title, e.amount, c.name as category, e.status FROM expense_transactions e LEFT JOIN expense_categories c ON e.category_id = c.id WHERE e.school_id = :sid AND e.date BETWEEN :fdate AND :tdate ORDER BY e.date ASC");
    $stmt->execute([':sid' => $school_id, ':fdate' => $from_date, ':tdate' => $to_date]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($data as $row) {
        if ($row['status'] == 'approved') $totals['expense'] += $row['amount'];
    }
}
elseif ($report_type == 'salary') {
    $stmt = $conn->prepare("SELECT s.payment_date as date, CONCAT('Salary: ', u.name) as title, s.net_salary as amount, 'Salary' as category FROM salary_payments s JOIN users u ON s.employee_user_id = u.id WHERE s.school_id = :sid AND s.payment_date BETWEEN :fdate AND :tdate AND s.status = 'paid' ORDER BY s.payment_date ASC");
    $stmt->execute([':sid' => $school_id, ':fdate' => $from_date, ':tdate' => $to_date]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($data as $row) $totals['salary'] += $row['amount'];
}
elseif ($report_type == 'profit_loss') {
    // Get aggregated income
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) FROM income_transactions WHERE school_id = :sid AND date BETWEEN :fdate AND :tdate");
    $stmt->execute([':sid' => $school_id, ':fdate' => $from_date, ':tdate' => $to_date]);
    $totals['income'] = $stmt->fetchColumn();

    // Get aggregated expense
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) FROM expense_transactions WHERE school_id = :sid AND date BETWEEN :fdate AND :tdate AND status = 'approved'");
    $stmt->execute([':sid' => $school_id, ':fdate' => $from_date, ':tdate' => $to_date]);
    $totals['expense'] = $stmt->fetchColumn();

    // Get aggregated salary
    $stmt = $conn->prepare("SELECT COALESCE(SUM(net_salary), 0) FROM salary_payments WHERE school_id = :sid AND payment_date BETWEEN :fdate AND :tdate AND status = 'paid'");
    $stmt->execute([':sid' => $school_id, ':fdate' => $from_date, ':tdate' => $to_date]);
    $totals['salary'] = $stmt->fetchColumn();

    $totals['net'] = $totals['income'] - ($totals['expense'] + $totals['salary']);
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4 no-print">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Financial Reports</h1>
                <p class="text-sm text-gray-500 mt-1">Generate and print custom financial statements.</p>
            </div>
            <div class="flex gap-3">
                <a href="../dashboard.php" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg font-medium shadow-sm hover:bg-gray-50 transition-colors">
                    Back to Dashboard
                </a>
                <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium shadow-sm transition-colors flex items-center">
                    <i class="fa-solid fa-print mr-2"></i> Print Report
                </button>
            </div>
        </div>

        <!-- Filter Form (Hidden when printing) -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mb-8 no-print">
            <form action="" method="GET" class="flex flex-wrap gap-6 items-end">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Report Type</label>
                    <select name="report_type" class="px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                        <option value="profit_loss" <?php echo $report_type == 'profit_loss' ? 'selected' : ''; ?>>Profit & Loss Statement</option>
                        <option value="income" <?php echo $report_type == 'income' ? 'selected' : ''; ?>>Income Report</option>
                        <option value="expense" <?php echo $report_type == 'expense' ? 'selected' : ''; ?>>Expense Report</option>
                        <option value="salary" <?php echo $report_type == 'salary' ? 'selected' : ''; ?>>Salary Payout Report</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">From Date</label>
                    <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>" class="px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">To Date</label>
                    <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>" class="px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                </div>
                <div class="flex gap-3">
                    <button type="submit" class="bg-gray-900 text-white px-6 py-2 rounded-lg font-medium hover:bg-black transition-colors">
                        Generate Report
                    </button>
                </div>
            </form>
        </div>

        <!-- Printable Report Area -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 print:shadow-none print:border-none print:p-0">
            
            <!-- Report Header -->
            <div class="text-center mb-8 border-b pb-6">
                <h2 class="text-2xl font-bold text-gray-900 mb-2">
                    <?php 
                        if ($report_type == 'profit_loss') echo "Profit & Loss Statement";
                        elseif ($report_type == 'income') echo "Income Report (Avak)";
                        elseif ($report_type == 'expense') echo "Expense Report (Javak)";
                        elseif ($report_type == 'salary') echo "Salary Payout Report";
                    ?>
                </h2>
                <p class="text-gray-600">Period: <?php echo date('d M Y', strtotime($from_date)); ?> to <?php echo date('d M Y', strtotime($to_date)); ?></p>
            </div>

            <?php if ($report_type == 'profit_loss'): ?>
                <!-- Profit & Loss View -->
                <div class="max-w-2xl mx-auto">
                    <div class="space-y-4 text-lg">
                        <div class="flex justify-between p-4 bg-emerald-50 text-emerald-900 rounded-lg font-medium border border-emerald-100">
                            <span>Total Income (Avak)</span>
                            <span>₹<?php echo number_format($totals['income'], 2); ?></span>
                        </div>
                        <div class="flex justify-between p-4 bg-red-50 text-red-900 rounded-lg font-medium border border-red-100">
                            <span>Total Expenses (Javak)</span>
                            <span>- ₹<?php echo number_format($totals['expense'], 2); ?></span>
                        </div>
                        <div class="flex justify-between p-4 bg-orange-50 text-orange-900 rounded-lg font-medium border border-orange-100">
                            <span>Total Salary Paid</span>
                            <span>- ₹<?php echo number_format($totals['salary'], 2); ?></span>
                        </div>
                        
                        <div class="h-px bg-gray-300 my-6"></div>
                        
                        <div class="flex justify-between p-5 <?php echo $totals['net'] >= 0 ? 'bg-blue-600' : 'bg-red-600'; ?> text-white rounded-xl font-bold text-2xl shadow-lg">
                            <span>Net Balance / Profit</span>
                            <span>₹<?php echo number_format($totals['net'], 2); ?></span>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <!-- Transaction List View (Income, Expense, Salary) -->
                <div class="overflow-x-auto">`r`n<table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-100 border-b-2 border-gray-300 text-sm font-bold text-gray-700">
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Description</th>
                            <th class="px-4 py-3">Category</th>
                            <?php if ($report_type == 'expense'): ?>
                                <th class="px-4 py-3 text-center">Status</th>
                            <?php endif; ?>
                            <th class="px-4 py-3 text-right">Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm divide-y divide-gray-200">
                        <?php if (empty($data)): ?>
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-gray-500 italic">No records found for the selected period.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($data as $row): ?>
                                <tr>
                                    <td class="px-4 py-3"><?php echo date('d M Y', strtotime($row['date'])); ?></td>
                                    <td class="px-4 py-3 font-medium text-gray-800"><?php echo htmlspecialchars($row['title']); ?></td>
                                    <td class="px-4 py-3 text-gray-600"><?php echo htmlspecialchars($row['category']); ?></td>
                                    <?php if ($report_type == 'expense'): ?>
                                        <td class="px-4 py-3 text-center">
                                            <?php if ($row['status'] == 'approved'): ?>
                                                <span class="text-emerald-600 font-semibold text-xs"><i class="fa-solid fa-check"></i></span>
                                            <?php else: ?>
                                                <span class="text-orange-500 text-xs">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                    <td class="px-4 py-3 text-right font-bold text-gray-900">₹<?php echo number_format($row['amount'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <tfoot class="bg-gray-50 border-t-2 border-gray-300 font-bold text-lg">
                        <tr>
                            <td colspan="<?php echo $report_type == 'expense' ? '4' : '3'; ?>" class="px-4 py-4 text-right">Total:</td>
                            <td class="px-4 py-4 text-right <?php echo $report_type == 'income' ? 'text-emerald-600' : 'text-red-600'; ?>">
                                ₹<?php echo number_format($totals[$report_type], 2); ?>
                            </td>
                        </tr>
                    </tfoot>
                </table>`r`n</div>
            <?php endif; ?>
            
            <!-- Report Footer -->
            <div class="mt-16 text-center text-xs text-gray-400 hidden print:block">
                <p>Generated on <?php echo date('d M Y, h:i A'); ?> via ShalaHub</p>
                <p>This is a computer-generated report.</p>
            </div>

        </div>
    </div>
</main>

<style>
@media print {
    .no-print { display: none !important; }
    body { background: white; }
    main { padding: 0 !important; }
}
</style>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

