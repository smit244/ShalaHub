<?php
$page = 'assignments';
$pageTitle = 'Edit Assignment - ShalaHub';
$topbarTitle = 'Edit Assignment';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$assignment_id = $_GET['id'] ?? 1;

// Mock loading assignment
$assignment = [
    'title' => 'Quadratic Equations Worksheet',
    'subject' => 'Mathematics',
    'chapter' => 'Quadratic Equations',
    'class_section' => 'Class 10 - A',
    'type' => 'Worksheet',
    'instructions' => 'Complete all 20 questions.',
    'total_marks' => 20,
    'passing_marks' => 8,
    'due_date' => '2023-11-20T23:59',
];

$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update Logic
    $success_msg = "Assignment successfully updated!";
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 fade-up">
        <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Assignments
        </a>
        <h1 class="text-2xl font-bold text-gray-900">Edit Assignment</h1>
    </div>

    <?php if ($success_msg): ?>
    <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-xl flex items-start gap-3 fade-up">
        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i>
        <div>
            <h4 class="text-sm font-bold text-emerald-800">Success</h4>
            <p class="text-xs text-emerald-600 mt-1"><?php echo htmlspecialchars($success_msg); ?></p>
        </div>
    </div>
    <?php endif; ?>

    <form method="POST" action="" class="grid grid-cols-1 xl:grid-cols-3 gap-6 fade-up fade-up-1">
        <!-- Main Details -->
        <div class="xl:col-span-2 space-y-6">
            <div class="panel p-6">
                <h3 class="text-base font-bold text-gray-900 mb-5 border-b border-gray-100 pb-3">Basic Information</h3>
                <div class="space-y-5">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Assignment Title <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" value="<?php echo htmlspecialchars($assignment['title']); ?>" required class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Instructions / Description</label>
                        <textarea name="instructions" rows="5" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"><?php echo htmlspecialchars($assignment['instructions']); ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Settings Sidebar -->
        <div class="space-y-6">
            <div class="panel p-6">
                <h3 class="text-base font-bold text-gray-900 mb-5 border-b border-gray-100 pb-3">Assignment Settings</h3>
                <div class="space-y-5">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Total Marks</label>
                            <input type="number" name="total_marks" value="<?php echo $assignment['total_marks']; ?>" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Due Date & Time</label>
                        <input type="datetime-local" name="due_date" value="<?php echo $assignment['due_date']; ?>" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                    </div>
                </div>
            </div>

            <div class="panel p-6 bg-gray-50 border-indigo-100">
                <button type="submit" class="w-full py-3 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors flex items-center justify-center">
                    <i class="fa-solid fa-save mr-2"></i> Update Assignment
                </button>
            </div>
        </div>
    </form>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
