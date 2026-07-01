<?php
$page = 'timetable';
$pageTitle = 'My Timetable - SchoolOS';
$topbarTitle = 'Timetable';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;

$mySchedule = [
    'Monday' => [], 'Tuesday' => [], 'Wednesday' => [], 
    'Thursday' => [], 'Friday' => [], 'Saturday' => []
];

$classSchedule = [
    'Monday' => [], 'Tuesday' => [], 'Wednesday' => [], 
    'Thursday' => [], 'Friday' => [], 'Saturday' => []
];

$assignedClass = null;

if ($conn && $teacher_id) {
    try {
        // 1. Fetch Personal Timetable
        $query1 = "SELECT t.*, sub.subject_name, c.class_name, sec.section_name 
                   FROM timetable t
                   LEFT JOIN subjects sub ON t.subject_id = sub.id
                   LEFT JOIN classes c ON t.class_id = c.id
                   LEFT JOIN sections sec ON t.section_id = sec.id
                   WHERE t.teacher_id = :tid AND t.school_id = :sid 
                   ORDER BY t.start_time ASC";
        $stmt1 = $conn->prepare($query1);
        $stmt1->execute([':tid' => $teacher_id, ':sid' => $school_id]);
        $myResults = $stmt1->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($myResults as $row) {
            $day = $row['day_name'];
            if (isset($mySchedule[$day])) {
                $mySchedule[$day][] = $row;
            }
        }

        // 2. Fetch Assigned Class Teacher status
        $query2 = "SELECT ct.class_id, ct.section_id, c.class_name, sec.section_name 
                   FROM class_teachers ct 
                   JOIN classes c ON ct.class_id = c.id 
                   LEFT JOIN sections sec ON ct.section_id = sec.id 
                   WHERE ct.teacher_id = :tid AND ct.school_id = :sid LIMIT 1";
        $stmt2 = $conn->prepare($query2);
        $stmt2->execute([':tid' => $teacher_id, ':sid' => $school_id]);
        $assignedClass = $stmt2->fetch(PDO::FETCH_ASSOC);

        // 3. If assigned class teacher, fetch class timetable
        if ($assignedClass) {
            $actual_section_id = $assignedClass['section_id'];
            $actual_section_name = $assignedClass['section_name'] ?: $assignedClass['section_id'];
            
            if (!is_numeric($actual_section_id)) {
                $st = $conn->prepare("SELECT id FROM sections WHERE section_name = :sname AND class_id = :cid");
                $st->execute([':sname' => $actual_section_id, ':cid' => $assignedClass['class_id']]);
                if ($row = $st->fetch()) {
                    $actual_section_id = $row['id'];
                }
            }
            $assignedClass['display_section_name'] = $actual_section_name;

            $query3 = "SELECT t.*, sub.subject_name, tch.first_name, tch.last_name 
                       FROM timetable t
                       LEFT JOIN subjects sub ON t.subject_id = sub.id
                       LEFT JOIN teachers tch ON t.teacher_id = tch.id
                       WHERE t.class_id = :cid AND t.school_id = :sid";
            
            $params = [':cid' => $assignedClass['class_id'], ':sid' => $school_id];
            
            if (!empty($actual_section_id)) {
                $query3 .= " AND t.section_id = :secid";
                $params[':secid'] = $actual_section_id;
            }
            
            $query3 .= " ORDER BY t.start_time ASC";
            
            $stmt3 = $conn->prepare($query3);
            $stmt3->execute($params);
            $classResults = $stmt3->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($classResults as $row) {
                $day = $row['day_name'];
                if (isset($classSchedule[$day])) {
                    $classSchedule[$day][] = $row;
                }
            }
        }
    } catch(PDOException $e) {
        $error = "Error loading timetable: " . $e->getMessage();
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50/50 p-6 lg:p-8">
    <div class="mb-6 fade-up flex justify-between items-end">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Timetable</h1>
            <p class="text-sm text-gray-500 mt-1">View your personal schedule and class timetable.</p>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="bg-rose-50 border border-rose-100 text-rose-700 p-4 mb-6 rounded-xl shadow-sm flex items-center fade-up">
            <i class="fa-solid fa-circle-exclamation text-rose-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>

    <!-- Tabs Navigation -->
    <div class="mb-6 border-b border-gray-200 fade-up fade-up-1 flex space-x-8">
        <button id="btn-tab-personal" onclick="switchTab('tab-personal')" class="tab-btn border-indigo-600 text-indigo-600 whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm transition-colors">
            <i class="fa-solid fa-user-clock mr-1"></i> My Teaching Schedule
        </button>
        <?php if ($assignedClass): ?>
        <button id="btn-tab-class" onclick="switchTab('tab-class')" class="tab-btn border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm transition-colors">
            <i class="fa-solid fa-users-rectangle mr-1"></i> My Class Timetable (<?php echo htmlspecialchars($assignedClass['class_name'] . (!empty($assignedClass['display_section_name']) ? ' - ' . $assignedClass['display_section_name'] : '')); ?>)
        </button>
        <?php endif; ?>
    </div>

    <!-- Personal Timetable Tab -->
    <div id="tab-personal" class="tab-content fade-up fade-up-2">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-gray-50/50 border-b border-gray-100">
                            <th class="p-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider w-32 border-r border-gray-100">Day</th>
                            <th class="p-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Scheduled Periods</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($mySchedule as $day => $periods): ?>
                        <tr class="hover:bg-gray-50/30 transition-colors">
                            <td class="p-4 font-bold text-gray-800 border-r border-gray-100 bg-gray-50/30 align-top">
                                <?php echo $day; ?>
                            </td>
                            <td class="p-4">
                                <?php if (empty($periods)): ?>
                                    <p class="text-sm text-gray-400 italic">No classes scheduled.</p>
                                <?php else: ?>
                                    <div class="flex flex-wrap gap-3">
                                        <?php foreach($periods as $p): ?>
                                            <div class="bg-white border border-indigo-100 rounded-xl p-3 shadow-sm shadow-indigo-100/50 min-w-[200px]">
                                                <p class="text-[10px] font-bold text-indigo-500 uppercase tracking-wider mb-1">
                                                    <i class="fa-regular fa-clock mr-1"></i> 
                                                    <?php echo date('h:i A', strtotime($p['start_time'])); ?> - <?php echo date('h:i A', strtotime($p['end_time'])); ?>
                                                </p>
                                                <p class="font-bold text-gray-800 text-sm mb-1"><?php echo htmlspecialchars($p['subject_name'] ?? 'Subject'); ?></p>
                                                <p class="text-xs text-gray-500 font-medium bg-gray-50 inline-block px-2 py-0.5 rounded border border-gray-100 mt-1">
                                                    <i class="fa-solid fa-users mr-1 text-gray-400"></i> 
                                                    <?php echo htmlspecialchars($p['class_name'] . (!empty($p['section_name']) ? ' - ' . $p['section_name'] : '')); ?>
                                                </p>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Class Timetable Tab -->
    <?php if ($assignedClass): ?>
    <div id="tab-class" class="tab-content hidden fade-up fade-up-2">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-gray-50/50 border-b border-gray-100">
                            <th class="p-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider w-32 border-r border-gray-100">Day</th>
                            <th class="p-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Scheduled Periods</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($classSchedule as $day => $periods): ?>
                        <tr class="hover:bg-gray-50/30 transition-colors">
                            <td class="p-4 font-bold text-gray-800 border-r border-gray-100 bg-gray-50/30 align-top">
                                <?php echo $day; ?>
                            </td>
                            <td class="p-4">
                                <?php if (empty($periods)): ?>
                                    <p class="text-sm text-gray-400 italic">No periods scheduled.</p>
                                <?php else: ?>
                                    <div class="flex flex-wrap gap-3">
                                        <?php foreach($periods as $p): ?>
                                            <div class="bg-white border <?php echo ($p['teacher_id'] == $teacher_id) ? 'border-indigo-300 bg-indigo-50/30' : 'border-emerald-100'; ?> rounded-xl p-3 shadow-sm min-w-[200px]">
                                                <p class="text-[10px] font-bold <?php echo ($p['teacher_id'] == $teacher_id) ? 'text-indigo-600' : 'text-emerald-500'; ?> uppercase tracking-wider mb-1">
                                                    <i class="fa-regular fa-clock mr-1"></i> 
                                                    <?php echo date('h:i A', strtotime($p['start_time'])); ?> - <?php echo date('h:i A', strtotime($p['end_time'])); ?>
                                                </p>
                                                <p class="font-bold text-gray-800 text-sm mb-1"><?php echo htmlspecialchars($p['subject_name'] ?? 'Subject'); ?></p>
                                                <p class="text-xs text-gray-500 font-medium">
                                                    <i class="fa-regular fa-user mr-1 text-gray-400"></i> 
                                                    <?php 
                                                        if ($p['teacher_id'] == $teacher_id) echo 'Me (You)';
                                                        else echo htmlspecialchars(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? '')); 
                                                    ?>
                                                </p>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

</main>

<script>
function switchTab(tabId) {
    document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
    document.querySelectorAll('.tab-btn').forEach(el => {
        el.classList.remove('border-indigo-600', 'text-indigo-600');
        el.classList.add('border-transparent', 'text-gray-500');
    });
    
    document.getElementById(tabId).classList.remove('hidden');
    document.getElementById('btn-' + tabId).classList.remove('border-transparent', 'text-gray-500');
    document.getElementById('btn-' + tabId).classList.add('border-indigo-600', 'text-indigo-600');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
