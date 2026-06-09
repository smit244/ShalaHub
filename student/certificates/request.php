<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
}

require_once __DIR__ . '/../../Super admin/config/database.php';

$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cert_type = $_POST['certificate_type'] ?? '';
    
    if (!$cert_type) {
        $_SESSION['error'] = "Please select a certificate type.";
        header("Location: request.php");
        exit;
    }
    
    $database = new Database();
    $conn = $database->getConnection();
    
    try {
        // Check if a pending request for the same type already exists
        $checkStmt = $conn->prepare("SELECT id FROM certificates WHERE student_id = :sid AND certificate_type = :ctype AND file_path IS NULL");
        $checkStmt->execute([':sid' => $student_id, ':ctype' => $cert_type]);
        if ($checkStmt->rowCount() > 0) {
            $_SESSION['error'] = "You already have a pending request for this certificate type.";
            header("Location: index.php");
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO certificates (student_id, certificate_type) VALUES (:sid, :ctype)");
        $stmt->execute([':sid' => $student_id, ':ctype' => $cert_type]);
        
        $_SESSION['success'] = "Certificate requested successfully. It will be available for download once processed.";
        header("Location: index.php");
        exit;
    } catch(PDOException $e) {
        $_SESSION['error'] = "Database error processing request.";
    }
}

$page = 'certificates';
$pageTitle = 'Request Certificate - Student Portal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 lg:p-8">
    <div class="max-w-2xl mx-auto">
        
        <div class="flex items-center gap-3 mb-8 fade-up">
            <a href="index.php" class="w-8 h-8 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-gray-500 hover:bg-gray-50 transition-colors">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Request Certificate</h1>
                <p class="text-sm text-gray-500 mt-1">Submit a new request for an official document</p>
            </div>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
        <div class="mb-6 bg-red-50 text-red-700 p-4 rounded-xl flex items-center border border-red-100 fade-up">
            <i class="fa-solid fa-circle-exclamation mr-3 text-lg"></i>
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden fade-up fade-up-1 p-6 lg:p-8">
            <form action="" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <div class="mb-6">
                    <label class="block text-sm font-bold text-gray-700 mb-2">Certificate Type</label>
                    <select name="certificate_type" class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 bg-gray-50/50 transition-all font-semibold text-gray-800" required>
                        <option value="">Select Document Type...</option>
                        <option value="Bonafide">Bonafide Certificate</option>
                        <option value="Fee">Fee Certificate</option>
                        <option value="Leaving">School Leaving Certificate</option>
                        <option value="Character">Character Certificate</option>
                        <option value="Achievement">Achievement Certificate</option>
                        <option value="Conduct">Conduct Certificate</option>
                        <option value="Study">Study Certificate</option>
                        <option value="Scholarship">Scholarship Certificate</option>
                        <option value="Participation">Participation Certificate</option>
                        <option value="Excellence">Excellence Certificate</option>
                        <option value="Attendance">Attendance Certificate</option>
                    </select>
                </div>
                
                <div class="mb-8">
                    <div class="bg-indigo-50 p-4 rounded-xl border border-indigo-100 flex items-start gap-3">
                        <i class="fa-solid fa-circle-info text-indigo-500 mt-0.5"></i>
                        <div>
                            <p class="text-sm font-bold text-indigo-900">Processing Time</p>
                            <p class="text-xs text-indigo-700/80 mt-1 font-medium">Standard processing time for certificates is 2-3 working days. Once approved, you will be able to download it directly from your Certificates page.</p>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3">
                    <a href="index.php" class="px-5 py-2.5 rounded-xl border border-gray-200 text-gray-700 font-bold text-sm hover:bg-gray-50 transition-colors">Cancel</a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 text-white font-bold text-sm hover:bg-indigo-700 transition-colors shadow-sm">Submit Request</button>
                </div>
            </form>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
