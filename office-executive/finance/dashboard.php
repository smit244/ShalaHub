<?php
$page = 'finance_dashboard';
$pageTitle = 'Finance Dashboard - Schoolos';
$topbarTitle = 'Expenses & Financial Management';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$database = new Database();
$conn = $database->getConnection();

// --- 1. Dashboard Widget Data ---
$currentMonth = date('m');
$currentYear = date('Y');
$today = date('Y-m-d');

// Today's Income
$stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM income_transactions WHERE school_id = :sid AND date = :today");
$stmt->execute([':sid' => $school_id, ':today' => $today]);
$todayIncome = $stmt->fetchColumn();

// Today's Expense
$stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM expense_transactions WHERE school_id = :sid AND date = :today AND status = 'approved'");
$stmt->execute([':sid' => $school_id, ':today' => $today]);
$todayExpense = $stmt->fetchColumn();

// Monthly Income
$stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM income_transactions WHERE school_id = :sid AND MONTH(date) = :m AND YEAR(date) = :y");
$stmt->execute([':sid' => $school_id, ':m' => $currentMonth, ':y' => $currentYear]);
$monthlyIncome = $stmt->fetchColumn();

// Monthly Expense
$stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM expense_transactions WHERE school_id = :sid AND MONTH(date) = :m AND YEAR(date) = :y AND status = 'approved'");
$stmt->execute([':sid' => $school_id, ':m' => $currentMonth, ':y' => $currentYear]);
$monthlyExpense = $stmt->fetchColumn();

// Total Salary Paid This Month
$stmt = $conn->prepare("SELECT COALESCE(SUM(net_salary), 0) as total FROM salary_payments WHERE school_id = :sid AND month = :m AND year = :y AND status = 'paid'");
$stmt->execute([':sid' => $school_id, ':m' => $currentMonth, ':y' => $currentYear]);
$monthlySalaryPaid = $stmt->fetchColumn();

// Net Balance (All time Income - All time Expenses - All time Salaries)
$stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) FROM income_transactions WHERE school_id = :sid");
$stmt->execute([':sid' => $school_id]);
$allTimeIncome = $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) FROM expense_transactions WHERE school_id = :sid AND status = 'approved'");
$stmt->execute([':sid' => $school_id]);
$allTimeExpense = $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COALESCE(SUM(net_salary), 0) FROM salary_payments WHERE school_id = :sid AND status = 'paid'");
$stmt->execute([':sid' => $school_id]);
$allTimeSalary = $stmt->fetchColumn();

$netBalance = $allTimeIncome - ($allTimeExpense + $allTimeSalary);


// --- 2. Recent Transactions (Combining Income & Expenses) ---
$recentTransactionsQuery = "
    SELECT id, 'Income' as type, amount, date, title, created_at FROM income_transactions WHERE school_id = :sid1
    UNION ALL
    SELECT id, 'Expense' as type, amount, date, title, created_at FROM expense_transactions WHERE school_id = :sid2 AND status = 'approved'
    ORDER BY created_at DESC LIMIT 6
";
$stmt = $conn->prepare($recentTransactionsQuery);
$stmt->execute([':sid1' => $school_id, ':sid2' => $school_id]);
$recentTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- 3. Chart Data (Last 6 Months Income vs Expense) ---
$chartData = [];
for ($i = 5; $i >= 0; $i--) {
    $m = date('m', strtotime("-$i months"));
    $y = date('Y', strtotime("-$i months"));
    $monthName = date('M', strtotime("-$i months"));
    
    // Income
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) FROM income_transactions WHERE school_id = :sid AND MONTH(date) = :m AND YEAR(date) = :y");
    $stmt->execute([':sid' => $school_id, ':m' => $m, ':y' => $y]);
    $inc = $stmt->fetchColumn();
    
    // Expense
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) FROM expense_transactions WHERE school_id = :sid AND MONTH(date) = :m AND YEAR(date) = :y AND status = 'approved'");
    $stmt->execute([':sid' => $school_id, ':m' => $m, ':y' => $y]);
    $exp = $stmt->fetchColumn();

    // Salary
    $stmt = $conn->prepare("SELECT COALESCE(SUM(net_salary), 0) FROM salary_payments WHERE school_id = :sid AND month = :m AND year = :y AND status = 'paid'");
    $stmt->execute([':sid' => $school_id, ':m' => $m, ':y' => $y]);
    $sal = $stmt->fetchColumn();

    $total_exp = $exp + $sal;

    $chartData[] = [
        'month' => $monthName,
        'income' => $inc,
        'expense' => $total_exp
    ];
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto">

        <!-- Header -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Financial Overview</h1>
                <p class="text-sm text-gray-500 mt-1">Manage all your school's income, expenses, and salaries.</p>
            </div>
            <div class="flex gap-3">
                <a href="income/create.php" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg font-medium shadow-sm transition-colors flex items-center text-sm">
                    <i class="fa-solid fa-plus mr-2"></i> Add Income
                </a>
                <a href="expenses/create.php" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-medium shadow-sm transition-colors flex items-center text-sm">
                    <i class="fa-solid fa-minus mr-2"></i> Add Expense
                </a>
            </div>
        </div>

        <!-- Metric Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Net Balance -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 relative overflow-hidden">
                <div class="absolute top-0 right-0 p-4 opacity-10">
                    <i class="fa-solid fa-vault text-6xl text-blue-500"></i>
                </div>
                <p class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Net Balance</p>
                <div class="flex items-end mt-2 gap-2">
                    <h2 class="text-3xl font-bold text-gray-900">₹<?php echo number_format($netBalance, 2); ?></h2>
                </div>
                <p class="text-xs text-gray-400 mt-2">All time total balance</p>
            </div>

            <!-- Monthly Income -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 relative overflow-hidden">
                <div class="absolute top-0 right-0 p-4 opacity-10">
                    <i class="fa-solid fa-arrow-trend-up text-6xl text-emerald-500"></i>
                </div>
                <p class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Monthly Income</p>
                <div class="flex items-end mt-2 gap-2">
                    <h2 class="text-3xl font-bold text-gray-900 text-emerald-600">₹<?php echo number_format($monthlyIncome, 2); ?></h2>
                </div>
                <div class="mt-2 text-xs text-gray-500 flex justify-between">
                    <span>Today: ₹<?php echo number_format($todayIncome, 2); ?></span>
                </div>
            </div>

            <!-- Monthly Expense -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 relative overflow-hidden">
                <div class="absolute top-0 right-0 p-4 opacity-10">
                    <i class="fa-solid fa-arrow-trend-down text-6xl text-red-500"></i>
                </div>
                <p class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Monthly Expenses</p>
                <div class="flex items-end mt-2 gap-2">
                    <h2 class="text-3xl font-bold text-gray-900 text-red-600">₹<?php echo number_format($monthlyExpense, 2); ?></h2>
                </div>
                <div class="mt-2 text-xs text-gray-500 flex justify-between">
                    <span>Today: ₹<?php echo number_format($todayExpense, 2); ?></span>
                </div>
            </div>

            <!-- Salary Paid -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 relative overflow-hidden">
                <div class="absolute top-0 right-0 p-4 opacity-10">
                    <i class="fa-solid fa-users text-6xl text-orange-500"></i>
                </div>
                <p class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Salaries Paid</p>
                <div class="flex items-end mt-2 gap-2">
                    <h2 class="text-3xl font-bold text-gray-900 text-orange-600">₹<?php echo number_format($monthlySalaryPaid, 2); ?></h2>
                </div>
                <p class="text-xs text-gray-400 mt-2">Current month</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Chart Area -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-lg font-bold text-gray-800">Income vs Expense (Last 6 Months)</h2>
                    <a href="reports/index.php" class="text-sm text-blue-600 hover:underline">Full Report</a>
                </div>
                <div class="relative h-72 w-full">
                    <canvas id="financeChart"></canvas>
                </div>
            </div>

            <!-- Recent Transactions -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-lg font-bold text-gray-800">Recent Transactions</h2>
                </div>
                
                <div class="space-y-4">
                    <?php if (empty($recentTransactions)): ?>
                        <div class="text-center py-8 text-gray-500 text-sm">
                            No recent transactions found.
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentTransactions as $tx): ?>
                            <div class="flex items-center justify-between p-3 rounded-lg border border-gray-50 hover:bg-gray-50 transition-colors">
                                <div class="flex items-center gap-3">
                                    <?php if ($tx['type'] == 'Income'): ?>
                                        <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-600">
                                            <i class="fa-solid fa-arrow-down"></i>
                                        </div>
                                    <?php else: ?>
                                        <div class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center text-red-600">
                                            <i class="fa-solid fa-arrow-up"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-800 truncate w-32 md:w-48"><?php echo htmlspecialchars($tx['title']); ?></p>
                                        <p class="text-xs text-gray-500"><?php echo date('d M Y', strtotime($tx['date'])); ?></p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-bold <?php echo $tx['type'] == 'Income' ? 'text-emerald-600' : 'text-red-600'; ?>">
                                        <?php echo $tx['type'] == 'Income' ? '+' : '-'; ?>₹<?php echo number_format($tx['amount'], 2); ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="mt-6 text-center">
                    <a href="reports/index.php" class="text-sm font-semibold text-blue-600 hover:text-blue-800 transition-colors">View All Transactions <i class="fa-solid fa-arrow-right ml-1"></i></a>
                </div>
            </div>

        </div>

        <!-- Quick Links Grid -->
        <h2 class="text-lg font-bold text-gray-800 mt-10 mb-4">Finance Modules</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <a href="income/index.php" class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow flex flex-col items-center justify-center text-center group">
                <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mb-3 group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                    <i class="fa-solid fa-hand-holding-dollar text-xl"></i>
                </div>
                <span class="font-semibold text-gray-800 text-sm">Income (Avak)</span>
            </a>
            
            <a href="expenses/index.php" class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow flex flex-col items-center justify-center text-center group">
                <div class="w-12 h-12 rounded-full bg-red-50 text-red-600 flex items-center justify-center mb-3 group-hover:bg-red-600 group-hover:text-white transition-colors">
                    <i class="fa-solid fa-receipt text-xl"></i>
                </div>
                <span class="font-semibold text-gray-800 text-sm">Expenses (Javak)</span>
            </a>

            <a href="salary/index.php" class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow flex flex-col items-center justify-center text-center group">
                <div class="w-12 h-12 rounded-full bg-orange-50 text-orange-600 flex items-center justify-center mb-3 group-hover:bg-orange-600 group-hover:text-white transition-colors">
                    <i class="fa-solid fa-money-check-dollar text-xl"></i>
                </div>
                <span class="font-semibold text-gray-800 text-sm">Salary Management</span>
            </a>

            <a href="reports/index.php" class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow flex flex-col items-center justify-center text-center group">
                <div class="w-12 h-12 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center mb-3 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                    <i class="fa-solid fa-chart-pie text-xl"></i>
                </div>
                <span class="font-semibold text-gray-800 text-sm">Financial Reports</span>
            </a>
        </div>

    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('financeChart').getContext('2d');
        const chartData = <?php echo json_encode($chartData); ?>;
        
        const labels = chartData.map(d => d.month);
        const incomeData = chartData.map(d => d.income);
        const expenseData = chartData.map(d => d.expense);

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Income',
                        data: incomeData,
                        backgroundColor: 'rgba(16, 185, 129, 0.8)',
                        borderRadius: 4
                    },
                    {
                        label: 'Expense & Salary',
                        data: expenseData,
                        backgroundColor: 'rgba(239, 68, 68, 0.8)',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
