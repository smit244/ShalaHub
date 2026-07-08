<?php
$page = 'classes';
$pageTitle = 'Manage Classes - Schoolos';
$topbarTitle = 'Classes & Sections';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$classes = [];
if ($conn) {
    try {
        // Fetch classes and count sections
        $query = "
            SELECT c.id, c.class_name, c.medium, c.school_section, c.stream, COUNT(s.id) as section_count 
            FROM classes c 
            LEFT JOIN sections s ON c.id = s.class_id 
            WHERE c.school_id = :sid 
            GROUP BY c.id 
            ORDER BY c.class_name ASC
        ";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error fetching classes.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Classes</h1>
            <p class="text-sm text-gray-500 mt-1">Manage classes and sections for your school.</p>
        </div>
        <div class="mt-4 md:mt-0 flex gap-3">
            <a href="create.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-plus mr-2"></i> Add Class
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

    <!-- Filter & Search Bar -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex flex-col md:flex-row gap-4 items-center justify-between">
        <div class="relative w-full md:w-96">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
            </div>
            <input type="text" id="searchInput" class="pl-10 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 transition-colors" placeholder="Search by class name...">
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="dataTable">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                        <th class="p-4">Class Name</th>
                        <th class="p-4">Details</th>
                        <th class="p-4">Total Sections</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($classes)): ?>
                        <tr>
                            <td colspan="4" class="p-8 text-center text-gray-500">
                                <i class="fa-solid fa-layer-group text-4xl mb-3 text-gray-300"></i>
                                <p>No classes found. Click 'Add Class' to get started.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($classes as $cls): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="p-4 font-medium text-gray-900"><?php echo htmlspecialchars($cls['class_name']); ?></td>
                                <td class="p-4 text-sm text-gray-600">
                                    <?php if(!empty($cls['medium'])) echo "<span class='inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 mr-1'>{$cls['medium']}</span>"; ?>
                                    <?php if(!empty($cls['board'])) echo "<span class='inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-amber-100 text-amber-800 mr-1'>{$cls['board']}</span>"; ?>
                                    <?php if(!empty($cls['school_section'])) echo "<span class='inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-emerald-100 text-emerald-800 mr-1'>{$cls['school_section']}</span>"; ?>
                                    <?php if(!empty($cls['stream'])) echo "<span class='inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-800 mr-1'>{$cls['stream']}</span>"; ?>
                                </td>
                                <td class="p-4 text-sm text-gray-600">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-slate-700 text-xs font-bold border border-slate-200">
                                        <?php echo $cls['section_count']; ?>
                                    </span>
                                </td>
                                <td class="p-4 text-right">
                                    <div class="flex justify-end space-x-2">
                                        <a href="subjects.php?class_id=<?php echo $cls['id']; ?>" class="bg-indigo-50 text-indigo-600 hover:bg-indigo-100 px-3 py-1 rounded text-xs font-medium transition-colors border border-indigo-100 flex items-center" title="Manage Subjects">
                                            <i class="fa-solid fa-book mr-1.5"></i> Subjects
                                        </a>
                                        <a href="edit.php?id=<?php echo $cls['id']; ?>" class="text-gray-400 hover:text-orange-500 transition-colors p-1 ml-2" title="Edit">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?php echo $cls['id']; ?>)" class="text-gray-400 hover:text-red-600 transition-colors p-1" title="Delete">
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
        
        <?php if (!empty($classes)): ?>
        <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between bg-gray-50/50">
            <span class="text-sm text-gray-500">Showing <span class="font-medium text-gray-700">1</span> to <span class="font-medium text-gray-700"><?php echo count($classes); ?></span> of <span class="font-medium text-gray-700"><?php echo count($classes); ?></span> classes</span>
        </div>
        <?php endif; ?>
    </div>
</main>

<script>
document.getElementById('searchInput').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll('#dataTable tbody tr');
    
    rows.forEach(row => {
        if (row.cells.length > 1) { 
            let text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        }
    });
});

function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this class? All associated sections and records might be affected.')) {
        window.location.href = 'delete.php?id=' + id;
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
