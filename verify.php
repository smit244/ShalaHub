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
} elseif (in_array($type, ['idcard', 'bonafide', 'character', 'leaving', 'attendance', 'conduct', 'excellence', 'participation', 'scholarship', 'study'])) {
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
            
        } elseif (in_array($type, ['idcard', 'bonafide', 'character', 'leaving', 'attendance', 'conduct', 'excellence', 'participation', 'scholarship', 'study'])) {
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
    <title>Document Verification - SchoolOS</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;1,600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        serif: ['Playfair Display', 'serif'],
                    },
                    colors: {
                        brand: {
                            50: '#f0fdfa',
                            500: '#14b8a6',
                            900: '#134e4a',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { 
            background-color: #f8fafc;
            color: #0f172a;
        }
        .verified-badge {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }
        .invalid-badge {
            background: #fff1f2;
            color: #e11d48;
            border: 1px solid #fecdd3;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px dashed #e2e8f0;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.03;
            pointer-events: none;
            width: 80%;
            height: auto;
            z-index: 0;
        }
        .content-z {
            position: relative;
            z-index: 10;
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">

<div class="w-full max-w-md bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-slate-100 relative overflow-hidden">
    
    <?php if (!empty($documentData['logo'])): ?>
        <img src="/schoolos/uploads/school_<?php echo $school_id; ?>/logos/<?php echo htmlspecialchars($documentData['logo']); ?>" alt="" class="watermark">
    <?php else: ?>
        <i class="fa-solid fa-award watermark text-[200px] text-slate-900"></i>
    <?php endif; ?>

    <div class="p-8 content-z">
        <!-- Header -->
        <div class="text-center mb-8">
            <?php if (!empty($documentData['logo'])): ?>
                <img src="/schoolos/uploads/school_<?php echo $school_id; ?>/logos/<?php echo htmlspecialchars($documentData['logo']); ?>" alt="Logo" class="h-16 mx-auto mb-4">
            <?php else: ?>
                <div class="w-16 h-16 mx-auto mb-4 bg-slate-50 rounded-full flex items-center justify-center border border-slate-100">
                    <i class="fa-solid fa-building-columns text-2xl text-slate-400"></i>
                </div>
            <?php endif; ?>
            <h1 class="text-xl font-bold text-slate-800"><?php echo htmlspecialchars($documentData['school_name'] ?? 'SchoolOS Education'); ?></h1>
            <p class="text-xs text-slate-400 uppercase tracking-widest font-semibold mt-1">Official Verification</p>
        </div>

        <?php if ($isValid && $documentData): ?>
            
            <div class="flex flex-col items-center mb-8">
                <div class="w-16 h-16 bg-emerald-50 rounded-full flex items-center justify-center text-emerald-500 text-3xl mb-3 border border-emerald-100">
                    <i class="fa-solid fa-check"></i>
                </div>
                <h2 class="text-2xl font-serif font-bold text-emerald-600 italic">Verified Authentic</h2>
                <div class="verified-badge px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider mt-3 inline-flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Record Found
                </div>
            </div>

            <div class="bg-slate-50 rounded-xl p-5 border border-slate-100 mb-6">
                
                <?php if ($type === 'idcard'): ?>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Document</span><span class="text-sm font-semibold text-slate-800">Student ID Card</span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Name</span><span class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($documentData['first_name'] . ' ' . $documentData['last_name']); ?></span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Admission No</span><span class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($documentData['admission_no']); ?></span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Class</span><span class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($documentData['class_name'] . ' - ' . $documentData['section_name']); ?></span></div>
                    
                <?php elseif (in_array($type, ['bonafide', 'character', 'leaving', 'attendance', 'conduct', 'excellence', 'participation', 'scholarship', 'study'])): ?>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Document</span><span class="text-sm font-semibold text-slate-800"><?php echo ucfirst($type); ?> Certificate</span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Name</span><span class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($documentData['first_name'] . ' ' . $documentData['last_name']); ?></span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Admission No</span><span class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($documentData['admission_no']); ?></span></div>
                    
                <?php elseif ($type === 'certificate'): ?>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Document</span><span class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($documentData['certificate_type']); ?> Certificate</span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Issued To</span><span class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($documentData['first_name'] . ' ' . $documentData['last_name']); ?></span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Admission No</span><span class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($documentData['admission_no']); ?></span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Issue Date</span><span class="text-sm font-semibold text-slate-800"><?php echo date('d M Y', strtotime($documentData['issue_date'])); ?></span></div>
                    
                <?php elseif ($type === 'document'): ?>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Document</span><span class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($documentData['document_type']); ?></span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Name</span><span class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($documentData['first_name'] . ' ' . $documentData['last_name']); ?></span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Admission No</span><span class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($documentData['admission_no']); ?></span></div>
                    
                <?php elseif ($type === 'marksheet'): ?>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Document</span><span class="text-sm font-semibold text-slate-800">Report Card</span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Name</span><span class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($documentData['first_name'] . ' ' . $documentData['last_name']); ?></span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Examination</span><span class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($documentData['exam_name']); ?></span></div>
                    
                    <div class="mt-4 pt-4 border-t border-slate-200">
                        <p class="text-[10px] text-slate-400 uppercase tracking-wider font-bold mb-3">Marks Verified</p>
                        <div class="space-y-2">
                            <?php foreach($documentData['marks'] as $m): ?>
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-600"><?php echo htmlspecialchars($m['subject_name']); ?></span>
                                <span class="font-bold text-slate-800"><?php echo $m['marks_obtained']; ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                <?php elseif ($type === 'feeslip'): ?>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Document</span><span class="text-sm font-semibold text-slate-800">Fee Receipt</span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Receipt No</span><span class="text-sm font-semibold text-slate-800">#<?php echo htmlspecialchars($documentData['receipt_no']); ?></span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Student</span><span class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($documentData['first_name'] . ' ' . $documentData['last_name']); ?></span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Amount</span><span class="text-sm font-bold text-emerald-600">₹<?php echo number_format($documentData['amount'], 2); ?></span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Date</span><span class="text-sm font-semibold text-slate-800"><?php echo date('d M Y', strtotime($documentData['payment_date'])); ?></span></div>
                    
                <?php elseif ($type === 'payslip'): ?>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Document</span><span class="text-sm font-semibold text-slate-800">Payslip</span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Employee</span><span class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($documentData['employee_name']); ?></span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Month</span><span class="text-sm font-semibold text-slate-800"><?php echo date('F Y', mktime(0, 0, 0, $documentData['month'], 1, $documentData['year'])); ?></span></div>
                    <div class="detail-row"><span class="text-xs text-slate-500 font-medium">Net Salary</span><span class="text-sm font-bold text-emerald-600">₹<?php echo number_format($documentData['net_salary'], 2); ?></span></div>
                <?php endif; ?>

            </div>

            <div class="text-center">
                <div class="mt-8 text-center text-sm font-medium text-slate-400 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-lock"></i> Secured by Veyndex Infosolutions
                </div>
            </div>

        <?php else: ?>
            
            <div class="flex flex-col items-center mb-8">
                <div class="w-16 h-16 bg-rose-50 rounded-full flex items-center justify-center text-rose-500 text-3xl mb-3 border border-rose-100">
                    <i class="fa-solid fa-xmark"></i>
                </div>
                <h2 class="text-2xl font-serif font-bold text-rose-600 italic">Invalid Document</h2>
                <div class="invalid-badge px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider mt-3 inline-flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Record Not Found
                </div>
            </div>
            
            <div class="bg-rose-50 border border-rose-100 p-5 rounded-xl text-sm text-rose-700 text-center leading-relaxed">
                This QR code does not match any official records. The document may be forged, modified, or revoked.
            </div>
            
        <?php endif; ?>
    </div>
</div>

</body>
</html>
