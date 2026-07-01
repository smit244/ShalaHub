<?php
$page = 'students';
$pageTitle = 'Student Documents - Schoolos';
$topbarTitle = 'Manage Documents';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$student_id = $_GET['id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

// Verify student belongs to this school
$stmt = $conn->prepare("SELECT * FROM students WHERE id = :id AND school_id = :sid");
$stmt->execute([':id' => $student_id, ':sid' => $school_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    echo "<script>window.location.href = 'index.php';</script>";
    exit;
}

$uploadDir = __DIR__ . '/../../uploads/school_' . $school_id . '/students/' . $student_id . '/';
$mandatoryUploadDir = __DIR__ . '/../../uploads/school_' . $school_id . '/documents/';

// Handle Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['document'])) {
    
    $docName = $_POST['doc_name'] ?? 'document';
    if ($docName === 'custom' && !empty($_POST['custom_doc_name'])) {
        $docName = $_POST['custom_doc_name'];
    }
    $is_mandatory = in_array($docName, ['doc_passport', 'doc_aadhar', 'doc_lc', 'doc_birth', 'doc_prev_lc', 'doc_marksheet', 'doc_father_aadhar', 'doc_mother_aadhar', 'doc_parent_photo']);
    
    $targetDir = $is_mandatory ? $mandatoryUploadDir : $uploadDir;
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    $fileInfo = pathinfo($_FILES['document']['name']);
    $extension = strtolower($fileInfo['extension'] ?? '');
    
    $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
    
    if (in_array($extension, $allowed)) {
        if ($is_mandatory) {
            $prefix = str_replace('doc_', '', $docName);
            $fileName = uniqid($prefix . '_') . '.' . $extension;
        } else {
            $safeDocName = preg_replace("/[^a-zA-Z0-9.-]/", "_", $docName);
            $fileName = $safeDocName . '_' . time() . '.' . $extension;
        }
        
        $destination = $targetDir . $fileName;
        
        if (move_uploaded_file($_FILES['document']['tmp_name'], $destination)) {
            if ($is_mandatory) {
                // Update students table
                $dbPath = 'uploads/documents/' . $fileName;
                $updateStmt = $conn->prepare("UPDATE students SET {$docName} = :path, {$docName}_delayed = 0, {$docName}_date = NULL WHERE id = :id");
                $updateStmt->execute([':path' => $dbPath, ':id' => $student_id]);
            }
            $_SESSION['success'] = "Document uploaded successfully.";
        } else {
            $_SESSION['error'] = "Failed to move uploaded file.";
        }
    } else {
        $_SESSION['error'] = "Invalid file type. Allowed: PDF, JPG, PNG, DOC.";
    }
    
    // Refresh to prevent resubmission
    echo "<script>window.location.href = 'documents.php?id=$student_id';</script>";
    exit;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $fileToDelete = basename($_GET['delete']);
    $filePath = $uploadDir . $fileToDelete;
    
    if (file_exists($filePath) && is_file($filePath)) {
        unlink($filePath);
        $_SESSION['success'] = "Document deleted.";
    }
    echo "<script>window.location.href = 'documents.php?id=$student_id';</script>";
    exit;
}

// Get existing files
$files = [];
if (is_dir($uploadDir)) {
    $scannedFiles = scandir($uploadDir);
    foreach ($scannedFiles as $file) {
        if ($file !== '.' && $file !== '..') {
            $files[] = [
                'name' => $file,
                'size' => filesize($uploadDir . $file),
                'date' => filemtime($uploadDir . $file),
                'path' => '../uploads/students/' . $student_id . '/' . $file
            ];
        }
    }
}

// Calculate pending mandatory documents
$pending_docs = [];
if ($student['doc_passport_delayed'] == 1 && empty($student['doc_passport'])) $pending_docs['doc_passport'] = 'Passport Size Photo';
if ($student['doc_aadhar_delayed'] == 1 && empty($student['doc_aadhar'])) $pending_docs['doc_aadhar'] = 'Aadhar Card';
if ($student['doc_lc_delayed'] == 1 && empty($student['doc_lc'])) $pending_docs['doc_lc'] = 'Leaving Certificate (LC)';
if ($student['doc_birth_delayed'] == 1 && empty($student['doc_birth'])) $pending_docs['doc_birth'] = 'Birth Certificate';
if ($student['doc_prev_lc_delayed'] == 1 && empty($student['doc_prev_lc'])) $pending_docs['doc_prev_lc'] = 'Previous School LC';
if ($student['doc_marksheet_delayed'] == 1 && empty($student['doc_marksheet'])) $pending_docs['doc_marksheet'] = 'Previous Year Marksheet';
if ($student['doc_father_aadhar_delayed'] == 1 && empty($student['doc_father_aadhar'])) $pending_docs['doc_father_aadhar'] = 'Father Aadhar Card';
if ($student['doc_mother_aadhar_delayed'] == 1 && empty($student['doc_mother_aadhar'])) $pending_docs['doc_mother_aadhar'] = 'Mother Aadhar Card';
if ($student['doc_parent_photo_delayed'] == 1 && empty($student['doc_parent_photo'])) $pending_docs['doc_parent_photo'] = 'Parents Photo';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-5xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="view.php?id=<?php echo $student_id; ?>" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Profile</a>
                <h1 class="text-2xl font-bold text-gray-900">Documents</h1>
                <p class="text-sm text-gray-500 mt-1">
                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?> 
                    (<?php echo htmlspecialchars($student['admission_no']); ?>)
                </p>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Upload Form -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden sticky top-6">
                    <div class="p-5 border-b border-gray-100">
                        <h3 class="font-bold text-gray-800"><i class="fa-solid fa-cloud-arrow-up text-blue-500 mr-2"></i> Upload New</h3>
                    </div>
                    <form action="" method="POST" enctype="multipart/form-data" class="p-5">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Document Type / Name</label>
                            <?php if (!empty($pending_docs)): ?>
                            <select name="doc_name" id="doc_name_select" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 mb-2" onchange="toggleCustomDoc(this.value)">
                                <?php foreach ($pending_docs as $key => $label): ?>
                                    <option value="<?php echo $key; ?>">Missing: <?php echo $label; ?></option>
                                <?php endforeach; ?>
                                <option value="custom">Other Document...</option>
                            </select>
                            <input type="text" name="custom_doc_name" id="custom_doc_name" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 hidden" placeholder="Enter document name">
                            <?php else: ?>
                            <input type="text" name="doc_name" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="e.g. Birth Certificate">
                            <?php endif; ?>
                        </div>
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Select File</label>
                            <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-md hover:border-blue-500 transition-colors bg-gray-50">
                                <div class="space-y-1 text-center">
                                    <i class="fa-solid fa-file-arrow-up text-3xl text-gray-400 mb-2"></i>
                                    <div class="flex text-sm text-gray-600 justify-center">
                                        <label for="file-upload" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none">
                                            <span>Upload a file</span>
                                            <input id="file-upload" name="document" type="file" class="sr-only" required>
                                        </label>
                                    </div>
                                    <p class="text-xs text-gray-500">PDF, PNG, JPG up to 10MB</p>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm">
                            Upload Document
                        </button>
                    </form>
                </div>
            </div>

            <!-- Documents List -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100">
                        <h3 class="font-bold text-gray-800"><i class="fa-regular fa-folder-open text-blue-500 mr-2"></i> Uploaded Documents</h3>
                    </div>
                    
                    <?php if (empty($files)): ?>
                        <div class="p-10 text-center">
                            <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 border border-gray-100">
                                <i class="fa-solid fa-folder-open text-2xl text-gray-400"></i>
                            </div>
                            <h3 class="text-sm font-medium text-gray-900">No documents</h3>
                            <p class="text-sm text-gray-500 mt-1">Get started by uploading a new document.</p>
                        </div>
                    <?php else: ?>
                        <ul class="divide-y divide-gray-100">
                            <?php foreach ($files as $file): ?>
                                <?php 
                                    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                                    $icon = 'fa-file';
                                    $color = 'text-gray-400';
                                    if ($ext === 'pdf') { $icon = 'fa-file-pdf'; $color = 'text-red-500'; }
                                    elseif (in_array($ext, ['jpg','jpeg','png'])) { $icon = 'fa-file-image'; $color = 'text-green-500'; }
                                    elseif (in_array($ext, ['doc','docx'])) { $icon = 'fa-file-word'; $color = 'text-blue-500'; }
                                ?>
                                <li class="p-4 flex items-center justify-between hover:bg-gray-50 transition-colors">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center mr-4 shrink-0">
                                            <i class="fa-regular <?php echo $icon . ' ' . $color; ?> text-xl"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-900 truncate max-w-xs" title="<?php echo htmlspecialchars($file['name']); ?>">
                                                <?php echo htmlspecialchars($file['name']); ?>
                                            </p>
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                <?php echo number_format($file['size'] / 1024, 2); ?> KB &bull; 
                                                <?php echo date('M d, Y h:i A', $file['date']); ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex space-x-2 shrink-0">
                                        <a href="<?php echo htmlspecialchars($file['path']); ?>" target="_blank" class="p-2 text-gray-400 hover:text-blue-600 transition-colors rounded-lg hover:bg-blue-50" title="View/Download">
                                            <i class="fa-solid fa-download"></i>
                                        </a>
                                        <a href="?id=<?php echo $student_id; ?>&delete=<?php echo urlencode($file['name']); ?>" onclick="return confirm('Are you sure you want to delete this document?');" class="p-2 text-gray-400 hover:text-red-600 transition-colors rounded-lg hover:bg-red-50" title="Delete">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </a>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</main>

<script>
function toggleCustomDoc(val) {
    const customInput = document.getElementById('custom_doc_name');
    if (val === 'custom') {
        customInput.classList.remove('hidden');
        customInput.required = true;
    } else {
        customInput.classList.add('hidden');
        customInput.required = false;
    }
}

// Show selected filename
document.getElementById('file-upload').addEventListener('change', function(e) {
    if(e.target.files.length > 0) {
        let fileName = e.target.files[0].name;
        e.target.parentElement.parentElement.parentElement.querySelector('.text-xs').textContent = 'Selected: ' + fileName;
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
