<?php
$page = 'communication';
$pageTitle = 'Sent Messages - ShalaHub';
$topbarTitle = 'Sent Messages';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$messages = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT m.*, 
            CASE 
                WHEN m.receiver_type = 'student' THEN (SELECT CONCAT(first_name, ' ', last_name) FROM students WHERE id = m.receiver_id)
                WHEN m.receiver_type = 'teacher' THEN (SELECT CONCAT(first_name, ' ', last_name) FROM teachers WHERE id = m.receiver_id)
                WHEN m.receiver_type = 'admin' THEN (SELECT name FROM schools WHERE id = m.receiver_id)
                ELSE 'Unknown Receiver'
            END as receiver_name
            FROM messages m
            WHERE m.school_id = :sid 
            AND m.sender_type = 'teacher' 
            AND m.sender_id = :tid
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
            <h1 class="text-2xl font-bold text-gray-900">Sent Items</h1>
            <p class="text-sm text-gray-500 mt-1">Messages you have sent to others.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="index.php" class="inline-flex items-center px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-lg text-sm font-bold shadow-sm hover:bg-gray-50 transition-colors">
                <i class="fa-regular fa-envelope mr-2 text-gray-400"></i> Back to Inbox
            </a>
            <a href="compose.php" class="inline-flex items-center px-4 py-2.5 bg-indigo-600 text-white rounded-lg text-sm font-bold shadow-sm hover:bg-indigo-700 transition-colors">
                <i class="fa-solid fa-pen mr-2"></i> Compose
            </a>
        </div>
    </div>

    <div class="panel bg-white border border-gray-100 shadow-sm rounded-2xl overflow-hidden fade-up fade-up-1">
        <?php if (empty($messages)): ?>
            <div class="p-12 text-center">
                <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                    <i class="fa-regular fa-paper-plane text-2xl text-gray-400"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1">No Sent Messages</h3>
                <p class="text-sm text-gray-500">You haven't sent any messages yet.</p>
            </div>
        <?php else: ?>
            <div class="divide-y divide-gray-100">
                <?php foreach ($messages as $msg): ?>
                    <a href="view-message.php?id=<?php echo $msg['id']; ?>" class="block p-4 sm:p-5 hover:bg-gray-50/80 transition-colors">
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-full flex items-center justify-center shrink-0 bg-gray-100 text-gray-500">
                                <i class="fa-solid <?php echo $msg['receiver_type'] == 'student' ? 'fa-user-graduate' : ($msg['receiver_type'] == 'admin' ? 'fa-shield-halved' : 'fa-user'); ?>"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between mb-1">
                                    <h4 class="text-sm font-bold text-gray-700 truncate pr-4">
                                        To: <?php echo htmlspecialchars($msg['receiver_name']); ?>
                                        <span class="ml-2 text-[10px] font-semibold tracking-wider uppercase px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">
                                            <?php echo htmlspecialchars($msg['receiver_type']); ?>
                                        </span>
                                    </h4>
                                    <span class="text-xs text-gray-400 whitespace-nowrap">
                                        <?php echo date('M d, g:i A', strtotime($msg['created_at'])); ?>
                                    </span>
                                </div>
                                <p class="text-sm text-gray-600 font-medium truncate mb-1">
                                    <?php echo htmlspecialchars($msg['subject']); ?>
                                </p>
                                <p class="text-xs text-gray-500 truncate">
                                    <?php echo htmlspecialchars(strip_tags($msg['message_body'])); ?>
                                </p>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
