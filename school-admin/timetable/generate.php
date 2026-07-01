<?php
$page = 'timetable-generate';
$pageTitle = 'Generate Timetable - Schoolos';
$topbarTitle = 'Generate Timetable';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/TimetableGenerator.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$message = '';
$error = '';
$results = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generate') {
    $generator = new TimetableGenerator($conn, $school_id);
    if ($generator->generate()) {
        $message = "Timetable successfully generated and saved!";
    } else {
        $error = "Timetable generation failed due to constraints.";
        $results = $generator->getErrors();
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8">
    <div class="max-w-7xl mx-auto fade-up">
        <div class="flex items-center justify-between mb-7">
            <div>
                <a href="index.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Timetable</a>
                <h1 class="text-2xl font-bold text-gray-900">AI Timetable Generation</h1>
                <p class="text-sm text-gray-500 mt-1">Automatically schedule classes based on master constraints.</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="bg-emerald-50 border border-emerald-100 p-6 mb-6 rounded-2xl shadow-sm text-center">
                <div class="w-16 h-16 bg-emerald-100 text-emerald-500 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl">
                    <i class="fa-solid fa-check-double"></i>
                </div>
                <h3 class="text-xl font-bold text-emerald-800 mb-2">Success!</h3>
                <p class="text-emerald-700"><?php echo $message; ?></p>
                <div class="mt-6">
                    <a href="index.php" class="inline-block bg-emerald-600 text-white px-6 py-2.5 rounded-xl font-semibold hover:bg-emerald-700 transition-colors shadow-sm">View Timetable</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-rose-50 border border-rose-100 p-6 mb-6 rounded-2xl shadow-sm">
                <div class="flex items-center mb-4">
                    <div class="w-10 h-10 bg-rose-100 text-rose-500 rounded-full flex items-center justify-center mr-4 text-xl">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <h3 class="text-lg font-bold text-rose-800"><?php echo $error; ?></h3>
                </div>
                
                <?php if (!empty($results)): ?>
                    <ul class="list-disc pl-14 text-rose-700 text-sm space-y-1">
                        <?php foreach ($results as $err): ?>
                            <li><?php echo htmlspecialchars($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 text-center">
                <img src="../../Super admin/assets/images/ai_scheduler.svg" onerror="this.src='https://cdn-icons-png.flaticon.com/512/2083/2083289.png'" alt="AI Scheduler" class="w-48 mx-auto mb-6 opacity-80">
                <h2 class="text-xl font-bold text-gray-900 mb-3">Ready to Generate?</h2>
                <p class="text-gray-500 text-sm mb-8 leading-relaxed">
                    The AI Engine will evaluate thousands of combinations to create an optimal, clash-free schedule. It respects teacher workloads, room capacities, and subject rules.
                </p>
                
                <form method="POST" id="generateForm">
                    <input type="hidden" name="action" value="generate">
                    <button type="submit" id="generateBtn" onclick="return confirm('This will overwrite the existing timetable. Are you sure?')" class="w-full bg-indigo-600 text-white px-6 py-4 rounded-xl font-bold hover:bg-indigo-700 transition-colors shadow-sm flex items-center justify-center text-lg">
                        <i class="fa-solid fa-wand-magic-sparkles mr-3"></i> Generate Timetable Now
                    </button>
                </form>
            </div>
            
            <div class="space-y-4">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h3 class="font-bold text-gray-900 mb-4 flex items-center"><i class="fa-solid fa-list-check text-indigo-500 mr-2"></i> Pre-Generation Checklist</h3>
                    <ul class="space-y-3">
                        <li class="flex items-start">
                            <i class="fa-solid fa-circle-check text-emerald-500 mt-1 mr-3"></i>
                            <div>
                                <p class="text-sm font-bold text-gray-800">School Timings</p>
                                <p class="text-xs text-gray-500">Ensure start/end times and break durations are set.</p>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <i class="fa-solid fa-circle-check text-emerald-500 mt-1 mr-3"></i>
                            <div>
                                <p class="text-sm font-bold text-gray-800">Rooms & Labs</p>
                                <p class="text-xs text-gray-500">Add physical locations to avoid overlapping classes.</p>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <i class="fa-solid fa-circle-check text-emerald-500 mt-1 mr-3"></i>
                            <div>
                                <p class="text-sm font-bold text-gray-800">Subject Requirements</p>
                                <p class="text-xs text-gray-500">Set the exact number of weekly lectures per subject.</p>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <i class="fa-solid fa-circle-check text-emerald-500 mt-1 mr-3"></i>
                            <div>
                                <p class="text-sm font-bold text-gray-800">Class Teachers</p>
                                <p class="text-xs text-gray-500">Assign subjects to teachers in the Teachers module.</p>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.getElementById('generateForm').addEventListener('submit', function() {
    const btn = document.getElementById('generateBtn');
    btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-3"></i> Processing AI Combinations...';
    btn.classList.add('opacity-75', 'cursor-not-allowed');
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
