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

$verifyString = "payslip-" . $payslip['id'];
$verifyHash = hash_hmac('sha256', $verifyString, APP_SECRET);
$verifyUrl = "http://" . $_SERVER['HTTP_HOST'] . "/schoolos/verify.php?type=payslip&payslip_id=" . $payslip['id'] . "&hash=" . $verifyHash;
$qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=" . urlencode($verifyUrl);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip - <?php echo $monthName . ' ' . $payslip['year']; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f3f4f6; }
        @media print {
            body { background: #fff; margin: 0; padding: 0; }
            .print-hide { display: none !important; }
            .print-area { box-shadow: none !important; margin: 0 !important; max-width: 100% !important; border: 1px solid #e5e7eb !important; border-radius: 0 !important; }
        }
    </style>
</head>
<body class="py-10 flex justify-center">

    <div class="print-area w-full max-w-4xl bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100 relative">
        
        <!-- Watermark -->
        <div class="absolute inset-0 flex items-center justify-center opacity-[0.03] pointer-events-none z-0 print-hide">
            <i class="fa-solid fa-file-invoice-dollar text-[300px]"></i>
        </div>

        <div class="relative z-10 p-10">
            <!-- Header -->
            <div class="flex justify-between items-start border-b border-gray-200 pb-8 mb-8">
                <div class="flex items-center gap-4">
                    <?php if (!empty($school['logo'])): ?>
                        <img src="/schoolos/uploads/school_<?php echo $school_id; ?>/logos/<?php echo htmlspecialchars($school['logo']); ?>" alt="Logo" class="w-16 h-16 object-contain">
                    <?php else: ?>
                        <div class="w-16 h-16 bg-indigo-600 rounded-2xl flex items-center justify-center text-white text-3xl shadow-lg shadow-indigo-200 print:bg-gray-800 print:shadow-none">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>
                    <?php endif; ?>
                    <div>
                        <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight"><?php echo htmlspecialchars($school['school_name'] ?? 'School Name'); ?></h1>
                        <p class="text-sm text-gray-500 mt-1"><i class="fa-solid fa-location-dot mr-1"></i> <?php echo htmlspecialchars($school['address'] ?? 'School Address'); ?></p>
                        <p class="text-sm text-gray-500 mt-0.5"><i class="fa-solid fa-envelope mr-1"></i> <?php echo htmlspecialchars($school['email'] ?? ''); ?> | <i class="fa-solid fa-phone mr-1"></i> <?php echo htmlspecialchars($school['mobile'] ?? ''); ?></p>
                    </div>
                </div>
                <div class="text-right flex items-center gap-6 justify-end">
                    <div class="text-center">
                        <img src="<?php echo $qrCodeUrl; ?>" alt="Verify QR" class="w-16 h-16 border border-gray-200 rounded p-1 mx-auto bg-white">
                        <p class="text-[8px] text-gray-400 mt-1 uppercase tracking-widest">Scan to Verify</p>
                    </div>
                    <div>
                        <h2 class="text-3xl font-black text-gray-200 uppercase tracking-widest print:text-gray-400">Payslip</h2>
                        <p class="text-sm font-bold text-indigo-600 mt-2"><?php echo $monthName . ' ' . $payslip['year']; ?></p>
                    </div>
                </div>
            </div>

            <!-- Employee Info -->
            <div class="bg-gray-50 rounded-xl p-6 mb-8 border border-gray-100">
                <h3 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-4">Employee Details</h3>
                <div class="grid grid-cols-2 gap-x-8 gap-y-4">
                    <div>
                        <p class="text-xs text-gray-500 mb-1">Employee Name</p>
                        <p class="text-base font-bold text-gray-900"><?php echo htmlspecialchars($payslip['name']); ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 mb-1">Bank Name</p>
                        <p class="text-base font-bold text-gray-900"><?php echo htmlspecialchars($payslip['bank_name'] ?? '-'); ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 mb-1">Designation</p>
                        <p class="text-base font-bold text-gray-900 capitalize"><?php echo str_replace('_', ' ', $payslip['role']); ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 mb-1">Account No</p>
                        <p class="text-base font-bold text-gray-900"><?php echo htmlspecialchars($payslip['account_number'] ?? '-'); ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 mb-1">Email ID</p>
                        <p class="text-base font-bold text-gray-900"><?php echo htmlspecialchars($payslip['email']); ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 mb-1">PF No / UAN</p>
                        <p class="text-base font-bold text-gray-900"><?php echo htmlspecialchars($payslip['pf_number'] ?? '-'); ?> / <?php echo htmlspecialchars($payslip['uan_number'] ?? '-'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Salary Details -->
            <div class="grid grid-cols-2 gap-8 mb-8 border border-gray-200 rounded-xl overflow-hidden">
                <!-- Earnings -->
                <div class="border-r border-gray-200 bg-white">
                    <div class="bg-gray-50 p-4 border-b border-gray-200">
                        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Earnings</h3>
                    </div>
                    <div class="p-0">
                        <div class="overflow-x-auto">
<table class="w-full text-sm">
                            <tr class="border-b border-gray-50">
                                <td class="py-4 px-6 text-gray-600 font-medium">Basic Salary</td>
                                <td class="py-4 px-6 text-right font-bold text-gray-900">₹<?php echo number_format($payslip['basic_salary'], 2); ?></td>
                            </tr>
                            <tr class="border-b border-gray-50">
                                <td class="py-4 px-6 text-gray-600 font-medium">Allowances</td>
                                <td class="py-4 px-6 text-right font-bold text-gray-900">₹<?php echo number_format($payslip['allowances'], 2); ?></td>
                            </tr>
                            <tr>
                                <td class="py-4 px-6 text-gray-600 font-medium">Bonus</td>
                                <td class="py-4 px-6 text-right font-bold text-gray-900">₹<?php echo number_format($payslip['bonus'], 2); ?></td>
                            </tr>
                        </table>
</div>
                    </div>
                </div>
                
                <!-- Deductions -->
                <div class="bg-white">
                    <div class="bg-gray-50 p-4 border-b border-gray-200">
                        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Deductions</h3>
                    </div>
                    <div class="p-0">
                        <div class="overflow-x-auto">
<table class="w-full text-sm">
                            <tr class="border-b border-gray-50">
                                <td class="py-3 px-6 text-gray-600 font-medium">PF Deduction</td>
                                <td class="py-3 px-6 text-right font-bold text-gray-900">₹<?php echo number_format($payslip['pf_deduction'], 2); ?></td>
                            </tr>
                            <tr class="border-b border-gray-50">
                                <td class="py-3 px-6 text-gray-600 font-medium">ESIC</td>
                                <td class="py-3 px-6 text-right font-bold text-gray-900">₹<?php echo number_format($payslip['esic_deduction'], 2); ?></td>
                            </tr>
                            <tr class="border-b border-gray-50">
                                <td class="py-3 px-6 text-gray-600 font-medium">Tax / TDS</td>
                                <td class="py-3 px-6 text-right font-bold text-gray-900">₹<?php echo number_format($payslip['tax_deduction'], 2); ?></td>
                            </tr>
                            <tr class="border-b border-gray-50">
                                <td class="py-3 px-6 text-gray-600 font-medium">Unpaid Leave</td>
                                <td class="py-3 px-6 text-right font-bold text-gray-900">₹<?php echo number_format($payslip['unpaid_leave_deduction'], 2); ?></td>
                            </tr>
                            <tr>
                                <td class="py-3 px-6 text-gray-600 font-medium">Other Deductions</td>
                                <td class="py-3 px-6 text-right font-bold text-gray-900">₹<?php echo number_format($payslip['deductions'], 2); ?></td>
                            </tr>
                        </table>
</div>
                    </div>
                </div>
                
                <!-- Totals -->
                <div class="col-span-2 grid grid-cols-2 bg-gray-50 border-t border-gray-200">
                    <div class="p-4 px-6 flex justify-between items-center border-r border-gray-200">
                        <span class="text-sm font-bold text-gray-500 uppercase tracking-wider">Total Earnings</span>
                        <span class="text-lg font-black text-emerald-600">₹<?php echo number_format($totalEarnings, 2); ?></span>
                    </div>
                    <div class="p-4 px-6 flex justify-between items-center">
                        <span class="text-sm font-bold text-gray-500 uppercase tracking-wider">Total Deductions</span>
                        <span class="text-lg font-black text-rose-600">₹<?php echo number_format($totalDeductions, 2); ?></span>
                    </div>
                </div>
            </div>

            <!-- Net Pay -->
            <div class="bg-indigo-50 border border-indigo-100 p-6 rounded-xl flex justify-between items-center mb-8">
                <div>
                    <h3 class="text-indigo-900 font-bold text-lg">Net Salary Payable</h3>
                    <p class="text-sm text-indigo-700 mt-1">Payment Status: <span class="uppercase font-bold"><?php echo htmlspecialchars($payslip['status']); ?></span> via <?php echo htmlspecialchars($payslip['payment_method']); ?></p>
                </div>
                <div class="text-3xl font-black text-indigo-700">
                    ₹<?php echo number_format($payslip['net_salary'], 2); ?>
                </div>
            </div>

            <!-- Footer Signatures -->
            <div class="flex justify-between items-end mt-16 pt-8 border-t border-gray-100">
                <div class="text-xs text-gray-400">
                    <p>This is a computer-generated payslip and does not require a physical signature.</p>
                </div>
                <div class="text-center w-48">
                    <div class="border-b-2 border-gray-300 pb-2 mb-2"></div>
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Authorized Signatory</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="print-hide fixed bottom-8 right-8 flex gap-3">
        <button onclick="window.close()" class="w-12 h-12 bg-white rounded-full shadow-lg border border-gray-200 flex items-center justify-center text-gray-600 hover:text-gray-900 hover:bg-gray-50 transition-colors" title="Close">
            <i class="fa-solid fa-xmark text-xl"></i>
        </button>
        <button onclick="window.print()" class="w-14 h-14 bg-indigo-600 rounded-full shadow-lg shadow-indigo-600/30 flex items-center justify-center text-white hover:bg-indigo-700 hover:scale-105 transition-all" title="Print Payslip">
            <i class="fa-solid fa-print text-xl"></i>
        </button>
    </div>

</body>
</html>

