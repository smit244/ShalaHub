<?php
$page = 'salary-history';
$pageTitle = 'Salary History - Schoolos';
$topbarTitle = 'Salary History';

$base_url = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$selected_month = $_GET['month'] ?? '';
$selected_year = $_GET['year'] ?? '';

// Fetch History
$history = [];
if ($conn) {
    try {
        $query = "SELECT s.*, u.name, u.role, u.email 
                  FROM salary_payments s 
                  JOIN users u ON s.employee_user_id = u.id 
                  WHERE s.school_id = :sid";
                  
        if (!empty($selected_month)) {
            $query .= " AND s.month = :month";
        }
        if (!empty($selected_year)) {
            $query .= " AND s.year = :year";
        }
        
        $query .= " ORDER BY s.year DESC, s.month DESC, u.name ASC";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sid', $school_id);
        if (!empty($selected_month)) $stmt->bindParam(':month', $selected_month);
        if (!empty($selected_year)) $stmt->bindParam(':year', $selected_year);
        $stmt->execute();
        $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error fetching salary history.";
    }
}

$months = [
    '' => 'All Months',
    '01' => 'January', '02' => 'February', '03' => 'March', '04' => 'April',
    '05' => 'May', '06' => 'June', '07' => 'July', '08' => 'August',
    '09' => 'September', '10' => 'October', '11' => 'November', '12' => 'December'
];
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Salary History</h1>
            <p class="text-sm text-gray-500 mt-1">View past salary payments and payslips.</p>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex flex-col md:flex-row gap-4 items-center justify-between">
        <form method="GET" class="flex gap-3 items-center w-full md:w-auto">
            <select name="month" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white text-gray-700" onchange="this.form.submit()">
                <?php foreach($months as $k => $v): ?>
                    <option value="<?php echo $k; ?>" <?php echo $selected_month == $k ? 'selected' : ''; ?>><?php echo $v; ?></option>
                <?php endforeach; ?>
            </select>
            <select name="year" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white text-gray-700" onchange="this.form.submit()">
                <option value="">All Years</option>
                <?php for($y=date('Y')-2; $y<=date('Y'); $y++): ?>
                    <option value="<?php echo $y; ?>" <?php echo $selected_year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                <?php endfor; ?>
            </select>
            <a href="salary-history.php" class="text-sm text-blue-600 hover:underline ml-2">Clear</a>
        </form>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                        <th class="p-4">Staff Member</th>
                        <th class="p-4">Month/Year</th>
                        <th class="p-4 text-right">Net Salary</th>
                        <th class="p-4 text-center">Status</th>
                        <th class="p-4 text-center">Payment Date</th>
                        <th class="p-4 text-right">Payslip</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($history)): ?>
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-500">
                                <p>No salary records found.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($history as $record): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="p-4">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center mr-3 font-bold text-xs">
                                            <?php echo strtoupper(substr($record['name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <p class="font-medium text-gray-900"><?php echo htmlspecialchars($record['name']); ?></p>
                                            <p class="text-[10px] text-gray-500 uppercase tracking-wider"><?php echo str_replace('_', ' ', $record['role']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4 text-sm text-gray-700 font-medium">
                                    <?php echo date('F', mktime(0, 0, 0, $record['month'], 10)) . ' ' . $record['year']; ?>
                                </td>
                                <td class="p-4 text-sm font-bold text-gray-900 text-right">
                                    ₹<?php echo number_format($record['net_salary'], 2); ?>
                                </td>
                                <td class="p-4 text-center">
                                    <?php if ($record['status'] === 'paid'): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Paid</span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-sm text-gray-600 text-center">
                                    <?php echo date('d M Y', strtotime($record['payment_date'])); ?>
                                </td>
                                <td class="p-4 text-right">
                                    <a href="../../teacher/my-hr/view-payslip.php?id=<?php echo $record['id']; ?>" target="_blank" class="text-blue-600 hover:text-blue-800 transition-colors inline-flex items-center text-sm font-medium">
                                        <i class="fa-solid fa-file-pdf mr-1"></i> View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

