<?php
$page = 'students';
$pageTitle = 'Student ID Card - Schoolos';
$topbarTitle = 'Generate ID Card';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$student_id = $_GET['id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

// Fetch student and school details
$student = [];
$school = [];
if ($student_id && $conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM students WHERE id = :id AND school_id = :sid");
        $stmt->bindParam(':id', $student_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $schoolStmt = $conn->prepare("SELECT * FROM schools WHERE id = :sid");
        $schoolStmt->bindParam(':sid', $school_id);
        $schoolStmt->execute();
        $school = $schoolStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$student) {
            echo "<script>window.location.href = 'index.php';</script>";
            exit;
        }
    } catch (PDOException $e) {
        echo "Error fetching data.";
        exit;
    }
} else {
    echo "<script>window.location.href = 'index.php';</script>";
    exit;
}

$fullName = htmlspecialchars($student['first_name'] . ' ' . $student['last_name']);
$initial = strtoupper(substr($student['first_name'], 0, 1));

// Generate QR Code
$verifyString = "idcard-" . $student_id;
$verifyHash = hash_hmac('sha256', $verifyString, APP_SECRET);
$verifyUrl = "http://" . $_SERVER['HTTP_HOST'] . "/schoolos/verify.php?type=idcard&student_id=" . $student_id . "&hash=" . $verifyHash;
$qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($verifyUrl);
$qrCodeHtml = '<img src="' . htmlspecialchars($qrCodeUrl, ENT_QUOTES, 'UTF-8') . '" alt="QR" class="w-8 h-8 mx-auto mix-blend-multiply">';
?>

<style>
    @media print {
        body * { visibility: hidden; }
        #id-card-container, #id-card-container * { visibility: visible; }
        #id-card-container {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding-top: 20px;
        }
        .no-print { display: none !important; }
    }
</style>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        
        <div class="flex items-center justify-between mb-6 no-print">
            <div>
                <a href="view.php?id=<?php echo $student_id; ?>" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Profile</a>
                <h1 class="text-2xl font-bold text-gray-900">Student ID Card</h1>
            </div>
            <button onclick="window.print()" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-print mr-2"></i> Print ID Card
            </button>
        </div>

        <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100 flex justify-center no-print mb-6">
            <p class="text-gray-500 text-sm"><i class="fa-solid fa-circle-info mr-1"></i> Ensure your printer is set to print background graphics and colors.</p>
        </div>

        <!-- Printable ID Card Container -->
        <div id="id-card-container" class="flex justify-center">
            
            <!-- Standard ID Card Portrait Format (2.125" x 3.375") -->
            <div class="w-[250px] h-[390px] bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden relative flex flex-col">
                
                <!-- Card Header (School Info) -->
                <div class="bg-blue-700 text-white text-center py-4 px-2 relative z-10 shrink-0">
                    <h3 class="text-sm font-bold leading-tight uppercase"><?php echo htmlspecialchars($school['school_name'] ?? 'School Name'); ?></h3>
                    <p class="text-[10px] opacity-80 leading-tight mt-1"><?php echo htmlspecialchars($school['contact_email'] ?? 'info@school.com'); ?></p>
                </div>

                <!-- Profile Image -->
                <div class="flex justify-center -mt-8 relative z-20 shrink-0">
                    <div class="w-20 h-20 bg-white rounded-full p-1 shadow-md overflow-hidden">
                        <?php if (!empty($student['doc_passport'])): ?>
                            <img src="../../<?php echo htmlspecialchars($student['doc_passport']); ?>" alt="Profile" class="w-full h-full object-cover rounded-full">
                        <?php else: ?>
                            <div class="w-full h-full rounded-full bg-blue-100 flex items-center justify-center text-3xl font-bold text-blue-600">
                                <?php echo $initial; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Student Details -->
                <div class="text-center px-4 pt-3 pb-2 flex-1 flex flex-col">
                    <h2 class="text-lg font-bold text-gray-900 leading-none"><?php echo $fullName; ?></h2>
                    <p class="text-xs text-blue-600 font-semibold mt-1">Student</p>
                    
                    <div class="mt-4 text-left text-[11px] text-gray-700 space-y-2 mx-auto w-full max-w-[180px]">
                        <div class="flex">
                            <span class="w-16 font-semibold text-gray-900">Adm No:</span>
                            <span class="font-mono"><?php echo htmlspecialchars($student['admission_no']); ?></span>
                        </div>
                        <div class="flex">
                            <span class="w-16 font-semibold text-gray-900">Class:</span>
                            <span>Class <?php echo htmlspecialchars($student['class_id'] ?? '-'); ?></span>
                        </div>
                        <div class="flex">
                            <span class="w-16 font-semibold text-gray-900">DOB:</span>
                            <span><?php echo date('d/m/Y', strtotime($student['dob'])); ?></span>
                        </div>
                        <div class="flex">
                            <span class="w-16 font-semibold text-gray-900">Parent:</span>
                            <span class="truncate"><?php echo htmlspecialchars($student['parent_name'] ?: '-'); ?></span>
                        </div>
                        <div class="flex">
                            <span class="w-16 font-semibold text-gray-900">Contact:</span>
                            <span><?php echo htmlspecialchars($student['parent_mobile'] ?: '-'); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Footer / Barcode Area -->
                <div class="bg-gray-50 border-t border-gray-100 py-2 text-center shrink-0 flex items-center justify-center gap-2">
                    <?php echo $qrCodeHtml; ?>
                    <div class="font-mono text-[10px] tracking-widest text-gray-500 text-left">
                        SCAN TO<br>VERIFY
                    </div>
                </div>
            </div>

        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
