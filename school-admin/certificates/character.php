<?php
session_start();
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$student_id = $_GET['student_id'] ?? 0;

if (!$school_id || !$student_id) {
    die("Invalid Request. Student ID is missing.");
}

$database = new Database();
$conn = $database->getConnection();

$student = null;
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
    } catch (PDOException $e) {}
}

if (!$student) {
    die("Student not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Character Certificate - <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .print-border { border: 8px solid #065f46 !important; padding: 40px !important; }
        }
        .cert-container { width: 210mm; min-height: 297mm; margin: 0 auto; background: white; }
    </style>
</head>
<body class="bg-gray-100 py-8">

    <div class="max-w-[210mm] mx-auto mb-4 no-print flex justify-end gap-3">
        <button onclick="window.close()" class="px-4 py-2 bg-gray-500 text-white rounded shadow">Close</button>
        <button onclick="window.print()" class="px-4 py-2 bg-emerald-600 text-white rounded shadow">Print Certificate</button>
    </div>

    <div class="cert-container shadow-xl bg-white relative print-border border-[10px] border-emerald-900 p-12 flex flex-col">
        
        <!-- Header -->
        <div class="text-center mb-10 border-b-2 border-emerald-200 pb-6">
            <h1 class="text-4xl font-bold text-emerald-900 uppercase tracking-wider mb-2">ShalaHub Academy</h1>
            <p class="text-gray-600">123 Education Hub, Knowledge City, State - 380001</p>
            <p class="text-gray-600">Email: info@shalahub.com | Phone: +91 9876543210</p>
        </div>

        <!-- Title -->
        <div class="text-center mb-14">
            <h2 class="text-3xl font-serif font-bold italic text-gray-800 underline decoration-gray-400 decoration-2 underline-offset-8">Character Certificate</h2>
        </div>

        <!-- Body content -->
        <div class="flex-1 text-xl leading-loose text-gray-800 font-serif text-justify px-8">
            <p class="mb-6 indent-12">
                This is to certify that 
                <strong class="mx-2 uppercase border-b border-gray-400 px-4 min-w-[250px] inline-block text-center">
                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                </strong>,
                Son/Daughter of 
                <strong class="mx-2 uppercase border-b border-gray-400 px-4 min-w-[250px] inline-block text-center">
                    <?php echo htmlspecialchars($student['parent_name'] ?? '_________________'); ?>
                </strong> 
                has been a bonafide student of this school from year <span class="font-bold border-b border-gray-400 px-4">________</span> to <span class="font-bold border-b border-gray-400 px-4"><?php echo date('Y'); ?></span>.
            </p>
            
            <p class="mb-6 indent-12">
                He/She has passed / is studying in Class 
                <strong class="mx-2 border-b border-gray-400 px-4 inline-block text-center">
                    <?php echo htmlspecialchars($student['class_name'] ?? '__________'); ?>
                </strong>. During his/her stay in the school, his/her conduct and character have been found to be <strong class="uppercase italic px-2">Excellent / Good / Satisfactory</strong>.
            </p>

            <p class="mb-6 indent-12">
                He/She has not taken part in any activity subversive of school discipline.
            </p>

            <p class="mt-8 text-center italic font-semibold text-lg text-gray-600">
                "I wish him/her all success in his/her future endeavors."
            </p>
        </div>

        <!-- Footer signatures -->
        <div class="flex justify-between items-end px-8 mt-20 pt-8">
            <div class="text-center">
                <p class="mb-2">Date: <strong><?php echo date('d / m / Y'); ?></strong></p>
                <p class="mb-2">Place: <strong>_________________</strong></p>
            </div>
            
            <div class="w-32 h-32 rounded-full border-2 border-emerald-800 flex items-center justify-center opacity-30 mx-auto absolute left-1/2 bottom-32 -translate-x-1/2">
                <span class="text-sm font-bold text-center transform -rotate-12">SCHOOL<br>SEAL</span>
            </div>

            <div class="text-center">
                <div class="w-48 border-t border-gray-400 mt-[72px] pt-2 text-base font-bold text-gray-600">Headmaster / Principal</div>
            </div>
        </div>

    </div>
</body>
</html>
