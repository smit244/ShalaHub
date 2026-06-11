<?php
$page = 'planner';
$pageTitle = 'Personal Study Planner - Shalahub';
$topbarTitle = 'Personal Study Planner';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_id'] ?? 0;

$successMessage = '';
$errorMessage = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $planned_date = $_POST['planned_date'];
        $start_time = $_POST['start_time'] ?: null;
        $end_time = $_POST['end_time'] ?: null;

        if (!empty($title) && !empty($planned_date)) {
            try {
                $stmt = $conn->prepare("INSERT INTO study_planner (student_id, title, description, planned_date, start_time, end_time) VALUES (:sid, :title, :desc, :pdate, :stime, :etime)");
                $stmt->execute([
                    ':sid' => $student_id,
                    ':title' => $title,
                    ':desc' => $description,
                    ':pdate' => $planned_date,
                    ':stime' => $start_time,
                    ':etime' => $end_time
                ]);
                $successMessage = "Study task added successfully!";
            } catch (PDOException $e) {
                $errorMessage = "Error adding study task.";
            }
        } else {
            $errorMessage = "Title and Date are required.";
        }
    } elseif ($_POST['action'] === 'complete') {
        $task_id = $_POST['task_id'];
        try {
            $stmt = $conn->prepare("UPDATE study_planner SET status = 'completed' WHERE id = :id AND student_id = :sid");
            $stmt->execute([':id' => $task_id, ':sid' => $student_id]);
            $successMessage = "Task marked as completed!";
        } catch (PDOException $e) {
            $errorMessage = "Error updating task.";
        }
    } elseif ($_POST['action'] === 'delete') {
        $task_id = $_POST['task_id'];
        try {
            $stmt = $conn->prepare("DELETE FROM study_planner WHERE id = :id AND student_id = :sid");
            $stmt->execute([':id' => $task_id, ':sid' => $student_id]);
            $successMessage = "Task deleted successfully!";
        } catch (PDOException $e) {
            $errorMessage = "Error deleting task.";
        }
    }
}

// Fetch all study tasks for this student
$studyTasks = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM study_planner WHERE student_id = :sid ORDER BY planned_date ASC, start_time ASC");
        $stmt->execute([':sid' => $student_id]);
        $studyTasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

$pendingTasks = array_filter($studyTasks, function($task) { return $task['status'] === 'pending'; });
$completedTasks = array_filter($studyTasks, function($task) { return $task['status'] === 'completed'; });
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 md:p-8">
    <div class="mb-8 flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Personal Study Planner</h1>
            <p class="text-gray-500 mt-1">Organize your study time effectively.</p>
        </div>
        <div>
            <a href="index.php" class="bg-white border border-gray-200 text-gray-700 px-4 py-2 rounded-xl text-sm font-medium hover:bg-gray-50 transition-colors shadow-sm">
                <i class="fa-solid fa-arrow-left mr-2"></i>Back to Calendar
            </a>
        </div>
    </div>

    <?php if ($successMessage): ?>
    <div class="mb-6 bg-green-50 text-green-700 p-4 rounded-xl flex items-center border border-green-100">
        <i class="fa-solid fa-check-circle mr-3 text-lg"></i>
        <?php echo $successMessage; ?>
    </div>
    <?php endif; ?>
    <?php if ($errorMessage): ?>
    <div class="mb-6 bg-red-50 text-red-700 p-4 rounded-xl flex items-center border border-red-100">
        <i class="fa-solid fa-triangle-exclamation mr-3 text-lg"></i>
        <?php echo $errorMessage; ?>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg: grid-cols-1 md:grid-cols-3  gap-6">
        
        <!-- Add Task Form -->
        <div class="glass-card rounded-2xl bg-white shadow-sm border border-gray-100 overflow-hidden lg:col-span-1 h-fit">
            <div class="px-5 py-4 border-b border-gray-100 bg-indigo-50">
                <h3 class="text-base font-semibold text-indigo-900"><i class="fa-solid fa-plus-circle mr-2"></i>Add Study Task</h3>
            </div>
            <div class="p-5">
                <form action="" method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="action" value="add">
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Task Title *</label>
                        <input type="text" name="title" required class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="e.g., Math Chapter 5 Revision">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Planned Date *</label>
                        <input type="date" name="planned_date" required class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    </div>

                    <div class="grid  grid-cols-1 md:grid-cols-2  gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Start Time</label>
                            <input type="time" name="start_time" class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">End Time</label>
                            <input type="time" name="end_time" class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea name="description" rows="3" class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Notes, topics to cover..."></textarea>
                    </div>

                    <button type="submit" class="w-full bg-indigo-600 text-white py-2.5 rounded-xl font-medium hover:bg-indigo-700 transition-colors shadow-sm shadow-indigo-200">
                        Add Task
                    </button>
                </form>
            </div>
        </div>

        <!-- Task List -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- Pending Tasks -->
            <div class="glass-card rounded-2xl bg-white shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center">
                    <h3 class="text-base font-semibold text-gray-800">Pending Tasks <span class="bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded-full text-xs ml-2"><?php echo count($pendingTasks); ?></span></h3>
                </div>
                <div class="p-0">
                    <?php if(empty($pendingTasks)): ?>
                        <div class="p-8 text-center text-gray-500">
                            <i class="fa-solid fa-clipboard-check text-4xl mb-3 text-gray-300"></i>
                            <p>No pending study tasks. Great job!</p>
                        </div>
                    <?php else: ?>
                        <ul class="divide-y divide-gray-100">
                            <?php foreach($pendingTasks as $task): ?>
                            <li class="p-5 hover:bg-gray-50 transition-colors group">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-start space-x-3">
                                        <form action="" method="POST" class="mt-0.5">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                            <input type="hidden" name="action" value="complete">
                                            <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                            <button type="submit" class="w-5 h-5 rounded border-2 border-indigo-300 hover:border-indigo-500 flex items-center justify-center text-transparent hover:text-indigo-500 transition-colors" title="Mark as Complete">
                                                <i class="fa-solid fa-check text-xs"></i>
                                            </button>
                                        </form>
                                        <div>
                                            <h4 class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($task['title']); ?></h4>
                                            <div class="flex items-center text-xs text-gray-500 mt-1 space-x-3">
                                                <span class="flex items-center"><i class="fa-regular fa-calendar mr-1.5"></i> <?php echo date('M d, Y', strtotime($task['planned_date'])); ?></span>
                                                <?php if($task['start_time']): ?>
                                                <span class="flex items-center"><i class="fa-regular fa-clock mr-1.5"></i> <?php echo date('h:i A', strtotime($task['start_time'])); ?> <?php if($task['end_time']) echo ' - '.date('h:i A', strtotime($task['end_time'])); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if($task['description']): ?>
                                                <p class="text-sm text-gray-600 mt-2"><?php echo nl2br(htmlspecialchars($task['description'])); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div>
                                        <form action="" method="POST" onsubmit="return confirm('Delete this task?');">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                            <button type="submit" class="text-gray-400 hover:text-red-500 opacity-0 group-hover:opacity-100 transition-all p-1">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Completed Tasks -->
            <?php if(!empty($completedTasks)): ?>
            <div class="glass-card rounded-2xl bg-white shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                    <h3 class="text-base font-semibold text-gray-700">Completed Tasks <span class="bg-gray-200 text-gray-700 px-2 py-0.5 rounded-full text-xs ml-2"><?php echo count($completedTasks); ?></span></h3>
                </div>
                <div class="p-0">
                    <ul class="divide-y divide-gray-100">
                        <?php foreach($completedTasks as $task): ?>
                        <li class="p-4 bg-gray-50/50">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3 opacity-60">
                                    <div class="w-5 h-5 rounded bg-emerald-500 text-white flex items-center justify-center">
                                        <i class="fa-solid fa-check text-xs"></i>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-medium text-gray-600 line-through"><?php echo htmlspecialchars($task['title']); ?></h4>
                                    </div>
                                </div>
                                <form action="" method="POST" onsubmit="return confirm('Delete this completed task?');">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                    <button type="submit" class="text-gray-400 hover:text-red-500 p-1">
                                        <i class="fa-solid fa-trash text-xs"></i>
                                    </button>
                                </form>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

