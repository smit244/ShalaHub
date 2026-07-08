<?php
$page = 'students';
$pageTitle = 'Manage Students - Schoolos';
$topbarTitle = 'Students Directory';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../includes/helpers/fetch_classes_sections.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$students = [];
if ($conn) {
    try {
        // Fetch students
        $query = "SELECT * FROM students WHERE school_id = :sid ORDER BY first_name ASC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error fetching students.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Students Directory</h1>
            <p class="text-sm text-gray-500 mt-1">Manage all registered students in your school.</p>
        </div>
        <div class="mt-4 md:mt-0 flex flex-wrap justify-end gap-3">
            <button type="button" onclick="confirmBulkDelete()" class="bg-red-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-red-700 transition-colors shadow-sm flex items-center hidden" id="bulkDeleteBtn">
                <i class="fa-solid fa-trash-can mr-2"></i> Bulk Remove
            </button>
            <a href="promotion.php" class="bg-purple-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-purple-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-angles-up mr-2"></i> Promote
            </a>
            <a href="export.php" class="bg-white text-gray-700 px-4 py-2 rounded-lg font-medium border border-gray-200 hover:bg-gray-50 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-file-export mr-2 text-gray-400"></i> Export
            </a>
            <a href="create.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-plus mr-2"></i> Add New Student
            </a>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <?php if (isset($_SESSION['new_student_id'])): ?>
                <div class="mt-3">
                    <a href="print-admission-form.php?id=<?php echo $_SESSION['new_student_id']; ?>" target="_blank" class="inline-flex items-center bg-white border border-green-500 text-green-700 hover:bg-green-100 px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow-sm">
                        <i class="fa-solid fa-print mr-2"></i> Print Admission Form
                    </a>
                </div>
                <?php unset($_SESSION['new_student_id']); ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Filter & Search Bar -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex flex-col md:flex-row gap-4 items-center justify-between">
        <div class="relative w-full md:w-96">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
            </div>
            <input type="text" id="searchInput" class="pl-10 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 transition-colors" placeholder="Search by name, admission no...">
        </div>
        <div class="flex gap-3 w-full md:w-auto">
            <select class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white text-gray-700">
                <option value="">All Classes</option>
                <?php foreach($filterClasses as $fc): ?>
                    <option value="<?php echo $fc['id']; ?>"><?php echo htmlspecialchars($fc['class_name'] . ($fc['stream'] ? ' - '.$fc['stream'] : '')); ?></option>
                <?php endforeach; ?>
</select>
            <select class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white text-gray-700">
                <option value="">All Sections</option>
                <?php foreach($filterSections as $fs): ?>
                    <option value="<?php echo htmlspecialchars($fs['section_name']); ?>"><?php echo htmlspecialchars($fs['section_name']); ?></option>
                <?php endforeach; ?>
</select>
            <button class="bg-gray-100 text-gray-600 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                <i class="fa-solid fa-filter"></i> Filter
            </button>
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <form method="POST" action="bulk_delete.php" id="bulkDeleteForm">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="studentsTable">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                        <th class="p-4 w-12"><input type="checkbox" id="selectAll" class="rounded text-blue-600 focus:ring-blue-500 border-gray-300"></th>
                        <th class="p-4">Student Name</th>
                        <th class="p-4">Adm. No</th>
                        <th class="p-4">Class</th>
                        <th class="p-4">Parent Name</th>
                        <th class="p-4">Contact</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="8" class="p-8 text-center text-gray-500">
                                <i class="fa-solid fa-folder-open text-4xl mb-3 text-gray-300"></i>
                                <p>No students found. Click 'Add New Student' to get started.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($students as $student): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="p-4 w-12"><input type="checkbox" name="student_ids[]" value="<?php echo $student['id']; ?>" class="student-checkbox rounded text-blue-600 focus:ring-blue-500 border-gray-300" onchange="toggleBulkBtn()"></td>
                                <td class="p-4">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center mr-3 font-bold text-xs">
                                            <?php echo strtoupper(substr($student['first_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <p class="font-medium text-gray-900"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></p>
                                            <p class="text-xs text-gray-500">DOB: <?php echo date('d M Y', strtotime($student['dob'])); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4 text-sm text-gray-600 font-mono"><?php echo htmlspecialchars($student['admission_no']); ?></td>
                                <td class="p-4 text-sm text-gray-600">
                                    Class <?php echo htmlspecialchars($student['class_id'] ?? '-'); ?>
                                </td>
                                <td class="p-4 text-sm text-gray-600"><?php echo htmlspecialchars($student['parent_name'] ?? '-'); ?></td>
                                <td class="p-4 text-sm text-gray-600"><?php echo htmlspecialchars($student['parent_mobile'] ?? '-'); ?></td>
                                <td class="p-4">
                                    <?php if ($student['status'] === 'active'): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                            Active
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                            Inactive
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-right">
                                    <div class="flex justify-end space-x-2">
                                        <a href="view.php?id=<?php echo $student['id']; ?>" class="text-gray-400 hover:text-blue-600 transition-colors p-1" title="View Profile">
                                            <i class="fa-regular fa-eye"></i>
                                        </a>
                                        <a href="edit.php?id=<?php echo $student['id']; ?>" class="text-gray-400 hover:text-orange-500 transition-colors p-1" title="Edit">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </a>
                                        <a href="documents.php?id=<?php echo $student['id']; ?>" class="text-gray-400 hover:text-indigo-500 transition-colors p-1" title="Documents">
                                            <i class="fa-regular fa-folder-open"></i>
                                        </a>
                                        <a href="id-card.php?id=<?php echo $student['id']; ?>" class="text-gray-400 hover:text-teal-500 transition-colors p-1" title="ID Card">
                                            <i class="fa-regular fa-id-badge"></i>
                                        </a>
                                        <button onclick="confirmResendPassword(<?php echo $student['id']; ?>, 'student')" class="text-gray-400 hover:text-green-600 transition-colors p-1" title="Resend Password">
                                            <i class="fa-solid fa-key"></i>
                                        </button>
                                        <button onclick="confirmDelete(<?php echo $student['id']; ?>)" class="text-gray-400 hover:text-red-600 transition-colors p-1" title="Delete">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        </form>
        
        <!-- Pagination Mockup -->
        <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between bg-gray-50/50">
            <span class="text-sm text-gray-500">Showing <span class="font-medium text-gray-700">1</span> to <span class="font-medium text-gray-700"><?php echo count($students); ?></span> of <span class="font-medium text-gray-700"><?php echo count($students); ?></span> students</span>
            <div class="flex space-x-1">
                <button class="px-3 py-1 border border-gray-300 rounded text-sm text-gray-500 bg-white hover:bg-gray-50 disabled:opacity-50" disabled>Prev</button>
                <button class="px-3 py-1 border border-gray-300 rounded text-sm text-white bg-blue-600">1</button>
                <button class="px-3 py-1 border border-gray-300 rounded text-sm text-gray-500 bg-white hover:bg-gray-50 disabled:opacity-50" disabled>Next</button>
            </div>
        </div>
    </div>
</main>

<script>
// Basic Client-side search
document.getElementById('searchInput').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll('#studentsTable tbody tr');
    
    rows.forEach(row => {
        if (row.cells.length > 1) { // Skip empty state row
            let text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        }
    });
});

function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this student? This action cannot be undone.')) {
        window.location.href = 'delete.php?id=' + id;
    }
}

function confirmResendPassword(id, role) {
    if (confirm('Are you sure you want to generate a new password and email it to this user? The current password will be invalidated immediately.')) {
        window.location.href = '../helpers/resend_password.php?id=' + id + '&role=' + role;
    }
}

document.getElementById('selectAll').addEventListener('change', function(e) {
    let checkboxes = document.querySelectorAll('.student-checkbox');
    checkboxes.forEach(cb => cb.checked = e.target.checked);
    toggleBulkBtn();
});

function toggleBulkBtn() {
    let selected = document.querySelectorAll('.student-checkbox:checked');
    let btn = document.getElementById('bulkDeleteBtn');
    if(selected.length > 0) {
        btn.classList.remove('hidden');
    } else {
        btn.classList.add('hidden');
    }
}

function confirmBulkDelete() {
    let selected = document.querySelectorAll('.student-checkbox:checked');
    if (selected.length === 0) {
        alert('Please select at least one student to delete.');
        return false;
    }
    if (confirm('Are you sure you want to delete ' + selected.length + ' selected student(s)? This action cannot be undone.')) {
        document.getElementById('bulkDeleteForm').submit();
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
