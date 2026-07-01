<?php
$notif_user_type = '';
$notif_user_id = 0;
$notif_school_id = $_SESSION['school_id'] ?? 0;

if (isset($_SESSION['student_id']) || isset($_SESSION['student_profile_id'])) {
    $notif_user_type = 'student';
    $notif_user_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'] ?? 0;
} elseif (isset($_SESSION['teacher_id'])) {
    $notif_user_type = 'teacher';
    $notif_user_id = $_SESSION['teacher_id'];
} elseif (isset($_SESSION['school_admin_id']) || isset($_SESSION['admin_id'])) {
    $notif_user_type = 'school_admin';
    $notif_user_id = $_SESSION['school_admin_id'] ?? $_SESSION['admin_id'];
} elseif (isset($_SESSION['executive_id'])) {
    $notif_user_type = 'office_executive';
    $notif_user_id = $_SESSION['executive_id'];
}

$unread_count = 0;
$latest_notifications = [];

if ($notif_user_id > 0) {
    if (!isset($conn)) {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/Super admin/config/database.php';
        $db = new Database();
        $notif_conn = $db->getConnection();
    } else {
        $notif_conn = $conn;
    }

    if ($notif_conn) {
        try {
            $stmt = $notif_conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_type = :utype AND user_id = :uid AND is_read = 0");
            $stmt->execute(['utype' => $notif_user_type, 'uid' => $notif_user_id]);
            $unread_count = $stmt->fetchColumn();

            $stmt = $notif_conn->prepare("SELECT * FROM notifications WHERE user_type = :utype AND user_id = :uid ORDER BY created_at DESC LIMIT 5");
            $stmt->execute(['utype' => $notif_user_type, 'uid' => $notif_user_id]);
            $latest_notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {}
    }
}
?>
<!-- Notifications Dropdown HTML -->
<div class="relative group" id="notification-dropdown-container">
    <button type="button" class="w-10 h-10 rounded-full flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--text-main)] hover:bg-white dark:hover:bg-slate-800 border border-transparent hover:border-[var(--border-color)] transition-all shadow-sm" title="Notifications">
        <i class="fa-regular fa-bell text-[15px]"></i>
        <?php if ($unread_count > 0): ?>
            <span class="absolute top-2.5 right-2.5 w-2 h-2 bg-rose-500 rounded-full border-2 border-[var(--bg-app)] animate-pulse"></span>
        <?php endif; ?>
    </button>

    <div class="absolute right-[-20px] md:right-0 mt-2 w-[320px] bg-[var(--bg-panel)] rounded-2xl shadow-glass border border-[var(--border-color)] py-2 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 transform origin-top-right scale-95 group-hover:scale-100 z-50">
        <div class="px-4 py-3 border-b border-[var(--border-color)] flex justify-between items-center">
            <h3 class="text-sm font-bold text-[var(--text-main)]">Notifications</h3>
            <?php if ($unread_count > 0): ?>
                <span class="bg-indigo-100 text-indigo-700 text-[10px] font-bold px-2 py-0.5 rounded-full"><?php echo $unread_count; ?> New</span>
            <?php endif; ?>
        </div>
        
        <div class="max-h-80 overflow-y-auto">
            <?php if (empty($latest_notifications)): ?>
                <div class="px-4 py-8 text-center">
                    <div class="w-12 h-12 bg-slate-50 dark:bg-slate-800/50 rounded-full flex items-center justify-center mx-auto mb-3 border border-[var(--border-color)]">
                        <i class="fa-regular fa-bell-slash text-slate-400 text-lg"></i>
                    </div>
                    <p class="text-sm font-semibold text-[var(--text-main)]">You're all caught up!</p>
                    <p class="text-xs text-[var(--text-muted)] mt-1">No new notifications right now.</p>
                </div>
            <?php else: ?>
                <?php foreach($latest_notifications as $notif): ?>
                    <a href="<?php echo htmlspecialchars($notif['link'] ?? '#'); ?>" class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors border-b border-[var(--border-color)] last:border-0 <?php echo $notif['is_read'] ? 'opacity-70' : 'bg-indigo-50/30'; ?>">
                        <div class="flex-shrink-0 w-8 h-8 rounded-full bg-<?php echo htmlspecialchars($notif['color'] ?? 'indigo'); ?>-100 flex items-center justify-center text-<?php echo htmlspecialchars($notif['color'] ?? 'indigo'); ?>-600 mt-0.5">
                            <i class="fa-solid <?php echo htmlspecialchars($notif['icon'] ?? 'fa-bell'); ?> text-xs"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-xs font-bold text-[var(--text-main)] line-clamp-1"><?php echo htmlspecialchars($notif['title']); ?></p>
                            <p class="text-[11px] text-[var(--text-muted)] line-clamp-2 mt-0.5 leading-snug"><?php echo htmlspecialchars($notif['content']); ?></p>
                            <p class="text-[9px] font-semibold text-slate-400 mt-1"><?php echo date('M d, h:i A', strtotime($notif['created_at'])); ?></p>
                        </div>
                        <?php if (!$notif['is_read']): ?>
                            <div class="w-2 h-2 rounded-full bg-indigo-500 mt-2 flex-shrink-0"></div>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div class="px-4 py-2 border-t border-[var(--border-color)] text-center bg-slate-50/50 dark:bg-slate-800/20">
            <span class="text-xs font-bold text-[var(--text-muted)]">To view all, check the full notifications page in the menu.</span>
        </div>
    </div>
</div>
