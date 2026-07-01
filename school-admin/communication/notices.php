<?php
$page = 'communication';
$pageTitle = 'Notices & Communication - Schoolos';
$topbarTitle = 'Notices & Communication';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

// Handle Add Notice
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_notice') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    if ($conn && !empty($title)) {
        try {
            $stmt = $conn->prepare("INSERT INTO notices (school_id, title, description, publish_date) VALUES (:sid, :title, :desc, CURDATE())");
            $stmt->execute([':sid' => $school_id, ':title' => $title, ':desc' => $description]);
            $_SESSION['success'] = "Notice published successfully!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Failed to publish notice.";
        }
    }
    echo "<script>window.location.href='notices.php';</script>";
    exit;
}

// Handle Delete Notice
if (isset($_GET['delete'])) {
    if ($conn) {
        try {
            $stmt = $conn->prepare("DELETE FROM notices WHERE id = :id AND school_id = :sid");
            $stmt->execute([':id' => $_GET['delete'], ':sid' => $school_id]);
            $_SESSION['success'] = "Notice deleted.";
        } catch (PDOException $e) {}
    }
    echo "<script>window.location.href='notices.php';</script>";
    exit;
}

// Fetch notices
$notices = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM notices WHERE school_id = :sid ORDER BY publish_date DESC, id DESC LIMIT 20");
        $stmt->execute([':sid' => $school_id]);
        $notices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

// Fetch recent email/whatsapp logs
$email_logs = [];
$whatsapp_logs = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM email_logs WHERE school_id = :sid ORDER BY sent_at DESC LIMIT 5");
        $stmt->execute([':sid' => $school_id]);
        $email_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $conn->prepare("SELECT * FROM whatsapp_logs WHERE school_id = :sid ORDER BY sent_at DESC LIMIT 5");
        $stmt->execute([':sid' => $school_id]);
        $whatsapp_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto fade-up">

        <div class="flex flex-col md:flex-row justify-between items-center mb-8">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Notices & Communication</h1>
                <p class="text-sm text-gray-500 mt-1">Publish notices and send messages to students & teachers.</p>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-check text-emerald-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></span>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-rose-50 border border-rose-100 text-rose-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-exclamation text-rose-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
            </div>
        <?php endif; ?>

        <!-- Send Message Cards -->
        <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center"><i class="fa-solid fa-paper-plane text-indigo-500 mr-2"></i> Send Message</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 mb-10">

            <!-- Email to Students -->
            <a href="send.php?method=email&to=students" class="group bg-white rounded-2xl shadow-sm border border-gray-100 p-5 hover:shadow-md hover:border-indigo-200 transition-all duration-200">
                <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-500 flex items-center justify-center mb-4 group-hover:bg-indigo-500 group-hover:text-white transition-colors">
                    <i class="fa-solid fa-envelope text-xl"></i>
                </div>
                <h3 class="font-bold text-gray-900 group-hover:text-indigo-600 transition-colors">Email to Students</h3>
                <p class="text-sm text-gray-500 mt-1">Send email personally or to all students at once.</p>
                <span class="inline-flex items-center text-xs font-semibold text-indigo-500 mt-3 group-hover:translate-x-1 transition-transform">
                    Send Now <i class="fa-solid fa-arrow-right ml-1.5"></i>
                </span>
            </a>

            <!-- Email to Teachers -->
            <a href="send.php?method=email&to=teachers" class="group bg-white rounded-2xl shadow-sm border border-gray-100 p-5 hover:shadow-md hover:border-emerald-200 transition-all duration-200">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-500 flex items-center justify-center mb-4 group-hover:bg-emerald-500 group-hover:text-white transition-colors">
                    <i class="fa-solid fa-envelope text-xl"></i>
                </div>
                <h3 class="font-bold text-gray-900 group-hover:text-emerald-600 transition-colors">Email to Teachers</h3>
                <p class="text-sm text-gray-500 mt-1">Send email personally or to all teachers at once.</p>
                <span class="inline-flex items-center text-xs font-semibold text-emerald-500 mt-3 group-hover:translate-x-1 transition-transform">
                    Send Now <i class="fa-solid fa-arrow-right ml-1.5"></i>
                </span>
            </a>

            <!-- WhatsApp to Students -->
            <a href="send.php?method=whatsapp&to=students" class="group bg-white rounded-2xl shadow-sm border border-gray-100 p-5 hover:shadow-md hover:border-green-200 transition-all duration-200">
                <div class="w-12 h-12 rounded-xl bg-green-50 text-green-500 flex items-center justify-center mb-4 group-hover:bg-green-500 group-hover:text-white transition-colors">
                    <i class="fa-brands fa-whatsapp text-2xl"></i>
                </div>
                <h3 class="font-bold text-gray-900 group-hover:text-green-600 transition-colors">WhatsApp to Students</h3>
                <p class="text-sm text-gray-500 mt-1">Send WhatsApp personally or to all students.</p>
                <span class="inline-flex items-center text-xs font-semibold text-green-500 mt-3 group-hover:translate-x-1 transition-transform">
                    Send Now <i class="fa-solid fa-arrow-right ml-1.5"></i>
                </span>
            </a>

            <!-- WhatsApp to Teachers -->
            <a href="send.php?method=whatsapp&to=teachers" class="group bg-white rounded-2xl shadow-sm border border-gray-100 p-5 hover:shadow-md hover:border-teal-200 transition-all duration-200">
                <div class="w-12 h-12 rounded-xl bg-teal-50 text-teal-500 flex items-center justify-center mb-4 group-hover:bg-teal-500 group-hover:text-white transition-colors">
                    <i class="fa-brands fa-whatsapp text-2xl"></i>
                </div>
                <h3 class="font-bold text-gray-900 group-hover:text-teal-600 transition-colors">WhatsApp to Teachers</h3>
                <p class="text-sm text-gray-500 mt-1">Send WhatsApp personally or to all teachers.</p>
                <span class="inline-flex items-center text-xs font-semibold text-teal-500 mt-3 group-hover:translate-x-1 transition-transform">
                    Send Now <i class="fa-solid fa-arrow-right ml-1.5"></i>
                </span>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Add Notice Form -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                        <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-bullhorn text-amber-500 mr-2"></i> Publish Notice</h3>
                    </div>
                    <form action="notices.php" method="POST" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="action" value="add_notice">
                        <div class="mb-5">
                            <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">Notice Title <span class="text-rose-500">*</span></label>
                            <input type="text" name="title" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors" placeholder="e.g. Annual Day Celebration">
                        </div>
                        <div class="mb-6">
                            <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">Description</label>
                            <textarea name="description" rows="4" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors resize-none" placeholder="Enter notice details..."></textarea>
                        </div>
                        <button type="submit" class="w-full bg-indigo-600 text-white px-4 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-colors shadow-sm flex items-center justify-center">
                            <i class="fa-solid fa-megaphone mr-2"></i> Publish Notice
                        </button>
                    </form>
                </div>
            </div>

            <!-- Notice Board -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                        <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-clipboard-list text-indigo-500 mr-2"></i> Notice Board</h3>
                        <span class="inline-flex items-center px-2 py-0.5 rounded bg-indigo-50 text-indigo-600 text-xs font-bold"><?php echo count($notices); ?> notices</span>
                    </div>
                    <div class="divide-y divide-gray-100">
                        <?php if (empty($notices)): ?>
                            <div class="p-8 text-center text-gray-400">
                                <i class="fa-solid fa-bullhorn text-3xl mb-2 text-gray-300"></i>
                                <p>No notices published yet.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($notices as $n): ?>
                            <div class="p-5 hover:bg-gray-50/50 transition-colors group">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-1">
                                            <span class="w-2 h-2 rounded-full bg-indigo-400 shrink-0"></span>
                                            <h4 class="font-bold text-gray-900 text-sm"><?php echo htmlspecialchars($n['title']); ?></h4>
                                        </div>
                                        <?php if (!empty($n['description'])): ?>
                                            <p class="text-sm text-gray-500 ml-4 mt-1"><?php echo nl2br(htmlspecialchars($n['description'])); ?></p>
                                        <?php endif; ?>
                                        <p class="text-[11px] text-gray-400 ml-4 mt-2 font-medium">
                                            <i class="fa-regular fa-calendar mr-1"></i> <?php echo date('d M, Y', strtotime($n['publish_date'])); ?>
                                        </p>
                                    </div>
                                    <a href="notices.php?delete=<?php echo $n['id']; ?>" onclick="return confirm('Delete this notice?')" class="opacity-0 group-hover:opacity-100 transition-opacity text-gray-300 hover:text-rose-500 p-1 shrink-0 ml-3">
                                        <i class="fa-regular fa-trash-can text-sm"></i>
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Logs -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-8">
            <!-- Recent Emails -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                    <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-envelope text-indigo-500 mr-2"></i> Recent Emails Sent</h3>
                </div>
                <div class="divide-y divide-gray-100">
                    <?php if (empty($email_logs)): ?>
                        <div class="p-6 text-center text-gray-400 text-sm">No emails sent yet.</div>
                    <?php else: ?>
                        <?php foreach ($email_logs as $el): ?>
                        <div class="p-4">
                            <p class="font-semibold text-gray-900 text-sm"><?php echo htmlspecialchars($el['subject']); ?></p>
                            <p class="text-xs text-gray-400 mt-1"><i class="fa-regular fa-clock mr-1"></i> <?php echo date('d M, Y h:i A', strtotime($el['sent_at'])); ?></p>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent WhatsApp -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                    <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-brands fa-whatsapp text-green-500 mr-2"></i> Recent WhatsApp Sent</h3>
                </div>
                <div class="divide-y divide-gray-100">
                    <?php if (empty($whatsapp_logs)): ?>
                        <div class="p-6 text-center text-gray-400 text-sm">No WhatsApp messages sent yet.</div>
                    <?php else: ?>
                        <?php foreach ($whatsapp_logs as $wl): ?>
                        <div class="p-4">
                            <p class="font-semibold text-gray-900 text-sm"><?php echo htmlspecialchars(substr($wl['message'], 0, 80)); ?>...</p>
                            <p class="text-xs text-gray-400 mt-1"><i class="fa-regular fa-clock mr-1"></i> <?php echo date('d M, Y h:i A', strtotime($wl['sent_at'])); ?></p>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
