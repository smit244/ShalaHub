<?php
$page = 'assignments';
$pageTitle = 'Assignments - ShalaHub';
$topbarTitle = 'Assignment Management';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

// Mock Data for Assignments
$assignments = [
    [
        'id' => 1, 'title' => 'Quadratic Equations Worksheet', 'subject' => 'Mathematics', 'class' => 'Class 10 - A',
        'type' => 'Worksheet', 'status' => 'Published', 'due_date' => '2023-11-20 23:59', 'marks' => 20, 'submissions' => 38, 'total_students' => 45
    ],
    [
        'id' => 2, 'title' => 'Science Fair Project Proposal', 'subject' => 'Science', 'class' => 'Class 9 - B',
        'type' => 'Project', 'status' => 'Draft', 'due_date' => '2023-12-05 12:00', 'marks' => 50, 'submissions' => 0, 'total_students' => 40
    ],
    [
        'id' => 3, 'title' => 'Newton\'s Laws Activity', 'subject' => 'Physics', 'class' => 'Class 11 - A',
        'type' => 'Activity', 'status' => 'Scheduled', 'due_date' => '2023-11-25 18:00', 'marks' => 10, 'submissions' => 0, 'total_students' => 30
    ],
];

function getStatusBadge($status) {
    if ($status === 'Published') return 'bg-emerald-100 text-emerald-700 border-emerald-200';
    if ($status === 'Draft') return 'bg-gray-100 text-gray-700 border-gray-200';
    if ($status === 'Scheduled') return 'bg-amber-100 text-amber-700 border-amber-200';
    return 'bg-indigo-100 text-indigo-700 border-indigo-200';
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 fade-up">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Assignments</h1>
            <p class="text-sm text-gray-500 mt-1">Manage homework, projects, and activities</p>
        </div>
        <div>
            <a href="create.php" class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-all flex items-center">
                <i class="fa-solid fa-plus mr-2"></i> Create Assignment
            </a>
        </div>
    </div>

    <!-- Filters/Tabs (Visual Only) -->
    <div class="mb-6 border-b border-gray-200 fade-up fade-up-1">
        <nav class="-mb-px flex space-x-8">
            <a href="#" class="border-indigo-500 text-indigo-600 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                All Assignments
            </a>
            <a href="#" class="border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                Published
            </a>
            <a href="#" class="border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                Scheduled
            </a>
            <a href="#" class="border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                Drafts
            </a>
        </nav>
    </div>

    <!-- Assignment Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 fade-up fade-up-2">
        <?php foreach($assignments as $assignment): ?>
        <div class="panel p-0 overflow-hidden hover:shadow-lg hover:-translate-y-1 transition-all group border border-gray-100 flex flex-col">
            
            <div class="p-6 flex-1">
                <div class="flex justify-between items-start mb-4">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border <?php echo getStatusBadge($assignment['status']); ?>">
                        <?php if($assignment['status'] == 'Scheduled') echo '<i class="fa-regular fa-clock mr-1"></i>'; ?>
                        <?php echo htmlspecialchars($assignment['status']); ?>
                    </span>
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider bg-gray-50 px-2 py-1 rounded">
                        <?php echo htmlspecialchars($assignment['type']); ?>
                    </span>
                </div>
                
                <h3 class="text-lg font-bold text-gray-900 mb-1 line-clamp-2" title="<?php echo htmlspecialchars($assignment['title']); ?>">
                    <?php echo htmlspecialchars($assignment['title']); ?>
                </h3>
                
                <div class="flex items-center gap-2 text-sm text-gray-500 mb-4">
                    <span class="font-semibold text-indigo-600"><?php echo htmlspecialchars($assignment['subject']); ?></span>
                    <span>&bull;</span>
                    <span><?php echo htmlspecialchars($assignment['class']); ?></span>
                </div>
                
                <div class="space-y-2 mt-auto">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-500"><i class="fa-regular fa-calendar-xmark w-5"></i> Due:</span>
                        <span class="font-medium text-gray-900"><?php echo date('M d, Y', strtotime($assignment['due_date'])); ?></span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-500"><i class="fa-solid fa-award w-5"></i> Marks:</span>
                        <span class="font-medium text-gray-900"><?php echo $assignment['marks']; ?></span>
                    </div>
                    <?php if ($assignment['status'] === 'Published'): ?>
                    <div class="flex items-center justify-between text-sm mt-3 pt-3 border-t border-gray-100">
                        <span class="text-gray-500">Submissions:</span>
                        <span class="font-bold text-emerald-600"><?php echo $assignment['submissions']; ?> / <?php echo $assignment['total_students']; ?></span>
                    </div>
                    <div class="w-full h-1.5 bg-gray-100 rounded-full mt-2 overflow-hidden">
                        <div class="h-full bg-emerald-500 rounded-full" style="width: <?php echo ($assignment['submissions'] / $assignment['total_students']) * 100; ?>%"></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex items-center justify-between">
                <div class="flex gap-2">
                    <a href="edit.php?id=<?php echo $assignment['id']; ?>" class="p-2 text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 rounded transition-colors" title="Edit">
                        <i class="fa-solid fa-pen text-sm"></i>
                    </a>
                    <a href="create.php?duplicate=<?php echo $assignment['id']; ?>" class="p-2 text-gray-500 hover:text-emerald-600 hover:bg-emerald-50 rounded transition-colors" title="Duplicate">
                        <i class="fa-solid fa-copy text-sm"></i>
                    </a>
                    <button onclick="if(confirm('Are you sure you want to delete this assignment?')) window.location.href='delete.php?id=<?php echo $assignment['id']; ?>';" class="p-2 text-gray-500 hover:text-rose-600 hover:bg-rose-50 rounded transition-colors" title="Delete">
                        <i class="fa-solid fa-trash text-sm"></i>
                    </button>
                </div>
                <?php if ($assignment['status'] === 'Published'): ?>
                <a href="marks.php?id=<?php echo $assignment['id']; ?>" class="text-sm font-bold text-indigo-600 hover:text-indigo-800 transition-colors">
                    Evaluate <i class="fa-solid fa-arrow-right ml-1"></i>
                </a>
                <?php endif; ?>
            </div>
            
        </div>
        <?php endforeach; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
