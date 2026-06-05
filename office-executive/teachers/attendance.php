<?php
$page = 'teachers';
$pageTitle = 'Teacher Attendance - Shalahub';
$topbarTitle = 'Teacher Attendance';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$date = $_GET['date'] ?? date('Y-m-d');

$database = new Database();
$conn = $database->getConnection();

// Ensure teacher_attendance table exists
if ($conn) {
    try {
        $conn->exec("CREATE TABLE IF NOT EXISTS `teacher_attendance` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `school_id` int(11) NOT NULL,
            `teacher_id` int(11) NOT NULL,
            `date` date NOT NULL,
            `status` varchar(20) NOT NULL,
            `remarks` varchar(255) DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_attendance` (`school_id`, `teacher_id`, `date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (PDOException $e) {}
}

// Fetch all active teachers
$teachers = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT id, employee_id, first_name, last_name FROM teachers WHERE school_id = :sid AND status = 'active' ORDER BY first_name ASC");
        $stmt->execute([':sid' => $school_id]);
        $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_attendance'])) {
    $attendance_date = $_POST['date'] ?? date('Y-m-d');
    $attendance_data = $_POST['attendance'] ?? [];
    $remarks_data = $_POST['remarks'] ?? [];
    
    if (!empty($attendance_data) && $conn) {
        try {
            $conn->beginTransaction();
            
            $insertStmt = $conn->prepare("INSERT INTO teacher_attendance (school_id, teacher_id, date, status, remarks) 
                                          VALUES (:sid, :tid, :date, :status, :remarks)
                                          ON DUPLICATE KEY UPDATE status = :update_status, remarks = :update_remarks");
            
            foreach ($attendance_data as $teacher_id => $status) {
                $remarks = $remarks_data[$teacher_id] ?? '';
                $insertStmt->execute([
                    ':sid' => $school_id,
                    ':tid' => $teacher_id,
                    ':date' => $attendance_date,
                    ':status' => $status,
                    ':remarks' => $remarks,
                    ':update_status' => $status,
                    ':update_remarks' => $remarks
                ]);
            }
            
            $conn->commit();
            $_SESSION['success'] = "Attendance marked successfully for " . date('d M Y', strtotime($attendance_date));
            echo "<script>window.location.href = 'attendance.php?date=$attendance_date';</script>";
            exit;
        } catch (PDOException $e) {
            $conn->rollBack();
            $_SESSION['error'] = "Error marking attendance.";
        }
    }
}

// Fetch existing attendance for the selected date
$existing_attendance = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT teacher_id, status, remarks FROM teacher_attendance WHERE school_id = :sid AND date = :date");
        $stmt->execute([':sid' => $school_id, ':date' => $date]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $existing_attendance[$row['teacher_id']] = [
                'status' => $row['status'],
                'remarks' => $row['remarks']
            ];
        }
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="index.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Teachers</a>
                <h1 class="text-2xl font-bold text-gray-900">Teacher Attendance</h1>
            </div>
            <div class="bg-white px-4 py-2 rounded-lg border border-gray-200 shadow-sm font-medium text-gray-700">
                <i class="fa-regular fa-calendar text-blue-500 mr-2"></i> <?php echo date('l, d M Y', strtotime($date)); ?>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Date Selector -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
            <form action="attendance.php" method="GET" class="flex flex-col md:flex-row gap-4 items-end">
                <div class="w-full md:w-1/3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Date</label>
                    <input type="date" name="date" value="<?php echo htmlspecialchars($date); ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white">
                </div>
                <div class="w-full md:w-auto">
                    <button type="submit" class="w-full md:w-auto bg-gray-800 text-white px-6 py-2 rounded-lg font-medium hover:bg-gray-900 transition-colors shadow-sm">
                        Fetch Attendance
                    </button>
                </div>
            </form>
        </div>

        <!-- Attendance Form -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 border-b border-gray-100 bg-gray-50 flex justify-between items-center">
                <h3 class="font-bold text-gray-800">Mark Attendance for <?php echo date('d M Y', strtotime($date)); ?></h3>
                <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded font-medium"><?php echo count($teachers); ?> Active Teachers</span>
            </div>
            
            <form action="attendance.php?date=<?php echo htmlspecialchars($date); ?>" method="POST">
                <input type="hidden" name="date" value="<?php echo htmlspecialchars($date); ?>">
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-white border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                                <th class="p-4 w-16 text-center">#</th>
                                <th class="p-4">Teacher Info</th>
                                <th class="p-4 text-center">Attendance Status</th>
                                <th class="p-4">Remarks (Optional)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (empty($teachers)): ?>
                                <tr>
                                    <td colspan="4" class="p-8 text-center text-gray-500">No active teachers found.</td>
                                </tr>
                            <?php else: ?>
                                <?php $counter = 1; foreach ($teachers as $teacher): ?>
                                    <?php 
                                        $tid = $teacher['id'];
                                        $currentStatus = $existing_attendance[$tid]['status'] ?? 'Present';
                                        $currentRemarks = $existing_attendance[$tid]['remarks'] ?? '';
                                    ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="p-4 text-center text-sm text-gray-500"><?php echo $counter++; ?></td>
                                        <td class="p-4">
                                            <p class="font-medium text-gray-900"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></p>
                                            <p class="text-xs text-gray-500 font-mono">ID: <?php echo htmlspecialchars($teacher['employee_id']); ?></p>
                                        </td>
                                        <td class="p-4 text-center">
                                            <div class="inline-flex rounded-md shadow-sm" role="group">
                                                <label class="px-4 py-2 text-sm font-medium border border-gray-200 rounded-l-lg hover:bg-green-50 focus:z-10 focus:ring-2 focus:ring-green-500 focus:bg-green-50 cursor-pointer <?php echo ($currentStatus === 'Present') ? 'bg-green-100 text-green-700 border-green-300' : 'bg-white text-gray-900'; ?>">
                                                    <input type="radio" name="attendance[<?php echo $tid; ?>]" value="Present" class="sr-only" <?php echo ($currentStatus === 'Present') ? 'checked' : ''; ?> onchange="this.form.submit()"> Present
                                                </label>
                                                <label class="px-4 py-2 text-sm font-medium border-t border-b border-gray-200 hover:bg-yellow-50 focus:z-10 focus:ring-2 focus:ring-yellow-500 focus:bg-yellow-50 cursor-pointer <?php echo ($currentStatus === 'Late') ? 'bg-yellow-100 text-yellow-700 border-yellow-300' : 'bg-white text-gray-900'; ?>">
                                                    <input type="radio" name="attendance[<?php echo $tid; ?>]" value="Late" class="sr-only" <?php echo ($currentStatus === 'Late') ? 'checked' : ''; ?> onchange="this.form.submit()"> Late
                                                </label>
                                                <label class="px-4 py-2 text-sm font-medium border border-gray-200 rounded-r-lg hover:bg-red-50 focus:z-10 focus:ring-2 focus:ring-red-500 focus:bg-red-50 cursor-pointer <?php echo ($currentStatus === 'Absent') ? 'bg-red-100 text-red-700 border-red-300' : 'bg-white text-gray-900'; ?>">
                                                    <input type="radio" name="attendance[<?php echo $tid; ?>]" value="Absent" class="sr-only" <?php echo ($currentStatus === 'Absent') ? 'checked' : ''; ?> onchange="this.form.submit()"> Absent
                                                </label>
                                            </div>
                                        </td>
                                        <td class="p-4">
                                            <input type="text" name="remarks[<?php echo $tid; ?>]" value="<?php echo htmlspecialchars($currentRemarks); ?>" placeholder="Reason for absence/late..." class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (!empty($teachers)): ?>
                    <div class="p-5 border-t border-gray-100 bg-gray-50 flex justify-between items-center">
                        <p class="text-sm text-gray-500"><i class="fa-solid fa-circle-info mr-1"></i> Changes to status radios are saved automatically when you click the 'Save Attendance' button.</p>
                        <button type="submit" name="mark_attendance" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                            <i class="fa-solid fa-floppy-disk mr-2"></i> Save Attendance
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </div>

    </div>
</main>

<script>
// Small script to update visual style of radio buttons when clicked
document.querySelectorAll('input[type="radio"]').forEach(radio => {
    radio.addEventListener('change', function() {
        // Reset all siblings
        let group = this.closest('.inline-flex');
        group.querySelectorAll('label').forEach(label => {
            label.className = label.className.replace(/bg-(green|red|yellow)-100 text-(green|red|yellow)-700 border-(green|red|yellow)-300/, 'bg-white text-gray-900');
        });
        
        // Highlight active
        let label = this.closest('label');
        if (this.value === 'Present') {
            label.className = label.className.replace('bg-white text-gray-900', 'bg-green-100 text-green-700 border-green-300');
        } else if (this.value === 'Late') {
            label.className = label.className.replace('bg-white text-gray-900', 'bg-yellow-100 text-yellow-700 border-yellow-300');
        } else if (this.value === 'Absent') {
            label.className = label.className.replace('bg-white text-gray-900', 'bg-red-100 text-red-700 border-red-300');
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
