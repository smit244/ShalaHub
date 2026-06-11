<?php
$page = 'fees';
$pageTitle = 'Print Receipt - Shalahub';
$topbarTitle = 'View Receipt';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$receipt_no = $_GET['id'] ?? '';
$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

require_once __DIR__ . '/../../includes/security.php';

$receipt = null;

if ($conn && !empty($receipt_no)) {
    try {
        $query = "SELECT fp.*, s.first_name, s.last_name, s.admission_no, c.class_name 
                  FROM fee_payments fp 
                  JOIN students s ON fp.student_id = s.id 
                  LEFT JOIN classes c ON s.class_id = c.id
                  WHERE fp.receipt_no = :receipt_no AND s.school_id = :sid";
        $stmt = $conn->prepare($query);
        $stmt->execute([':receipt_no' => $receipt_no, ':sid' => $school_id]);
        $receipt = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($receipt) {
            // Generate QR Code
            $verifyString = "feeslip-" . $receipt['id'];
            $verifyHash = hash_hmac('sha256', $verifyString, APP_SECRET);
            $verifyUrl = "http://" . $_SERVER['HTTP_HOST'] . "/shalahub/verify.php?type=feeslip&receipt_id=" . $receipt['id'] . "&hash=" . $verifyHash;
            $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($verifyUrl);
            $qrCodeHtml = '<img src="' . htmlspecialchars($qrCodeUrl, ENT_QUOTES, 'UTF-8') . '" alt="Verify QR Code" style="width: 80px; height: 80px; mix-blend-mode: multiply;">';

            // Replace Shortcodes
            $replacements = [
                '[payment_date]' => date('d M, Y', strtotime($receipt['payment_date'])),
                '[payment_method]' => htmlspecialchars($receipt['payment_mode']),
                '[qr_code]' => $qrCodeHtml
            ];
        }
    } catch (PDOException $e) {
        $error = "Error fetching receipt: " . $e->getMessage();
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto fade-up">
        
        <div class="flex items-center justify-between mb-6 print:hidden">
            <div>
                <a href="receipts.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Receipts</a>
                <h1 class="text-2xl font-bold text-gray-900">Fee Receipt</h1>
            </div>
            <div>
                <button onclick="window.print()" class="bg-indigo-600 text-white px-6 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-colors shadow-sm flex items-center">
                    <i class="fa-solid fa-print mr-2"></i> Print Receipt
                </button>
            </div>
        </div>

        <?php if ($receipt): ?>
            <div class="bg-white p-10 rounded-2xl shadow-sm border border-gray-100 print:shadow-none print:border-none print:p-0">
                <!-- Receipt Header -->
                <div class="flex justify-between items-start mb-10 pb-6 border-b border-gray-100">
                    <div class="flex-1 text-center">
                        <div class="w-16 h-16 rounded-2xl bg-indigo-600 flex items-center justify-center text-white mx-auto mb-4 print:bg-gray-800">
                            <i class="fa-solid fa-graduation-cap text-2xl"></i>
                        </div>
                        <h2 class="text-3xl font-bold text-gray-900 tracking-tight"><?php echo htmlspecialchars($_SESSION['school_name'] ?? 'ShalaHub School'); ?></h2>
                        <p class="text-sm text-gray-500 mt-1">Fee Payment Receipt</p>
                    </div>
                    <div class="w-24 text-center">
                        <?php echo $replacements['[qr_code]']; ?>
                        <p class="text-[8px] text-gray-400 mt-1 tracking-wider uppercase">Scan to Verify</p>
                    </div>
                </div>

                <!-- Receipt Details Grid -->
                <div class="grid grid-cols-2 gap-x-8 gap-y-6 mb-10">
                    <div>
                        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1">Receipt Number</p>
                        <p class="text-base font-semibold text-gray-900"><?php echo htmlspecialchars($receipt['receipt_no']); ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1">Payment Date</p>
                        <p class="text-base font-semibold text-gray-900"><?php echo $replacements['[payment_date]']; ?></p>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1">Student Name</p>
                        <p class="text-base font-semibold text-gray-900"><?php echo htmlspecialchars($receipt['first_name'] . ' ' . $receipt['last_name']); ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1">Admission No</p>
                        <p class="text-base font-semibold text-gray-900"><?php echo htmlspecialchars($receipt['admission_no'] ?? 'N/A'); ?></p>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1">Class</p>
                        <p class="text-base font-semibold text-gray-900"><?php echo htmlspecialchars($receipt['class_name'] ?? 'N/A'); ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1">Payment Method</p>
                        <p class="text-base font-semibold text-gray-900"><?php echo $replacements['[payment_method]']; ?></p>
                    </div>
                </div>

                <!-- Payment Summary -->
                <div class="bg-gray-50 rounded-xl p-6 border border-gray-100">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-bold text-gray-900">Total Amount Paid</p>
                            <p class="text-xs text-gray-500 mt-0.5">Non-refundable fee payment</p>
                        </div>
                        <div class="text-right">
                            <p class="text-3xl font-bold text-indigo-600 tracking-tight">₹<?php echo number_format($receipt['amount'], 2); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Footer Signatures -->
                <div class="mt-16 flex justify-between px-8 text-center pt-8 border-t border-gray-100 print:mt-24">
                    <div>
                        <div class="w-32 border-b border-gray-300 mb-2 mx-auto"></div>
                        <p class="text-xs font-semibold text-gray-500 uppercase">Cashier Signature</p>
                    </div>
                    <div>
                        <div class="w-32 border-b border-gray-300 mb-2 mx-auto"></div>
                        <p class="text-xs font-semibold text-gray-500 uppercase">Authorized Signatory</p>
                    </div>
                </div>
                
                <div class="text-center mt-12 text-xs text-gray-400">
                    <p>This is a computer-generated receipt and does not require a physical signature.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="bg-white p-12 text-center rounded-2xl shadow-sm border border-gray-100">
                <div class="w-16 h-16 rounded-full bg-rose-50 flex items-center justify-center text-rose-500 mx-auto mb-4">
                    <i class="fa-solid fa-triangle-exclamation text-2xl"></i>
                </div>
                <h2 class="text-xl font-bold text-gray-900 mb-2">Receipt Not Found</h2>
                <p class="text-gray-500">The receipt number you are looking for does not exist or has been deleted.</p>
                <a href="receipts.php" class="inline-flex mt-6 bg-indigo-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-indigo-700 transition-colors">Go to Receipts</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<style>
@media print {
    body { background-color: white !important; }
    .dark-sidebar, .topbar { display: none !important; }
    main { padding: 0 !important; margin: 0 !important; overflow: visible !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
