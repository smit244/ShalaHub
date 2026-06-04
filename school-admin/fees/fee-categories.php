<?php
$page = 'fees';
$pageTitle = 'Fee Categories - Shalahub';
$topbarTitle = 'Fee Categories';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$categories = [];
if ($conn) {
    try {
        $query = "SELECT * FROM fee_categories WHERE school_id = :sid ORDER BY id DESC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Database table 'fee_categories' might not exist yet.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Fee Categories</h1>
            <p class="text-sm text-gray-500 mt-1">Manage categories like Tuition, Transport, Library, etc.</p>
        </div>
        <div class="mt-4 md:mt-0 flex gap-3">
            <button class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-plus mr-2"></i> Add Category
            </button>
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                        <th class="p-4">Category Name</th>
                        <th class="p-4">Description</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="4" class="p-8 text-center text-gray-500">
                                <i class="fa-solid fa-folder-open text-4xl mb-3 text-gray-300"></i>
                                <p>No categories found. Add a new category to get started.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($categories as $cat): ?>
                            <!-- Dynamic rows will go here -->
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
