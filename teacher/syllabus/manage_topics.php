<?php
$page = 'syllabus';
$pageTitle = 'Manage Topics - SchoolOS';
$topbarTitle = 'Manage Chapters & Topics';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$subject_id = $_GET['subject_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;

if (!$conn || !$subject_id) {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

// Helper to update chapter progress
function updateChapterProgress($conn, $chapter_id) {
    $st = $conn->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed FROM topics WHERE chapter_id = :cid");
    $st->execute(['cid' => $chapter_id]);
    $counts = $st->fetch(PDO::FETCH_ASSOC);
    
    $progress = 0;
    $status = 'pending';
    if ($counts['total'] > 0) {
        $progress = round(($counts['completed'] / $counts['total']) * 100);
        if ($progress == 100) $status = 'completed';
        elseif ($progress > 0) $status = 'ongoing';
    }
    
    $st = $conn->prepare("UPDATE chapters SET progress = :progress, status = :status WHERE id = :cid");
    $st->execute(['progress' => $progress, 'status' => $status, 'cid' => $chapter_id]);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_chapter') {
        $chapter_no = $_POST['chapter_no'] ?? '';
        $title = $_POST['title'] ?? '';
        if ($chapter_no && $title) {
            $stmt = $conn->prepare("INSERT INTO chapters (subject_id, school_id, chapter_no, title, status, progress) VALUES (:sid, :school_id, :cno, :title, 'pending', 0)");
            $stmt->execute(['sid' => $subject_id, 'school_id' => $school_id, 'cno' => $chapter_no, 'title' => $title]);
            $_SESSION['success'] = "Chapter added successfully.";
        }
    } elseif ($action === 'delete_chapter') {
        $chapter_id = $_POST['chapter_id'] ?? 0;
        if ($chapter_id) {
            $conn->prepare("DELETE FROM topics WHERE chapter_id = :cid")->execute(['cid' => $chapter_id]);
            $conn->prepare("DELETE FROM chapters WHERE id = :cid")->execute(['cid' => $chapter_id]);
            $_SESSION['success'] = "Chapter and its topics deleted.";
        }
    } elseif ($action === 'add_topic') {
        $chapter_id = $_POST['chapter_id'] ?? 0;
        $title = $_POST['title'] ?? '';
        if ($chapter_id && $title) {
            $stmt = $conn->prepare("INSERT INTO topics (chapter_id, school_id, title, status) VALUES (:cid, :school_id, :title, 'pending')");
            $stmt->execute(['cid' => $chapter_id, 'school_id' => $school_id, 'title' => $title]);
            updateChapterProgress($conn, $chapter_id);
            $_SESSION['success'] = "Topic added successfully.";
        }
    } elseif ($action === 'delete_topic') {
        $topic_id = $_POST['topic_id'] ?? 0;
        $chapter_id = $_POST['chapter_id'] ?? 0;
        if ($topic_id && $chapter_id) {
            $conn->prepare("DELETE FROM topics WHERE id = :id")->execute(['id' => $topic_id]);
            updateChapterProgress($conn, $chapter_id);
            $_SESSION['success'] = "Topic deleted successfully.";
        }
    }
    
    // Redirect to prevent form resubmission
    echo "<script>window.location.href='manage_topics.php?subject_id={$subject_id}';</script>";
    exit;
}

// Fetch subject name
$stmt = $conn->prepare("SELECT subject_name FROM subjects WHERE id = :sid");
$stmt->execute(['sid' => $subject_id]);
$subjectName = $stmt->fetchColumn() ?: 'Unknown Subject';

// Fetch chapters and topics
$stmt = $conn->prepare("SELECT * FROM chapters WHERE subject_id = :sid AND school_id = :school_id ORDER BY chapter_no ASC");
$stmt->execute(['sid' => $subject_id, 'school_id' => $school_id]);
$chaptersDb = $stmt->fetchAll(PDO::FETCH_ASSOC);

$chapters = [];
foreach ($chaptersDb as $ch) {
    $st = $conn->prepare("SELECT * FROM topics WHERE chapter_id = :cid AND school_id = :school_id ORDER BY id ASC");
    $st->execute(['cid' => $ch['id'], 'school_id' => $school_id]);
    $topicsDb = $st->fetchAll(PDO::FETCH_ASSOC);

    $chapters[] = [
        'id' => $ch['id'],
        'chapter_no' => $ch['chapter_no'],
        'title' => $ch['title'],
        'topics' => $topicsDb
    ];
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    
    <div class="mb-6 fade-up">
        <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Syllabus List
        </a>
        <h1 class="text-2xl font-bold text-gray-900">Manage Topics: <?php echo htmlspecialchars($subjectName); ?></h1>
        <p class="text-sm text-gray-500 mt-1">Add or remove chapters and topics for this subject's syllabus tracking.</p>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded shadow-sm fade-up">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 fade-up fade-up-1">
        
        <!-- Add New Chapter Form -->
        <div class="lg:col-span-1">
            <div class="panel p-6 bg-white rounded-xl shadow-sm border border-gray-100 sticky top-6">
                <h3 class="text-base font-bold text-gray-900 mb-4 border-b border-gray-100 pb-3">Add New Chapter</h3>
                <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="action" value="add_chapter">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-1">Chapter No.</label>
                            <input type="text" name="chapter_no" required placeholder="e.g. 1" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-1">Chapter Title</label>
                            <input type="text" name="title" required placeholder="e.g. Real Numbers" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        </div>
                        <button type="submit" class="w-full py-2.5 bg-indigo-600 text-white text-sm font-bold rounded-lg hover:bg-indigo-700 transition-colors">
                            <i class="fa-solid fa-plus mr-1.5"></i> Add Chapter
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Chapters and Topics List -->
        <div class="lg:col-span-2 space-y-6">
            <?php if (empty($chapters)): ?>
                <div class="panel p-10 text-center bg-white rounded-xl border border-gray-100">
                    <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-list-ul text-2xl text-gray-400"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">No Chapters Found</h3>
                    <p class="text-sm text-gray-500">Start by adding your first chapter using the form on the left.</p>
                </div>
            <?php else: ?>
                <?php foreach ($chapters as $ch): ?>
                    <div class="panel p-0 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <!-- Chapter Header -->
                        <div class="p-5 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 bg-white border border-gray-200 rounded-lg flex items-center justify-center font-bold text-indigo-600 shadow-sm">
                                    <?php echo htmlspecialchars($ch['chapter_no']); ?>
                                </div>
                                <h4 class="text-lg font-bold text-gray-900"><?php echo htmlspecialchars($ch['title']); ?></h4>
                            </div>
                            <form method="POST" action="" onsubmit="return confirm('Are you sure? This will delete the chapter and ALL its topics!');">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="action" value="delete_chapter">
                                <input type="hidden" name="chapter_id" value="<?php echo $ch['id']; ?>">
                                <button type="submit" class="p-2 text-gray-400 hover:text-rose-600 hover:bg-rose-50 rounded transition-colors" title="Delete Chapter">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>

                        <!-- Topics List -->
                        <div class="p-5">
                            <?php if (empty($ch['topics'])): ?>
                                <p class="text-sm text-gray-500 italic mb-4">No topics added to this chapter yet.</p>
                            <?php else: ?>
                                <ul class="space-y-2 mb-5">
                                    <?php foreach ($ch['topics'] as $topic): ?>
                                        <li class="flex items-center justify-between p-3 bg-gray-50/50 border border-gray-100 rounded-lg group">
                                            <div class="flex items-center gap-3">
                                                <i class="fa-solid fa-caret-right text-gray-400"></i>
                                                <span class="text-sm font-medium text-gray-700"><?php echo htmlspecialchars($topic['title']); ?></span>
                                            </div>
                                            <form method="POST" action="" class="opacity-0 group-hover:opacity-100 transition-opacity">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                <input type="hidden" name="action" value="delete_topic">
                                                <input type="hidden" name="topic_id" value="<?php echo $topic['id']; ?>">
                                                <input type="hidden" name="chapter_id" value="<?php echo $ch['id']; ?>">
                                                <button type="submit" class="text-rose-500 hover:text-rose-700 p-1" title="Delete Topic" onclick="return confirm('Delete this topic?');">
                                                    <i class="fa-solid fa-xmark"></i>
                                                </button>
                                            </form>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>

                            <!-- Add Topic Form -->
                            <form method="POST" action="" class="flex gap-3">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="action" value="add_topic">
                                <input type="hidden" name="chapter_id" value="<?php echo $ch['id']; ?>">
                                <input type="text" name="title" required placeholder="New topic title..." class="flex-1 rounded-lg border border-gray-300 p-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                                <button type="submit" class="px-4 py-2.5 bg-gray-900 text-white text-sm font-bold rounded-lg hover:bg-gray-800 transition-colors">
                                    Add Topic
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
