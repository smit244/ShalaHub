<?php
$page = 'notices';
$pageTitle = 'School Notices - Schoolos';
$topbarTitle = 'Notices & Announcements';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$notices = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM notices WHERE school_id = :sid ORDER BY publish_date DESC, id DESC");
        $stmt->execute([':sid' => $school_id]);
        $notices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 md:p-8">
    <div class="max-w-4xl mx-auto fade-up">
        
        <div class="mb-8 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Notice Board</h1>
                <p class="text-sm text-gray-500 mt-1">Stay updated with the latest announcements from your school.</p>
            </div>
            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 text-xl shadow-sm">
                <i class="fa-solid fa-bullhorn"></i>
            </div>
        </div>

        <?php if (empty($notices)): ?>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-10 text-center">
                <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fa-regular fa-bell-slash text-3xl text-gray-300"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900">No New Notices</h3>
                <p class="text-sm text-gray-500 mt-1">There are currently no active announcements from the school administration.</p>
            </div>
        <?php else: ?>
            <div class="space-y-6 relative before:absolute before:inset-0 before:ml-5 before:-translate-x-px md:before:mx-auto md:before:translate-x-0 before:h-full before:w-0.5 before:bg-gradient-to-b before:from-transparent before:via-gray-200 before:to-transparent">
                
                <?php foreach($notices as $index => $notice): ?>
                <div class="relative flex items-center justify-between md:justify-normal md:odd:flex-row-reverse group is-active">
                    <!-- Icon -->
                    <div class="flex items-center justify-center w-10 h-10 rounded-full border-4 border-gray-50 bg-white text-indigo-500 shadow shrink-0 md:order-1 md:group-odd:-translate-x-1/2 md:group-even:translate-x-1/2 z-10 transition-transform duration-300 group-hover:scale-110">
                        <i class="fa-solid fa-envelope-open-text text-sm"></i>
                    </div>
                    
                    <!-- Content -->
                    <div class="w-[calc(100%-4rem)] md:w-[calc(50%-2.5rem)] p-5 rounded-2xl bg-white shadow-sm border border-gray-100 hover:shadow-md transition-shadow group-hover:border-indigo-100">
                        <div class="flex justify-between items-center mb-3">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-600 uppercase tracking-wider">
                                Announcement
                            </span>
                            <time class="text-xs font-semibold text-gray-400">
                                <i class="fa-regular fa-calendar-days mr-1"></i> <?php echo date('d M Y', strtotime($notice['publish_date'])); ?>
                            </time>
                        </div>
                        <h4 class="text-lg font-bold text-gray-900 mb-2 leading-tight"><?php echo htmlspecialchars($notice['title']); ?></h4>
                        <p class="text-sm text-gray-600 leading-relaxed"><?php echo nl2br(htmlspecialchars($notice['description'])); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
                
            </div>
        <?php endif; ?>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
