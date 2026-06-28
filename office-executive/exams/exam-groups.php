<?php
$page = 'exams';
$pageTitle = 'Exam Groups - Shalahub';
$topbarTitle = 'Exam Groups Management';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

// Handle Create/Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'create') {
        $group_name = $_POST['group_name'] ?? '';
        if (!empty($group_name)) {
            try {
                $stmt = $conn->prepare("INSERT INTO exam_groups (school_id, group_name) VALUES (:sid, :gname)");
                $stmt->execute([':sid' => $school_id, ':gname' => $group_name]);
                $_SESSION['message'] = "Exam Group '$group_name' created successfully!";
            } catch (PDOException $e) {
                $error = "Failed to create group: " . $e->getMessage();
            }
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $group_id = $_POST['group_id'] ?? 0;
        try {
            $stmt = $conn->prepare("DELETE FROM exam_groups WHERE id = :id AND school_id = :sid");
            $stmt->execute([':id' => $group_id, ':sid' => $school_id]);
            $_SESSION['message'] = "Exam Group deleted successfully!";
        } catch (PDOException $e) {
            $error = "Failed to delete group: " . $e->getMessage();
        }
    }
    
    // Redirect to avoid form resubmission
    echo "<script>window.location.href = 'exam-groups.php';</script>";
    exit;
}

// Fetch Groups
$exam_groups = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM exam_groups WHERE school_id = :sid ORDER BY id DESC");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $exam_groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error fetching exam groups.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8">
    <div class="max-w-4xl mx-auto fade-up">
        
        <div class="flex items-center justify-between mb-7">
            <div>
                <a href="exam-list.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Exams</a>
                <h1 class="text-2xl font-bold text-gray-900">Exam Groups</h1>
                <p class="text-sm text-gray-400 mt-1">Manage categories like Weekly Tests, Monthly Tests, etc.</p>
            </div>
        </div>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-check text-emerald-500 mr-3 text-lg"></i>
                <span class="font-medium text-sm"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="bg-rose-50 border border-rose-100 text-rose-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-exclamation text-rose-500 mr-3 text-lg"></i>
                <span class="font-medium text-sm"><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <!-- Create Group Form -->
        <div class="panel rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-8">
            <div class="px-6 py-5 border-b border-gray-100 bg-white flex items-center">
                <div class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center text-indigo-600 mr-3">
                    <i class="fa-solid fa-layer-group text-sm"></i>
                </div>
                <h3 class="font-bold text-gray-900">Create New Exam Group</h3>
            </div>
            
            <form method="POST" action="" class="p-6">
                <input type="hidden" name="action" value="create">
                <div class="flex gap-4 items-end">
                    <div class="flex-1">
                        <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Group Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="group_name" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-all form-input" placeholder="e.g. Weekly Test">
                    </div>
                    <button type="submit" class="bg-indigo-600 text-white px-6 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-colors shadow-sm shadow-indigo-600/20 flex items-center h-[42px]">
                        <i class="fa-solid fa-plus mr-2"></i> Create
                    </button>
                </div>
            </form>
        </div>

        <!-- Groups List -->
        <div class="panel rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 bg-white flex items-center justify-between">
                <h3 class="font-bold text-gray-900">Existing Groups</h3>
                <span class="text-xs font-bold text-gray-400 bg-gray-100 px-2.5 py-1 rounded-lg"><?php echo count($exam_groups); ?> Groups</span>
            </div>
            <div class="p-0">
                <?php if (empty($exam_groups)): ?>
                    <div class="p-12 text-center">
                        <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                            <i class="fa-solid fa-layer-group text-2xl text-gray-400"></i>
                        </div>
                        <p class="font-bold text-gray-700 text-lg mb-1">No groups found</p>
                        <p class="text-sm text-gray-400">Create your first exam group above.</p>
                    </div>
                <?php else: ?>
                    <ul class="divide-y divide-gray-50">
                        <?php foreach ($exam_groups as $group): ?>
                            <li class="p-5 flex items-center justify-between hover:bg-gray-50/50 transition-colors group">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center mr-4">
                                        <i class="fa-solid fa-folder text-sm"></i>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-gray-800"><?php echo htmlspecialchars($group['group_name']); ?></h4>
                                        <p class="text-xs text-gray-400 mt-0.5">Created on <?php echo date('d M, Y', strtotime($group['created_at'])); ?></p>
                                    </div>
                                </div>
                                <form method="POST" action="" onsubmit="return confirm('Are you sure you want to delete this group?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="group_id" value="<?php echo $group['id']; ?>">
                                    <button type="submit" class="w-8 h-8 flex items-center justify-center text-gray-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors opacity-0 group-hover:opacity-100" title="Delete Group">
                                        <i class="fa-solid fa-trash-can text-sm"></i>
                                    </button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
