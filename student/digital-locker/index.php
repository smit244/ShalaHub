<?php
$page = 'digital-locker';
$pageTitle = 'View Digital Locker - ShalaHub';
$topbarTitle = 'Digital Locker';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$student_id = $_SESSION['student_profile_id'] ?? ($_SESSION['student_id'] ?? 0);

if (!$student_id) {
    echo "<script>window.location.href = '../login.php';</script>";
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Handle deactivation finish & logout
if (isset($_GET['action']) && $_GET['action'] === 'finish') {
    if ($student_id && $conn) {
        try {
            // Fetch the email to link and deactivate in users table
            $stmtEmail = $conn->prepare("SELECT email FROM students WHERE id = :id");
            $stmtEmail->execute([':id' => $student_id]);
            $email = $stmtEmail->fetchColumn();
            if ($email) {
                $stmtUpdate = $conn->prepare("UPDATE users SET status = 'inactive' WHERE email = :email AND role = 'student'");
                $stmtUpdate->execute([':email' => $email]);
            }
            // Ensure students table status is inactive too
            $stmtUpdateStu = $conn->prepare("UPDATE students SET status = 'inactive' WHERE id = :id");
            $stmtUpdateStu->execute([':id' => $student_id]);
        } catch (Exception $e) {}
    }
    // Logout and redirect
    if (session_status() === PHP_SESSION_ACTIVE || session_id() !== "") {
        session_destroy();
    }
    header("Location: ../login.php");
    exit;
}

$error = '';
$success = '';

// Fetch Student Info
$student = null;
try {
    $q = "SELECT s.*, c.class_name, sec.section_name 
          FROM students s 
          LEFT JOIN classes c ON s.class_id = c.id 
          LEFT JOIN sections sec ON s.section_id = sec.id 
          WHERE s.id = :id";
    $stmt = $conn->prepare($q);
    $stmt->execute([':id' => $student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

if (!$student) {
    echo "<main class='flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 md:p-8'>";
    echo "<div class='max-w-6xl mx-auto'><div class='bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded shadow-sm'>";
    echo "<h3 class='font-bold'>Student Profile Not Found</h3>";
    echo "<p>We could not locate your student profile in the database. Please contact the school administrator.</p>";
    echo "</div></div></main>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// Fetch Extra Documents
$extraDocs = [];
try {
    $stmt = $conn->prepare("SELECT * FROM student_documents WHERE student_id = :id ORDER BY uploaded_at DESC");
    $stmt->execute([':id' => $student_id]);
    $extraDocs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Fetch Certificates
$certificates = [];
try {
    $stmt = $conn->prepare("SELECT * FROM certificates WHERE student_id = :id ORDER BY issue_date DESC");
    $stmt->execute([':id' => $student_id]);
    $certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Fetch Exams and Marks for Report Cards
$reportCards = [];
try {
    $stmt = $conn->prepare("
        SELECT e.id as exam_id, e.exam_name, e.start_date, 
               m.marks_obtained, s.subject_name 
        FROM marks m
        JOIN exams e ON m.exam_id = e.id
        JOIN subjects s ON m.subject_id = s.id
        WHERE m.student_id = :id
        ORDER BY e.start_date DESC, s.subject_name ASC
    ");
    $stmt->execute([':id' => $student_id]);
    $allMarks = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Group by exam
    $grouped = [];
    foreach ($allMarks as $row) {
        $eid = $row['exam_id'];
        if (!isset($grouped[$eid])) {
            $grouped[$eid] = [
                'exam' => [
                    'exam_id' => $eid,
                    'exam_name' => $row['exam_name'],
                    'start_date' => $row['start_date']
                ],
                'marks' => [],
                'total' => 0
            ];
        }
        $grouped[$eid]['marks'][] = [
            'subject_name' => $row['subject_name'],
            'marks_obtained' => $row['marks_obtained']
        ];
        $grouped[$eid]['total'] += $row['marks_obtained'];
    }
    
    // Convert to indexed array
    $reportCards = array_values($grouped);
} catch (PDOException $e) {}

?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 md:p-8">
    <div class="max-w-6xl mx-auto">
        
        <div class="flex items-center justify-between mb-6 fade-up">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                    <i class="fa-solid fa-box-archive text-indigo-500"></i> My Digital Locker
                </h1>
                <p class="text-sm text-gray-500 mt-1">View your official documents, certificates, and report cards.</p>
            </div>
        </div>

        <?php if ($student['status'] === 'inactive'): ?>
            <div class="bg-amber-50 border-l-4 border-amber-500 p-6 rounded-2xl shadow-sm border border-amber-100 mb-8 fade-up">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fa-solid fa-triangle-exclamation text-lg"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-amber-900">Account Deactivated (Temporary Document Access)</h3>
                            <p class="text-sm text-amber-700 mt-1">Your student portal access has been deactivated by the administrator. Please download all your documents, certificates, and report cards below. Once you have saved everything, click **Finish & Logout** to close your session. You will not be able to log in again.</p>
                        </div>
                    </div>
                    <a href="?action=finish" class="bg-amber-600 text-white font-semibold py-2.5 px-5 rounded-xl hover:bg-amber-700 hover:scale-105 transition-all shadow-md flex items-center gap-2 text-sm justify-center flex-shrink-0">
                        <i class="fa-solid fa-right-from-bracket"></i> Finish & Logout
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <!-- Student Profile Header -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-8 flex flex-col md:flex-row items-center gap-6 fade-up fade-up-1">
            <div class="w-20 h-20 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-3xl flex-shrink-0">
                <?php echo strtoupper(substr($student['first_name'], 0, 1)); ?>
            </div>
            <div class="flex-1 text-center md:text-left">
                <h2 class="text-xl font-bold text-gray-900"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h2>
                <div class="flex flex-wrap items-center justify-center md:justify-start gap-4 mt-2 text-sm text-gray-500">
                    <span class="flex items-center"><i class="fa-solid fa-id-badge mr-1.5 text-gray-400"></i> <?php echo htmlspecialchars($student['admission_no']); ?></span>
                    <span class="flex items-center"><i class="fa-solid fa-layer-group mr-1.5 text-gray-400"></i> Class <?php echo htmlspecialchars($student['class_name'] ?? 'N/A'); ?> <?php echo $student['section_name'] ? "({$student['section_name']})" : ''; ?></span>
                    <span class="flex items-center"><i class="fa-solid fa-phone mr-1.5 text-gray-400"></i> <?php echo htmlspecialchars($student['mobile'] ?: 'N/A'); ?></span>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden fade-up fade-up-2">
            <div class="flex border-b border-gray-100 overflow-x-auto" id="lockerTabs">
                <button onclick="switchTab('documents')" class="tab-btn active flex-1 py-4 px-6 font-semibold text-sm focus:outline-none transition-colors border-b-2 border-indigo-600 text-indigo-600 whitespace-nowrap" data-target="tab-documents">
                    <i class="fa-solid fa-file-lines mr-2"></i> Student Documents
                </button>
                <button onclick="switchTab('certificates')" class="tab-btn flex-1 py-4 px-6 font-semibold text-sm text-gray-500 hover:text-gray-700 focus:outline-none transition-colors border-b-2 border-transparent whitespace-nowrap" data-target="tab-certificates">
                    <i class="fa-solid fa-certificate mr-2"></i> Certificates
                </button>
                <button onclick="switchTab('reportcards')" class="tab-btn flex-1 py-4 px-6 font-semibold text-sm text-gray-500 hover:text-gray-700 focus:outline-none transition-colors border-b-2 border-transparent whitespace-nowrap" data-target="tab-reportcards">
                    <i class="fa-solid fa-ranking-star mr-2"></i> Report Cards
                </button>
            </div>

            <div class="p-6">
                
                <!-- Tab: Documents -->
                <div id="tab-documents" class="tab-content">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-lg font-bold text-gray-800">Uploaded Documents</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                        <!-- Standard Docs from students table -->
                        <?php 
                        $stdDocs = [
                            ['title' => 'Passport Photo', 'path' => $student['doc_passport']],
                            ['title' => 'Aadhar Card', 'path' => $student['doc_aadhar']],
                            ['title' => 'Leaving Certificate', 'path' => $student['doc_lc']],
                            ['title' => 'Birth Certificate', 'path' => $student['doc_birth']]
                        ];
                        foreach ($stdDocs as $doc): 
                        ?>
                            <div class="border border-gray-100 rounded-xl p-4 flex items-start gap-4 hover:border-indigo-200 transition-colors bg-gray-50/50">
                                <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-500 flex items-center justify-center flex-shrink-0">
                                    <i class="fa-solid fa-file-image"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h4 class="text-sm font-bold text-gray-900 truncate"><?php echo $doc['title']; ?></h4>
                                    <p class="text-xs text-gray-500 mt-1">Mandatory Document</p>
                                    
                                    <div class="mt-3">
                                        <?php if ($doc['path']): ?>
                                            <a href="/shalahub/<?php echo htmlspecialchars($doc['path']); ?>" target="_blank" class="text-xs text-indigo-600 hover:text-indigo-800 font-medium flex items-center">
                                                <i class="fa-solid fa-eye mr-1"></i> View Document
                                            </a>
                                        <?php else: ?>
                                            <span class="text-xs text-rose-500 font-medium"><i class="fa-solid fa-clock mr-1"></i> Pending Submission</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <!-- Extra Docs -->
                        <?php foreach ($extraDocs as $edoc): ?>
                            <div class="border border-gray-100 rounded-xl p-4 flex items-start gap-4 hover:border-indigo-200 transition-colors bg-white">
                                <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-500 flex items-center justify-center flex-shrink-0">
                                    <i class="fa-solid fa-file-pdf"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h4 class="text-sm font-bold text-gray-900 truncate"><?php echo htmlspecialchars($edoc['document_name']); ?></h4>
                                    <p class="text-xs text-gray-500 mt-1">Uploaded: <?php echo date('d M Y', strtotime($edoc['uploaded_at'])); ?></p>
                                    
                                    <div class="mt-3">
                                        <a href="/shalahub/<?php echo htmlspecialchars($edoc['file_path']); ?>" target="_blank" class="text-xs text-indigo-600 hover:text-indigo-800 font-medium flex items-center">
                                            <i class="fa-solid fa-eye mr-1"></i> View Document
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Tab: Certificates -->
                <div id="tab-certificates" class="tab-content hidden">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-lg font-bold text-gray-800">Issued Certificates</h3>
                    </div>

                    <?php if (count($certificates) > 0): ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                            <?php foreach ($certificates as $cert): ?>
                                <div class="border border-gray-100 rounded-xl p-5 hover:border-indigo-200 transition-colors relative overflow-hidden group">
                                    <div class="absolute -right-4 -bottom-4 text-gray-50 opacity-50 group-hover:scale-110 transition-transform">
                                        <i class="fa-solid fa-award text-8xl"></i>
                                    </div>
                                    <div class="relative z-10">
                                        <h4 class="text-base font-bold text-gray-900 mb-1"><?php echo htmlspecialchars($cert['certificate_type']); ?> Certificate</h4>
                                        <p class="text-xs text-gray-500 mb-4">Issued: <?php echo date('d M Y', strtotime($cert['issue_date'])); ?></p>
                                        
                                        <?php if (!empty($cert['file_path'])): ?>
                                            <a href="<?php echo htmlspecialchars($cert['file_path']); ?>&download=1" target="_blank" class="inline-flex items-center justify-center w-full bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 text-sm font-medium py-2 px-4 rounded-lg transition-colors shadow-sm">
                                                <i class="fa-solid fa-download mr-2"></i> Download
                                            </a>
                                        <?php else: ?>
                                            <span class="inline-flex items-center justify-center w-full bg-gray-50 border border-gray-150 text-gray-400 text-sm font-medium py-2 px-4 rounded-lg italic select-none">
                                                Processing
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-10 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                            <i class="fa-solid fa-certificate text-4xl text-gray-300 mb-3"></i>
                            <p class="text-gray-500 text-sm">No certificates have been issued yet.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Tab: Report Cards -->
                <div id="tab-reportcards" class="tab-content hidden">
                    <div class="mb-6">
                        <h3 class="text-lg font-bold text-gray-800">Academic Report Cards</h3>
                        <p class="text-sm text-gray-500 mt-1">Generated automatically from exam marks.</p>
                    </div>

                    <?php if (count($reportCards) > 0): ?>
                        <div class="space-y-6">
                            <?php foreach ($reportCards as $rc): ?>
                                <div class="border border-gray-200 rounded-xl overflow-hidden shadow-sm">
                                    <div class="bg-indigo-50/50 px-6 py-4 flex justify-between items-center border-b border-gray-200">
                                        <div>
                                            <h4 class="font-bold text-indigo-900"><?php echo htmlspecialchars($rc['exam']['exam_name']); ?></h4>
                                            <p class="text-xs text-indigo-600 font-medium">Date: <?php echo date('d M Y', strtotime($rc['exam']['start_date'])); ?></p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-xs text-gray-500 mb-1">Total Marks</p>
                                            <p class="font-black text-lg text-gray-900"><?php echo $rc['total']; ?></p>
                                        </div>
                                    </div>
                                    <div class="p-0">
                                        <div class="overflow-x-auto">
<table class="w-full text-left text-sm">
                                            <thead class="bg-gray-50 text-gray-500">
                                                <tr>
                                                    <th class="py-2 px-6 font-medium">Subject</th>
                                                    <th class="py-2 px-6 font-medium text-right">Marks Obtained</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-gray-100">
                                                <?php foreach ($rc['marks'] as $m): ?>
                                                <tr>
                                                    <td class="py-2.5 px-6 font-medium text-gray-700"><?php echo htmlspecialchars($m['subject_name']); ?></td>
                                                    <td class="py-2.5 px-6 text-right text-gray-900 font-semibold"><?php echo $m['marks_obtained']; ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
</div>
                                    </div>
                                    <div class="bg-gray-50 px-6 py-3 border-t border-gray-100 flex justify-end">
                                        <a href="print-marksheet.php?student_id=<?php echo $student_id; ?>&exam_id=<?php echo $rc['exam']['exam_id']; ?>" target="_blank" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800 flex items-center bg-indigo-50 px-4 py-2 rounded-lg border border-indigo-100 transition-colors">
                                            <i class="fa-solid fa-print mr-1.5"></i> Print Official Marksheet
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-10 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                            <i class="fa-solid fa-ranking-star text-4xl text-gray-300 mb-3"></i>
                            <p class="text-gray-500 text-sm">No exam marks available to generate report cards.</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</main>

<script>
function switchTab(tabId) {
    document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
    document.querySelectorAll('.tab-btn').forEach(el => {
        el.classList.remove('active', 'border-indigo-600', 'text-indigo-600');
        el.classList.add('border-transparent', 'text-gray-500');
    });
    
    document.getElementById('tab-' + tabId).classList.remove('hidden');
    let btn = document.querySelector(`button[data-target="tab-${tabId}"]`);
    btn.classList.add('active', 'border-indigo-600', 'text-indigo-600');
    btn.classList.remove('border-transparent', 'text-gray-500');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

