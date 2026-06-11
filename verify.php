<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/Super admin/config/database.php';

$type = $_GET['type'] ?? '';
$hash = $_GET['hash'] ?? '';

// Determine parameters based on type
$paramsString = "";
$isValid = false;
$documentData = null;

if ($type === 'marksheet') {
    $student_id = $_GET['student_id'] ?? 0;
    $exam_id = $_GET['exam_id'] ?? 0;
    $paramsString = "marksheet-$student_id-$exam_id";
} elseif ($type === 'idcard' || $type === 'bonafide' || $type === 'character' || $type === 'leaving') {
    $student_id = $_GET['student_id'] ?? 0;
    $paramsString = "$type-$student_id";
} elseif ($type === 'certificate') {
    $cert_id = $_GET['cert_id'] ?? 0;
    $paramsString = "certificate-$cert_id";
} elseif ($type === 'document') {
    $template_id = $_GET['template_id'] ?? 0;
    $student_id = $_GET['student_id'] ?? 0;
    $paramsString = "document-$template_id-$student_id";
} elseif ($type === 'feeslip') {
    $receipt_id = $_GET['receipt_id'] ?? 0;
    $paramsString = "feeslip-$receipt_id";
} elseif ($type === 'payslip') {
    $payslip_id = $_GET['payslip_id'] ?? 0;
    $paramsString = "payslip-$payslip_id";
}

// Verify Hash
if ($paramsString !== '') {
    $expectedHash = hash_hmac('sha256', $paramsString, APP_SECRET);
    if (hash_equals($expectedHash, $hash)) {
        $isValid = true;
    }
}

// Fetch Data if Valid
if ($isValid) {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        if ($type === 'marksheet') {
            // Fetch student and exam details
            $stmt = $conn->prepare("
                SELECT s.first_name, s.last_name, s.admission_no, c.class_name, sec.section_name, e.exam_name, e.start_date, sch.school_name, sch.logo
                FROM students s
                JOIN classes c ON s.class_id = c.id
                JOIN sections sec ON s.section_id = sec.id
                JOIN exams e ON e.id = :eid
                JOIN schools sch ON s.school_id = sch.id
                WHERE s.id = :sid
            ");
            $stmt->execute([':sid' => $student_id, ':eid' => $exam_id]);
            $documentData = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Fetch marks
            $stmt = $conn->prepare("
                SELECT sub.subject_name, m.marks_obtained 
                FROM marks m 
                JOIN subjects sub ON m.subject_id = sub.id 
                WHERE m.student_id = :sid AND m.exam_id = :eid
            ");
            $stmt->execute([':sid' => $student_id, ':eid' => $exam_id]);
            $documentData['marks'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } elseif ($type === 'idcard' || $type === 'bonafide' || $type === 'character' || $type === 'leaving') {
            $stmt = $conn->prepare("
                SELECT s.*, c.class_name, sec.section_name, sch.school_name, sch.logo
                FROM students s
                JOIN classes c ON s.class_id = c.id
                JOIN sections sec ON s.section_id = sec.id
                JOIN schools sch ON s.school_id = sch.id
                WHERE s.id = :sid
            ");
            $stmt->execute([':sid' => $student_id]);
            $documentData = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } elseif ($type === 'certificate') {
            $stmt = $conn->prepare("
                SELECT cert.*, s.first_name, s.last_name, s.admission_no, sch.school_name, sch.logo
                FROM certificates cert
                JOIN students s ON cert.student_id = s.id
                JOIN schools sch ON s.school_id = sch.id
                WHERE cert.id = :cid
            ");
            $stmt->execute([':cid' => $cert_id]);
            $documentData = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } elseif ($type === 'document') {
            $stmt = $conn->prepare("
                SELECT dt.template_name as document_type, s.first_name, s.last_name, s.admission_no, sch.school_name, sch.logo
                FROM document_templates dt
                JOIN students s ON s.id = :sid
                JOIN schools sch ON sch.id = dt.school_id
                WHERE dt.id = :tid
            ");
            $stmt->execute([':sid' => $student_id, ':tid' => $template_id]);
            $documentData = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } elseif ($type === 'feeslip') {
            $stmt = $conn->prepare("
                SELECT f.*, s.first_name, s.last_name, s.admission_no, c.class_name, sch.school_name, sch.logo
                FROM fee_payments f
                JOIN students s ON f.student_id = s.id
                JOIN classes c ON s.class_id = c.id
                JOIN schools sch ON s.school_id = sch.id
                WHERE f.id = :rid
            ");
            $stmt->execute([':rid' => $receipt_id]);
            $documentData = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } elseif ($type === 'payslip') {
            $stmt = $conn->prepare("
                SELECT p.*, u.name as employee_name, u.role, sch.school_name, sch.logo
                FROM salary_payments p
                JOIN users u ON p.employee_user_id = u.id
                JOIN schools sch ON p.school_id = sch.id
                WHERE p.id = :pid
            ");
            $stmt->execute([':pid' => $payslip_id]);
            $documentData = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        $isValid = false; // Query failed, maybe bad data
    }
    
    // If query returned false, mark invalid
    if (!$documentData) {
        $isValid = false;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Verification - ShalaHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f3f4f6; }
        .success-pulse { animation: pulseGreen 2s infinite; }
        @keyframes pulseGreen {
            0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.4); }
            70% { box-shadow: 0 0 0 15px rgba(34, 197, 94, 0); }
            100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">

<div class="w-full max-w-md bg-white rounded-2xl shadow-xl overflow-hidden relative">
    <!-- Header -->
    <div class="bg-indigo-900 text-white p-5 text-center relative">
        <h1 class="text-xl font-bold tracking-wide">ShalaHub Verification</h1>
        <p class="text-xs text-indigo-200 mt-1 uppercase tracking-widest">Official Document System</p>
    </div>

    <div class="p-6">
        <?php if ($isValid && $documentData): ?>
            
            <div class="flex flex-col items-center mb-6">
                <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center text-green-500 text-4xl mb-4 success-pulse border-4 border-white shadow-lg">
                    <i class="fa-solid fa-check"></i>
                </div>
                <h2 class="text-2xl font-black text-gray-800">VERIFIED</h2>
                <p class="text-sm text-gray-500 font-medium">Authentic Document</p>
            </div>

            <!-- Organization Details -->
            <div class="text-center mb-6 pb-6 border-b border-gray-100">
                <?php if (!empty($documentData['logo'])): ?>
                    <img src="/shalahub/<?php echo htmlspecialchars($documentData['logo']); ?>" alt="Logo" class="h-12 mx-auto mb-2">
                <?php endif; ?>
                <h3 class="font-bold text-gray-800"><?php echo htmlspecialchars($documentData['school_name'] ?? 'ShalaHub School'); ?></h3>
            </div>

            <!-- Document Specific Details -->
            <div class="space-y-4">
                
                <?php if ($type === 'idcard'): ?>
                    <div><p class="text-xs text-gray-500">Document Type</p><p class="font-semibold text-gray-800">Student ID Card</p></div>
                    <div><p class="text-xs text-gray-500">Student Name</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['first_name'] . ' ' . $documentData['last_name']); ?></p></div>
                    <div><p class="text-xs text-gray-500">Admission No</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['admission_no']); ?></p></div>
                    <div><p class="text-xs text-gray-500">Class & Section</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['class_name'] . ' - ' . $documentData['section_name']); ?></p></div>
                    
                <?php elseif (in_array($type, ['bonafide', 'character', 'leaving'])): ?>
                    <div><p class="text-xs text-gray-500">Document Type</p><p class="font-semibold text-gray-800"><?php echo ucfirst($type); ?> Certificate Verification</p></div>
                    <div><p class="text-xs text-gray-500">Student Name</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['first_name'] . ' ' . $documentData['last_name']); ?></p></div>
                    <div><p class="text-xs text-gray-500">Admission No</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['admission_no']); ?></p></div>
                    <div><p class="text-xs text-gray-500">Current Status</p><p class="font-bold text-green-600 text-lg">Verified Institution Record</p></div>

                <?php elseif ($type === 'certificate'): ?>
                    <div><p class="text-xs text-gray-500">Document Type</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['certificate_type']); ?> Certificate</p></div>
                    <div><p class="text-xs text-gray-500">Issued To</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['first_name'] . ' ' . $documentData['last_name']); ?></p></div>
                    <div><p class="text-xs text-gray-500">Admission No</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['admission_no']); ?></p></div>
                    <div><p class="text-xs text-gray-500">Issue Date</p><p class="font-semibold text-gray-800"><?php echo date('d M Y', strtotime($documentData['issue_date'])); ?></p></div>
                    
                <?php elseif ($type === 'document'): ?>
                    <div><p class="text-xs text-gray-500">Document Type</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['document_type']); ?></p></div>
                    <div><p class="text-xs text-gray-500">Student Name</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['first_name'] . ' ' . $documentData['last_name']); ?></p></div>
                    <div><p class="text-xs text-gray-500">Admission No</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['admission_no']); ?></p></div>
                    <div><p class="text-xs text-gray-500">Current Status</p><p class="font-bold text-green-600 text-lg">Verified Institution Record</p></div>

                <?php elseif ($type === 'marksheet'): ?>
                    <div><p class="text-xs text-gray-500">Document Type</p><p class="font-semibold text-gray-800">Report Card / Marksheet</p></div>
                    <div><p class="text-xs text-gray-500">Student</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['first_name'] . ' ' . $documentData['last_name']); ?></p></div>
                    <div><p class="text-xs text-gray-500">Exam</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['exam_name']); ?> (<?php echo date('M Y', strtotime($documentData['start_date'])); ?>)</p></div>
                    
                    <div class="mt-4 pt-4 border-t border-gray-100">
                        <p class="text-xs text-gray-500 mb-2">Verified Marks:</p>
                        <table class="w-full text-sm text-left">
                            <tr class="text-gray-400 border-b border-gray-100"><th class="pb-1 font-medium">Subject</th><th class="pb-1 font-medium text-right">Marks</th></tr>
                            <?php foreach($documentData['marks'] as $m): ?>
                            <tr><td class="py-1 font-medium text-gray-700"><?php echo htmlspecialchars($m['subject_name']); ?></td><td class="py-1 text-right text-gray-900"><?php echo $m['marks_obtained']; ?></td></tr>
                            <?php endforeach; ?>
                        </table>
                    </div>

                <?php elseif ($type === 'feeslip'): ?>
                    <div><p class="text-xs text-gray-500">Document Type</p><p class="font-semibold text-gray-800">Fee Payment Receipt</p></div>
                    <div><p class="text-xs text-gray-500">Receipt No</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['receipt_no']); ?></p></div>
                    <div><p class="text-xs text-gray-500">Student</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['first_name'] . ' ' . $documentData['last_name']); ?> (Class <?php echo htmlspecialchars($documentData['class_name']); ?>)</p></div>
                    <div><p class="text-xs text-gray-500">Amount Paid</p><p class="font-bold text-green-600 text-lg">₹<?php echo number_format($documentData['amount'], 2); ?></p></div>
                    <div><p class="text-xs text-gray-500">Payment Date</p><p class="font-semibold text-gray-800"><?php echo date('d M Y', strtotime($documentData['payment_date'])); ?></p></div>
                    <div><p class="text-xs text-gray-500">Payment Mode</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['payment_mode']); ?></p></div>
                    
                <?php elseif ($type === 'payslip'): ?>
                    <div><p class="text-xs text-gray-500">Document Type</p><p class="font-semibold text-gray-800">Employee Payslip</p></div>
                    <div><p class="text-xs text-gray-500">Employee</p><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($documentData['employee_name']); ?> (<?php echo ucfirst($documentData['role']); ?>)</p></div>
                    <div><p class="text-xs text-gray-500">Salary Month</p><p class="font-semibold text-gray-800"><?php echo date('F Y', mktime(0, 0, 0, $documentData['month'], 1, $documentData['year'])); ?></p></div>
                    <div><p class="text-xs text-gray-500">Net Salary Paid</p><p class="font-bold text-green-600 text-lg">₹<?php echo number_format($documentData['net_salary'], 2); ?></p></div>
                    <div><p class="text-xs text-gray-500">Status</p><p class="font-semibold text-gray-800 uppercase"><?php echo htmlspecialchars($documentData['status']); ?></p></div>
                <?php endif; ?>

            </div>

            <div class="mt-8 pt-4 border-t border-gray-100 text-center text-xs text-gray-400">
                Secured by ShalaHub Verification Engine
            </div>

        <?php else: ?>
            
            <div class="flex flex-col items-center my-6">
                <div class="w-20 h-20 bg-red-100 rounded-full flex items-center justify-center text-red-500 text-4xl mb-4 border-4 border-white shadow-sm">
                    <i class="fa-solid fa-xmark"></i>
                </div>
                <h2 class="text-2xl font-black text-gray-800">INVALID</h2>
                <p class="text-sm text-red-500 font-medium text-center mt-2">This document could not be verified.</p>
            </div>
            
            <div class="bg-red-50 p-4 rounded-xl text-sm text-red-700">
                <p><i class="fa-solid fa-triangle-exclamation mr-2"></i> The QR code you scanned is either invalid, forged, or the document has been revoked from our system.</p>
            </div>
            
        <?php endif; ?>
    </div>
</div>

</body>
</html>
