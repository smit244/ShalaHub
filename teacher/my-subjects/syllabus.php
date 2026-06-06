<?php
$page = 'my-subjects';
$pageTitle = 'Syllabus Tracker - ShalaHub';
$topbarTitle = 'Syllabus Management';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$subject_id = $_GET['id'] ?? 1;

// Mock Syllabus Data
$subjectName = "Mathematics";
$completion_percentage = 42;

$chapters = [
    [
        'id' => 1, 'chapter_no' => 1, 'title' => 'Real Numbers', 'status' => 'completed', 'progress' => 100,
        'topics' => [
            ['title' => 'Euclid’s Division Lemma', 'status' => 'completed'],
            ['title' => 'The Fundamental Theorem of Arithmetic', 'status' => 'completed'],
            ['title' => 'Revisiting Irrational Numbers', 'status' => 'completed'],
            ['title' => 'Revisiting Rational Numbers and Their Decimal Expansions', 'status' => 'completed'],
        ]
    ],
    [
        'id' => 2, 'chapter_no' => 2, 'title' => 'Polynomials', 'status' => 'completed', 'progress' => 100,
        'topics' => [
            ['title' => 'Geometrical Meaning of the Zeroes of a Polynomial', 'status' => 'completed'],
            ['title' => 'Relationship between Zeroes and Coefficients of a Polynomial', 'status' => 'completed'],
            ['title' => 'Division Algorithm for Polynomials', 'status' => 'completed'],
        ]
    ],
    [
        'id' => 3, 'chapter_no' => 3, 'title' => 'Pair of Linear Equations in Two Variables', 'status' => 'ongoing', 'progress' => 50,
        'topics' => [
            ['title' => 'Graphical Method of Solution of a Pair of Linear Equations', 'status' => 'completed'],
            ['title' => 'Algebraic Methods of Solving a Pair of Linear Equations', 'status' => 'pending'],
            ['title' => 'Substitution Method', 'status' => 'pending'],
            ['title' => 'Elimination Method', 'status' => 'pending'],
        ]
    ],
    [
        'id' => 4, 'chapter_no' => 4, 'title' => 'Quadratic Equations', 'status' => 'pending', 'progress' => 0,
        'topics' => [
            ['title' => 'Quadratic Equations', 'status' => 'pending'],
            ['title' => 'Solution of a Quadratic Equation by Factorisation', 'status' => 'pending'],
            ['title' => 'Solution of a Quadratic Equation by Completing the Square', 'status' => 'pending'],
            ['title' => 'Nature of Roots', 'status' => 'pending'],
        ]
    ],
];

// Calculate pending topics for quick view
$pendingTopics = [];
foreach ($chapters as $chapter) {
    if ($chapter['status'] === 'ongoing' || $chapter['status'] === 'pending') {
        foreach ($chapter['topics'] as $topic) {
            if ($topic['status'] === 'pending') {
                $pendingTopics[] = ['chapter' => $chapter['chapter_no'] . '. ' . $chapter['title'], 'topic' => $topic['title']];
                if (count($pendingTopics) >= 5) break 2; // Only show top 5 next pending topics
            }
        }
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    
    <div class="mb-6 flex items-center justify-between fade-up">
        <div>
            <a href="subject-details.php?id=<?php echo $subject_id; ?>" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
                <i class="fa-solid fa-arrow-left mr-2"></i> Back to Subject Details
            </a>
            <h1 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($subjectName); ?> - Syllabus</h1>
            <p class="text-sm text-gray-500 mt-1">Track chapter progress and manage topics</p>
        </div>
        <div>
            <button onclick="alert('Feature to mark topics as complete would save to database here.')" class="px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors">
                <i class="fa-solid fa-save mr-2"></i> Save Progress
            </button>
        </div>
    </div>

    <!-- Overall Progress Banner -->
    <div class="panel p-6 mb-8 flex flex-col md:flex-row items-center gap-6 fade-up fade-up-1 bg-gradient-to-r from-indigo-500 to-purple-600 text-white border-0">
        <div class="flex-1 w-full">
            <h3 class="text-lg font-bold mb-2 text-indigo-50">Overall Syllabus Completion</h3>
            <div class="flex items-center gap-4">
                <div class="flex-1 h-3 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-white rounded-full shadow-sm" style="width: <?php echo $completion_percentage; ?>%"></div>
                </div>
                <span class="text-2xl font-extrabold"><?php echo $completion_percentage; ?>%</span>
            </div>
        </div>
        <div class="w-full md:w-1/3 grid grid-cols-2 gap-4">
            <div class="bg-white/10 rounded-xl p-3 border border-white/20 text-center">
                <p class="text-xs uppercase tracking-wider font-semibold text-indigo-100">Completed</p>
                <p class="text-xl font-bold mt-1">2 <span class="text-sm font-normal text-indigo-200">/ 4 Ch.</span></p>
            </div>
            <div class="bg-white/10 rounded-xl p-3 border border-white/20 text-center">
                <p class="text-xs uppercase tracking-wider font-semibold text-indigo-100">Ongoing</p>
                <p class="text-xl font-bold mt-1">1 <span class="text-sm font-normal text-indigo-200">Ch.</span></p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 fade-up fade-up-2">
        
        <!-- Main Content: Chapter & Topic List -->
        <div class="lg:col-span-2 space-y-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4 border-b border-gray-200 pb-2">Complete Syllabus Breakdown</h3>
            
            <div class="space-y-4">
                <?php foreach($chapters as $idx => $chapter): ?>
                <div class="panel overflow-hidden border border-gray-200">
                    <!-- Chapter Header -->
                    <div class="p-5 flex items-center justify-between bg-gray-50/50 cursor-pointer" onclick="document.getElementById('topics-<?php echo $idx; ?>').classList.toggle('hidden');">
                        <div class="flex items-center gap-4 flex-1">
                            <div class="w-10 h-10 rounded-lg bg-white border border-gray-200 flex items-center justify-center font-bold text-gray-600 shadow-sm">
                                <?php echo $chapter['chapter_no']; ?>
                            </div>
                            <div class="flex-1">
                                <h4 class="text-base font-bold text-gray-900"><?php echo htmlspecialchars($chapter['title']); ?></h4>
                                <div class="flex items-center gap-4 mt-1">
                                    <div class="flex-1 max-w-[200px] h-1.5 bg-gray-200 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full <?php echo $chapter['progress'] == 100 ? 'bg-emerald-500' : ($chapter['progress'] > 0 ? 'bg-indigo-500' : 'bg-gray-400'); ?>" style="width: <?php echo $chapter['progress']; ?>%"></div>
                                    </div>
                                    <span class="text-xs font-semibold text-gray-500"><?php echo $chapter['progress']; ?>%</span>
                                </div>
                            </div>
                        </div>
                        <div>
                            <?php if($chapter['status'] == 'completed'): ?>
                                <span class="px-2.5 py-1 bg-emerald-100 text-emerald-700 text-xs font-bold rounded-md">Completed</span>
                            <?php elseif($chapter['status'] == 'ongoing'): ?>
                                <span class="px-2.5 py-1 bg-indigo-100 text-indigo-700 text-xs font-bold rounded-md">Ongoing</span>
                            <?php else: ?>
                                <span class="px-2.5 py-1 bg-gray-100 text-gray-600 text-xs font-bold rounded-md">Pending</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Topics List (Collapsible) -->
                    <div id="topics-<?php echo $idx; ?>" class="<?php echo $chapter['status'] == 'ongoing' ? '' : 'hidden'; ?> border-t border-gray-100">
                        <div class="p-5 bg-white space-y-3">
                            <?php foreach($chapter['topics'] as $topic): ?>
                            <label class="flex items-start gap-3 p-2 hover:bg-gray-50 rounded-lg cursor-pointer transition-colors group">
                                <div class="relative flex items-start mt-0.5">
                                    <input type="checkbox" class="peer h-4 w-4 border-gray-300 rounded text-indigo-600 focus:ring-indigo-500" <?php echo $topic['status'] == 'completed' ? 'checked' : ''; ?>>
                                </div>
                                <span class="text-sm font-medium <?php echo $topic['status'] == 'completed' ? 'text-gray-400 line-through' : 'text-gray-700 group-hover:text-indigo-600'; ?>">
                                    <?php echo htmlspecialchars($topic['title']); ?>
                                </span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Sidebar: Pending Topics -->
        <div class="space-y-6">
            <div class="panel p-5 border-t-4 border-amber-400">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-8 h-8 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center">
                        <i class="fa-solid fa-clock text-sm"></i>
                    </div>
                    <h3 class="text-base font-bold text-gray-900">Next Pending Topics</h3>
                </div>
                
                <div class="space-y-4">
                    <?php if(!empty($pendingTopics)): ?>
                        <?php foreach($pendingTopics as $pt): ?>
                        <div class="pl-4 border-l-2 border-gray-200 relative">
                            <div class="absolute -left-[5px] top-1.5 w-2 h-2 rounded-full bg-amber-400 ring-4 ring-white"></div>
                            <p class="text-xs font-bold text-indigo-600 mb-0.5"><?php echo htmlspecialchars($pt['chapter']); ?></p>
                            <p class="text-sm font-medium text-gray-800 leading-tight"><?php echo htmlspecialchars($pt['topic']); ?></p>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <p class="text-sm text-gray-500">All topics are completed! 🎉</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="mt-5 pt-4 border-t border-gray-100">
                    <button class="w-full py-2 bg-gray-50 hover:bg-gray-100 text-gray-700 font-semibold rounded-lg text-sm border border-gray-200 transition-colors">
                        View Full Timeline
                    </button>
                </div>
            </div>

            <!-- Helpful Hints -->
            <div class="bg-indigo-50 rounded-xl p-5 border border-indigo-100">
                <h4 class="text-sm font-bold text-indigo-900 flex items-center gap-2 mb-2">
                    <i class="fa-solid fa-lightbulb text-indigo-500"></i> Tip
                </h4>
                <p class="text-xs text-indigo-700 leading-relaxed">
                    Check off topics as you complete them in class. This helps maintain an accurate syllabus completion percentage and keeps students informed about their progress.
                </p>
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
