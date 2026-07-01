<?php
$page = 'fees';
$pageTitle = 'Due Fees - Schoolos';
$topbarTitle = 'Due Fees';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../includes/helpers/fetch_classes_sections.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$filterClassId = $_GET['class_id'] ?? '';
$pendingStudents = [];

if ($conn) {
    try {
        $sql = "SELECT s.*, c.class_name 
                FROM students s 
                LEFT JOIN classes c ON s.class_id = c.id 
                WHERE s.school_id = :sid AND s.status = 'active'";
        
        if ($filterClassId) {
            $sql .= " AND s.class_id = :cid";
        }
        $sql .= " ORDER BY s.first_name ASC";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':sid', $school_id);
        if ($filterClassId) {
            $stmt->bindParam(':cid', $filterClassId);
        }
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($students as $student) {
            $student_id = $student['id'];
            $class_id = $student['class_id'];
            
            // Total Fee
            $total_fee = 0;
            try {
                $fee_stmt = $conn->prepare("SELECT SUM(amount) FROM fee_structure WHERE school_id = :sid AND (class_id = :cid OR class_id = 0 OR class_id IS NULL) AND status = 'active'");
                $fee_stmt->execute([':sid' => $school_id, ':cid' => $class_id]);
                $total_fee = $fee_stmt->fetchColumn() ?: 0;
            } catch (Exception $e) {}

            // Paid
            $paid_amount = 0;
            try {
                $paid_stmt = $conn->prepare("SELECT SUM(amount) FROM fee_payments WHERE student_id = :stid");
                $paid_stmt->execute([':stid' => $student_id]);
                $paid_amount = $paid_stmt->fetchColumn() ?: 0;
            } catch (Exception $e) {}

            $due_amount = max(0, $total_fee - $paid_amount);

            if ($due_amount > 0) {
                $student['total_fee'] = $total_fee;
                $student['paid'] = $paid_amount;
                $student['due'] = $due_amount;
                $pendingStudents[] = $student;
            }
        }
    } catch (PDOException $e) {
        $error = "Failed to fetch due fees: " . $e->getMessage();
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Due Fees</h1>
            <p class="text-sm text-gray-500 mt-1">List of students with pending fee payments.</p>
        </div>
        <div class="mt-4 md:mt-0 flex gap-3">
            <button id="bulkReminderBtn" class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-medium border border-transparent hover:bg-indigo-700 transition-colors shadow-sm flex items-center" onclick="sendReminder(0, <?php echo $filterClassId ? $filterClassId : '0'; ?>, true)">
                <i class="fa-solid fa-bell mr-2"></i> Send Bulk Reminders
            </button>
        </div>
    </div>

    <!-- Filter & Search -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex flex-col md:flex-row gap-4 items-center justify-between">
        <form method="GET" action="due-fees.php" class="flex gap-3 w-full md:w-auto">
            <select name="class_id" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white text-gray-700" onchange="this.form.submit()">
                <option value="">All Classes</option>
                <?php foreach($filterClasses as $fc): ?>
                    <option value="<?php echo $fc['id']; ?>" <?php echo $filterClassId == $fc['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($fc['class_name'] . ($fc['stream'] ? ' - '.$fc['stream'] : '')); ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                        <th class="p-4">Student</th>
                        <th class="p-4">Class</th>
                        <th class="p-4">Parent Contact</th>
                        <th class="p-4">Due Amount</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($pendingStudents)): ?>
                        <tr>
                            <td colspan="5" class="p-8 text-center text-gray-500">
                                <i class="fa-regular fa-face-smile text-4xl mb-3 text-gray-300"></i>
                                <p>Great! No pending dues found.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($pendingStudents as $s): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="p-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center text-xs font-bold flex-shrink-0">
                                            <?php echo strtoupper(substr($s['first_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <p class="font-semibold text-sm text-gray-800"><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></p>
                                            <p class="text-[10px] text-gray-400 font-medium uppercase tracking-wider mt-0.5"><?php echo htmlspecialchars($s['admission_no'] ?? 'N/A'); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4 text-sm text-gray-600 font-medium">
                                    <?php echo htmlspecialchars($s['class_name'] ?? 'Not Assigned'); ?>
                                </td>
                                <td class="p-4 text-sm text-gray-600 font-medium">
                                    <?php echo htmlspecialchars($s['parent_mobile'] ?? 'N/A'); ?>
                                </td>
                                <td class="p-4 text-sm text-rose-600 font-bold">
                                    ₹<?php echo number_format($s['due'], 2); ?>
                                </td>
                                <td class="p-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <button onclick="sendReminder(<?php echo $s['id']; ?>)" class="bg-gray-100 text-gray-600 hover:bg-gray-200 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors flex items-center" id="remBtn_<?php echo $s['id']; ?>">
                                            <i class="fa-solid fa-bell mr-1"></i> Reminder
                                        </button>
                                        <a href="fee-collection.php?search=<?php echo urlencode($s['admission_no'] ?? ($s['first_name'] . ' ' . $s['last_name'])); ?>" class="bg-indigo-50 text-indigo-600 hover:bg-indigo-600 hover:text-white px-3 py-1.5 rounded-lg text-xs font-bold transition-colors flex items-center border border-indigo-100">
                                            Pay Fees
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
function sendReminder(studentId, classId = 0, isBulk = false) {
    let url = 'send-reminder.php?';
    if (isBulk) {
        url += 'bulk=1&class_id=' + classId;
        if (!confirm('Are you sure you want to send reminders to all students with pending fees' + (classId ? ' in this class' : '') + '?')) {
            return;
        }
        document.getElementById('bulkReminderBtn').innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i> Sending...';
        document.getElementById('bulkReminderBtn').disabled = true;
    } else {
        url += 'student_id=' + studentId;
        document.getElementById('remBtn_' + studentId).innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Sending...';
        document.getElementById('remBtn_' + studentId).disabled = true;
    }

    fetch(url)
        .then(response => response.json())
        .then(data => {
            alert(data.message);
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while sending the reminder.');
        })
        .finally(() => {
            if (isBulk) {
                document.getElementById('bulkReminderBtn').innerHTML = '<i class="fa-solid fa-bell mr-2"></i> Send Bulk Reminders';
                document.getElementById('bulkReminderBtn').disabled = false;
            } else {
                document.getElementById('remBtn_' + studentId).innerHTML = '<i class="fa-solid fa-bell mr-1"></i> Reminder';
                document.getElementById('remBtn_' + studentId).disabled = false;
            }
        });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
