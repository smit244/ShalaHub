<?php
$page = 'assignments';
$pageTitle = 'Evaluate Submission - ShalaHub';
$topbarTitle = 'Submission Review';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$assignment_id = $_GET['assignment_id'] ?? 1;
$student_id = $_GET['student_id'] ?? 101;

// Mock Data for the Submission
$assignment = [
    'title' => 'Quadratic Equations Worksheet',
    'total_marks' => 20
];

$student = [
    'name' => 'Aarav Patel',
    'roll_no' => '1',
    'class' => 'Class 10 - A',
    'submitted_at' => '2023-11-19 14:30',
    'status' => 'Submitted On Time'
];

$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $score = $_POST['score'] ?? 0;
    $feedback = $_POST['feedback'] ?? '';
    // Save to database logic here
    $success_msg = "Evaluation saved! Score: $score/{$assignment['total_marks']}";
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 fade-up">
        <a href="marks.php?id=<?php echo $assignment_id; ?>" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Grading List
        </a>
        <h1 class="text-2xl font-bold text-gray-900">Evaluate Submission</h1>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 fade-up fade-up-1">
        <!-- Document Viewer (Left 2/3) -->
        <div class="lg:col-span-2">
            <div class="panel h-[600px] flex flex-col items-center justify-center bg-gray-100 border border-gray-200 border-dashed rounded-xl overflow-hidden relative">
                <div class="absolute inset-0 bg-white/50 backdrop-blur-sm z-10 flex flex-col items-center justify-center">
                    <i class="fa-solid fa-file-pdf text-6xl text-rose-500 mb-4 shadow-sm bg-white rounded-xl p-4"></i>
                    <h3 class="text-lg font-bold text-gray-800">Aarav_Math_Worksheet.pdf</h3>
                    <p class="text-sm text-gray-500 mt-1">2.4 MB &bull; Uploaded <?php echo date('M d, Y h:i A', strtotime($student['submitted_at'])); ?></p>
                    <a href="#" class="mt-4 px-5 py-2.5 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors">
                        Download File
                    </a>
                </div>
            </div>
        </div>

        <!-- Grading Panel (Right 1/3) -->
        <div class="space-y-6">
            <div class="panel p-6">
                <div class="flex items-start gap-4 mb-5 pb-5 border-b border-gray-100">
                    <div class="w-12 h-12 rounded-full bg-indigo-50 flex items-center justify-center text-indigo-600 font-bold text-lg flex-shrink-0">
                        <?php echo $student['roll_no']; ?>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900"><?php echo htmlspecialchars($student['name']); ?></h3>
                        <p class="text-sm text-gray-500 mt-0.5"><?php echo htmlspecialchars($student['class']); ?></p>
                        <span class="inline-block mt-2 px-2 py-0.5 bg-emerald-100 text-emerald-700 text-xs font-bold rounded">
                            <?php echo htmlspecialchars($student['status']); ?>
                        </span>
                    </div>
                </div>

                <form method="POST" action="">
                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Score</label>
                            <div class="flex items-center gap-3">
                                <input type="number" name="score" min="0" max="<?php echo $assignment['total_marks']; ?>" required class="w-24 rounded-lg border border-gray-300 p-3 text-center text-lg font-bold focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                                <span class="text-gray-500 font-medium">/ <?php echo $assignment['total_marks']; ?></span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Feedback / Comments</label>
                            <textarea name="feedback" rows="5" placeholder="Add constructive feedback..." class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"></textarea>
                        </div>

                        <button type="submit" class="w-full py-3 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors flex items-center justify-center">
                            <i class="fa-solid fa-check mr-2"></i> Save Evaluation
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="panel p-6 bg-amber-50 border-amber-100">
                <h4 class="text-sm font-bold text-amber-900 mb-2"><i class="fa-solid fa-circle-info mr-1 text-amber-600"></i> Auto-Plagiarism Check</h4>
                <p class="text-xs text-amber-700">This submission has a high similarity index (85%) with internet sources. Please review carefully.</p>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
