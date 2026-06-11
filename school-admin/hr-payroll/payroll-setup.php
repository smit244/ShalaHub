<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
$page = 'payroll-setup';
$pageTitle = 'Add Salary - Shalahub';
$topbarTitle = 'Add Salary';

require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

// Handle Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $uid = $_POST['user_id'];
    $basic = $_POST['basic_salary'] ?? 0;
    $pf = $_POST['pf_number'] ?? '';
    $esic = $_POST['esic_number'] ?? '';
    $uan = $_POST['uan_number'] ?? '';
    $bank = $_POST['bank_name'] ?? '';
    $acct = $_POST['account_number'] ?? '';
    $ifsc = $_POST['ifsc_code'] ?? '';
    
    try {
        $check = $conn->prepare("SELECT id FROM employee_payroll_details WHERE user_id = ? AND school_id = ?");
        $check->execute([$uid, $school_id]);
        
        if ($check->rowCount() > 0) {
            $stmt = $conn->prepare("UPDATE employee_payroll_details SET basic_salary=?, pf_number=?, esic_number=?, uan_number=?, bank_name=?, account_number=?, ifsc_code=? WHERE user_id=? AND school_id=?");
            $stmt->execute([$basic, $pf, $esic, $uan, $bank, $acct, $ifsc, $uid, $school_id]);
        } else {
            $stmt = $conn->prepare("INSERT INTO employee_payroll_details (school_id, user_id, basic_salary, pf_number, esic_number, uan_number, bank_name, account_number, ifsc_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$school_id, $uid, $basic, $pf, $esic, $uan, $bank, $acct, $ifsc]);
        }
        $_SESSION['success'] = "Payroll details saved successfully.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error saving details.";
    }
    header("Location: payroll-setup.php");
    exit;
}

// Fetch Staff with their payroll details
$staff = [];
if ($conn) {
    try {
        $query = "SELECT u.id, u.name, u.role, p.basic_salary, p.pf_number, p.esic_number, p.uan_number, p.bank_name, p.account_number, p.ifsc_code 
                  FROM users u 
                  LEFT JOIN employee_payroll_details p ON u.id = p.user_id 
                  WHERE u.school_id = :sid AND u.role IN ('teacher', 'office_executive') 
                  ORDER BY u.name ASC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error fetching data.";
    }
}
?>


<?php
$base_url = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Add Salary</h1>
            <p class="text-sm text-gray-500 mt-1">Configure base salary, PF, ESIC, and bank details for employees.</p>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 gap-6">
        <?php foreach ($staff as $member): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <form method="POST" action="payroll-setup.php">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="user_id" value="<?php echo $member['id']; ?>">
                
                <div class="flex justify-between items-start mb-4 border-b border-gray-100 pb-4">
                    <div class="flex items-center">
                        <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center mr-4 font-bold text-lg">
                            <?php echo strtoupper(substr($member['name'], 0, 1)); ?>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-gray-900"><?php echo htmlspecialchars($member['name']); ?></h3>
                            <p class="text-xs text-gray-500 uppercase tracking-wider font-medium"><?php echo str_replace('_', ' ', $member['role']); ?></p>
                        </div>
                    </div>
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium text-sm hover:bg-blue-700 transition-colors shadow-sm">
                        Save Changes
                    </button>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Basic Salary (₹)</label>
                        <input type="number" step="0.01" name="basic_salary" value="<?php echo htmlspecialchars($member['basic_salary'] ?? '0.00'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500 transition-colors">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">PF Number</label>
                        <input type="text" name="pf_number" value="<?php echo htmlspecialchars($member['pf_number'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500 transition-colors">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">ESIC Number</label>
                        <input type="text" name="esic_number" value="<?php echo htmlspecialchars($member['esic_number'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500 transition-colors">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">UAN Number</label>
                        <input type="text" name="uan_number" value="<?php echo htmlspecialchars($member['uan_number'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500 transition-colors">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Bank Name</label>
                        <input type="text" name="bank_name" value="<?php echo htmlspecialchars($member['bank_name'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500 transition-colors">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Account Number</label>
                        <input type="text" name="account_number" value="<?php echo htmlspecialchars($member['account_number'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500 transition-colors">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">IFSC Code</label>
                        <input type="text" name="ifsc_code" value="<?php echo htmlspecialchars($member['ifsc_code'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500 transition-colors">
                    </div>
                </div>
            </form>
        </div>
        <?php endforeach; ?>
        
        <?php if (empty($staff)): ?>
            <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100 text-center text-gray-500">
                No staff found to configure payroll.
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

