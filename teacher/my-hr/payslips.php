<?php
$page = 'payslips';
$pageTitle = 'My Payslips - Schoolos';
$topbarTitle = 'My Payslips';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;
$user_id = $_SESSION['user_id'] ?? 0;

$selected_year = $_GET['year'] ?? '';

// Fetch History
$history = [];
if ($conn) {
    try {
        $query = "SELECT * FROM salary_payments 
                  WHERE school_id = :sid AND employee_user_id = :uid";
                  
        if (!empty($selected_year)) {
            $query .= " AND year = :year";
        }
        
        $query .= " ORDER BY year DESC, month DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sid', $school_id);
        $stmt->bindParam(':uid', $user_id);
        if (!empty($selected_year)) $stmt->bindParam(':year', $selected_year);
        $stmt->execute();
        $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error fetching payslips.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">My Payslips</h1>
            <p class="text-sm text-gray-500 mt-1">View and download your monthly salary slips.</p>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex flex-col md:flex-row gap-4 items-center justify-between">
        <form method="GET" class="flex gap-3 items-center w-full md:w-auto">
            <select name="year" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white text-gray-700" onchange="this.form.submit()">
                <option value="">All Years</option>
                <?php for($y=date('Y')-2; $y<=date('Y'); $y++): ?>
                    <option value="<?php echo $y; ?>" <?php echo $selected_year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                <?php endfor; ?>
            </select>
        </form>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                        <th class="p-4">Month/Year</th>
                        <th class="p-4 text-right">Basic Salary</th>
                        <th class="p-4 text-right">Deductions</th>
                        <th class="p-4 text-right">Net Salary</th>
                        <th class="p-4 text-center">Status</th>
                        <th class="p-4 text-center">Payment Date</th>
                        <th class="p-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($history)): ?>
                        <tr>
                            <td colspan="7" class="p-8 text-center text-gray-500">
                                <p>No payslips available yet.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($history as $record): 
                            $total_deductions = $record['deductions'] + $record['pf_deduction'] + $record['esic_deduction'] + $record['tax_deduction'] + $record['unpaid_leave_deduction'];
                        ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="p-4 text-sm text-gray-700 font-medium">
                                    <?php echo date('F', mktime(0, 0, 0, $record['month'], 10)) . ' ' . $record['year']; ?>
                                </td>
                                <td class="p-4 text-sm text-gray-600 text-right">
                                    ₹<?php echo number_format($record['basic_salary'], 2); ?>
                                </td>
                                <td class="p-4 text-sm text-red-600 text-right">
                                    -₹<?php echo number_format($total_deductions, 2); ?>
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
                                    <a href="view-payslip.php?id=<?php echo $record['id']; ?>" target="_blank" class="text-blue-600 hover:text-blue-800 transition-colors inline-flex items-center text-sm font-medium border border-blue-200 px-3 py-1 rounded-lg hover:bg-blue-50">
                                        <i class="fa-solid fa-file-invoice mr-1"></i> View / Download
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
