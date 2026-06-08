<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
}
$page = 'holidays';
$pageTitle = 'Holiday List - Student Portal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$holidays = [];

if ($conn && $school_id) {
    try {
        $query = "SELECT * FROM academic_calendar 
                  WHERE school_id = :school_id AND type = 'Holiday' AND end_date >= CURDATE()
                  ORDER BY start_date ASC";
        
        $stmt = $conn->prepare($query);
        $stmt->execute([':school_id' => $school_id]);
        $holidays = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 lg:p-8">
    <div class="max-w-4xl mx-auto">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 fade-up">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 tracking-tight">Holiday List</h1>
                <p class="text-sm text-gray-500 mt-1">Upcoming school holidays and vacations</p>
            </div>
            <div class="mt-4 md:mt-0 px-4 py-2 bg-emerald-50 text-emerald-700 rounded-xl border border-emerald-100 flex items-center gap-2 font-semibold text-sm">
                <i class="fa-solid fa-umbrella-beach"></i>
                <?php echo count($holidays); ?> Upcoming
            </div>
        </div>

        <div class="space-y-4 fade-up fade-up-1">
            <?php if(empty($holidays)): ?>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                    <div class="w-16 h-16 bg-gray-50 text-gray-400 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fa-regular fa-calendar-xmark text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-800">No Upcoming Holidays</h3>
                    <p class="text-sm text-gray-500 mt-1">There are no more holidays scheduled for the current academic year.</p>
                </div>
            <?php else: ?>
                <?php foreach($holidays as $holiday): 
                    $start = new DateTime($holiday['start_date']);
                    $end = new DateTime($holiday['end_date']);
                    $days = $start->diff($end)->days + 1;
                ?>
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 flex items-center gap-6 hover:shadow-md transition-shadow">
                        <div class="w-16 h-16 rounded-2xl flex-shrink-0 flex flex-col items-center justify-center text-emerald-600 bg-emerald-50 border border-emerald-100/50">
                            <span class="text-xs font-bold uppercase leading-none"><?php echo $start->format('M'); ?></span>
                            <span class="text-2xl font-black leading-none mt-1"><?php echo $start->format('d'); ?></span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-3 mb-1">
                                <h3 class="text-lg font-bold text-gray-900 truncate"><?php echo htmlspecialchars($holiday['title']); ?></h3>
                                <?php if($days > 1): ?>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-600 border border-amber-100">
                                        <?php echo $days; ?> Days
                                    </span>
                                <?php endif; ?>
                            </div>
                            <p class="text-sm text-gray-500">
                                <?php if($days == 1): ?>
                                    <?php echo $start->format('l, F j, Y'); ?>
                                <?php else: ?>
                                    <?php echo $start->format('M j') . ' - ' . $end->format('M j, Y'); ?>
                                <?php endif; ?>
                            </p>
                            <?php if(!empty($holiday['description'])): ?>
                                <p class="text-sm text-gray-600 mt-2 bg-gray-50 p-2.5 rounded-lg italic">
                                    <?php echo htmlspecialchars($holiday['description']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
