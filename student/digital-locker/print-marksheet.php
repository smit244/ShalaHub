<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$student_id = $_GET['student_id'] ?? 0;
$exam_id = $_GET['exam_id'] ?? 0;

// Verify if the logged-in student matches
if ($_SESSION['student_profile_id'] != $student_id && !isset($_SESSION['school_admin_id']) && !isset($_SESSION['teacher_id']) && !isset($_SESSION['office_executive_id'])) {
    die("Unauthorized access.");
}

$db = new Database();
$conn = $db->getConnection();

$documentData = null;
try {
    $stmt = $conn->prepare("
        SELECT s.first_name, s.last_name, s.admission_no, c.class_name, sec.section_name, e.exam_name, e.start_date, sch.school_name, sch.logo, sch.address, sch.email, sch.phone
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
} catch (PDOException $e) {}

if (!$documentData) {
    die("Document not found.");
}

$verifyString = "marksheet-$student_id-$exam_id";
$verifyHash = hash_hmac('sha256', $verifyString, APP_SECRET);
$verifyUrl = "http://" . $_SERVER['HTTP_HOST'] . "/shalahub/verify.php?type=marksheet&student_id=" . $student_id . "&exam_id=" . $exam_id . "&hash=" . $verifyHash;
$qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=" . urlencode($verifyUrl);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marksheet - <?php echo htmlspecialchars($documentData['exam_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .print-container { padding: 0 !important; margin: 0 !important; border: none !important; box-shadow: none !important; }
        }
    </style>
</head>
<body class="bg-gray-100 py-8">

    <div class="max-w-4xl mx-auto mb-4 no-print flex justify-end gap-3">
        <button onclick="window.close()" class="px-4 py-2 bg-gray-500 text-white rounded shadow">Close</button>
        <button onclick="window.print()" class="px-4 py-2 bg-indigo-600 text-white rounded shadow flex items-center"><i class="fa-solid fa-print mr-2"></i> Print Marksheet</button>
    </div>

    <div class="max-w-4xl mx-auto bg-white shadow-xl rounded-xl p-10 print-container relative border border-gray-200">
        
        <!-- Header -->
        <div class="flex items-center justify-between border-b-2 border-indigo-900 pb-6 mb-8">
            <div class="w-24 h-24 flex-shrink-0">
                <?php if (!empty($documentData['logo'])): ?>
                    <img src="../../uploads/logos/<?php echo htmlspecialchars($documentData['logo']); ?>" alt="Logo" class="w-full h-full object-contain">
                <?php endif; ?>
            </div>
            <div class="text-center flex-1 px-4">
                <h1 class="text-3xl font-bold text-indigo-900 uppercase tracking-wider mb-1"><?php echo htmlspecialchars($documentData['school_name']); ?></h1>
                <p class="text-gray-600 text-sm"><?php echo htmlspecialchars($documentData['address'] ?? ''); ?></p>
                <p class="text-gray-600 text-sm">Email: <?php echo htmlspecialchars($documentData['email'] ?? '-'); ?> | Phone: <?php echo htmlspecialchars($documentData['phone'] ?? '-'); ?></p>
            </div>
            <div class="w-24 flex-shrink-0 text-right">
                <img src="<?php echo $qrCodeUrl; ?>" alt="Verify QR" class="w-20 h-20 ml-auto border p-1 bg-white">
                <p class="text-[8px] text-gray-500 mt-1 uppercase tracking-wide">Scan to Verify</p>
            </div>
        </div>

        <div class="text-center mb-8">
            <h2 class="text-xl font-bold bg-indigo-50 text-indigo-900 inline-block px-6 py-2 rounded-full uppercase tracking-widest border border-indigo-100">Official Report Card</h2>
            <p class="text-sm font-semibold text-gray-600 mt-2 uppercase"><?php echo htmlspecialchars($documentData['exam_name']); ?> - <?php echo date('F Y', strtotime($documentData['start_date'])); ?></p>
        </div>

        <!-- Student Details -->
        <div class="grid grid-cols-2 gap-4 mb-8 text-sm">
            <div class="flex border-b border-gray-100 pb-2">
                <span class="w-32 font-bold text-gray-700">Student Name:</span>
                <span class="font-semibold text-gray-900 uppercase"><?php echo htmlspecialchars($documentData['first_name'] . ' ' . $documentData['last_name']); ?></span>
            </div>
            <div class="flex border-b border-gray-100 pb-2">
                <span class="w-32 font-bold text-gray-700">Admission No:</span>
                <span class="font-medium text-gray-900"><?php echo htmlspecialchars($documentData['admission_no']); ?></span>
            </div>
            <div class="flex border-b border-gray-100 pb-2">
                <span class="w-32 font-bold text-gray-700">Class:</span>
                <span class="font-medium text-gray-900">Class <?php echo htmlspecialchars($documentData['class_name']); ?></span>
            </div>
            <div class="flex border-b border-gray-100 pb-2">
                <span class="w-32 font-bold text-gray-700">Section:</span>
                <span class="font-medium text-gray-900"><?php echo htmlspecialchars($documentData['section_name']); ?></span>
            </div>
        </div>

        <!-- Marks Table -->
        <div class="overflow-x-auto">
<table class="w-full text-left border-collapse border border-gray-300 mb-8">
            <thead>
                <tr class="bg-gray-100 border-b border-gray-300">
                    <th class="py-3 px-4 font-bold text-gray-800 border-r border-gray-300">Subject Name</th>
                    <th class="py-3 px-4 font-bold text-gray-800 text-center w-40">Marks Obtained</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $total = 0;
                foreach($documentData['marks'] as $m): 
                    $total += $m['marks_obtained'];
                ?>
                <tr class="border-b border-gray-200">
                    <td class="py-3 px-4 font-medium text-gray-700 border-r border-gray-300"><?php echo htmlspecialchars($m['subject_name']); ?></td>
                    <td class="py-3 px-4 text-center font-bold text-gray-900"><?php echo number_format((float)$m['marks_obtained'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="bg-gray-50 border-t-2 border-gray-400">
                <tr>
                    <td class="py-3 px-4 font-black text-gray-900 text-right uppercase tracking-widest border-r border-gray-300">Total Marks</td>
                    <td class="py-3 px-4 text-center font-black text-indigo-700 text-lg"><?php echo number_format((float)$total, 2); ?></td>
                </tr>
            </tfoot>
        </table>
</div>

        <!-- Footer -->
        <div class="flex justify-between items-end mt-16 pt-8">
            <div class="text-center">
                <div class="w-48 border-t border-gray-400 pt-2 text-sm font-bold text-gray-600">Class Teacher Signature</div>
            </div>
            <div class="text-center">
                <div class="w-48 border-t border-gray-400 pt-2 text-sm font-bold text-gray-600">Principal Signature</div>
            </div>
        </div>

    </div>
</body>
</html>

