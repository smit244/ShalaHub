<?php
$page = 'my-subjects';
$pageTitle = 'Subject Details - ShalaHub';
$topbarTitle = 'Subject Overview';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$subject_id = $_GET['id'] ?? 1;

// Dummy data for subject details
$subjectName = "Mathematics";
$allocations = [
    ['class_name' => 'Class 10', 'section_name' => 'A', 'students' => 45, 'timings' => 'Mon, Wed, Fri (10:00 AM)'],
    ['class_name' => 'Class 10', 'section_name' => 'B', 'students' => 42, 'timings' => 'Tue, Thu, Sat (11:00 AM)'],
    ['class_name' => 'Class 8', 'section_name' => 'C', 'students' => 40, 'timings' => 'Mon, Tue, Wed (09:00 AM)'],
];

$syllabusOverview = [
    'total_chapters' => 15,
    'completed' => 6,
    'ongoing' => 1,
    'completion_percentage' => 40
];
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    
    <!-- Header Section -->
    <div class="mb-8 fade-up">
        <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-4 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Subjects
        </a>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-indigo-50 text-indigo-500 flex items-center justify-center shadow-sm">
                    <i class="fa-solid fa-calculator text-3xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900"><?php echo htmlspecialchars($subjectName); ?></h1>
                    <p class="text-sm text-gray-500 mt-1">Manage allocations and track syllabus progress</p>
                </div>
            </div>
            <div>
                <a href="syllabus.php?id=<?php echo $subject_id; ?>" class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors flex items-center">
                    <i class="fa-solid fa-book-open-reader mr-2"></i> Manage Syllabus
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 fade-up fade-up-1">
        
        <!-- Left Column: Allocations -->
        <div class="lg:col-span-2 space-y-6">
            <div class="panel overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between bg-white">
                    <h3 class="text-lg font-bold text-gray-900">Class-wise Allocation</h3>
                    <span class="px-3 py-1 bg-gray-100 text-gray-600 text-xs font-bold rounded-full">3 Classes</span>
                </div>
                
                <div class="divide-y divide-gray-100">
                    <?php foreach($allocations as $alloc): ?>
                    <div class="p-6 hover:bg-gray-50/50 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-full bg-indigo-50 flex items-center justify-center flex-shrink-0">
                                <span class="text-sm font-bold text-indigo-600">
                                    <?php echo substr($alloc['class_name'], -2) !== 'ss' ? preg_replace('/[^0-9]/', '', $alloc['class_name']) : substr($alloc['class_name'], 0, 1); ?>
                                    <?php echo $alloc['section_name']; ?>
                                </span>
                            </div>
                            <div>
                                <h4 class="text-base font-bold text-gray-900">
                                    <?php echo htmlspecialchars($alloc['class_name']); ?> - <?php echo htmlspecialchars($alloc['section_name']); ?>
                                </h4>
                                <div class="flex items-center gap-3 mt-1 text-xs text-gray-500">
                                    <span class="flex items-center gap-1"><i class="fa-solid fa-users text-gray-400"></i> <?php echo $alloc['students']; ?> Students</span>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 px-4 py-2 rounded-lg border border-gray-100 text-sm text-gray-600 font-medium whitespace-nowrap text-center">
                            <i class="fa-regular fa-clock text-indigo-400 mr-2"></i> <?php echo htmlspecialchars($alloc['timings']); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Right Column: Syllabus Snapshot -->
        <div class="space-y-6">
            <div class="panel p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-5">Syllabus Overview</h3>
                
                <!-- Circular Progress or Bar -->
                <div class="mb-6">
                    <div class="flex justify-between items-end mb-2">
                        <span class="text-sm font-bold text-gray-700">Overall Completion</span>
                        <span class="text-2xl font-bold text-indigo-600"><?php echo $syllabusOverview['completion_percentage']; ?>%</span>
                    </div>
                    <div class="h-3 w-full bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full bg-indigo-500 rounded-full" style="width: <?php echo $syllabusOverview['completion_percentage']; ?>%"></div>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="flex items-center justify-between p-3 rounded-lg bg-emerald-50 border border-emerald-100">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
                                <i class="fa-solid fa-check text-sm"></i>
                            </div>
                            <span class="text-sm font-semibold text-emerald-800">Completed Chapters</span>
                        </div>
                        <span class="text-lg font-bold text-emerald-600"><?php echo $syllabusOverview['completed']; ?></span>
                    </div>

                    <div class="flex items-center justify-between p-3 rounded-lg bg-amber-50 border border-amber-100">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center">
                                <i class="fa-solid fa-spinner text-sm"></i>
                            </div>
                            <span class="text-sm font-semibold text-amber-800">Ongoing Chapters</span>
                        </div>
                        <span class="text-lg font-bold text-amber-600"><?php echo $syllabusOverview['ongoing']; ?></span>
                    </div>

                    <div class="flex items-center justify-between p-3 rounded-lg bg-gray-50 border border-gray-200">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-gray-200 text-gray-500 flex items-center justify-center">
                                <i class="fa-solid fa-list-ul text-sm"></i>
                            </div>
                            <span class="text-sm font-semibold text-gray-700">Total Chapters</span>
                        </div>
                        <span class="text-lg font-bold text-gray-600"><?php echo $syllabusOverview['total_chapters']; ?></span>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-gray-100">
                    <a href="syllabus.php?id=<?php echo $subject_id; ?>" class="w-full py-2.5 bg-gray-50 hover:bg-gray-100 text-indigo-600 font-bold rounded-lg transition-colors flex items-center justify-center text-sm border border-gray-200">
                        View Full Syllabus Tracking <i class="fa-solid fa-arrow-right ml-2 text-xs"></i>
                    </a>
                </div>
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
