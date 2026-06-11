<?php
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;

$payment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$payment_id || !$student_id) {
    die("Invalid request or unauthorized access.");
}

$receipt = null;
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT p.*, f.title as fee_title, f.description, 
                                s.first_name, s.last_name, s.roll_no, c.class_name,
                                sch.school_name, sch.address as school_address, sch.email as school_email, sch.phone as school_phone
                                FROM fee_payments p
                                JOIN fee_structure f ON p.fee_structure_id = f.id
                                JOIN students s ON p.student_id = s.id
                                LEFT JOIN classes c ON s.class_id = c.id
                                JOIN schools sch ON s.school_id = sch.id
                                WHERE p.id = :pid AND p.student_id = :sid AND s.school_id = :schid LIMIT 1");
        $stmt->execute([':pid' => $payment_id, ':sid' => $student_id, ':schid' => $school_id]);
        $receipt = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

if (!$receipt) {
    die("Receipt not found or you don't have permission to view it.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?php echo htmlspecialchars($receipt['receipt_no']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f3f4f6; }
        @media print {
            body { background: #fff; margin: 0; padding: 0; }
            .print-hide { display: none !important; }
            .print-area { box-shadow: none !important; margin: 0 !important; max-width: 100% !important; }
        }
    </style>
</head>
<body class="py-10 flex justify-center">

    <div class="print-area w-full max-w-3xl bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100 relative">
        
        <!-- Watermark -->
        <div class="absolute inset-0 flex items-center justify-center opacity-[0.03] pointer-events-none z-0">
            <i class="fa-solid fa-graduation-cap text-[300px]"></i>
        </div>

        <div class="relative z-10 p-10">
            
            <!-- Header -->
            <div class="flex justify-between items-start border-b border-gray-200 pb-8 mb-8">
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 bg-indigo-600 rounded-2xl flex items-center justify-center text-white text-3xl shadow-lg shadow-indigo-200">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight"><?php echo htmlspecialchars($receipt['school_name']); ?></h1>
                        <p class="text-sm text-gray-500 mt-1"><i class="fa-solid fa-location-dot mr-1"></i> <?php echo htmlspecialchars($receipt['school_address'] ?? 'City, Country'); ?></p>
                        <p class="text-sm text-gray-500 mt-0.5"><i class="fa-solid fa-phone mr-1"></i> <?php echo htmlspecialchars($receipt['school_phone'] ?? '+1 234 567 890'); ?> | <i class="fa-solid fa-envelope mr-1"></i> <?php echo htmlspecialchars($receipt['school_email'] ?? 'contact@school.com'); ?></p>
                    </div>
                </div>
                <div class="text-right">
                    <h2 class="text-3xl font-black text-gray-200 uppercase tracking-widest">Receipt</h2>
                    <p class="text-sm font-bold text-indigo-600 mt-2">#<?php echo htmlspecialchars($receipt['receipt_no']); ?></p>
                    <p class="text-xs text-gray-500 font-medium mt-1">Date: <?php echo date('d M, Y', strtotime($receipt['payment_date'])); ?></p>
                </div>
            </div>

            <!-- Student Info -->
            <div class="bg-gray-50 rounded-xl p-6 mb-8 border border-gray-100">
                <h3 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-4">Received From</h3>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs text-gray-500">Student Name</p>
                        <p class="text-base font-bold text-gray-900"><?php echo htmlspecialchars($receipt['first_name'] . ' ' . $receipt['last_name']); ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Class & Section</p>
                        <p class="text-base font-bold text-gray-900"><?php echo htmlspecialchars($receipt['class_name'] ?? 'N/A'); ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Roll No</p>
                        <p class="text-base font-bold text-gray-900 font-mono"><?php echo htmlspecialchars($receipt['roll_no'] ?? '-'); ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Payment Mode</p>
                        <p class="text-base font-bold text-emerald-600"><i class="fa-solid fa-circle-check mr-1"></i> <?php echo htmlspecialchars($receipt['payment_mode'] ?? 'Online'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="mb-8 border border-gray-200 rounded-xl overflow-hidden">
                <div class="overflow-x-auto">`r`n<table class="w-full text-left">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="p-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Description</th>
                            <th class="p-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr>
                            <td class="p-6">
                                <p class="text-base font-bold text-gray-900"><?php echo htmlspecialchars($receipt['fee_title']); ?></p>
                                <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($receipt['description']); ?></p>
                            </td>
                            <td class="p-6 text-right font-bold text-gray-900 text-lg">
                                ₹<?php echo number_format($receipt['amount'], 2); ?>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-gray-50 border-t border-gray-200">
                        <tr>
                            <td class="p-4 text-right text-sm font-bold text-gray-600 uppercase tracking-wider">Total Amount Received</td>
                            <td class="p-4 text-right text-2xl font-black text-indigo-600">₹<?php echo number_format($receipt['amount'], 2); ?></td>
                        </tr>
                    </tfoot>
                </table>`r`n</div>
            </div>

            <!-- Footer -->
            <div class="flex justify-between items-end mt-16 pt-8 border-t border-gray-100">
                <div class="text-xs text-gray-400">
                    <p>This is a computer-generated receipt and does not require a physical signature.</p>
                    <p class="mt-1">Generated on: <?php echo date('d M, Y h:i A'); ?></p>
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
        <button onclick="window.close()" class="w-12 h-12 bg-white rounded-full shadow-lg border border-gray-200 flex items-center justify-center text-gray-600 hover:text-gray-900 hover:bg-gray-50 transition-colors">
            <i class="fa-solid fa-xmark text-xl"></i>
        </button>
        <button onclick="window.print()" class="w-14 h-14 bg-indigo-600 rounded-full shadow-lg shadow-indigo-600/30 flex items-center justify-center text-white hover:bg-indigo-700 hover:scale-105 transition-all">
            <i class="fa-solid fa-print text-xl"></i>
        </button>
    </div>

</body>
</html>

