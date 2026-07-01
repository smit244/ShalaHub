<?php
$page = 'subjects';
$pageTitle = 'Edit Subject - SchoolOS';
$topbarTitle = 'Edit Subject';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$database = new Database();
$conn = $database->getConnection();

$subject = null;
if ($conn && $id > 0) {
    $stmt = $conn->prepare("SELECT * FROM subjects WHERE id = :id AND school_id = :sid");
    $stmt->execute([':id' => $id, ':sid' => $school_id]);
    $subject = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$subject) {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 fade-up">
        <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Subjects
        </a>
        <h1 class="text-2xl font-bold text-gray-900">Edit Subject</h1>
    </div>

    <div class="max-w-2xl">
        <form action="save.php" method="POST" class="panel p-6 border border-gray-100 shadow-sm rounded-2xl bg-white fade-up fade-up-1">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="id" value="<?php echo $subject['id']; ?>">
            <div class="space-y-6">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Subject Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="subject_name" required value="<?php echo htmlspecialchars($subject['subject_name']); ?>" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-shadow">
                </div>
                
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Subject Code</label>
                    <input type="text" name="subject_code" value="<?php echo htmlspecialchars($subject['subject_code']); ?>" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-shadow uppercase">
                </div>
                
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Subject Type</label>
                    <select name="subject_type" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-shadow">
                        <option value="Theory" <?php echo ($subject['subject_type'] == 'Theory') ? 'selected' : ''; ?>>Theory</option>
                        <option value="Practical" <?php echo ($subject['subject_type'] == 'Practical') ? 'selected' : ''; ?>>Practical</option>
                    </select>
                </div>
                
                <div class="pt-4 border-t border-gray-100">
                    <button type="submit" class="w-full py-3 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors">
                        Update Subject
                    </button>
                </div>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
