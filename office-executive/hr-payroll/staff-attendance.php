<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
$page = 'staff-attendance';
$pageTitle = 'Staff Attendance - Schoolos';
$topbarTitle = 'Staff Attendance';

require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$attendance_date = $_GET['date'] ?? date('Y-m-d');

// Process Attendance Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['attendance'])) {
    $date = $_POST['attendance_date'];
    
    try {
        $conn->beginTransaction();
        
        foreach ($_POST['attendance'] as $user_id => $data) {
            $status = $data['status'];
            $remarks = $data['remarks'] ?? '';
            
            // Check if exists
            $check = $conn->prepare("SELECT id FROM employee_attendance WHERE user_id = ? AND attendance_date = ?");
            $check->execute([$user_id, $date]);
            
            if ($check->rowCount() > 0) {
                // Update
                $update = $conn->prepare("UPDATE employee_attendance SET status = ?, remarks = ? WHERE user_id = ? AND attendance_date = ?");
                $update->execute([$status, $remarks, $user_id, $date]);
            } else {
                // Insert
                $insert = $conn->prepare("INSERT INTO employee_attendance (school_id, user_id, attendance_date, status, remarks) VALUES (?, ?, ?, ?, ?)");
                $insert->execute([$school_id, $user_id, $date, $status, $remarks]);
            }
        }
        
        $conn->commit();
        $_SESSION['success'] = "Attendance saved successfully for $date";
    } catch (Exception $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Error saving attendance: " . $e->getMessage();
    }
    
    header("Location: staff-attendance.php?date=" . $date);
    exit;
}

// Fetch Staff
$staff = [];
$attendance_data = [];
if ($conn) {
    try {
        $query = "SELECT id, name, role, email, mobile FROM users WHERE school_id = :sid AND role IN ('teacher', 'office_executive') ORDER BY name ASC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Fetch existing attendance for the selected date
        $att_query = "SELECT user_id, status, remarks FROM employee_attendance WHERE school_id = :sid AND attendance_date = :adate";
        $att_stmt = $conn->prepare($att_query);
        $att_stmt->execute([':sid' => $school_id, ':adate' => $attendance_date]);
        
        while ($row = $att_stmt->fetch(PDO::FETCH_ASSOC)) {
            $attendance_data[$row['user_id']] = [
                'status' => $row['status'],
                'remarks' => $row['remarks']
            ];
        }
    } catch (PDOException $e) {
        $error = "Error fetching data.";
    }
}
?>


<?php
$base_url = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Staff Attendance</h1>
            <p class="text-sm text-gray-500 mt-1">Mark daily attendance for teachers and office staff.</p>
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
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex flex-col md:flex-row gap-4 items-center justify-between">
        <form method="GET" class="flex gap-3 items-center w-full md:w-auto">
            <label for="date" class="font-medium text-gray-700">Date:</label>
            <input type="date" name="date" id="date" value="<?php echo htmlspecialchars($attendance_date); ?>" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 transition-colors" max="<?php echo date('Y-m-d'); ?>" onchange="this.form.submit()">
        </form>
    </div>

    <!-- Attendance Form & Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <form method="POST" action="staff-attendance.php">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="attendance_date" value="<?php echo htmlspecialchars($attendance_date); ?>">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                            <th class="p-4 w-12">#</th>
                            <th class="p-4">Staff Member</th>
                            <th class="p-4">Role</th>
                            <th class="p-4 text-center">Status</th>
                            <th class="p-4">Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($staff)): ?>
                            <tr>
                                <td colspan="5" class="p-8 text-center text-gray-500">
                                    <p>No staff found.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $i = 1; foreach($staff as $member): 
                                $uid = $member['id'];
                                $current_status = $attendance_data[$uid]['status'] ?? 'present';
                                $current_remarks = $attendance_data[$uid]['remarks'] ?? '';
                            ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="p-4 text-gray-500"><?php echo $i++; ?></td>
                                    <td class="p-4">
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center mr-3 font-bold text-xs">
                                                <?php echo strtoupper(substr($member['name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <p class="font-medium text-gray-900"><?php echo htmlspecialchars($member['name']); ?></p>
                                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($member['email'] ?? $member['mobile']); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="p-4 text-sm text-gray-600 capitalize">
                                        <?php echo str_replace('_', ' ', $member['role']); ?>
                                    </td>
                                    <td class="p-4 text-center">
                                        <div class="flex items-center justify-center space-x-4">
                                            <label class="flex items-center cursor-pointer text-green-600 hover:text-green-700">
                                                <input type="radio" name="attendance[<?php echo $uid; ?>][status]" value="present" class="form-radio text-green-600 h-4 w-4" <?php echo ($current_status == 'present') ? 'checked' : ''; ?>>
                                                <span class="ml-1 text-sm font-medium">P</span>
                                            </label>
                                            <label class="flex items-center cursor-pointer text-red-600 hover:text-red-700">
                                                <input type="radio" name="attendance[<?php echo $uid; ?>][status]" value="absent" class="form-radio text-red-600 h-4 w-4" <?php echo ($current_status == 'absent') ? 'checked' : ''; ?>>
                                                <span class="ml-1 text-sm font-medium">A</span>
                                            </label>
                                            <label class="flex items-center cursor-pointer text-yellow-600 hover:text-yellow-700">
                                                <input type="radio" name="attendance[<?php echo $uid; ?>][status]" value="half_day" class="form-radio text-yellow-600 h-4 w-4" <?php echo ($current_status == 'half_day') ? 'checked' : ''; ?>>
                                                <span class="ml-1 text-sm font-medium">HD</span>
                                            </label>
                                            <label class="flex items-center cursor-pointer text-blue-600 hover:text-blue-700">
                                                <input type="radio" name="attendance[<?php echo $uid; ?>][status]" value="leave" class="form-radio text-blue-600 h-4 w-4" <?php echo ($current_status == 'leave') ? 'checked' : ''; ?>>
                                                <span class="ml-1 text-sm font-medium">L</span>
                                            </label>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <input type="text" name="attendance[<?php echo $uid; ?>][remarks]" value="<?php echo htmlspecialchars($current_remarks); ?>" class="w-full px-3 py-1.5 border border-gray-300 rounded text-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Optional remark">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if (!empty($staff)): ?>
                <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-end bg-gray-50">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm">
                        <i class="fa-solid fa-save mr-2"></i> Save Attendance
                    </button>
                </div>
            <?php endif; ?>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

