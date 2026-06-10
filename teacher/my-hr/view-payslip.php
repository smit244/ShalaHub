<?php
session_start();
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['user_id'])) {
    die("Unauthorized");
}

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;
$user_id = $_SESSION['user_id'] ?? 0;
$payslip_id = $_GET['id'] ?? 0;

$payslip = null;
$school = null;
if ($conn) {
    try {
        // Fetch payslip and employee details
        $query = "SELECT s.*, u.name, u.role, u.email, p.pf_number, p.esic_number, p.uan_number, p.bank_name, p.account_number, p.ifsc_code 
                  FROM salary_payments s 
                  JOIN users u ON s.employee_user_id = u.id 
                  LEFT JOIN employee_payroll_details p ON u.id = p.user_id 
                  WHERE s.id = :id";
        
        // Security check: If school_admin or office_executive, they can view any payslip for their school.
        // If teacher, they can only view their own.
        if (isset($_SESSION['school_admin_id']) || isset($_SESSION['office_executive_id'])) {
            $query .= " AND s.school_id = :sid";
            $stmt = $conn->prepare($query);
            $stmt->execute([':id' => $payslip_id, ':sid' => $school_id]);
        } else {
            $query .= " AND s.school_id = :sid AND s.employee_user_id = :uid";
            $stmt = $conn->prepare($query);
            $stmt->execute([':id' => $payslip_id, ':sid' => $school_id, ':uid' => $user_id]);
        }
        
        $payslip = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($payslip) {
            // Fetch school details
            $sch_query = "SELECT * FROM schools WHERE id = :sid";
            $sch_stmt = $conn->prepare($sch_query);
            $sch_stmt->execute([':sid' => $school_id]);
            $school = $sch_stmt->fetch(PDO::FETCH_ASSOC);
        }
        
    } catch (PDOException $e) {
        die("Error fetching payslip.");
    }
}

if (!$payslip) {
    die("Payslip not found or access denied.");
}

$monthName = date('F', mktime(0, 0, 0, $payslip['month'], 10));
$totalEarnings = $payslip['basic_salary'] + $payslip['allowances'] + $payslip['bonus'];
$totalDeductions = $payslip['deductions'] + $payslip['pf_deduction'] + $payslip['esic_deduction'] + $payslip['tax_deduction'] + $payslip['unpaid_leave_deduction'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip - <?php echo $monthName . ' ' . $payslip['year']; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background: #f3f4f6; }
        .payslip-container { max-w: 800px; margin: 40px auto; background: #fff; padding: 40px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        @media print {
            body { background: #fff; }
            .payslip-container { box-shadow: none; margin: 0 auto; padding: 0; max-w: 100%; }
            .no-print { display: none !important; }
        }
        .border-t-thick { border-top: 2px solid #111827; }
    </style>
</head>
<body>

    <div class="payslip-container border border-gray-200">
        <!-- Header -->
        <div class="flex justify-between items-center border-b pb-6 mb-6">
            <div class="flex items-center">
                <?php if (!empty($school['logo'])): ?>
                    <img src="/Shalahub/uploads/logos/<?php echo htmlspecialchars($school['logo']); ?>" alt="Logo" class="h-16 mr-4">
                <?php else: ?>
                    <div class="w-16 h-16 bg-gray-200 flex items-center justify-center mr-4 text-gray-500 font-bold text-xl rounded">LOGO</div>
                <?php endif; ?>
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 uppercase tracking-wider"><?php echo htmlspecialchars($school['school_name'] ?? 'School Name'); ?></h1>
                    <p class="text-sm text-gray-500"><?php echo htmlspecialchars($school['address'] ?? 'School Address'); ?></p>
                    <p class="text-sm text-gray-500">Email: <?php echo htmlspecialchars($school['email'] ?? ''); ?> | Phone: <?php echo htmlspecialchars($school['mobile'] ?? ''); ?></p>
                </div>
            </div>
            <div class="text-right">
                <h2 class="text-3xl font-bold text-gray-200 uppercase tracking-widest">Payslip</h2>
                <p class="text-gray-900 font-bold mt-1"><?php echo $monthName . ' ' . $payslip['year']; ?></p>
            </div>
        </div>

        <!-- Employee Info -->
        <div class="grid grid-cols-2 gap-8 mb-8">
            <div>
                <table class="w-full text-sm">
                    <tr><td class="py-1 text-gray-500 w-1/3">Employee Name:</td><td class="py-1 font-semibold text-gray-900"><?php echo htmlspecialchars($payslip['name']); ?></td></tr>
                    <tr><td class="py-1 text-gray-500">Designation:</td><td class="py-1 font-semibold text-gray-900 capitalize"><?php echo str_replace('_', ' ', $payslip['role']); ?></td></tr>
                    <tr><td class="py-1 text-gray-500">Email ID:</td><td class="py-1 font-semibold text-gray-900"><?php echo htmlspecialchars($payslip['email']); ?></td></tr>
                </table>
            </div>
            <div>
                <table class="w-full text-sm">
                    <tr><td class="py-1 text-gray-500 w-1/3">Bank Name:</td><td class="py-1 font-semibold text-gray-900"><?php echo htmlspecialchars($payslip['bank_name'] ?? '-'); ?></td></tr>
                    <tr><td class="py-1 text-gray-500">Account No:</td><td class="py-1 font-semibold text-gray-900"><?php echo htmlspecialchars($payslip['account_number'] ?? '-'); ?></td></tr>
                    <tr><td class="py-1 text-gray-500">PF No:</td><td class="py-1 font-semibold text-gray-900"><?php echo htmlspecialchars($payslip['pf_number'] ?? '-'); ?></td></tr>
                    <tr><td class="py-1 text-gray-500">UAN:</td><td class="py-1 font-semibold text-gray-900"><?php echo htmlspecialchars($payslip['uan_number'] ?? '-'); ?></td></tr>
                </table>
            </div>
        </div>

        <!-- Salary Details -->
        <div class="grid grid-cols-2 gap-0 border border-gray-300 mb-8">
            <!-- Earnings -->
            <div class="border-r border-gray-300">
                <div class="bg-gray-100 p-2 text-center font-bold text-gray-800 border-b border-gray-300">Earnings</div>
                <table class="w-full text-sm">
                    <tr class="border-b border-gray-100">
                        <td class="py-3 px-4 text-gray-700">Basic Salary</td>
                        <td class="py-3 px-4 text-right font-medium">₹<?php echo number_format($payslip['basic_salary'], 2); ?></td>
                    </tr>
                    <tr class="border-b border-gray-100">
                        <td class="py-3 px-4 text-gray-700">Allowances</td>
                        <td class="py-3 px-4 text-right font-medium">₹<?php echo number_format($payslip['allowances'], 2); ?></td>
                    </tr>
                    <tr class="border-b border-gray-100">
                        <td class="py-3 px-4 text-gray-700">Bonus</td>
                        <td class="py-3 px-4 text-right font-medium">₹<?php echo number_format($payslip['bonus'], 2); ?></td>
                    </tr>
                </table>
            </div>
            
            <!-- Deductions -->
            <div>
                <div class="bg-gray-100 p-2 text-center font-bold text-gray-800 border-b border-gray-300">Deductions</div>
                <table class="w-full text-sm">
                    <tr class="border-b border-gray-100">
                        <td class="py-3 px-4 text-gray-700">PF Deduction</td>
                        <td class="py-3 px-4 text-right font-medium">₹<?php echo number_format($payslip['pf_deduction'], 2); ?></td>
                    </tr>
                    <tr class="border-b border-gray-100">
                        <td class="py-3 px-4 text-gray-700">ESIC</td>
                        <td class="py-3 px-4 text-right font-medium">₹<?php echo number_format($payslip['esic_deduction'], 2); ?></td>
                    </tr>
                    <tr class="border-b border-gray-100">
                        <td class="py-3 px-4 text-gray-700">Tax / TDS</td>
                        <td class="py-3 px-4 text-right font-medium">₹<?php echo number_format($payslip['tax_deduction'], 2); ?></td>
                    </tr>
                    <tr class="border-b border-gray-100">
                        <td class="py-3 px-4 text-gray-700">Unpaid Leave</td>
                        <td class="py-3 px-4 text-right font-medium">₹<?php echo number_format($payslip['unpaid_leave_deduction'], 2); ?></td>
                    </tr>
                    <tr class="border-b border-gray-100">
                        <td class="py-3 px-4 text-gray-700">Other Deductions</td>
                        <td class="py-3 px-4 text-right font-medium">₹<?php echo number_format($payslip['deductions'], 2); ?></td>
                    </tr>
                </table>
            </div>
            
            <!-- Totals -->
            <div class="border-r border-t-thick border-gray-300 p-3 bg-gray-50 flex justify-between items-center">
                <span class="font-bold text-gray-900">Total Earnings</span>
                <span class="font-bold text-gray-900">₹<?php echo number_format($totalEarnings, 2); ?></span>
            </div>
            <div class="border-t-thick border-gray-300 p-3 bg-gray-50 flex justify-between items-center">
                <span class="font-bold text-gray-900">Total Deductions</span>
                <span class="font-bold text-gray-900">₹<?php echo number_format($totalDeductions, 2); ?></span>
            </div>
        </div>

        <!-- Net Pay -->
        <div class="bg-blue-50 border border-blue-200 p-6 rounded-lg flex justify-between items-center mb-8">
            <div>
                <h3 class="text-blue-900 font-bold text-lg">Net Salary Payable</h3>
                <p class="text-sm text-blue-700">Payment Status: <span class="uppercase font-bold"><?php echo htmlspecialchars($payslip['status']); ?></span> via <?php echo htmlspecialchars($payslip['payment_method']); ?></p>
            </div>
            <div class="text-3xl font-black text-blue-800">
                ₹<?php echo number_format($payslip['net_salary'], 2); ?>
            </div>
        </div>

        <!-- Footer Signatures -->
        <div class="flex justify-between items-end pt-16 px-8">
            <div class="text-center">
                <div class="border-t border-gray-400 w-40 pt-2 text-sm text-gray-600 font-medium">Employer Signature</div>
            </div>
            <div class="text-center">
                <div class="border-t border-gray-400 w-40 pt-2 text-sm text-gray-600 font-medium">Employee Signature</div>
            </div>
        </div>
        
        <!-- Print Button -->
        <div class="text-center mt-12 no-print">
            <button onclick="window.print()" class="bg-gray-900 text-white px-8 py-3 rounded-lg font-bold shadow hover:bg-gray-800 transition">
                <i class="fa-solid fa-print mr-2"></i> Print Payslip / Save as PDF
            </button>
        </div>
    </div>

</body>
</html>
