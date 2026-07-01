<?php
$page = 'bulk_upload';
$pageTitle = 'Bulk Upload Documents - Schoolos';
$topbarTitle = 'Bulk Document Upload';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

// Fetch users for dropdowns
$students = [];
$staff = [];
if ($conn) {
    $stmt = $conn->prepare("SELECT id, first_name, last_name, admission_no FROM students WHERE school_id = :sid ORDER BY first_name ASC");
    $stmt->execute([':sid' => $school_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("SELECT id, first_name, last_name, employee_id FROM teachers WHERE school_id = :sid ORDER BY first_name ASC");
    $stmt->execute([':sid' => $school_id]);
    $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle bulk upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_bulk'])) {
    $user_types = $_POST['user_type'] ?? [];
    $user_ids = $_POST['user_id'] ?? [];
    $doc_names = $_POST['document_name'] ?? [];
    
    $successCount = 0;
    
    if (isset($_FILES['bulk_files']) && is_array($_FILES['bulk_files']['name'])) {
        $uploadDir = __DIR__ . '/../../uploads/school_' . $school_id . '/documents/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        foreach ($_FILES['bulk_files']['name'] as $key => $name) {
            if ($_FILES['bulk_files']['error'][$key] === UPLOAD_ERR_OK && !empty($user_ids[$key]) && !empty($doc_names[$key])) {
                $fileName = time() . '_' . $key . '_' . basename($name);
                $targetFile = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES['bulk_files']['tmp_name'][$key], $targetFile)) {
                    $stmt = $conn->prepare("INSERT INTO documents (school_id, user_type, user_id, document_name, file_path) VALUES (:sid, :utype, :uid, :dname, :fpath)");
                    $stmt->execute([
                        ':sid' => $school_id,
                        ':utype' => $user_types[$key],
                        ':uid' => $user_ids[$key],
                        ':dname' => $doc_names[$key],
                        ':fpath' => $fileName
                    ]);
                    $successCount++;
                }
            }
        }
    }
    
    if ($successCount > 0) {
        $_SESSION['success'] = "Successfully uploaded $successCount documents!";
    } else {
        $_SESSION['error'] = "No documents were successfully uploaded. Please make sure all required fields are filled.";
    }
    header("Location: bulk-upload.php");
    exit;
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Bulk Document Upload</h1>
            <p class="text-sm text-gray-500 mt-1">Upload multiple documents and quickly map them to students or staff.</p>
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

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden p-6 mb-6">
            <h3 class="font-semibold text-gray-800 mb-4 pb-2 border-b"><i class="fa-solid fa-cloud-arrow-up text-blue-500 mr-2"></i> Select Files to Upload</h3>
            <p class="text-sm text-gray-600 mb-4">First, select all the files you want to upload. Then, you can specify who each file belongs to below.</p>
            
            <input type="file" id="fileSelector" multiple class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-gray-50 mb-6">

            <form method="POST" enctype="multipart/form-data" id="bulkForm" class="hidden">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="save_bulk" value="1">
                
                <h3 class="font-semibold text-gray-800 mb-4"><i class="fa-solid fa-list-check text-blue-500 mr-2"></i> Map Files to Users</h3>
                
                <div id="fileListContainer" class="space-y-4 mb-6">
                    <!-- Dynamic rows will be added here via JS -->
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-upload mr-2"></i> Process Bulk Upload
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
const studentsData = <?php echo json_encode($students); ?>;
const staffData = <?php echo json_encode($staff); ?>;

document.getElementById('fileSelector').addEventListener('change', function(e) {
    const fileList = e.target.files;
    const container = document.getElementById('fileListContainer');
    const form = document.getElementById('bulkForm');
    
    // Clear existing
    container.innerHTML = '';
    
    // We cannot easily assign files to a form input if we construct a new form dynamically with JS 
    // unless we use DataTransfer. Instead, we can just let the original file input be moved inside the form.
    // So let's clone the input, or just append it to the form.
    
    if (fileList.length > 0) {
        form.classList.remove('hidden');
        
        // Remove old file input from form if exists
        let oldInput = form.querySelector('input[type="file"]');
        if (oldInput) oldInput.remove();
        
        // Move the fileSelector into the form, but hide it
        let cloneInput = e.target.cloneNode(true);
        // We actually need the original input to keep the files, so we move it to the form, and create a new one outside
        let originalInput = e.target;
        let newParent = document.createElement('div');
        originalInput.parentNode.replaceChild(newParent, originalInput);
        
        let displayInput = document.createElement('input');
        displayInput.type = 'file';
        displayInput.multiple = true;
        displayInput.className = originalInput.className;
        displayInput.id = 'fileSelector';
        // Need to re-bind event listener on displayInput...
        // For simplicity, let's just make the user do it once, or they have to refresh.
        displayInput.disabled = true; // Disable until reload
        
        newParent.appendChild(displayInput);
        
        originalInput.name = 'bulk_files[]';
        originalInput.className = 'hidden';
        form.appendChild(originalInput);
        
        // Create rows
        for (let i = 0; i < fileList.length; i++) {
            let file = fileList[i];
            
            let html = `
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 p-4 bg-gray-50 rounded-lg border border-gray-200 items-end">
                    <div class="md:col-span-1">
                        <label class="block text-xs font-medium text-gray-500 mb-1">File Name</label>
                        <div class="text-sm font-medium text-gray-900 truncate" title="${file.name}">
                            <i class="fa-regular fa-file-lines text-blue-500 mr-1"></i> ${file.name}
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Document Name *</label>
                        <input type="text" name="document_name[${i}]" required class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm" placeholder="e.g. Aadhar">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">User Type *</label>
                        <select name="user_type[${i}]" required class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm" onchange="populateUsers(this, ${i})">
                            <option value="">Select Type</option>
                            <option value="student">Student</option>
                            <option value="staff">Staff</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Select User *</label>
                        <select name="user_id[${i}]" required class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm" id="userSelect_${i}">
                            <option value="">Select User</option>
                        </select>
                    </div>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', html);
        }
    } else {
        form.classList.add('hidden');
    }
});

function populateUsers(selectEl, index) {
    const userSelect = document.getElementById('userSelect_' + index);
    userSelect.innerHTML = '<option value="">Select User</option>';
    
    if (selectEl.value === 'student') {
        studentsData.forEach(st => {
            let opt = document.createElement('option');
            opt.value = st.id;
            opt.text = st.first_name + ' ' + st.last_name + ' (' + st.admission_no + ')';
            userSelect.add(opt);
        });
    } else if (selectEl.value === 'staff') {
        staffData.forEach(st => {
            let opt = document.createElement('option');
            opt.value = st.id;
            opt.text = st.first_name + ' ' + st.last_name + ' (' + st.employee_id + ')';
            userSelect.add(opt);
        });
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
