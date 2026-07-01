<?php
$page = 'finance_salary';
$pageTitle = 'Pay Salary - Schoolos';
$topbarTitle = 'Process Salary Payment';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$user_id = $_SESSION['user_id'] ?? 0;
$database = new Database();
$conn = $database->getConnection();

$emp_id = $_GET['emp_id'] ?? 0;
$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');

// Fetch Employee Details
$stmt = $conn->prepare("SELECT id, name, role, email FROM users WHERE id = :id AND school_id = :sid LIMIT 1");
$stmt->execute([':id' => $emp_id, ':sid' => $school_id]);
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    echo "<script>alert('Employee not found.'); window.location.href='index.php';</script>";
    exit;
}

// Check if already paid
$stmt = $conn->prepare("SELECT id FROM salary_payments WHERE employee_user_id = :emp_id AND month = :m AND year = :y");
$stmt->execute([':emp_id' => $emp_id, ':m' => $month, ':y' => $year]);
if ($stmt->fetch()) {
    echo "<script>alert('Salary already paid for this month.'); window.location.href='index.php';</script>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $basic_salary = $_POST['basic_salary'] ?? 0;
    $allowances = $_POST['allowances'] ?? 0;
    $deductions = $_POST['deductions'] ?? 0;
    $bonus = $_POST['bonus'] ?? 0;
    $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
    $payment_method = $_POST['payment_method'] ?? 'Bank Transfer';

    $net_salary = ($basic_salary + $allowances + $bonus) - $deductions;

    if ($basic_salary <= 0) {
        $error = "Basic salary must be greater than zero.";
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO salary_payments (school_id, employee_user_id, month, year, basic_salary, allowances, deductions, bonus, net_salary, payment_date, payment_method, status, created_by) VALUES (:sid, :emp, :m, :y, :basic, :allow, :deduct, :bonus, :net, :pdate, :pmethod, 'paid', :uid)");
            $stmt->execute([
                ':sid' => $school_id,
                ':emp' => $emp_id,
                ':m' => $month,
                ':y' => $year,
                ':basic' => $basic_salary,
                ':allow' => $allowances,
                ':deduct' => $deductions,
                ':bonus' => $bonus,
                ':net' => $net_salary,
                ':pdate' => $payment_date,
                ':pmethod' => $payment_method,
                ':uid' => $user_id
            ]);

            $logStmt = $conn->prepare("INSERT INTO transaction_logs (school_id, user_id, action, details) VALUES (:sid, :uid, 'paid_salary', :details)");
            $logStmt->execute([
                ':sid' => $school_id,
                ':uid' => $user_id,
                ':details' => "Paid salary to {$employee['name']} for $month/$year. Net: $net_salary"
            ]);

            $_SESSION['success'] = "Salary processed successfully for {$employee['name']}.";
            echo "<script>window.location.href='index.php?month=$month&year=$year';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        <div class="flex items-center mb-6 gap-3">
            <a href="index.php?month=<?php echo $month; ?>&year=<?php echo $year; ?>" class="text-gray-400 hover:text-orange-600 transition-colors">
                <i class="fa-solid fa-arrow-left text-lg"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Process Salary</h1>
                <p class="text-sm text-gray-500 mt-1">Calculate and disburse salary for the selected month.</p>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded text-sm">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Employee Info Card -->
            <div class="md:col-span-1">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 text-center">
                    <div class="w-20 h-20 bg-orange-100 text-orange-600 rounded-full flex items-center justify-center text-3xl font-bold mx-auto mb-4">
                        <?php echo strtoupper(substr($employee['name'], 0, 1)); ?>
                    </div>
                    <h2 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($employee['name']); ?></h2>
                    <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($employee['email']); ?></p>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 mt-3 capitalize border border-gray-200">
                        <?php echo str_replace('_', ' ', $employee['role']); ?>
                    </span>

                    <div class="mt-6 pt-6 border-t border-gray-100 text-left">
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Payment Period</p>
                        <p class="font-medium text-gray-900">
                            <i class="fa-regular fa-calendar text-orange-500 mr-2"></i> 
                            <?php echo date('F Y', mktime(0,0,0,$month,1,$year)); ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Salary Calculation Form -->
            <div class="md:col-span-2">
                <form action="" method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <div class="p-6">
                        <h3 class="text-lg font-bold text-gray-800 mb-6 border-b pb-2"><i class="fa-solid fa-calculator text-orange-500 mr-2"></i> Salary Structure</h3>
                        
                        <div class="space-y-5">
                            <div class="flex items-center gap-4">
                                <label class="w-1/3 text-sm font-semibold text-gray-700">Basic Salary (₹) *</label>
                                <input type="number" step="0.01" name="basic_salary" id="basic_salary" required class="flex-1 px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 font-bold" placeholder="0.00" oninput="calculateNet()">
                            </div>
                            
                            <div class="flex items-center gap-4">
                                <label class="w-1/3 text-sm font-semibold text-gray-700">Allowances (₹)</label>
                                <input type="number" step="0.01" name="allowances" id="allowances" value="0" class="flex-1 px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 text-emerald-600 font-medium" oninput="calculateNet()">
                            </div>

                            <div class="flex items-center gap-4">
                                <label class="w-1/3 text-sm font-semibold text-gray-700">Bonus (₹)</label>
                                <input type="number" step="0.01" name="bonus" id="bonus" value="0" class="flex-1 px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 text-emerald-600 font-medium" oninput="calculateNet()">
                            </div>

                            <div class="flex items-center gap-4">
                                <label class="w-1/3 text-sm font-semibold text-gray-700">Deductions (₹)</label>
                                <input type="number" step="0.01" name="deductions" id="deductions" value="0" class="flex-1 px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 text-red-600 font-medium" oninput="calculateNet()">
                            </div>

                            <div class="flex items-center gap-4 pt-4 border-t border-gray-100">
                                <label class="w-1/3 text-lg font-bold text-gray-900">Net Salary (₹)</label>
                                <input type="text" id="net_salary" readonly value="0.00" class="flex-1 px-4 py-3 bg-gray-50 border border-gray-200 rounded-lg font-bold text-xl text-gray-900 cursor-not-allowed">
                            </div>
                        </div>

                        <h3 class="text-lg font-bold text-gray-800 mb-6 mt-8 border-b pb-2"><i class="fa-solid fa-money-check text-orange-500 mr-2"></i> Payment Details</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Payment Date *</label>
                                <input type="date" name="payment_date" required value="<?php echo date('Y-m-d'); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Payment Method</label>
                                <select name="payment_method" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 bg-white">
                                    <option value="Bank Transfer">Bank Transfer / NEFT</option>
                                    <option value="Cheque">Cheque</option>
                                    <option value="Cash">Cash</option>
                                </select>
                            </div>
                        </div>

                    </div>
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-3">
                        <button type="submit" class="px-6 py-2.5 bg-orange-600 text-white rounded-lg font-bold hover:bg-orange-700 transition-colors shadow-sm flex items-center">
                            <i class="fa-solid fa-check-double mr-2"></i> Confirm & Pay
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</main>

<script>
function calculateNet() {
    let basic = parseFloat(document.getElementById('basic_salary').value) || 0;
    let allow = parseFloat(document.getElementById('allowances').value) || 0;
    let bonus = parseFloat(document.getElementById('bonus').value) || 0;
    let deduct = parseFloat(document.getElementById('deductions').value) || 0;
    
    let net = (basic + allow + bonus) - deduct;
    document.getElementById('net_salary').value = net.toFixed(2);
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
