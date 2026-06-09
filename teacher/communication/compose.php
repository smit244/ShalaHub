<?php
$page = 'communication';
$pageTitle = 'Compose Message - ShalaHub';
$topbarTitle = 'Compose Message';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$students = [];
if ($conn) {
    try {
        // Fetch students taught by this teacher for easier selection
        $stmt = $conn->prepare("
            SELECT DISTINCT s.id, s.first_name, s.last_name, c.class_name, sec.section_name
            FROM students s
            JOIN timetable t ON s.class_id = t.class_id AND s.section_id = t.section_id
            JOIN classes c ON s.class_id = c.id
            JOIN sections sec ON s.section_id = sec.id
            WHERE t.teacher_id = :tid AND s.school_id = :sid AND s.status = 'active'
            ORDER BY c.class_name, sec.section_name, s.first_name
        ");
        $stmt->execute([':tid' => $teacher_id, ':sid' => $school_id]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receiver_type = 'student'; // Currently only supporting student messaging from teacher
    $receiver_id = intval($_POST['receiver_id']);
    $subject = trim($_POST['subject']);
    $message_body = trim($_POST['message_body']);
    
    if (empty($receiver_id) || empty($subject) || empty($message_body)) {
        $_SESSION['error'] = "All fields are required.";
    } else {
        try {
            $stmt = $conn->prepare("
                INSERT INTO messages (school_id, sender_type, sender_id, receiver_type, receiver_id, subject, message_body) 
                VALUES (:sid, 'teacher', :tid, :rtype, :rid, :subj, :body)
            ");
            $stmt->execute([
                ':sid' => $school_id,
                ':tid' => $teacher_id,
                ':rtype' => $receiver_type,
                ':rid' => $receiver_id,
                ':subj' => $subject,
                ':body' => $message_body
            ]);
            
            $_SESSION['message'] = "Message sent successfully.";
            echo "<script>window.location.href='sent.php';</script>";
            exit;
        } catch (PDOException $e) {
            $_SESSION['error'] = "Failed to send message: " . $e->getMessage();
        }
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="max-w-3xl mx-auto">
        <div class="mb-6 fade-up">
            <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
                <i class="fa-solid fa-arrow-left mr-2"></i> Back to Inbox
            </a>
            <h1 class="text-2xl font-bold text-gray-900">Compose Message</h1>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
        <div class="mb-6 p-4 bg-rose-50 border border-rose-100 rounded-xl flex items-start gap-3 fade-up">
            <i class="fa-solid fa-circle-exclamation text-rose-500 mt-0.5"></i>
            <div>
                <p class="text-sm font-bold text-rose-800"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
            </div>
        </div>
        <?php unset($_SESSION['error']); endif; ?>

        <form action="" method="POST" class="panel p-6 sm:p-8 border border-gray-100 shadow-sm rounded-2xl bg-white fade-up fade-up-1">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            
            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 mb-2">To <span class="text-rose-500">*</span></label>
                <select name="receiver_id" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-shadow" required>
                    <option value="">-- Select Student --</option>
                    <?php 
                    $current_group = '';
                    foreach ($students as $stu): 
                        $group = $stu['class_name'] . ' - ' . $stu['section_name'];
                        if ($group !== $current_group) {
                            if ($current_group !== '') echo '</optgroup>';
                            echo '<optgroup label="' . htmlspecialchars($group) . '">';
                            $current_group = $group;
                        }
                    ?>
                        <option value="<?php echo $stu['id']; ?>">
                            <?php echo htmlspecialchars($stu['first_name'] . ' ' . $stu['last_name']); ?>
                        </option>
                    <?php endforeach; 
                    if ($current_group !== '') echo '</optgroup>';
                    ?>
                </select>
            </div>

            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 mb-2">Subject <span class="text-rose-500">*</span></label>
                <input type="text" name="subject" required placeholder="Enter message subject..." class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-shadow">
            </div>

            <div class="mb-8">
                <label class="block text-sm font-bold text-gray-700 mb-2">Message <span class="text-rose-500">*</span></label>
                <textarea name="message_body" rows="8" required placeholder="Type your message here..." class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-shadow"></textarea>
            </div>

            <div class="pt-5 border-t border-gray-100 flex items-center justify-end">
                <button type="submit" class="px-6 py-3 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors flex items-center">
                    <i class="fa-regular fa-paper-plane mr-2"></i> Send Message
                </button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
