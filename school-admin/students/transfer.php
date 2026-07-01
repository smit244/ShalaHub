<?php
$page = 'students';
$pageTitle = 'Transfer Certificate - Schoolos';
$topbarTitle = 'Issue Transfer Certificate';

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

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['issue_tc'])) {
    $leaving_reason = $_POST['leaving_reason'] ?? '';
    $leaving_date = $_POST['leaving_date'] ?? date('Y-m-d');
    $conduct = $_POST['conduct'] ?? 'Good';
    
    try {
        // Mark student as inactive
        $updateStmt = $conn->prepare("UPDATE students SET status = 'inactive' WHERE id = :id");
        $updateStmt->bindParam(':id', $student_id);
        $updateStmt->execute();
        
        $_SESSION['success'] = "Transfer Certificate issued successfully. Student marked as inactive.";
        $student['status'] = 'inactive'; // Update local variable for rendering
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error issuing TC.";
    }
}

$fullName = htmlspecialchars($student['first_name'] . ' ' . $student['last_name']);
?>

<style>
    @media print {
        body * { visibility: hidden; }
        #tc-container, #tc-container * { visibility: visible; }
        #tc-container {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            padding: 20px;
        }
        .no-print { display: none !important; }
    }
</style>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        
        <div class="flex items-center justify-between mb-6 no-print">
            <div>
                <a href="view.php?id=<?php echo $student_id; ?>" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Profile</a>
                <h1 class="text-2xl font-bold text-gray-900">Transfer Certificate</h1>
            </div>
            <?php if ($student['status'] === 'inactive'): ?>
                <button onclick="window.print()" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                    <i class="fa-solid fa-print mr-2"></i> Print TC
                </button>
            <?php endif; ?>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm no-print">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if ($student['status'] === 'active'): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6 no-print">
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2 text-red-600">
                    <i class="fa-solid fa-triangle-exclamation mr-2"></i> Warning: Issuing TC will deactivate this student's account.
                </h3>
                <form action="" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Reason for Leaving</label>
                        <input type="text" name="leaving_reason" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="e.g. Parent Transfer">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date of Leaving</label>
                        <input type="date" name="leaving_date" required value="<?php echo date('Y-m-d'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">General Conduct</label>
                        <select name="conduct" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="Excellent">Excellent</option>
                            <option value="Good" selected>Good</option>
                            <option value="Satisfactory">Satisfactory</option>
                        </select>
                    </div>
                    <div class="md:col-span-2 flex justify-end">
                        <button type="submit" name="issue_tc" onclick="return confirm('Are you sure? This will deactivate the student.');" class="bg-red-600 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-red-700 transition-colors shadow-sm">
                            Generate TC & Mark Inactive
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!-- Printable TC Container -->
        <div id="tc-container" class="bg-white p-10 rounded-xl shadow-sm border border-gray-200">
            <div class="text-center mb-8 border-b-2 border-gray-800 pb-6">
                <h1 class="text-3xl font-bold uppercase tracking-wider text-gray-900"><?php echo htmlspecialchars($school['school_name'] ?? 'SCHOOL NAME'); ?></h1>
                <p class="text-sm text-gray-600 mt-2"><?php echo htmlspecialchars($school['address'] ?? 'School Address Line 1, City, State'); ?></p>
                <p class="text-sm text-gray-600">Email: <?php echo htmlspecialchars($school['contact_email'] ?? 'info@school.com'); ?> | Phone: <?php echo htmlspecialchars($school['contact_phone'] ?? ''); ?></p>
                
                <h2 class="text-2xl font-serif font-bold mt-8 underline uppercase">Transfer Certificate</h2>
            </div>

            <div class="flex justify-between text-sm text-gray-700 mb-8 font-mono">
                <div>TC No: <span class="font-bold border-b border-gray-400 px-2"><?php echo str_pad($student['id'], 6, '0', STR_PAD_LEFT); ?></span></div>
                <div>Admission No: <span class="font-bold border-b border-gray-400 px-2"><?php echo htmlspecialchars($student['admission_no']); ?></span></div>
                <div>Date: <span class="font-bold border-b border-gray-400 px-2"><?php echo date('d-M-Y'); ?></span></div>
            </div>

            <div class="space-y-6 text-base text-gray-800 leading-relaxed font-serif">
                <div class="flex">
                    <span class="w-64 font-bold">1. Name of Pupil:</span>
                    <span class="flex-1 border-b border-dashed border-gray-400 font-medium px-2"><?php echo $fullName; ?></span>
                </div>
                <div class="flex">
                    <span class="w-64 font-bold">2. Parent / Guardian Name:</span>
                    <span class="flex-1 border-b border-dashed border-gray-400 font-medium px-2"><?php echo htmlspecialchars($student['parent_name'] ?: '-'); ?></span>
                </div>
                <div class="flex">
                    <span class="w-64 font-bold">3. Date of Birth:</span>
                    <span class="flex-1 border-b border-dashed border-gray-400 font-medium px-2"><?php echo date('d-M-Y', strtotime($student['dob'])); ?></span>
                </div>
                <div class="flex">
                    <span class="w-64 font-bold">4. Class in which pupil last studied:</span>
                    <span class="flex-1 border-b border-dashed border-gray-400 font-medium px-2">Class <?php echo htmlspecialchars($student['class_id'] ?? '-'); ?></span>
                </div>
                <div class="flex">
                    <span class="w-64 font-bold">5. Whether all dues paid:</span>
                    <span class="flex-1 border-b border-dashed border-gray-400 font-medium px-2">Yes</span>
                </div>
                <div class="flex">
                    <span class="w-64 font-bold">6. General Conduct:</span>
                    <span class="flex-1 border-b border-dashed border-gray-400 font-medium px-2"><?php echo htmlspecialchars($_POST['conduct'] ?? 'Good'); ?></span>
                </div>
                <div class="flex">
                    <span class="w-64 font-bold">7. Reason for leaving:</span>
                    <span class="flex-1 border-b border-dashed border-gray-400 font-medium px-2"><?php echo htmlspecialchars($_POST['leaving_reason'] ?? 'On Request'); ?></span>
                </div>
            </div>

            <div class="mt-24 flex justify-between px-10 text-center font-serif text-gray-800">
                <div class="border-t border-gray-800 w-48 pt-2 font-bold">Prepared By</div>
                <div class="border-t border-gray-800 w-48 pt-2 font-bold">Principal's Signature</div>
            </div>
            
            <div class="mt-8 text-center text-xs text-gray-500 italic no-print">
                This document is auto-generated by Schoolos.
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
