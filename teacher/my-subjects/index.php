<?php
$page = 'my-subjects';
$pageTitle = 'My Subjects - ShalaHub';
$topbarTitle = 'My Assigned Subjects';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$teacher_id = $_SESSION['teacher_id'] ?? 0;

// Dummy data for assigned subjects
$mySubjects = [
    ['id' => 1, 'subject_name' => 'Mathematics', 'classes_count' => 3, 'icon' => 'fa-calculator', 'color' => 'indigo'],
    ['id' => 2, 'subject_name' => 'Science', 'classes_count' => 2, 'icon' => 'fa-flask', 'color' => 'emerald'],
    ['id' => 3, 'subject_name' => 'Physics', 'classes_count' => 1, 'icon' => 'fa-atom', 'color' => 'amber'],
    ['id' => 4, 'subject_name' => 'Computer Science', 'classes_count' => 4, 'icon' => 'fa-laptop-code', 'color' => 'cyan'],
];
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-7 flex items-center justify-between fade-up">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">My Subjects</h1>
            <p class="text-sm text-gray-400 mt-1">Overview of all subjects you are currently teaching</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 fade-up fade-up-1">
        <?php foreach($mySubjects as $subject): ?>
        <div class="panel p-0 overflow-hidden hover:-translate-y-1 transition-transform cursor-pointer group">
            <div class="h-2 bg-<?php echo $subject['color']; ?>-500"></div>
            <div class="p-6">
                <div class="w-14 h-14 rounded-2xl bg-<?php echo $subject['color']; ?>-50 flex items-center justify-center mb-5 group-hover:scale-110 group-hover:bg-<?php echo $subject['color']; ?>-500 group-hover:text-white transition-all text-<?php echo $subject['color']; ?>-500">
                    <i class="fa-solid <?php echo $subject['icon']; ?> text-2xl"></i>
                </div>
                
                <h3 class="text-xl font-bold text-gray-900 mb-2">
                    <?php echo htmlspecialchars($subject['subject_name']); ?>
                </h3>
                
                <div class="flex items-center gap-2 mt-3 text-sm text-gray-500">
                    <i class="fa-solid fa-chalkboard-user text-gray-400 w-4"></i>
                    <span>Taught in <?php echo $subject['classes_count']; ?> Classes</span>
                </div>
                <div class="flex items-center gap-2 mt-1 text-sm text-gray-500">
                    <i class="fa-solid fa-book-open text-gray-400 w-4"></i>
                    <span>Syllabus Available</span>
                </div>
            </div>
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex items-center justify-between group-hover:bg-<?php echo $subject['color']; ?>-50 transition-colors">
                <span class="text-sm font-semibold text-<?php echo $subject['color']; ?>-600">View Details & Syllabus</span>
                <a href="subject-details.php?id=<?php echo $subject['id']; ?>" class="w-8 h-8 rounded-full bg-white flex items-center justify-center text-<?php echo $subject['color']; ?>-500 shadow-sm group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
