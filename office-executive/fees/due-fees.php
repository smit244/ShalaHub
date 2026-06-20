<?php
$page = 'fees';
$pageTitle = 'Due Fees - Shalahub';
$topbarTitle = 'Due Fees';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Due Fees</h1>
            <p class="text-sm text-gray-500 mt-1">List of students with pending fee payments.</p>
        </div>
        <div class="mt-4 md:mt-0 flex gap-3">
            <button class="bg-white text-gray-700 px-4 py-2 rounded-lg font-medium border border-gray-200 hover:bg-gray-50 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-bell mr-2 text-gray-400"></i> Send Reminders
            </button>
        </div>
    </div>

    <!-- Filter & Search -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex flex-col md:flex-row gap-4 items-center justify-between">
        <div class="flex gap-3 w-full md:w-auto">
            <select class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white text-gray-700">
                <option value="">All Classes</option>
                <?php foreach($filterClasses as $fc): ?>
                    <option value="<?php echo $fc['id']; ?>"><?php echo htmlspecialchars($fc['class_name'] . ($fc['stream'] ? ' - '.$fc['stream'] : '')); ?></option>
                <?php endforeach; ?>
</select>
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                        <th class="p-4">Student</th>
                        <th class="p-4">Class</th>
                        <th class="p-4">Parent Contact</th>
                        <th class="p-4">Due Amount</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr>
                        <td colspan="5" class="p-8 text-center text-gray-500">
                            <i class="fa-regular fa-face-smile text-4xl mb-3 text-gray-300"></i>
                            <p>Great! No pending dues found.</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
