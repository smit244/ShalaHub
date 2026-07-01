<?php
$page = 'attendance';
$pageTitle = 'Teacher Attendance - Schoolos';
$topbarTitle = 'Teacher Attendance';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$database = new Database();
$conn = $database->getConnection();

$selected_date = $_GET['date'] ?? date('Y-m-d');

// Process Attendance Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $post_date = $_POST['date'] ?? '';
    $attendance_data = $_POST['attendance'] ?? [];
    
    if ($conn && $post_date && !empty($attendance_data)) {
        try {
            $conn->beginTransaction();
            
            $checkStmt = $conn->prepare("SELECT id FROM attendance_teachers WHERE teacher_id = :tid AND attendance_date = :adate");
            $updateStmt = $conn->prepare("UPDATE attendance_teachers SET status = :status WHERE id = :id");
            $insertStmt = $conn->prepare("INSERT INTO attendance_teachers (teacher_id, attendance_date, status) VALUES (:tid, :adate, :status)");
            
            foreach ($attendance_data as $teacher_id => $status) {
                // Check if record exists
                $checkStmt->execute([':tid' => $teacher_id, ':adate' => $post_date]);
                if ($checkStmt->rowCount() > 0) {
                    $record = $checkStmt->fetch(PDO::FETCH_ASSOC);
                    $updateStmt->execute([':status' => $status, ':id' => $record['id']]);
                } else {
                    $insertStmt->execute([':tid' => $teacher_id, ':adate' => $post_date, ':status' => $status]);
                }
            }
            
            $conn->commit();
            $_SESSION['success'] = "Teacher attendance saved successfully for " . date('d M Y', strtotime($post_date)) . "!";
            
            // Redirect back to GET to prevent form resubmission
            echo "<script>window.location.href = 'teacher-attendance.php?date={$post_date}';</script>";
            exit;
        } catch (PDOException $e) {
            $conn->rollBack();
            $_SESSION['error'] = "Error saving attendance: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Missing required data to save attendance.";
    }
}

$teachers = [];
$attendance_records = [];

if ($conn && $selected_date) {
    try {
        // Fetch active teachers for the school
        $stmt = $conn->prepare("SELECT id, employee_id, first_name, last_name FROM teachers WHERE school_id = :sid AND status = 'active' ORDER BY first_name ASC");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Fetch existing attendance for this date
        if (!empty($teachers)) {
            $teacher_ids = array_column($teachers, 'id');
            $placeholders = implode(',', array_fill(0, count($teacher_ids), '?'));
            $query = "SELECT teacher_id, status FROM attendance_teachers WHERE attendance_date = ? AND teacher_id IN ($placeholders)";
            
            $params = array_merge([$selected_date], $teacher_ids);
            $attStmt = $conn->prepare($query);
            $attStmt->execute($params);
            
            while ($row = $attStmt->fetch(PDO::FETCH_ASSOC)) {
                $attendance_records[$row['teacher_id']] = $row['status'];
            }
        }
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Teacher Attendance</h1>
            <p class="text-sm text-gray-500 mt-1">Mark and manage daily attendance for teaching staff.</p>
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

    <!-- Filter Bar -->
    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 mb-6">
        <form action="teacher-attendance.php" method="GET" class="flex flex-col md:flex-row gap-4 items-end">
            <div class="w-full md:w-64">
                <label class="block text-sm font-medium text-gray-700 mb-1">Attendance Date *</label>
                <input type="date" name="date" value="<?php echo htmlspecialchars($selected_date); ?>" required max="<?php echo date('Y-m-d'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
            </div>
            <button type="submit" class="bg-gray-900 text-white px-6 py-2 rounded-lg font-medium hover:bg-black transition-colors shadow-sm">
                <i class="fa-solid fa-magnifying-glass mr-1.5"></i> Load Teachers
            </button>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <form action="teacher-attendance.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="date" value="<?php echo htmlspecialchars($selected_date); ?>">
            
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                <div>
                    <h3 class="text-base font-bold text-gray-800">
                        <i class="fa-solid fa-chalkboard-user text-blue-500 mr-2"></i> 
                        Mark Attendance for <?php echo date('d M Y', strtotime($selected_date)); ?>
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">Total Teachers: <?php echo count($teachers); ?></p>
                </div>
                <?php if (!empty($teachers)): ?>
                <div class="flex gap-2">
                    <button type="button" onclick="markAll('Present')" class="px-3 py-1.5 text-xs font-semibold rounded bg-green-50 text-green-700 hover:bg-green-100 border border-green-200 transition-colors">Mark All Present</button>
                    <button type="button" onclick="markAll('Absent')" class="px-3 py-1.5 text-xs font-semibold rounded bg-red-50 text-red-700 hover:bg-red-100 border border-red-200 transition-colors">Mark All Absent</button>
                </div>
                <?php endif; ?>
            </div>

            <?php if (empty($teachers)): ?>
                <div class="p-12 text-center">
                    <i class="fa-solid fa-users-slash text-4xl text-gray-300 mb-3 block"></i>
                    <h4 class="text-lg font-medium text-gray-600">No teachers found</h4>
                    <p class="text-sm text-gray-400 mt-1">There are no active teachers registered in this school.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold bg-white">
                                <th class="p-4 w-16">#</th>
                                <th class="p-4">Emp ID</th>
                                <th class="p-4">Teacher Name</th>
                                <th class="p-4 text-center">Attendance Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php foreach($teachers as $index => $teacher): 
                                $tid = $teacher['id'];
                                // Default to Present if no record exists, otherwise use existing record
                                $status = $attendance_records[$tid] ?? 'Present';
                            ?>
                            <tr class="hover:bg-gray-50/50 transition-colors <?php echo isset($attendance_records[$tid]) ? 'bg-indigo-50/10' : ''; ?>">
                                <td class="p-4 text-sm text-gray-500"><?php echo $index + 1; ?></td>
                                <td class="p-4 text-sm text-gray-600 font-mono"><?php echo htmlspecialchars($teacher['employee_id'] ?: '-'); ?></td>
                                <td class="p-4 font-medium text-gray-900">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-xs font-bold">
                                            <?php echo strtoupper(substr($teacher['first_name'], 0, 1)); ?>
                                        </div>
                                        <?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>
                                    </div>
                                </td>
                                <td class="p-4">
                                    <div class="flex items-center justify-center gap-4">
                                        <label class="inline-flex items-center cursor-pointer">
                                            <input type="radio" name="attendance[<?php echo $tid; ?>]" value="Present" class="status-radio form-radio h-4 w-4 text-green-600 focus:ring-green-500" <?php echo $status === 'Present' ? 'checked' : ''; ?>>
                                            <span class="ml-2 text-sm font-medium <?php echo $status === 'Present' ? 'text-green-700' : 'text-gray-600'; ?>">Present</span>
                                        </label>
                                        <label class="inline-flex items-center cursor-pointer">
                                            <input type="radio" name="attendance[<?php echo $tid; ?>]" value="Absent" class="status-radio form-radio h-4 w-4 text-red-600 focus:ring-red-500" <?php echo $status === 'Absent' ? 'checked' : ''; ?>>
                                            <span class="ml-2 text-sm font-medium <?php echo $status === 'Absent' ? 'text-red-700' : 'text-gray-600'; ?>">Absent</span>
                                        </label>
                                        <label class="inline-flex items-center cursor-pointer">
                                            <input type="radio" name="attendance[<?php echo $tid; ?>]" value="Leave" class="status-radio form-radio h-4 w-4 text-amber-500 focus:ring-amber-500" <?php echo $status === 'Leave' ? 'checked' : ''; ?>>
                                            <span class="ml-2 text-sm font-medium <?php echo $status === 'Leave' ? 'text-amber-700' : 'text-gray-600'; ?>">Leave</span>
                                        </label>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="p-6 bg-gray-50/50 border-t border-gray-100 flex justify-end">
                    <button type="submit" name="save_attendance" class="bg-blue-600 text-white px-8 py-2.5 rounded-lg font-bold hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-save mr-2"></i> Save Attendance
                    </button>
                </div>
            <?php endif; ?>
        </form>
    </div>
</main>

<script>
document.querySelectorAll('.status-radio').forEach(radio => {
    radio.addEventListener('change', function() {
        let row = this.closest('tr');
        row.querySelectorAll('span').forEach(span => {
            span.className = 'ml-2 text-sm font-medium text-gray-600';
        });
        
        let labelSpan = this.nextElementSibling;
        if (this.value === 'Present') labelSpan.classList.add('text-green-700');
        if (this.value === 'Absent') labelSpan.classList.add('text-red-700');
        if (this.value === 'Leave') labelSpan.classList.add('text-amber-700');
    });
});

function markAll(statusValue) {
    let radios = document.querySelectorAll(`input[type="radio"][value="${statusValue}"]`);
    radios.forEach(radio => {
        radio.checked = true;
        radio.dispatchEvent(new Event('change'));
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
