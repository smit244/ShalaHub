<?php
$page = 'communication';
$pageTitle = 'View Message - ShalaHub';
$topbarTitle = 'Read Message';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;
$msg_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$database = new Database();
$conn = $database->getConnection();

$message = null;
if ($conn && $msg_id > 0) {
    try {
        $stmt = $conn->prepare("
            SELECT m.*, 
            CASE 
                WHEN m.sender_type = 'student' THEN (SELECT CONCAT(first_name, ' ', last_name) FROM students WHERE id = m.sender_id)
                WHEN m.sender_type = 'teacher' THEN (SELECT CONCAT(first_name, ' ', last_name) FROM teachers WHERE id = m.sender_id)
                WHEN m.sender_type = 'admin' THEN (SELECT name FROM schools WHERE id = m.sender_id)
                ELSE 'Unknown Sender'
            END as sender_name,
            CASE 
                WHEN m.receiver_type = 'student' THEN (SELECT CONCAT(first_name, ' ', last_name) FROM students WHERE id = m.receiver_id)
                WHEN m.receiver_type = 'teacher' THEN (SELECT CONCAT(first_name, ' ', last_name) FROM teachers WHERE id = m.receiver_id)
                WHEN m.receiver_type = 'admin' THEN (SELECT name FROM schools WHERE id = m.receiver_id)
                ELSE 'Unknown Receiver'
            END as receiver_name
            FROM messages m
            WHERE m.id = :mid AND m.school_id = :sid AND (
                (m.receiver_type = 'teacher' AND m.receiver_id = :tid1) OR 
                (m.sender_type = 'teacher' AND m.sender_id = :tid2)
            )
        ");
        $stmt->execute([
            ':mid' => $msg_id, 
            ':sid' => $school_id, 
            ':tid1' => $teacher_id, 
            ':tid2' => $teacher_id
        ]);
        $message = $stmt->fetch(PDO::FETCH_ASSOC);

        // Mark as read if we are the receiver
        if ($message && $message['receiver_type'] === 'teacher' && $message['receiver_id'] == $teacher_id && !$message['is_read']) {
            $update = $conn->prepare("UPDATE messages SET is_read = 1 WHERE id = :mid");
            $update->execute([':mid' => $msg_id]);
        }
    } catch (PDOException $e) {}
}

if (!$message) {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

$is_sent_by_me = ($message['sender_type'] === 'teacher' && $message['sender_id'] == $teacher_id);
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="max-w-4xl mx-auto">
        <div class="mb-6 fade-up">
            <a href="<?php echo $is_sent_by_me ? 'sent.php' : 'index.php'; ?>" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
                <i class="fa-solid fa-arrow-left mr-2"></i> Back to <?php echo $is_sent_by_me ? 'Sent Items' : 'Inbox'; ?>
            </a>
            <h1 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($message['subject']); ?></h1>
        </div>

        <div class="panel bg-white border border-gray-100 shadow-sm rounded-2xl overflow-hidden fade-up fade-up-1">
            <!-- Message Header -->
            <div class="p-6 border-b border-gray-100 bg-gray-50/30 flex items-start gap-4">
                <div class="w-12 h-12 rounded-full flex items-center justify-center shrink-0 <?php echo $is_sent_by_me ? 'bg-gray-100 text-gray-500' : 'bg-indigo-100 text-indigo-600'; ?>">
                    <i class="fa-solid fa-user text-xl"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="text-base font-bold text-gray-900">
                                <?php echo htmlspecialchars($is_sent_by_me ? $message['receiver_name'] : $message['sender_name']); ?>
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                <?php if ($is_sent_by_me): ?>
                                    To: <?php echo htmlspecialchars($message['receiver_name']); ?> <span class="bg-gray-100 text-gray-600 px-1.5 py-0.5 rounded text-[10px] uppercase font-bold ml-1"><?php echo htmlspecialchars($message['receiver_type']); ?></span>
                                <?php else: ?>
                                    From: <?php echo htmlspecialchars($message['sender_name']); ?> <span class="bg-indigo-50 text-indigo-600 px-1.5 py-0.5 rounded text-[10px] uppercase font-bold ml-1"><?php echo htmlspecialchars($message['sender_type']); ?></span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-bold text-gray-400 block mb-1">
                                <?php echo date('M d, Y', strtotime($message['created_at'])); ?>
                            </span>
                            <span class="text-[11px] text-gray-400">
                                <?php echo date('g:i A', strtotime($message['created_at'])); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Message Body -->
            <div class="p-6 sm:p-8">
                <div class="prose prose-sm max-w-none text-gray-700 leading-relaxed whitespace-pre-wrap">
                    <?php echo htmlspecialchars($message['message_body']); ?>
                </div>
            </div>

            <!-- Reply Button (Only if received) -->
            <?php if (!$is_sent_by_me && $message['sender_type'] === 'student'): ?>
            <div class="p-6 bg-gray-50 border-t border-gray-100">
                <a href="compose.php?reply_to=<?php echo $message['sender_id']; ?>&subject=<?php echo urlencode('Re: ' . $message['subject']); ?>" class="inline-flex items-center px-4 py-2 bg-white border border-gray-200 text-gray-700 rounded-lg text-sm font-bold shadow-sm hover:bg-gray-50 transition-colors">
                    <i class="fa-solid fa-reply mr-2 text-gray-400"></i> Reply
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
