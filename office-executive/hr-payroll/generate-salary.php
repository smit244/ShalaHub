<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
$page = 'generate-salary';
$pageTitle = 'Generate Salary - Shalahub';
$topbarTitle = 'Generate Salary';

require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;
$admin_id = $_SESSION['office_executive_id'] ?? 0;

$selected_month = $_GET['month'] ?? date('m');
$selected_year = $_GET['year'] ?? date('Y');

// Generate Salary
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate'])) {
    $uid = $_POST['user_id'];
    $month = $_POST['month'];
    $year = $_POST['year'];
    
    $basic = $_POST['basic_salary'] ?? 0;
    $allowances = $_POST['allowances'] ?? 0;
    $deductions = $_POST['deductions'] ?? 0; // Other deductions
    $bonus = $_POST['bonus'] ?? 0;
    
    $pf = $_POST['pf_deduction'] ?? 0;
    $esic = $_POST['esic_deduction'] ?? 0;
    $tax = $_POST['tax_deduction'] ?? 0;
    $unpaid_leave = $_POST['unpaid_leave_deduction'] ?? 0;
    
    $payment_method = $_POST['payment_method'] ?? 'Bank Transfer';
    $status = $_POST['status'] ?? 'paid';
    
    $net_salary = ($basic + $allowances + $bonus) - ($deductions + $pf + $esic + $tax + $unpaid_leave);
    
    try {
        $check = $conn->prepare("SELECT id FROM salary_payments WHERE employee_user_id = ? AND month = ? AND year = ? AND school_id = ?");
        $check->execute([$uid, $month, $year, $school_id]);
        
        if ($check->rowCount() > 0) {
            $stmt = $conn->prepare("UPDATE salary_payments SET basic_salary=?, allowances=?, deductions=?, bonus=?, pf_deduction=?, esic_deduction=?, tax_deduction=?, unpaid_leave_deduction=?, net_salary=?, payment_method=?, status=?, payment_date=NOW() WHERE employee_user_id=? AND month=? AND year=? AND school_id=?");
            $stmt->execute([$basic, $allowances, $deductions, $bonus, $pf, $esic, $tax, $unpaid_leave, $net_salary, $payment_method, $status, $uid, $month, $year, $school_id]);
        } else {
            $stmt = $conn->prepare("INSERT INTO salary_payments (school_id, employee_user_id, month, year, basic_salary, allowances, deductions, bonus, pf_deduction, esic_deduction, tax_deduction, unpaid_leave_deduction, net_salary, payment_method, status, payment_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)");
            $stmt->execute([$school_id, $uid, $month, $year, $basic, $allowances, $deductions, $bonus, $pf, $esic, $tax, $unpaid_leave, $net_salary, $payment_method, $status, $admin_id]);
        }
        $_SESSION['success'] = "Salary generated successfully.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error generating salary.";
    }
    header("Location: generate-salary.php?month=$month&year=$year");
    exit;
}

// Fetch Staff and Calculate Suggested Salary
$staff = [];
if ($conn) {
    try {
        // Fetch users and base details
        $query = "SELECT u.id, u.name, u.role, p.basic_salary, p.pf_number, p.esic_number 
                  FROM users u 
                  LEFT JOIN employee_payroll_details p ON u.id = p.user_id 
                  WHERE u.school_id = :sid AND u.role IN ('teacher', 'office_executive') 
                  ORDER BY u.name ASC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($users as $user) {
            $uid = $user['id'];
            
            // Check if already generated
            $check_sal = $conn->prepare("SELECT status FROM salary_payments WHERE employee_user_id = ? AND month = ? AND year = ?");
            $check_sal->execute([$uid, $selected_month, $selected_year]);
            $sal_record = $check_sal->fetch(PDO::FETCH_ASSOC);
            
            if ($sal_record) {
                $user['salary_status'] = $sal_record['status'];
            } else {
                $user['salary_status'] = 'not_generated';
            }
            
            // Calculate absences
            $att = $conn->prepare("SELECT COUNT(*) as absent_count FROM employee_attendance WHERE user_id = ? AND MONTH(attendance_date) = ? AND YEAR(attendance_date) = ? AND status = 'absent'");
            $att->execute([$uid, $selected_month, $selected_year]);
            $absent_days = $att->fetchColumn();
            
            // Calculate unpaid leave
            $att_leave = $conn->prepare("SELECT COUNT(*) as unpaid_count FROM employee_attendance WHERE user_id = ? AND MONTH(attendance_date) = ? AND YEAR(attendance_date) = ? AND status = 'leave'");
            $att_leave->execute([$uid, $selected_month, $selected_year]);
            // For simplicity, treating all marked 'leave' without 'approved' paid request as unpaid. Here just using basic logic.
            $leave_days = $att_leave->fetchColumn(); 
            
            $total_absences = $absent_days + $leave_days;
            $user['absent_days'] = $total_absences;
            
            // Basic calculations
            $basic = $user['basic_salary'] ?? 0;
            $per_day = $basic > 0 ? ($basic / 30) : 0; // rough estimate
            $user['suggested_unpaid'] = round($per_day * $total_absences, 2);
            
            // Suggest PF (12% of basic)
            $user['suggested_pf'] = !empty($user['pf_number']) ? round($basic * 0.12, 2) : 0;
            // Suggest ESIC (0.75% of basic)
            $user['suggested_esic'] = !empty($user['esic_number']) ? round($basic * 0.0075, 2) : 0;
            
            $staff[] = $user;
        }
        
    } catch (PDOException $e) {
        $error = "Error fetching data.";
    }
}

$months = [
    '01' => 'January', '02' => 'February', '03' => 'March', '04' => 'April',
    '05' => 'May', '06' => 'June', '07' => 'July', '08' => 'August',
    '09' => 'September', '10' => 'October', '11' => 'November', '12' => 'December'
];
?>


<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Generate Salary</h1>
            <p class="text-sm text-gray-500 mt-1">Calculate and process monthly salaries for your staff.</p>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex flex-col md:flex-row gap-4 items-center justify-between">
        <form method="GET" class="flex gap-3 items-center w-full md:w-auto">
            <select name="month" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white text-gray-700" onchange="this.form.submit()">
                <?php foreach($months as $k => $v): ?>
                    <option value="<?php echo $k; ?>" <?php echo $selected_month == $k ? 'selected' : ''; ?>><?php echo $v; ?></option>
                <?php endforeach; ?>
            </select>
            <select name="year" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white text-gray-700" onchange="this.form.submit()">
                <?php for($y=date('Y')-2; $y<=date('Y'); $y++): ?>
                    <option value="<?php echo $y; ?>" <?php echo $selected_year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                <?php endfor; ?>
            </select>
        </form>
    </div>

    <!-- Staff Salary List -->
    <div class="grid grid-cols-1 gap-6">
        <?php foreach ($staff as $member): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 relative overflow-hidden">
            <?php if ($member['salary_status'] === 'paid'): ?>
                <div class="absolute top-4 right-4 bg-green-100 text-green-800 text-xs font-bold px-3 py-1 rounded-full border border-green-200">
                    <i class="fa-solid fa-check-circle mr-1"></i> Already Paid
                </div>
            <?php endif; ?>
            
            <form method="POST" action="generate-salary.php">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="user_id" value="<?php echo $member['id']; ?>">
                <input type="hidden" name="month" value="<?php echo htmlspecialchars($selected_month); ?>">
                <input type="hidden" name="year" value="<?php echo htmlspecialchars($selected_year); ?>">
                <input type="hidden" name="generate" value="1">
                
                <div class="flex items-center mb-6 border-b border-gray-100 pb-4">
                    <div class="w-12 h-12 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center mr-4 font-bold text-xl">
                        <?php echo strtoupper(substr($member['name'], 0, 1)); ?>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-900"><?php echo htmlspecialchars($member['name']); ?></h3>
                        <p class="text-sm text-gray-500 uppercase tracking-wider font-medium">
                            <?php echo str_replace('_', ' ', $member['role']); ?> 
                            | Absences: <span class="text-red-500 font-bold"><?php echo $member['absent_days']; ?> days</span>
                        </p>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Earnings -->
                    <div class="bg-green-50/50 p-4 rounded-xl border border-green-100">
                        <h4 class="font-bold text-green-800 mb-4 border-b border-green-200 pb-2"><i class="fa-solid fa-arrow-trend-up mr-2"></i>Earnings</h4>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center">
                                <label class="text-sm font-semibold text-gray-700">Basic Salary (₹)</label>
                                <input type="number" step="0.01" name="basic_salary" value="<?php echo htmlspecialchars($member['basic_salary'] ?? 0); ?>" class="w-32 px-2 py-1 text-right border border-gray-300 rounded focus:ring-green-500">
                            </div>
                            <div class="flex justify-between items-center">
                                <label class="text-sm font-semibold text-gray-700">Allowances (₹)</label>
                                <input type="number" step="0.01" name="allowances" value="0.00" class="w-32 px-2 py-1 text-right border border-gray-300 rounded focus:ring-green-500">
                            </div>
                            <div class="flex justify-between items-center">
                                <label class="text-sm font-semibold text-gray-700">Bonus (₹)</label>
                                <input type="number" step="0.01" name="bonus" value="0.00" class="w-32 px-2 py-1 text-right border border-gray-300 rounded focus:ring-green-500">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Deductions -->
                    <div class="bg-red-50/50 p-4 rounded-xl border border-red-100">
                        <h4 class="font-bold text-red-800 mb-4 border-b border-red-200 pb-2"><i class="fa-solid fa-arrow-trend-down mr-2"></i>Deductions</h4>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center">
                                <label class="text-sm font-semibold text-gray-700">PF Deduction (₹)</label>
                                <input type="number" step="0.01" name="pf_deduction" value="<?php echo htmlspecialchars($member['suggested_pf']); ?>" class="w-32 px-2 py-1 text-right border border-gray-300 rounded focus:ring-red-500">
                            </div>
                            <div class="flex justify-between items-center">
                                <label class="text-sm font-semibold text-gray-700">ESIC Deduction (₹)</label>
                                <input type="number" step="0.01" name="esic_deduction" value="<?php echo htmlspecialchars($member['suggested_esic']); ?>" class="w-32 px-2 py-1 text-right border border-gray-300 rounded focus:ring-red-500">
                            </div>
                            <div class="flex justify-between items-center">
                                <label class="text-sm font-semibold text-gray-700">Unpaid Leave (₹)</label>
                                <input type="number" step="0.01" name="unpaid_leave_deduction" value="<?php echo htmlspecialchars($member['suggested_unpaid']); ?>" class="w-32 px-2 py-1 text-right border border-gray-300 rounded focus:ring-red-500 text-red-600 font-bold">
                            </div>
                            <div class="flex justify-between items-center">
                                <label class="text-sm font-semibold text-gray-700">Other Deductions & Tax</label>
                                <div class="flex w-32 gap-1">
                                    <input type="number" step="0.01" name="deductions" value="0.00" class="w-1/2 px-1 py-1 text-right border border-gray-300 rounded focus:ring-red-500" title="Other">
                                    <input type="number" step="0.01" name="tax_deduction" value="0.00" class="w-1/2 px-1 py-1 text-right border border-gray-300 rounded focus:ring-red-500" title="Tax">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex flex-col md:flex-row items-center justify-between bg-gray-50 p-4 rounded-lg border border-gray-200">
                    <div class="flex gap-4 w-full md:w-auto mb-4 md:mb-0">
                        <select name="payment_method" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white text-gray-700 text-sm">
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Cash">Cash</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                        <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white text-gray-700 text-sm">
                            <option value="paid">Paid</option>
                            <option value="pending">Pending</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full md:w-auto bg-blue-600 text-white px-8 py-3 rounded-lg font-bold hover:bg-blue-700 transition-colors shadow-sm text-sm">
                        <i class="fa-solid fa-calculator mr-2"></i> <?php echo $member['salary_status'] === 'paid' ? 'Update Salary' : 'Generate Salary'; ?>
                    </button>
                </div>
            </form>
        </div>
        <?php endforeach; ?>
        
        <?php if (empty($staff)): ?>
            <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100 text-center text-gray-500">
                No staff found to generate salary.
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
