<?php
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';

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
                                sch.school_name, sch.address as school_address, sch.email as school_email, sch.phone as school_phone, sch.school_code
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

// Function to convert amount to words
if (!function_exists('convertNumberToWord')) {
    function convertNumberToWord($num = false) {
        $num = str_replace(array(',', ' '), '' , trim($num));
        if(! $num) {
            return false;
        }
        $num = (int) $num;
        $words = array();
        $list1 = array('', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen');
        $list2 = array('', 'Ten', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety', 'Hundred');
        $list3 = array('', 'Thousand', 'Million', 'Billion', 'Trillion');
        $num_length = strlen($num);
        $levels = (int) (($num_length + 2) / 3);
        $max_length = $levels * 3;
        $num = substr('00' . $num, -$max_length);
        $num_levels = str_split($num, 3);
        for ($i = 0; $i < count($num_levels); $i++) {
            $levels--;
            $hundreds = (int) ($num_levels[$i] / 100);
            $hundreds = ($hundreds ? ' ' . $list1[$hundreds] . ' hundred' . ( $hundreds == 1 ? '' : 's' ) . ' ' : '');
            $tens = (int) ($num_levels[$i] % 100);
            $singles = '';
            if ( $tens < 20 ) {
                $tens = ($tens ? ' ' . $list1[$tens] . ' ' : '' );
            } else {
                $tens = (int)($tens / 10);
                $tens = ' ' . $list2[$tens] . ' ';
                $singles = (int) ($num_levels[$i] % 10);
                $singles = ' ' . $list1[$singles] . ' ';
            }
            $words[] = $hundreds . $tens . $singles . ( ( $levels && ( int ) ( $num_levels[$i] ) ) ? ' ' . $list3[$levels] . ' ' : '' );
        }
        $commas = count($words);
        if ($commas > 1) {
            $commas = $commas - 1;
        }
        return trim(implode(' ', $words));
    }
}

// Fetch Custom Template from DB
$html = '';
$css = '';
$is_custom = false;
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT html_content, css_content FROM school_template_settings WHERE school_id = ? AND template_id = 'fee_receipt'");
        $stmt->execute([$school_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row['html_content'])) {
            $html = $row['html_content'];
            $css = $row['css_content'];
            $is_custom = true;
        } else {
            die("<div style='padding:40px;text-align:center;font-family:sans-serif;'><h2>Template Not Found</h2><p>The school has not configured a fee receipt template.</p></div>");
        }
    } catch (PDOException $e) {
        die("Error fetching template.");
    }
}

// Generate QR Code
$verifyString = "feeslip-" . $receipt['id'];
$verifyHash = hash_hmac('sha256', $verifyString, APP_SECRET);
$verifyUrl = "http://" . $_SERVER['HTTP_HOST'] . "/schoolos/verify.php?type=feeslip&receipt_id=" . $receipt['id'] . "&hash=" . $verifyHash;
$qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($verifyUrl);
$qrCodeHtml = '<img src="' . htmlspecialchars($qrCodeUrl, ENT_QUOTES, 'UTF-8') . '" alt="Verify QR Code" style="width: 80px; height: 80px; mix-blend-mode: multiply;">';

// Prepare Shortcode Replacements
$replacements = [
    '[school_name]' => htmlspecialchars($receipt['school_name'] ?? 'SchoolOS School'),
    '[school_address]' => htmlspecialchars($receipt['school_address'] ?? 'School Address'),
    '[school_phone]' => htmlspecialchars($receipt['school_phone'] ?? 'School Phone'),
    '[school_email]' => htmlspecialchars($receipt['school_email'] ?? 'School Email'),
    '[school_code]' => htmlspecialchars($receipt['school_code'] ?? 'School Code'),
    '[receipt_no]' => htmlspecialchars($receipt['receipt_no']),
    '[student_name]' => htmlspecialchars($receipt['first_name'] . ' ' . $receipt['last_name']),
    '[class]' => htmlspecialchars($receipt['class_name'] ?? 'N/A'),
    '[roll_no]' => htmlspecialchars($receipt['roll_no'] ?? '-'),
    '[amount]' => number_format($receipt['amount'], 2),
    '[total_amount]' => number_format($receipt['amount'], 2),
    '[amount_words]' => convertNumberToWord($receipt['amount']) . ' Only',
    '[exam_fee]' => '0.00',
    '[transport_fee]' => '0.00',
    '[payment_date]' => date('d M, Y', strtotime($receipt['payment_date'])),
    '[payment_method]' => htmlspecialchars($receipt['payment_mode']),
    '[qr_code]' => $qrCodeHtml
];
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
            @page { margin: 0; size: auto; }
            html, body { height: auto !important; overflow: visible !important; min-height: 100% !important; margin: 0 !important; padding: 0 !important; background: white !important; }
            .print-hide, .print-hidden, .print\:hidden { display: none !important; }
            .print-area { box-shadow: none !important; margin: 0 !important; max-width: 100% !important; height: auto !important; overflow: visible !important; }
        }
        <?php if ($is_custom) echo $css; ?>
    </style>
</head>
<body class="py-10 flex justify-center <?php echo $is_custom ? 'receipt-body' : ''; ?>">

    <?php if ($is_custom): ?>
        <div class="print-area w-full max-w-4xl print-container">
            <?php echo str_replace(array_keys($replacements), array_values($replacements), $html); ?>
        </div>
    <?php endif; ?>

    <!-- Actions -->
    <div class="print-hide fixed bottom-8 right-8 flex gap-3 items-center bg-white p-2 rounded-full shadow-lg border border-gray-100 z-50">
        <select id="printSize" class="text-sm font-semibold border-none bg-transparent focus:ring-0 text-gray-700 cursor-pointer pl-3">
            <option value="A4">A4 Size</option>
            <option value="A5">A5 Size</option>
            <option value="thermal">Thermal (80mm)</option>
        </select>
        <div class="h-8 w-px bg-gray-200"></div>
        <button onclick="window.close()" class="w-10 h-10 bg-gray-50 rounded-full flex items-center justify-center text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-colors" title="Close">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <button onclick="applyPrintSizeAndPrint()" class="w-10 h-10 bg-indigo-600 rounded-full shadow-md shadow-indigo-600/30 flex items-center justify-center text-white hover:bg-indigo-700 hover:scale-105 transition-all" title="Print">
            <i class="fa-solid fa-print"></i>
        </button>
    </div>

    <script>
    function applyPrintSizeAndPrint() {
        const size = document.getElementById('printSize').value;
        let styleTag = document.getElementById('dynamic-print-size');
        if (!styleTag) {
            styleTag = document.createElement('style');
            styleTag.id = 'dynamic-print-size';
            document.head.appendChild(styleTag);
        }
        
        if (size === 'A4') {
            styleTag.innerHTML = '@media print { @page { size: A4 portrait; margin: 0; } .print-container { max-width: 210mm !important; margin: 0 auto; } }';
        } else if (size === 'A5') {
            styleTag.innerHTML = '@media print { @page { size: A5 portrait; margin: 0; } .print-container { max-width: 148mm !important; margin: 0 auto; } }';
        } else if (size === 'thermal') {
            styleTag.innerHTML = '@media print { @page { size: 80mm auto; margin: 0; } .print-container { max-width: 80mm !important; margin: 0 auto; padding: 0 !important; } }';
        }
        
        setTimeout(() => {
            window.print();
        }, 100);
    }
    </script>
</body>
</html>
