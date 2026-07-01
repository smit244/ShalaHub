<?php
$page = 'fees';
$pageTitle = 'Manage Fees - Schoolos';
$topbarTitle = 'Fees Directory';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$fees = [];
if ($conn) {
    try {
        // Fetch fees
        $query = "SELECT * FROM fee_structure WHERE school_id = :sid ORDER BY id DESC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $fees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error fetching fees.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Fees Directory</h1>
            <p class="text-sm text-gray-500 mt-1">Manage all fee structures in your school.</p>
        </div>
        <div class="mt-4 md:mt-0 flex gap-3 flex-wrap">
            <a href="receipts.php" class="bg-gray-100 text-gray-700 border border-gray-200 px-4 py-2 rounded-lg font-medium hover:bg-gray-200 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-receipt mr-2"></i> Receipts
            </a>
            <a href="due-fees.php" class="bg-rose-50 text-rose-600 border border-rose-100 px-4 py-2 rounded-lg font-medium hover:bg-rose-100 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-triangle-exclamation mr-2"></i> Due Fees
            </a>
            <a href="fee-collection.php" class="bg-emerald-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-emerald-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-indian-rupee-sign mr-2"></i> Collect Fees
            </a>
            <a href="create.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-plus mr-2"></i> Add New Fee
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
            <input type="text" id="searchInput" class="pl-10 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 transition-colors" placeholder="Search by fee title...">
        </div>
        <div class="flex gap-3 w-full md:w-auto">
            <button class="bg-gray-100 text-gray-600 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                <i class="fa-solid fa-filter"></i> Filter
            </button>
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="feesTable">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                        <th class="p-4">Fee Title</th>
                        <th class="p-4">Amount</th>
                        <th class="p-4">Class</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($fees)): ?>
                        <tr>
                            <td colspan="5" class="p-8 text-center text-gray-500">
                                <i class="fa-solid fa-folder-open text-4xl mb-3 text-gray-300"></i>
                                <p>No fees found. Click 'Add New Fee' to get started.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($fees as $fee): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="p-4">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center mr-3 font-bold text-xs">
                                            <?php echo strtoupper(substr($fee['title'] ?? 'F', 0, 1)); ?>
                                        </div>
                                        <div>
                                            <p class="font-medium text-gray-900"><?php echo htmlspecialchars($fee['title'] ?? 'Fee Title'); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4 text-sm text-gray-600 font-mono">₹<?php echo htmlspecialchars($fee['amount'] ?? '0.00'); ?></td>
                                <td class="p-4 text-sm text-gray-600">
                                    Class <?php echo htmlspecialchars($fee['class_id'] ?? 'All'); ?>
                                </td>
                                <td class="p-4">
                                    <?php if (($fee['status'] ?? 'active') === 'active'): ?>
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
                                        <a href="edit.php?id=<?php echo $fee['id']; ?>" class="text-gray-400 hover:text-orange-500 transition-colors p-1" title="Edit">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?php echo $fee['id']; ?>)" class="text-gray-400 hover:text-red-600 transition-colors p-1" title="Delete">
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
        
        <!-- Pagination Mockup -->
        <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between bg-gray-50/50">
            <span class="text-sm text-gray-500">Showing <span class="font-medium text-gray-700"><?php echo empty($fees) ? 0 : 1; ?></span> to <span class="font-medium text-gray-700"><?php echo count($fees); ?></span> of <span class="font-medium text-gray-700"><?php echo count($fees); ?></span> fees</span>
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
    let rows = document.querySelectorAll('#feesTable tbody tr');
    
    rows.forEach(row => {
        if (row.cells.length > 1) { // Skip empty state row
            let text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        }
    });
});

function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this fee? This action cannot be undone.')) {
        window.location.href = 'delete.php?id=' + id;
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
