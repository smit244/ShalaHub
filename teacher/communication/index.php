<?php
$page = 'communication';
$pageTitle = 'Inbox - ShalaHub';
$topbarTitle = 'Messages';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

// Ensure messages table exists
if ($conn) {
    try {
        $col_check = $conn->query("SHOW TABLES LIKE 'messages'");
        if ($col_check->rowCount() === 0) {
            $conn->exec("CREATE TABLE `messages` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `school_id` int(11) NOT NULL,
                `sender_type` varchar(50) NOT NULL,
                `sender_id` int(11) NOT NULL,
                `receiver_type` varchar(50) NOT NULL,
                `receiver_id` int(11) NOT NULL,
                `subject` varchar(255) NOT NULL,
                `message_body` text NOT NULL,
                `is_read` tinyint(1) DEFAULT 0,
                `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        }
    } catch (PDOException $e) {}
}

$messages = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT m.*, 
            CASE 
                WHEN m.sender_type = 'student' THEN (SELECT CONCAT(first_name, ' ', last_name) FROM students WHERE id = m.sender_id)
                WHEN m.sender_type = 'teacher' THEN (SELECT CONCAT(first_name, ' ', last_name) FROM teachers WHERE id = m.sender_id)
                WHEN m.sender_type = 'admin' THEN (SELECT name FROM schools WHERE id = m.sender_id)
                ELSE 'Unknown Sender'
            END as sender_name
            FROM messages m
            WHERE m.school_id = :sid 
            AND m.receiver_type = 'teacher' 
            AND m.receiver_id = :tid
            ORDER BY m.created_at DESC
        ");
        $stmt->execute([':sid' => $school_id, ':tid' => $teacher_id]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 fade-up">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Inbox</h1>
            <p class="text-sm text-gray-500 mt-1">Manage your internal communications.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="sent.php" class="inline-flex items-center px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-lg text-sm font-bold shadow-sm hover:bg-gray-50 transition-colors">
                <i class="fa-regular fa-paper-plane mr-2 text-gray-400"></i> Sent Items
            </a>
            <a href="compose.php" class="inline-flex items-center px-4 py-2.5 bg-indigo-600 text-white rounded-lg text-sm font-bold shadow-sm hover:bg-indigo-700 transition-colors">
                <i class="fa-solid fa-pen mr-2"></i> Compose
            </a>
        </div>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
    <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-xl flex items-start gap-3 fade-up">
        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i>
        <div>
            <p class="text-sm font-bold text-emerald-800"><?php echo htmlspecialchars($_SESSION['message']); ?></p>
        </div>
    </div>
    <?php unset($_SESSION['message']); endif; ?>

    <div class="panel bg-white border border-gray-100 shadow-sm rounded-2xl overflow-hidden fade-up fade-up-1">
        <?php if (empty($messages)): ?>
            <div class="p-12 text-center">
                <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                    <i class="fa-regular fa-envelope-open text-2xl text-gray-400"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1">No Messages</h3>
                <p class="text-sm text-gray-500">Your inbox is completely empty.</p>
            </div>
        <?php else: ?>
            <div class="divide-y divide-gray-100">
                <?php foreach ($messages as $msg): ?>
                    <a href="view-message.php?id=<?php echo $msg['id']; ?>" class="block p-4 sm:p-5 hover:bg-gray-50/80 transition-colors <?php echo $msg['is_read'] ? 'opacity-70' : 'bg-indigo-50/30'; ?>">
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-full flex items-center justify-center shrink-0 <?php echo $msg['is_read'] ? 'bg-gray-100 text-gray-500' : 'bg-indigo-100 text-indigo-600'; ?>">
                                <i class="fa-solid <?php echo $msg['sender_type'] == 'student' ? 'fa-user-graduate' : ($msg['sender_type'] == 'admin' ? 'fa-shield-halved' : 'fa-user'); ?>"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between mb-1">
                                    <h4 class="text-sm font-bold <?php echo $msg['is_read'] ? 'text-gray-700' : 'text-gray-900'; ?> truncate pr-4">
                                        <?php echo htmlspecialchars($msg['sender_name']); ?>
                                        <span class="ml-2 text-[10px] font-semibold tracking-wider uppercase px-2 py-0.5 rounded-full <?php echo $msg['sender_type'] == 'student' ? 'bg-amber-50 text-amber-600' : 'bg-gray-100 text-gray-600'; ?>">
                                            <?php echo htmlspecialchars($msg['sender_type']); ?>
                                        </span>
                                    </h4>
                                    <span class="text-xs <?php echo $msg['is_read'] ? 'text-gray-400' : 'text-indigo-600 font-bold'; ?> whitespace-nowrap">
                                        <?php echo date('M d, g:i A', strtotime($msg['created_at'])); ?>
                                    </span>
                                </div>
                                <p class="text-sm <?php echo $msg['is_read'] ? 'text-gray-600 font-medium' : 'text-gray-900 font-bold'; ?> truncate mb-1">
                                    <?php echo htmlspecialchars($msg['subject']); ?>
                                </p>
                                <p class="text-xs text-gray-500 truncate">
                                    <?php echo htmlspecialchars(strip_tags($msg['message_body'])); ?>
                                </p>
                            </div>
                            <?php if (!$msg['is_read']): ?>
                                <div class="w-2.5 h-2.5 bg-indigo-600 rounded-full mt-2 shrink-0"></div>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
