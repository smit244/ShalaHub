<?php
$page = 'student_documents';
$pageTitle = 'Student Documents - Schoolos';
$topbarTitle = 'Student Documents Archive';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$class_id = $_GET['class_id'] ?? '';
$section_id = $_GET['section_id'] ?? '';
$student_id = $_GET['student_id'] ?? '';

// Fetch Classes
$classes = [];
if ($conn) {
    $stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name ASC");
    $stmt->execute([':sid' => $school_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch Sections
$sections = [];
if ($class_id) {
    $stmt = $conn->prepare("SELECT id, section_name FROM sections WHERE class_id = :cid ORDER BY section_name ASC");
    $stmt->execute([':cid' => $class_id]);
    $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch Students
$students = [];
if ($class_id) {
    $q = "SELECT id, first_name, last_name, admission_no, roll_no FROM students WHERE school_id = :sid AND class_id = :cid";
    $params = [':sid' => $school_id, ':cid' => $class_id];
    if ($section_id) {
        $q .= " AND section_id = :secid";
        $params[':secid'] = $section_id;
    }
    $q .= " ORDER BY first_name ASC";
    $stmt = $conn->prepare($q);
    $stmt->execute($params);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle Document Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_document'])) {
    $post_student_id = $_POST['student_id'];
    $document_name = trim($_POST['document_name']);
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;

    if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../uploads/school_' . $school_id . '/documents/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = time() . '_' . basename($_FILES['document_file']['name']);
        $targetFile = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['document_file']['tmp_name'], $targetFile)) {
            $stmt = $conn->prepare("INSERT INTO documents (school_id, user_type, user_id, document_name, file_path, expiry_date) VALUES (:sid, 'student', :uid, :dname, :fpath, :exp)");
            $stmt->execute([
                ':sid' => $school_id,
                ':uid' => $post_student_id,
                ':dname' => $document_name,
                ':fpath' => $fileName,
                ':exp' => $expiry_date
            ]);
            $_SESSION['success'] = "Document uploaded successfully!";
        } else {
            $_SESSION['error'] = "Failed to move uploaded file.";
        }
    } else {
        $_SESSION['error'] = "Please select a valid file.";
    }
    header("Location: students.php?class_id=$class_id&section_id=$section_id&student_id=$post_student_id");
    exit;
}

// Handle Verification Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_verification'])) {
    $doc_id = $_POST['document_id'];
    $status = $_POST['verification_status'];
    $post_student_id = $_POST['student_id'];

    $stmt = $conn->prepare("UPDATE documents SET verification_status = :status WHERE id = :id AND school_id = :sid");
    $stmt->execute([':status' => $status, ':id' => $doc_id, ':sid' => $school_id]);

    $_SESSION['success'] = "Verification status updated!";
    header("Location: students.php?class_id=$class_id&section_id=$section_id&student_id=$post_student_id");
    exit;
}

// Fetch documents for selected student
$documents = [];
$selected_student = null;
if ($student_id) {
    $stmt = $conn->prepare("SELECT * FROM documents WHERE school_id = :sid AND user_type = 'student' AND user_id = :uid ORDER BY uploaded_at DESC");
    $stmt->execute([':sid' => $school_id, ':uid' => $student_id]);
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("SELECT * FROM students WHERE id = :id AND school_id = :sid");
    $stmt->execute([':id' => $student_id, ':sid' => $school_id]);
    $selected_student = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Student Documents Archive</h1>
                <p class="text-sm text-gray-500 mt-1">Manage, verify, and upload documents for students.</p>
            </div>
            <div class="mt-4 md:mt-0 flex gap-3">
                <a href="bulk-upload.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                    <i class="fa-solid fa-cloud-arrow-up mr-2"></i> Bulk Upload
                </a>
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

        <!-- Selection Filters -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mb-6">
            <form method="GET" action="students.php" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Class</label>
                    <select name="class_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required onchange="this.form.submit()">
                        <option value="">Select Class</option>
                        <?php foreach($classes as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $class_id == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Section</label>
                    <select name="section_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" onchange="this.form.submit()" <?php echo empty($class_id) ? 'disabled' : ''; ?>>
                        <option value="">All Sections</option>
                        <?php foreach($sections as $s): ?>
                            <option value="<?php echo $s['id']; ?>" <?php echo $section_id == $s['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['section_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Student</label>
                    <select name="student_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" onchange="this.form.submit()" <?php echo empty($students) ? 'disabled' : ''; ?>>
                        <option value="">Select Student</option>
                        <?php foreach($students as $st): ?>
                            <option value="<?php echo $st['id']; ?>" <?php echo $student_id == $st['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($st['first_name'] . ' ' . $st['last_name'] . ' (' . $st['admission_no'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <a href="students.php" class="w-full bg-gray-100 text-gray-700 px-4 py-2 rounded-lg font-medium hover:bg-gray-200 transition-colors shadow-sm block text-center">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <?php if ($selected_student): ?>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Left Column: Upload & Student Info -->
                <div class="space-y-6">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <div class="flex items-center gap-4 mb-4 pb-4 border-b">
                            <div class="w-16 h-16 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-xl border border-blue-200">
                                <?php echo strtoupper(substr($selected_student['first_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <h3 class="font-bold text-lg text-gray-900"><?php echo htmlspecialchars($selected_student['first_name'] . ' ' . $selected_student['last_name']); ?></h3>
                                <p class="text-sm text-gray-500">Adm No: <?php echo htmlspecialchars($selected_student['admission_no']); ?></p>
                            </div>
                        </div>
                        <h4 class="font-semibold text-gray-800 mb-3">Upload New Document</h4>
                        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <input type="hidden" name="upload_document" value="1">
                            <input type="hidden" name="student_id" value="<?php echo $student_id; ?>">
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Document Name *</label>
                                <input type="text" name="document_name" required placeholder="e.g. Birth Certificate" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">File *</label>
                                <input type="file" name="document_file" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm bg-gray-50">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Expiry Date (Optional)</label>
                                <input type="date" name="expiry_date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm">
                            </div>
                            <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm">
                                <i class="fa-solid fa-upload mr-2"></i> Upload Document
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Right Column: Document List -->
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="p-4 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
                            <h3 class="font-semibold text-gray-800"><i class="fa-regular fa-folder-open text-blue-500 mr-2"></i> Uploaded Documents</h3>
                            <span class="text-sm font-medium bg-blue-100 text-blue-800 py-1 px-3 rounded-full"><?php echo count($documents); ?> Files</span>
                        </div>
                        
                        <?php if (empty($documents)): ?>
                            <div class="p-12 text-center">
                                <i class="fa-regular fa-folder-closed text-5xl text-gray-300 mb-4"></i>
                                <h3 class="text-lg font-medium text-gray-900">No Documents Found</h3>
                                <p class="text-gray-500 mt-1">Upload the first document using the form on the left.</p>
                            </div>
                        <?php else: ?>
                            <div class="divide-y divide-gray-100">
                                <?php foreach($documents as $doc): ?>
                                    <div class="p-4 hover:bg-gray-50 transition-colors flex flex-col sm:flex-row gap-4 items-start sm:items-center justify-between">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center text-gray-500 border border-gray-200">
                                                <i class="fa-regular fa-file-lines text-lg"></i>
                                            </div>
                                            <div>
                                                <h4 class="font-medium text-gray-900">
                                                    <?php echo htmlspecialchars($doc['document_name']); ?>
                                                    <?php if($doc['digital_signature_path']): ?>
                                                        <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-indigo-100 text-indigo-800" title="Digitally Signed">
                                                            <i class="fa-solid fa-file-signature mr-1"></i> Signed
                                                        </span>
                                                    <?php endif; ?>
                                                </h4>
                                                <p class="text-xs text-gray-500 mt-0.5">
                                                    Uploaded: <?php echo date('d M Y', strtotime($doc['uploaded_at'])); ?>
                                                    <?php if($doc['expiry_date']): ?>
                                                        | <span class="text-orange-600"><i class="fa-regular fa-clock"></i> Exp: <?php echo date('d M Y', strtotime($doc['expiry_date'])); ?></span>
                                                    <?php endif; ?>
                                                </p>
                                            </div>
                                        </div>
                                        
                                        <div class="flex items-center gap-3 w-full sm:w-auto">
                                            <form method="POST" class="flex items-center gap-2">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                <input type="hidden" name="update_verification" value="1">
                                                <input type="hidden" name="document_id" value="<?php echo $doc['id']; ?>">
                                                <input type="hidden" name="student_id" value="<?php echo $student_id; ?>">
                                                
                                                <select name="verification_status" onchange="this.form.submit()" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md bg-white 
                                                    <?php 
                                                        echo $doc['verification_status'] === 'Verified' ? 'text-green-700 font-medium' : 
                                                            ($doc['verification_status'] === 'Rejected' ? 'text-red-700 font-medium' : 'text-gray-600');
                                                    ?>">
                                                    <option value="Pending" <?php echo $doc['verification_status'] === 'Pending' ? 'selected' : ''; ?>>⏳ Pending</option>
                                                    <option value="Verified" <?php echo $doc['verification_status'] === 'Verified' ? 'selected' : ''; ?>>✅ Verified</option>
                                                    <option value="Rejected" <?php echo $doc['verification_status'] === 'Rejected' ? 'selected' : ''; ?>>❌ Rejected</option>
                                                </select>
                                            </form>
                                            
                                            <a href="/schoolos/uploads/school_<?php echo $school_id; ?>/documents/<?php echo htmlspecialchars($doc['file_path']); ?>" target="_blank" class="text-blue-600 hover:text-blue-800 p-2 bg-blue-50 rounded-lg" title="View Document">
                                                <i class="fa-regular fa-eye"></i>
                                            </a>
                                            <?php if($doc['digital_signature_path']): ?>
                                                <a href="/schoolos/uploads/school_<?php echo $school_id; ?>/signatures/<?php echo htmlspecialchars($doc['digital_signature_path']); ?>" target="_blank" class="text-indigo-600 hover:text-indigo-800 p-2 bg-indigo-50 rounded-lg" title="View Signature">
                                                    <i class="fa-solid fa-signature"></i>
                                                </a>
                                            <?php else: ?>
                                                <button class="text-indigo-600 hover:text-indigo-800 p-2 bg-indigo-50 rounded-lg" title="Add Signature" onclick="openSignatureModal(<?php echo $doc['id']; ?>)">
                                                    <i class="fa-solid fa-pen-nib"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="bg-white p-12 rounded-xl shadow-sm border border-gray-100 text-center">
                <i class="fa-solid fa-magnifying-glass text-5xl text-gray-300 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900">Select a Student</h3>
                <p class="text-gray-500 mt-1">Please select a class and student above to manage their documents.</p>
            </div>
        <?php endif; ?>

    </div>
</main>

<!-- Signature Modal Placeholder -->
<div id="signatureModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-2xl max-w-lg w-full overflow-hidden">
        <div class="p-4 border-b flex justify-between items-center bg-gray-50">
            <h3 class="font-bold text-gray-800">Digital Signature</h3>
            <button onclick="closeSignatureModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark text-xl"></i></button>
        </div>
        <div class="p-6">
            <p class="text-sm text-gray-600 mb-4">Please draw your signature below:</p>
            <div class="border-2 border-dashed border-gray-300 rounded-lg h-48 bg-gray-50 relative cursor-crosshair">
                <canvas id="signaturePad" class="w-full h-full absolute inset-0"></canvas>
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <button onclick="clearSignature()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200">Clear</button>
                <button onclick="saveSignature()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg font-medium hover:bg-indigo-700"><i class="fa-solid fa-check mr-2"></i>Save Signature</button>
            </div>
        </div>
    </div>
</div>

<script>
let canvas = document.getElementById('signaturePad');
let ctx = canvas.getContext('2d');
let drawing = false;
let currentDocId = null;

function resizeCanvas() {
    canvas.width = canvas.parentElement.clientWidth;
    canvas.height = canvas.parentElement.clientHeight;
}
window.addEventListener('resize', resizeCanvas);
resizeCanvas();

ctx.lineWidth = 2;
ctx.lineCap = 'round';
ctx.strokeStyle = '#000';

function startPosition(e) {
    drawing = true;
    draw(e);
}
function endPosition() {
    drawing = false;
    ctx.beginPath();
}
function draw(e) {
    if (!drawing) return;
    e.preventDefault();
    let rect = canvas.getBoundingClientRect();
    let x = (e.clientX || e.touches[0].clientX) - rect.left;
    let y = (e.clientY || e.touches[0].clientY) - rect.top;
    
    ctx.lineTo(x, y);
    ctx.stroke();
    ctx.beginPath();
    ctx.moveTo(x, y);
}

canvas.addEventListener('mousedown', startPosition);
canvas.addEventListener('mouseup', endPosition);
canvas.addEventListener('mousemove', draw);
canvas.addEventListener('touchstart', startPosition);
canvas.addEventListener('touchend', endPosition);
canvas.addEventListener('touchmove', draw);

function openSignatureModal(docId) {
    currentDocId = docId;
    document.getElementById('signatureModal').classList.remove('hidden');
    document.getElementById('signatureModal').classList.add('flex');
    resizeCanvas();
    clearSignature();
}
function closeSignatureModal() {
    document.getElementById('signatureModal').classList.add('hidden');
    document.getElementById('signatureModal').classList.remove('flex');
    currentDocId = null;
}
function clearSignature() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
}
function saveSignature() {
    if (!currentDocId) return;
    
    let dataUrl = canvas.toDataURL('image/png');
    
    // Create a form to submit
    let form = document.createElement('form');
    form.method = 'POST';
    form.action = 'save_signature.php';
    
    let inputDoc = document.createElement('input');
    inputDoc.type = 'hidden';
    inputDoc.name = 'document_id';
    inputDoc.value = currentDocId;
    
    let inputImg = document.createElement('input');
    inputImg.type = 'hidden';
    inputImg.name = 'signature_data';
    inputImg.value = dataUrl;

    let inputRedirect = document.createElement('input');
    inputRedirect.type = 'hidden';
    inputRedirect.name = 'redirect_url';
    inputRedirect.value = window.location.href;

    form.appendChild(inputDoc);
    form.appendChild(inputImg);
    form.appendChild(inputRedirect);
    document.body.appendChild(form);
    form.submit();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
