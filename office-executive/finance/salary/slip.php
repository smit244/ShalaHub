<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../../Super admin/config/database.php';

if (!isset($_SESSION['office_executive_id'])) {
    die('Unauthorized access.');
}

$school_id = $_SESSION['school_id'] ?? 0;
$school_name = $_SESSION['school_name'] ?? 'School';
$id = $_GET['id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$stmt = $conn->prepare("
    SELECT s.*, u.name, u.role, u.employee_id, u.email 
    FROM salary_payments s 
    JOIN users u ON s.employee_user_id = u.id 
    WHERE s.id = :id AND s.school_id = :sid
");
$stmt->execute([':id' => $id, ':sid' => $school_id]);
$slip = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$slip) {
    die("Salary record not found.");
}

$monthName = date('F', mktime(0, 0, 0, $slip['month'], 10));
$year = $slip['year'];
$totalEarnings = $slip['basic_salary'] + $slip['allowances'] + $slip['bonus'];
$totalDeductions = $slip['deductions'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salary Slip - <?php echo htmlspecialchars($slip['name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .print-border { border: 1px solid #e5e7eb !important; }
        }
    </style>
</head>
<body class="bg-gray-100 p-8">

    <div class="max-w-3xl mx-auto bg-white p-10 rounded-xl shadow-lg print-border print:shadow-none">
        
        <!-- Header -->
        <div class="flex justify-between items-start mb-8 border-b pb-6">
            <div class="flex items-center gap-4">
                <?php if (!empty($_SESSION['school_logo'])): ?>
                    <img src="/Shalahub/uploads/logos/<?php echo htmlspecialchars($_SESSION['school_logo']); ?>" alt="Logo" class="w-16 h-16 object-contain">
                <?php else: ?>
                    <div class="w-16 h-16 bg-blue-600 text-white flex items-center justify-center rounded-lg text-2xl font-bold">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                <?php endif; ?>
                <div>
                    <h1 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($school_name); ?></h1>
                    <p class="text-gray-500 text-sm">Salary Slip for the month of <?php echo $monthName . ' ' . $year; ?></p>
                </div>
            </div>
            <div class="text-right">
                <h2 class="text-3xl font-bold text-gray-200 uppercase tracking-widest">Payslip</h2>
                <p class="text-sm text-gray-500 mt-1">Date: <?php echo date('d M Y', strtotime($slip['payment_date'])); ?></p>
            </div>
        </div>

        <!-- Employee Details -->
        <div class="grid grid-cols-2 gap-6 mb-8 bg-gray-50 p-4 rounded-lg border border-gray-100">
            <div>
                <p class="text-xs text-gray-500 font-semibold uppercase mb-1">Employee Name</p>
                <p class="text-sm font-bold text-gray-900"><?php echo htmlspecialchars($slip['name']); ?></p>
            </div>
            <div>
                <p class="text-xs text-gray-500 font-semibold uppercase mb-1">Employee ID</p>
                <p class="text-sm font-bold text-gray-900"><?php echo htmlspecialchars($slip['employee_id'] ?? 'N/A'); ?></p>
            </div>
            <div>
                <p class="text-xs text-gray-500 font-semibold uppercase mb-1">Designation / Role</p>
                <p class="text-sm font-bold text-gray-900 capitalize"><?php echo str_replace('_', ' ', $slip['role']); ?></p>
            </div>
            <div>
                <p class="text-xs text-gray-500 font-semibold uppercase mb-1">Payment Method</p>
                <p class="text-sm font-bold text-gray-900"><?php echo htmlspecialchars($slip['payment_method']); ?></p>
            </div>
        </div>

        <!-- Salary Breakdown -->
        <div class="grid grid-cols-2 gap-8 mb-8">
            <!-- Earnings -->
            <div>
                <h3 class="text-sm font-bold text-gray-800 uppercase border-b pb-2 mb-3">Earnings</h3>
                <div class="space-y-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Basic Salary</span>
                        <span class="font-medium text-gray-900">₹<?php echo number_format($slip['basic_salary'], 2); ?></span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Allowances</span>
                        <span class="font-medium text-gray-900">₹<?php echo number_format($slip['allowances'], 2); ?></span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Bonus</span>
                        <span class="font-medium text-gray-900">₹<?php echo number_format($slip['bonus'], 2); ?></span>
                    </div>
                </div>
            </div>

            <!-- Deductions -->
            <div>
                <h3 class="text-sm font-bold text-gray-800 uppercase border-b pb-2 mb-3">Deductions</h3>
                <div class="space-y-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Other Deductions</span>
                        <span class="font-medium text-gray-900">₹<?php echo number_format($slip['deductions'], 2); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Totals -->
        <div class="grid grid-cols-2 gap-8 mb-8 border-t border-gray-200 pt-4">
            <div class="flex justify-between text-sm font-bold bg-gray-50 p-2 rounded">
                <span class="text-gray-800">Total Earnings</span>
                <span class="text-emerald-600">₹<?php echo number_format($totalEarnings, 2); ?></span>
            </div>
            <div class="flex justify-between text-sm font-bold bg-gray-50 p-2 rounded">
                <span class="text-gray-800">Total Deductions</span>
                <span class="text-red-600">₹<?php echo number_format($totalDeductions, 2); ?></span>
            </div>
        </div>

        <!-- Net Salary -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 flex justify-between items-center mb-12">
            <div>
                <h3 class="text-lg font-bold text-blue-900">Net Salary Payable</h3>
                <p class="text-xs text-blue-700 mt-1">Total Earnings - Total Deductions</p>
            </div>
            <div class="text-3xl font-black text-blue-700">
                ₹<?php echo number_format($slip['net_salary'], 2); ?>
            </div>
        </div>

        <!-- Signatures -->
        <div class="flex justify-between mt-16 pt-8 border-t border-gray-200">
            <div class="text-center w-48">
                <p class="text-xs text-gray-400 mb-8 border-b border-gray-300 pb-8"></p>
                <p class="text-sm font-bold text-gray-800">Employer Signature</p>
            </div>
            <div class="text-center w-48">
                <p class="text-xs text-gray-400 mb-8 border-b border-gray-300 pb-8"></p>
                <p class="text-sm font-bold text-gray-800">Employee Signature</p>
            </div>
        </div>

        <!-- Footer -->
        <div class="mt-8 text-center text-xs text-gray-400 border-t border-gray-100 pt-4">
            <p>This is a computer-generated document. No signature is required if sent electronically.</p>
        </div>
    </div>

    <div class="max-w-3xl mx-auto mt-6 text-center no-print flex gap-4 justify-center">
        <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-bold shadow-md transition-colors flex items-center">
            <i class="fa-solid fa-print mr-2"></i> Print Payslip
        </button>
        <button onclick="window.close()" class="bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 px-6 py-2 rounded-lg font-bold shadow-sm transition-colors">
            Close
        </button>
    </div>

</body>
</html>
