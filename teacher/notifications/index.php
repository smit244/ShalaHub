<?php
$page = 'notifications';
$pageTitle = 'Notifications - SchoolOS';
$topbarTitle = 'Notifications';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

// Ensure notifications table exists
if ($conn) {
    try {
        $col_check = $conn->query("SHOW TABLES LIKE 'notifications'");
        if ($col_check->rowCount() === 0) {
            $conn->exec("CREATE TABLE `notifications` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `school_id` int(11) NOT NULL,
                `user_type` varchar(50) NOT NULL,
                `user_id` int(11) NOT NULL,
                `title` varchar(255) NOT NULL,
                `content` text NOT NULL,
                `link` varchar(255) DEFAULT NULL,
                `icon` varchar(50) DEFAULT 'fa-bell',
                `color` varchar(20) DEFAULT 'indigo',
                `is_read` tinyint(1) DEFAULT 0,
                `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        }
    } catch (PDOException $e) {}
}

$notifications = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT * FROM notifications 
            WHERE school_id = :sid AND user_type = 'teacher' AND user_id = :tid 
            ORDER BY created_at DESC 
            LIMIT 50
        ");
        $stmt->execute([':sid' => $school_id, ':tid' => $teacher_id]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="max-w-4xl mx-auto">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 fade-up">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Notifications</h1>
                <p class="text-sm text-gray-500 mt-1">Stay updated with system alerts and activities.</p>
            </div>
            <?php if (!empty($notifications)): ?>
            <button onclick="markAllAsRead()" class="text-sm font-bold text-indigo-600 hover:text-indigo-800 transition-colors">
                <i class="fa-solid fa-check-double mr-1"></i> Mark all as read
            </button>
            <?php endif; ?>
        </div>

        <div class="panel bg-white border border-gray-100 shadow-sm rounded-2xl overflow-hidden fade-up fade-up-1">
            <?php if (empty($notifications)): ?>
                <div class="p-12 text-center">
                    <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                        <i class="fa-regular fa-bell-slash text-2xl text-gray-400"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-1">All Caught Up!</h3>
                    <p class="text-sm text-gray-500">You don't have any new notifications at the moment.</p>
                </div>
            <?php else: ?>
                <div class="divide-y divide-gray-100">
                    <?php foreach ($notifications as $notif): 
                        $bgClass = $notif['is_read'] ? 'bg-white hover:bg-gray-50' : 'bg-indigo-50/30 hover:bg-indigo-50/50';
                        $color = $notif['color'] ?: 'indigo';
                        $icon = $notif['icon'] ?: 'fa-bell';
                    ?>
                        <div class="p-4 sm:p-5 transition-colors relative group <?php echo $bgClass; ?>" id="notif-<?php echo $notif['id']; ?>">
                            <div class="flex items-start gap-4">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center shrink-0 bg-<?php echo $color; ?>-100 text-<?php echo $color; ?>-600">
                                    <i class="fa-solid <?php echo htmlspecialchars($icon); ?>"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h4 class="text-sm font-bold <?php echo $notif['is_read'] ? 'text-gray-700' : 'text-gray-900'; ?> mb-1">
                                        <?php echo htmlspecialchars($notif['title']); ?>
                                    </h4>
                                    <p class="text-sm text-gray-600 mb-2">
                                        <?php echo htmlspecialchars($notif['content']); ?>
                                    </p>
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] text-gray-400 font-medium">
                                            <i class="fa-regular fa-clock mr-1"></i> <?php echo date('M d, Y h:i A', strtotime($notif['created_at'])); ?>
                                        </span>
                                        
                                        <div class="flex items-center gap-3">
                                            <?php if ($notif['link']): ?>
                                                <a href="<?php echo htmlspecialchars($notif['link']); ?>" class="text-[11px] font-bold text-indigo-600 hover:text-indigo-800 transition-colors uppercase tracking-wider">
                                                    View Details <i class="fa-solid fa-arrow-right ml-1"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if (!$notif['is_read']): ?>
                                                <button onclick="markAsRead(<?php echo $notif['id']; ?>)" class="text-[11px] font-bold text-gray-500 hover:text-gray-800 transition-colors opacity-0 group-hover:opacity-100 focus:opacity-100">
                                                    Mark as read
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php if (!$notif['is_read']): ?>
                                    <div class="w-2 h-2 bg-indigo-600 rounded-full mt-2 shrink-0"></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
function markAsRead(id) {
    fetch('mark-read.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update UI visually without reload
                const notif = document.getElementById('notif-' + id);
                notif.classList.remove('bg-indigo-50/30', 'hover:bg-indigo-50/50');
                notif.classList.add('bg-white', 'hover:bg-gray-50');
                const title = notif.querySelector('h4');
                title.classList.remove('text-gray-900');
                title.classList.add('text-gray-700');
                const dot = notif.querySelector('.bg-indigo-600.rounded-full');
                if (dot) dot.remove();
                const btn = notif.querySelector('button');
                if (btn) btn.remove();
            }
        });
}

function markAllAsRead() {
    fetch('mark-read.php?all=1')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            }
        });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
