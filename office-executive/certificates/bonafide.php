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

// Generate QR Code
$verifyString = "bonafide-" . $student_id;
$verifyHash = hash_hmac("sha256", $verifyString, APP_SECRET);
$verifyUrl = "http://" . $_SERVER["HTTP_HOST"] . "/shalahub/verify.php?type=bonafide&student_id=" . $student_id . "&hash=" . $verifyHash;
$qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($verifyUrl);
$qrCodeHtml = '<img src="' . htmlspecialchars($qrCodeUrl, ENT_QUOTES, "UTF-8") . '" alt="Verify QR Code" style="width: 80px; height: 80px; mix-blend-mode: multiply;">';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bonafide Certificate - <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .print-border { border: 8px solid #1e3a8a !important; padding: 40px !important; }
        }
        .cert-container { width: 210mm; min-height: 297mm; margin: 0 auto; background: white; }
    </style>
</head>
<body class="bg-gray-100 py-8">

    <div class="max-w-[210mm] mx-auto mb-4 no-print flex justify-end gap-3">
        <button onclick="window.close()" class="px-4 py-2 bg-gray-500 text-white rounded shadow">Close</button>
        <button onclick="window.print()" class="px-4 py-2 bg-blue-600 text-white rounded shadow">Print Certificate</button>
        <?php if (!defined('STUDENT_VIEW')): ?>
        <form action="send_certificate.php" method="POST" class="inline">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($_GET['request_id'] ?? ''); ?>">
            <input type="hidden" name="student_id" value="<?php echo htmlspecialchars($student_id); ?>">
            <input type="hidden" name="certificate_type" value="Bonafide">
            <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded shadow hover:bg-green-700">Send to Student Portal</button>
        </form>
        <?php endif; ?>
    </div>

    <div class="cert-container shadow-xl bg-white relative print-border border-[10px] border-blue-900 p-12 flex flex-col">
        
        <!-- Header -->
        <div class="text-center mb-10 border-b-2 border-gray-300 pb-6 flex items-center justify-between">
            <div class="w-24 h-24 flex-shrink-0">
                <?php if (!empty($school['logo'])): ?>
                    <img src="../../uploads/logos/<?php echo htmlspecialchars($school['logo']); ?>" alt="Logo" class="w-full h-full object-contain">
                <?php endif; ?>
            </div>
            <div class="flex-1 px-4">
                <h1 class="text-4xl font-bold text-blue-900 uppercase tracking-wider mb-2"><?php echo htmlspecialchars($school['school_name']); ?></h1>
                <p class="text-gray-600"><?php echo htmlspecialchars($school['address']); ?></p>
                <p class="text-gray-600">Email: <?php echo htmlspecialchars($school['email'] ?: '-'); ?> | Phone: <?php echo htmlspecialchars($school['phone'] ?: '-'); ?></p>
            </div>
            <div class="w-24 h-24 flex-shrink-0"></div> <!-- Placeholder for balance -->
        </div>

        <!-- Title -->
        <div class="text-center mb-12">
            <h2 class="text-3xl font-serif font-bold italic text-gray-800 underline decoration-gray-400 decoration-2 underline-offset-8">Bonafide Certificate</h2>
        </div>

        <!-- Body content -->
        <div class="flex-1 text-lg leading-loose text-gray-800 font-serif text-justify px-8">
            <p class="mb-4">
                This is to certify that 
                <strong class="mx-2 uppercase border-b border-gray-400 px-2 min-w-[200px] inline-block text-center">
                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                </strong>,
            </p>
            <p class="mb-4">
                Son/Daughter of 
                <strong class="mx-2 uppercase border-b border-gray-400 px-2 min-w-[250px] inline-block text-center">
                    <?php echo htmlspecialchars($student['parent_name'] ?? '_________________'); ?>
                </strong>,
            </p>
            <p class="mb-4">
                is a bonafide student of this institution. He/She is presently studying in Class 
                <strong class="mx-2 border-b border-gray-400 px-4 inline-block text-center">
                    <?php echo htmlspecialchars($student['class_name'] ?? '__________'); ?>
                </strong> 
                bearing Roll No 
                <strong class="mx-2 border-b border-gray-400 px-4 inline-block text-center">
                    <?php echo htmlspecialchars($student['roll_no'] ?: '____'); ?>
                </strong> 
                during the academic year <span class="font-bold border-b border-gray-400 px-2"><?php echo date('Y'); ?>-<?php echo date('Y', strtotime('+1 year')); ?></span>.
            </p>
            
            <p class="mb-4">
                According to our school records, his/her date of birth is 
                <strong class="mx-2 border-b border-gray-400 px-4 inline-block text-center">
                    <?php echo date('d / m / Y', strtotime($student['dob'] ?: date('Y-m-d'))); ?>
                </strong>.
            </p>

            <p class="mt-8">
                To the best of my knowledge, he/she bears a good moral character.
            </p>
        </div>

        <!-- Footer signatures -->
        <div class="flex justify-between items-end px-8 mt-20 pt-8">
            <div class="text-center">
                <p class="mb-2">Date: <strong><?php echo date('d / m / Y'); ?></strong></p>
                <div class="w-40 border-t border-gray-400 mt-12 pt-2 text-sm font-bold text-gray-600">Prepared By</div>
            </div>
            
            <div class="w-32 h-32 rounded-full border-2 border-blue-800 flex items-center justify-center opacity-30 mx-auto absolute left-1/2 bottom-32 -translate-x-1/2">
                <span class="text-sm font-bold text-center transform -rotate-12">SCHOOL<br>SEAL</span>
            </div>

            <div class="text-center">
                <div class="w-40 border-t border-gray-400 mt-[72px] pt-2 text-sm font-bold text-gray-600">Principal Signature</div>
            </div>
        </div>

    
        <!-- QR Code -->
        <div class="absolute bottom-12 left-12 flex flex-col items-center">
            <?php echo $qrCodeHtml ?? ""; ?>
            <span class="text-[8px] mt-1 text-gray-500 font-sans">Scan to Verify</span>
        </div>
    </div>
</body>
</html>
