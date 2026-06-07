<?php
$page = 'planner';
$pageTitle = 'Calendar & Planner - Shalahub';
$topbarTitle = 'Calendar & Planner';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;

$upcomingExams = [];
$upcomingAssignments = [];

if ($conn) {
    try {
        $today = date('Y-m-d');
        // Exams
        $stmt = $conn->prepare("SELECT exam_name, start_date FROM exams WHERE school_id = :sid AND start_date >= :today ORDER BY start_date ASC LIMIT 5");
        $stmt->execute([':sid' => $school_id, ':today' => $today]);
        $upcomingExams = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Assignments
        $stmt2 = $conn->prepare("SELECT title, due_date FROM assignments WHERE class_id = :cid AND due_date >= :today ORDER BY due_date ASC LIMIT 5");
        $stmt2->execute([':cid' => $class_id, ':today' => $today]);
        $upcomingAssignments = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}
?>

<link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>

<style>
/* Custom FullCalendar styling to match theme */
.fc .fc-toolbar-title { font-size: 1.25rem; font-weight: 700; color: #1f2937; }
.fc .fc-button-primary { background-color: #6366f1; border-color: #6366f1; text-transform: capitalize; }
.fc .fc-button-primary:hover { background-color: #4f46e5; border-color: #4f46e5; }
.fc .fc-button-primary:not(:disabled).fc-button-active, .fc .fc-button-primary:not(:disabled):active { background-color: #4338ca; border-color: #4338ca; }
.fc .fc-daygrid-day-number { color: #4b5563; font-weight: 500; text-decoration: none; }
.fc-theme-standard td, .fc-theme-standard th { border-color: #f3f4f6; }
.fc-col-header-cell-cushion { color: #6b7280; font-weight: 600; text-transform: uppercase; font-size: 0.75rem; text-decoration: none; }
.fc-event { border-radius: 4px; padding: 2px 4px; font-size: 0.75rem; font-weight: 500; border: none; cursor: pointer; }
.fc-day-today { background-color: #f8fafc !important; }
</style>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 md:p-8">
    <div class="mb-8 flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Calendar & Planner</h1>
            <p class="text-gray-500 mt-1">Manage your study schedule, exams, and assignments.</p>
        </div>
        <div>
            <a href="study-planner.php" class="bg-indigo-600 text-white px-4 py-2 rounded-xl text-sm font-medium hover:bg-indigo-700 transition-colors shadow-sm shadow-indigo-200">
                <i class="fa-solid fa-plus mr-2"></i>New Study Task
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Calendar Section -->
        <div class="glass-card rounded-2xl lg:col-span-2 overflow-hidden p-6 bg-white shadow-sm border border-gray-100">
            <div id='calendar'></div>
        </div>

        <!-- Sidebar Widgets -->
        <div class="space-y-6">
            <!-- Legend -->
            <div class="glass-card rounded-2xl p-5 bg-white shadow-sm border border-gray-100">
                <h3 class="text-base font-semibold text-gray-800 mb-3 border-b pb-2">Calendar Legend</h3>
                <div class="space-y-2 text-sm">
                    <div class="flex items-center"><div class="w-3 h-3 rounded-full bg-blue-500 mr-2"></div><span class="text-gray-600">School Event</span></div>
                    <div class="flex items-center"><div class="w-3 h-3 rounded-full bg-red-500 mr-2"></div><span class="text-gray-600">Holiday</span></div>
                    <div class="flex items-center"><div class="w-3 h-3 rounded-full bg-amber-500 mr-2"></div><span class="text-gray-600">Assignment Due</span></div>
                    <div class="flex items-center"><div class="w-3 h-3 rounded-full bg-purple-500 mr-2"></div><span class="text-gray-600">Exam</span></div>
                    <div class="flex items-center"><div class="w-3 h-3 rounded-full bg-indigo-500 mr-2"></div><span class="text-gray-600">Study Plan (Pending)</span></div>
                    <div class="flex items-center"><div class="w-3 h-3 rounded-full bg-emerald-500 mr-2"></div><span class="text-gray-600">Study Plan (Completed)</span></div>
                </div>
            </div>

            <!-- Exam Countdown -->
            <div class="glass-card rounded-2xl bg-white shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center bg-purple-50">
                    <h3 class="text-base font-semibold text-purple-900"><i class="fa-solid fa-hourglass-half mr-2"></i>Exam Countdown</h3>
                </div>
                <div class="p-4 space-y-4">
                    <?php if (empty($upcomingExams)): ?>
                        <p class="text-sm text-gray-500 text-center py-2">No upcoming exams.</p>
                    <?php else: ?>
                        <?php foreach($upcomingExams as $exam): 
                            $dateDiff = floor((strtotime($exam['start_date']) - strtotime($today)) / (60 * 60 * 24));
                        ?>
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($exam['exam_name']); ?></p>
                                <p class="text-xs text-gray-400 mt-0.5"><?php echo date('M d, Y', strtotime($exam['start_date'])); ?></p>
                            </div>
                            <div class="bg-purple-100 text-purple-700 px-3 py-1 rounded-lg text-sm font-bold text-center min-w-[50px]">
                                <?php echo $dateDiff; ?><span class="block text-[10px] font-medium uppercase mt-0.5">Days</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Upcoming Assignments -->
            <div class="glass-card rounded-2xl bg-white shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center bg-amber-50">
                    <h3 class="text-base font-semibold text-amber-900"><i class="fa-solid fa-clock mr-2"></i>Assignment Deadlines</h3>
                </div>
                <div class="p-4 space-y-4">
                    <?php if (empty($upcomingAssignments)): ?>
                        <p class="text-sm text-gray-500 text-center py-2">No upcoming assignments.</p>
                    <?php else: ?>
                        <?php foreach($upcomingAssignments as $assn): ?>
                        <div class="flex gap-3">
                            <div class="w-2 h-2 mt-1.5 rounded-full bg-amber-500 flex-shrink-0"></div>
                            <div>
                                <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($assn['title']); ?></p>
                                <p class="text-xs text-gray-400 mt-0.5">Due: <?php echo date('M d, Y', strtotime($assn['due_date'])); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listWeek'
        },
        events: 'fetch_calendar_data.php',
        eventClick: function(info) {
            // Simple redirect on click to planner
            if(info.event.title.startsWith('Study:')) {
                // Could highlight or show modal, for now just open planner
                window.location.href = 'study-planner.php';
            }
        },
        height: 'auto'
    });
    calendar.render();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
