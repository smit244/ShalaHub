<?php
$page = 'finance_salary';
$pageTitle = 'Salary Management - Schoolos';
$topbarTitle = 'Manage Staff Salaries';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$database = new Database();
$conn = $database->getConnection();

// Filtering
$whereClause = "WHERE s.school_id = :sid";
$params = [':sid' => $school_id];

if (!empty($_GET['month'])) {
    $whereClause .= " AND s.month = :month";
    $params[':month'] = $_GET['month'];
} else {
    $whereClause .= " AND s.month = :month";
    $params[':month'] = date('m');
}

if (!empty($_GET['year'])) {
    $whereClause .= " AND s.year = :year";
    $params[':year'] = $_GET['year'];
} else {
    $whereClause .= " AND s.year = :year";
    $params[':year'] = date('Y');
}

// Get all staff (Teachers + Office Execs)
$staffQuery = "
    SELECT id, name, role, email 
    FROM users 
    WHERE school_id = :sid AND role IN ('teacher', 'office_executive') AND status = 'active'
    ORDER BY role, name
";
$stmt = $conn->prepare($staffQuery);
$stmt->execute([':sid' => $school_id]);
$allStaff = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get salary payments for the filtered month/year
$salaryQuery = "
    SELECT s.*, u.name, u.role 
    FROM salary_payments s 
    JOIN users u ON s.employee_user_id = u.id 
    $whereClause
";
$stmt = $conn->prepare($salaryQuery);
$stmt->execute($params);
$paidSalariesRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);

$paidSalaries = [];
foreach ($paidSalariesRaw as $ps) {
    $paidSalaries[$ps['employee_user_id']] = $ps;
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Salary Management</h1>
                <p class="text-sm text-gray-500 mt-1">Manage and disburse salaries for teachers and staff.</p>
            </div>
            <div class="flex gap-3">
                <a href="../dashboard.php" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg font-medium shadow-sm hover:bg-gray-50 transition-colors">
                    Back to Dashboard
                </a>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded text-sm">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded text-sm">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6">
            <form action="" method="GET" class="flex flex-wrap gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Month</label>
                    <select name="month" class="px-3 py-2 border border-gray-200 rounded-lg text-sm w-32">
                        <?php for ($m=1; $m<=12; $m++): ?>
                            <option value="<?php echo str_pad($m, 2, '0', STR_PAD_LEFT); ?>" <?php echo ($params[':month'] == str_pad($m, 2, '0', STR_PAD_LEFT)) ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0,0,0,$m, 1, date('Y'))); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Year</label>
                    <select name="year" class="px-3 py-2 border border-gray-200 rounded-lg text-sm w-28">
                        <?php for ($y=date('Y')-2; $y<=date('Y')+1; $y++): ?>
                            <option value="<?php echo $y; ?>" <?php echo ($params[':year'] == $y) ? 'selected' : ''; ?>>
                                <?php echo $y; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700">Filter</button>
                    <a href="index.php" class="bg-gray-100 text-gray-600 px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-200">Current Month</a>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
                <h3 class="font-bold text-gray-800">Staff Salary Status for <?php echo date('F Y', mktime(0,0,0,$params[':month'],1,$params[':year'])); ?></h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            <th class="px-6 py-4">Employee Name</th>
                            <th class="px-6 py-4">Role</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Net Salary (₹)</th>
                            <th class="px-6 py-4">Payment Date</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm divide-y divide-gray-100">
                        <?php if (empty($allStaff)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">No active staff members found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($allStaff as $staff): 
                                $isPaid = isset($paidSalaries[$staff['id']]);
                                $salaryRecord = $isPaid ? $paidSalaries[$staff['id']] : null;
                            ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4 text-gray-900 font-medium">
                                        <?php echo htmlspecialchars($staff['name']); ?>
                                        <div class="text-xs text-gray-500 font-normal"><?php echo htmlspecialchars($staff['email']); ?></div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($staff['role'] == 'teacher'): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">Teacher</span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">Office Exec</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($isPaid): ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <i class="fa-solid fa-check-circle text-[10px]"></i> Paid
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-red-50 text-red-700 border border-red-200">
                                                <i class="fa-solid fa-clock text-[10px]"></i> Unpaid
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-right font-bold text-gray-800">
                                        <?php echo $isPaid ? '₹' . number_format($salaryRecord['net_salary'], 2) : '-'; ?>
                                    </td>
                                    <td class="px-6 py-4 text-gray-500 text-xs">
                                        <?php echo $isPaid ? date('d M Y', strtotime($salaryRecord['payment_date'])) : '-'; ?>
                                    </td>
                                    <td class="px-6 py-4 text-right space-x-2">
                                        <?php if ($isPaid): ?>
                                            <a href="slip.php?id=<?php echo $salaryRecord['id']; ?>" target="_blank" class="text-blue-600 hover:text-blue-800 transition-colors bg-blue-50 px-3 py-1.5 rounded text-xs font-medium inline-flex items-center">
                                                <i class="fa-solid fa-file-invoice mr-1.5"></i> Slip
                                            </a>
                                        <?php else: ?>
                                            <a href="pay.php?emp_id=<?php echo $staff['id']; ?>&month=<?php echo $params[':month']; ?>&year=<?php echo $params[':year']; ?>" class="text-white bg-orange-500 hover:bg-orange-600 transition-colors px-3 py-1.5 rounded text-xs font-medium inline-flex items-center shadow-sm">
                                                <i class="fa-solid fa-money-bill-wave mr-1.5"></i> Pay Salary
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
