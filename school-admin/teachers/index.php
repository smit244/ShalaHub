<?php
$page = 'teachers';
$pageTitle = 'Manage Teachers - Schoolos';
$topbarTitle = 'Teachers Directory';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$teachers = [];
if ($conn) {
    try {
        // Fetch teachers
        $query = "SELECT * FROM teachers WHERE school_id = :sid ORDER BY first_name ASC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Fallback or ignore if table doesn't exist
        $error = "Error fetching teachers. Table might not exist.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Teachers Directory</h1>
            <p class="text-sm text-gray-500 mt-1">Manage all teaching staff in your school.</p>
        </div>
        <div class="mt-4 md:mt-0 flex flex-wrap justify-end gap-3">
            <a href="attendance.php" class="bg-white text-gray-700 px-4 py-2 rounded-lg font-medium border border-gray-200 hover:bg-gray-50 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-clipboard-user mr-2 text-blue-500"></i> Attendance
            </a>
            <a href="bulk-import.php" class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-indigo-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-cloud-arrow-up mr-2"></i> Bulk Import
            </a>
            <a href="create.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-plus mr-2"></i> Add New Teacher
            </a>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <!-- Filter & Search Bar -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex flex-col md:flex-row gap-4 items-center justify-between">
        <div class="relative w-full md:w-96">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
            </div>
            <input type="text" id="searchInput" class="pl-10 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 transition-colors" placeholder="Search by name, employee ID, subject...">
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="teachersTable">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                        <th class="p-4">Teacher Name</th>
                        <th class="p-4">Emp ID</th>
                        <th class="p-4">Qualifications</th>
                        <th class="p-4">Contact</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($teachers)): ?>
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-500">
                                <i class="fa-solid fa-chalkboard-user text-4xl mb-3 text-gray-300"></i>
                                <p>No teachers found. Click 'Add New Teacher' to get started.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($teachers as $teacher): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="p-4">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center mr-3 font-bold text-xs">
                                            <?php echo strtoupper(substr($teacher['first_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <p class="font-medium text-gray-900"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></p>
                                            <p class="text-xs text-gray-500"><?php echo htmlspecialchars($teacher['email']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4 text-sm text-gray-600 font-mono"><?php echo htmlspecialchars($teacher['employee_id']); ?></td>
                                <td class="p-4 text-sm text-gray-600"><?php echo htmlspecialchars($teacher['qualifications'] ?? '-'); ?></td>
                                <td class="p-4 text-sm text-gray-600"><?php echo htmlspecialchars($teacher['mobile'] ?? '-'); ?></td>
                                <td class="p-4">
                                    <?php if ($teacher['status'] === 'active'): ?>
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
                                        <a href="view.php?id=<?php echo $teacher['id']; ?>" class="text-gray-400 hover:text-blue-600 transition-colors p-1" title="View Profile">
                                            <i class="fa-regular fa-eye"></i>
                                        </a>
                                        <a href="edit.php?id=<?php echo $teacher['id']; ?>" class="text-gray-400 hover:text-orange-500 transition-colors p-1" title="Edit">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </a>
                                        <button onclick="confirmResendPassword(<?php echo $teacher['id']; ?>, 'teacher')" class="text-gray-400 hover:text-green-600 transition-colors p-1" title="Resend Password">
                                            <i class="fa-solid fa-key"></i>
                                        </button>
                                        <button onclick="confirmDelete(<?php echo $teacher['id']; ?>)" class="text-gray-400 hover:text-red-600 transition-colors p-1" title="Delete">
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
    </div>
</main>

<script>
// Basic Client-side search
document.getElementById('searchInput').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll('#teachersTable tbody tr');
    
    rows.forEach(row => {
        if (row.cells.length > 1) { // Skip empty state row
            let text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        }
    });
});

function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this teacher? This action cannot be undone.')) {
        window.location.href = 'delete.php?id=' + id;
    }
}

function confirmResendPassword(id, role) {
    if (confirm('Are you sure you want to generate a new password and email it to this user? The current password will be invalidated immediately.')) {
        window.location.href = '../helpers/resend_password.php?id=' + id + '&role=' + role;
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
