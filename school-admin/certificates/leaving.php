<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$student_id = $_GET['student_id'] ?? 0;

if (!$school_id || !$student_id) {
    die("Invalid Request. Student ID is missing.");
}

$database = new Database();
$conn = $database->getConnection();

$student = null;
$school = null;
if ($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT s.*, c.class_name 
            FROM students s 
            LEFT JOIN classes c ON s.class_id = c.id 
            WHERE s.id = :id AND s.school_id = :sid
        ");
        $stmt->bindParam(':id', $student_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        $schoolStmt = $conn->prepare("SELECT * FROM schools WHERE id = :sid");
        $schoolStmt->bindParam(':sid', $school_id);
        $schoolStmt->execute();
        $school = $schoolStmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

if (!$student || !$school) {
    die("Student or School not found.");
}

$verifyString = "leaving-" . $student['id'];
$verifyHash = hash_hmac('sha256', $verifyString, APP_SECRET);
$verifyUrl = "http://" . $_SERVER['HTTP_HOST'] . "/shalahub/verify.php?type=leaving&student_id=" . $student['id'] . "&hash=" . $verifyHash;
$qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($verifyUrl);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Leaving Certificate - <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .print-border { border: 2px solid #b91c1c !important; padding: 20px !important; }
            .bg-watermark { background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" opacity="0.05"><text x="50" y="50" transform="rotate(-45 50 50)" font-size="10" text-anchor="middle" fill="black">SHALAHUB</text></svg>'); background-size: cover; }
        }
        .cert-container { width: 210mm; min-height: 297mm; margin: 0 auto; background: white; }
    </style>
</head>
<body class="bg-gray-100 py-8">

    <div class="max-w-[210mm] mx-auto mb-4 no-print flex justify-end gap-3">
        <button onclick="window.close()" class="px-4 py-2 bg-gray-500 text-white rounded shadow">Close</button>
        <button onclick="window.print()" class="px-4 py-2 bg-red-600 text-white rounded shadow">Print LC</button>
    </div>

    <div class="cert-container shadow-xl bg-white relative print-border border-4 border-red-900 p-8 flex flex-col bg-watermark">
        
        <!-- Header -->
        <div class="text-center mb-6 flex items-center justify-between">
            <div class="w-20 h-20 flex-shrink-0">
                <?php if (!empty($school['logo'])): ?>
                    <img src="../../uploads/logos/<?php echo htmlspecialchars($school['logo']); ?>" alt="Logo" class="w-full h-full object-contain">
                <?php endif; ?>
            </div>
            <div class="flex-1 px-4">
                <h1 class="text-3xl font-bold text-red-900 uppercase tracking-widest mb-1"><?php echo htmlspecialchars($school['school_name']); ?></h1>
                <p class="text-gray-700 text-sm font-semibold mb-1">AFFILIATED TO THE CENTRAL BOARD OF SECONDARY EDUCATION</p>
                <p class="text-gray-600 text-xs"><?php echo htmlspecialchars($school['address']); ?></p>
                <p class="text-gray-600 text-xs">School Code: <?php echo htmlspecialchars($school['school_code']); ?></p>
            </div>
            <div class="w-20 h-20 flex-shrink-0"></div>
        </div>

        <div class="border-b-2 border-red-900 mb-6"></div>

        <!-- Title & Meta -->
        <div class="flex justify-between items-center mb-6 px-4">
            <div>
                <p class="text-sm font-bold">LC No: <span class="border-b border-gray-400 px-6 font-mono text-red-600"><?php echo rand(1000, 9999); ?></span></p>
                <p class="text-sm font-bold mt-2">Admission No: <span class="border-b border-gray-400 px-4"><?php echo htmlspecialchars($student['admission_no'] ?: '_____'); ?></span></p>
            </div>
            <div class="text-center border-2 border-gray-800 p-2 rounded shadow-sm">
                <h2 class="text-xl font-bold uppercase tracking-wide">School Leaving Certificate</h2>
            </div>
            <div class="text-right">
                <p class="text-sm font-bold">Date of Issue: <span class="border-b border-gray-400 px-4"><?php echo date('d-m-Y'); ?></span></p>
            </div>
        </div>

        <!-- Body content -->
        <div class="flex-1 px-8 text-[15px]">
            <div class="overflow-x-auto">
<table class="w-full border-collapse">
                <tbody>
                    <tr class="mb-4 block">
                        <td class="w-8 align-top font-bold text-gray-700">1.</td>
                        <td class="w-64 font-semibold text-gray-700">Name of Pupil</td>
                        <td class="font-bold border-b border-gray-500 uppercase px-2 w-full">: <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                    </tr>
                    <tr class="mb-4 block">
                        <td class="w-8 align-top font-bold text-gray-700">2.</td>
                        <td class="w-64 font-semibold text-gray-700">Mother's Name</td>
                        <td class="font-bold border-b border-gray-500 uppercase px-2 w-full">: _________________________</td>
                    </tr>
                    <tr class="mb-4 block">
                        <td class="w-8 align-top font-bold text-gray-700">3.</td>
                        <td class="w-64 font-semibold text-gray-700">Father's / Guardian's Name</td>
                        <td class="font-bold border-b border-gray-500 uppercase px-2 w-full">: <?php echo htmlspecialchars($student['parent_name'] ?? '_________________'); ?></td>
                    </tr>
                    <tr class="mb-4 block">
                        <td class="w-8 align-top font-bold text-gray-700">4.</td>
                        <td class="w-64 font-semibold text-gray-700">Nationality</td>
                        <td class="font-bold border-b border-gray-500 uppercase px-2 w-full">: Indian</td>
                    </tr>
                    <tr class="mb-4 block">
                        <td class="w-8 align-top font-bold text-gray-700">5.</td>
                        <td class="w-64 font-semibold text-gray-700">Date of first admission in School</td>
                        <td class="font-bold border-b border-gray-500 px-2 w-full">: _________ in Class _________</td>
                    </tr>
                    <tr class="mb-4 block">
                        <td class="w-8 align-top font-bold text-gray-700">6.</td>
                        <td class="w-64 font-semibold text-gray-700">Date of Birth (in Christian Era)</td>
                        <td class="font-bold border-b border-gray-500 px-2 w-full">
                            : <?php echo date('d-M-Y', strtotime($student['dob'] ?: date('Y-m-d'))); ?> 
                        </td>
                    </tr>
                    <tr class="mb-4 block">
                        <td class="w-8 align-top font-bold text-gray-700">7.</td>
                        <td class="w-64 font-semibold text-gray-700">Class in which pupil last studied</td>
                        <td class="font-bold border-b border-gray-500 px-2 w-full">: <?php echo htmlspecialchars($student['class_name'] ?? '__________'); ?></td>
                    </tr>
                    <tr class="mb-4 block">
                        <td class="w-8 align-top font-bold text-gray-700">8.</td>
                        <td class="w-64 font-semibold text-gray-700">School/Board Annual Examination</td>
                        <td class="font-bold border-b border-gray-500 px-2 w-full">: Passed</td>
                    </tr>
                    <tr class="mb-4 block">
                        <td class="w-8 align-top font-bold text-gray-700">9.</td>
                        <td class="w-64 font-semibold text-gray-700">Whether failed, if so once/twice</td>
                        <td class="font-bold border-b border-gray-500 px-2 w-full">: No</td>
                    </tr>
                    <tr class="mb-4 block">
                        <td class="w-8 align-top font-bold text-gray-700">10.</td>
                        <td class="w-64 font-semibold text-gray-700">Subjects Studied</td>
                        <td class="font-bold border-b border-gray-500 px-2 w-full">: English, Maths, Science, Social, Comp.</td>
                    </tr>
                    <tr class="mb-4 block">
                        <td class="w-8 align-top font-bold text-gray-700">11.</td>
                        <td class="w-64 font-semibold text-gray-700">Qualified for promotion</td>
                        <td class="font-bold border-b border-gray-500 px-2 w-full">: Yes</td>
                    </tr>
                    <tr class="mb-4 block">
                        <td class="w-8 align-top font-bold text-gray-700">12.</td>
                        <td class="w-64 font-semibold text-gray-700">General Conduct</td>
                        <td class="font-bold border-b border-gray-500 px-2 w-full">: Good</td>
                    </tr>
                    <tr class="mb-4 block">
                        <td class="w-8 align-top font-bold text-gray-700">13.</td>
                        <td class="w-64 font-semibold text-gray-700">Reason for leaving</td>
                        <td class="font-bold border-b border-gray-500 px-2 w-full">: Parents' Request</td>
                    </tr>
                </tbody>
            </table>
</div>
            
            <p class="mt-8 text-sm text-gray-600 font-semibold italic text-center">Certified that the above information is in accordance with the School Register.</p>
        </div>

        <!-- Footer signatures -->
        <div class="flex justify-between items-end px-8 mt-12 pt-8 relative">
            <div class="text-center z-10">
                <p class="mb-2">Date: <strong><?php echo date('d / m / Y'); ?></strong></p>
                <div class="w-40 border-t border-gray-400 mt-12 pt-2 text-sm font-bold text-gray-600">Prepared By</div>
            </div>
            
            <div class="absolute left-8 bottom-4 flex flex-col items-center">
                <img src="<?php echo $qrCodeUrl; ?>" alt="Verify QR" class="w-20 h-20 mb-1 border p-1 bg-white">
                <p class="text-[8px] text-gray-500 font-sans tracking-wide">SCAN TO VERIFY</p>
            </div>
            <div class="text-center">
                <div class="w-40 border-t border-gray-600 mt-16 pt-2 text-sm font-bold text-gray-800">Clerk / Checked By</div>
            </div>
            <div class="text-center relative">
                <div class="w-24 h-24 rounded-full border border-red-800 flex items-center justify-center opacity-30 absolute bottom-12 left-1/2 -translate-x-1/2">
                    <span class="text-xs font-bold text-center">SEAL</span>
                </div>
                <div class="w-48 border-t border-gray-600 mt-16 pt-2 text-sm font-bold text-gray-800">Principal Sign & Seal</div>
            </div>
        </div>

    </div>
</body>
</html>

