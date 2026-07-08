<?php
$page = 'fees';
$pageTitle = 'Fee Collection - Schoolos';
$topbarTitle = 'Collect Fees';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$searchQuery = $_GET['search'] ?? '';
$students = [];

if ($conn && !empty($searchQuery)) {
    try {
        $searchTerm = '%' . $searchQuery . '%';
        
        $sql = "SELECT s.*, c.class_name 
                FROM students s 
                LEFT JOIN classes c ON s.class_id = c.id 
                WHERE s.school_id = :sid 
                AND (s.first_name LIKE :search1 
                     OR s.last_name LIKE :search2 
                     OR s.admission_no LIKE :search3 
                     OR s.roll_no LIKE :search4)
                ORDER BY s.first_name ASC 
                LIMIT 20";
                
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':sid', $school_id);
        $stmt->bindParam(':search1', $searchTerm);
        $stmt->bindParam(':search2', $searchTerm);
        $stmt->bindParam(':search3', $searchTerm);
        $stmt->bindParam(':search4', $searchTerm);
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch fees info for each student
        foreach ($results as $student) {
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

            $student['total_fee'] = $total_fee;
            $student['paid'] = $paid_amount;
            $student['due'] = $due_amount;
            
            $students[] = $student;
        }
    } catch (PDOException $e) {
        $error = "Search failed: " . $e->getMessage();
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 lg:p-8">
    <div class="max-w-7xl mx-auto fade-up">
        <div class="flex items-center justify-between mb-7">
            <div>
                <a href="index.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Fees</a>
                <h1 class="text-2xl font-bold text-gray-900">Fee Collection</h1>
                <p class="text-sm text-gray-500 mt-1">Search for a student to view and collect fees</p>
            </div>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-check text-emerald-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-rose-50 border border-rose-100 text-rose-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-exclamation text-rose-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="bg-rose-50 border border-rose-100 text-rose-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-exclamation text-rose-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <!-- Search Section -->
        <div class="panel p-6 border border-gray-100 shadow-sm rounded-2xl mb-7">
            <form method="GET" action="" class="flex flex-col md:flex-row gap-5 items-end">
                <div class="flex-1">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Search Student <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                        </div>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>" class="pl-11 w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors" placeholder="Name, Admission No, or Roll No" required>
                    </div>
                </div>
                <div>
                    <button type="submit" class="bg-indigo-600 text-white px-8 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-colors shadow-sm shadow-indigo-600/20 flex items-center">
                        Search
                    </button>
                </div>
            </form>
        </div>

        <!-- Data Table for search results -->
        <div class="panel border border-gray-100 shadow-sm rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/50 border-b border-gray-100 text-[11px] uppercase tracking-wider text-gray-400 font-bold">
                            <th class="px-6 py-4">Student</th>
                            <th class="px-6 py-4">Class</th>
                            <th class="px-6 py-4">Total Fee</th>
                            <th class="px-6 py-4">Paid</th>
                            <th class="px-6 py-4">Due</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php if (empty($searchQuery)): ?>
                            <tr>
                                <td colspan="6" class="p-12 text-center text-gray-400">
                                    <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                                        <i class="fa-solid fa-magnifying-glass text-2xl text-gray-300"></i>
                                    </div>
                                    <p class="font-bold text-gray-700 text-lg mb-1">Find a Student</p>
                                    <p class="text-sm text-gray-400">Search by name or admission number to collect fees.</p>
                                </td>
                            </tr>
                        <?php elseif (empty($students)): ?>
                            <tr>
                                <td colspan="6" class="p-12 text-center text-gray-400">
                                    <div class="w-16 h-16 rounded-full bg-rose-50 flex items-center justify-center mx-auto mb-4 border border-rose-100">
                                        <i class="fa-solid fa-user-xmark text-2xl text-rose-300"></i>
                                    </div>
                                    <p class="font-bold text-gray-700 text-lg mb-1">No results found</p>
                                    <p class="text-sm text-gray-400">No student matches '<?php echo htmlspecialchars($searchQuery); ?>'</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($students as $s): ?>
                                <tr class="hover:bg-gray-50/50 transition-colors group">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center text-xs font-bold flex-shrink-0">
                                                <?php echo strtoupper(substr($s['first_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <p class="font-semibold text-sm text-gray-800"><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></p>
                                                <p class="text-[10px] text-gray-400 font-medium uppercase tracking-wider mt-0.5"><?php echo htmlspecialchars($s['admission_no'] ?? 'N/A'); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600 font-medium">
                                        <?php echo htmlspecialchars($s['class_name'] ?? 'Not Assigned'); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-800 font-medium">
                                        ₹<?php echo number_format($s['total_fee'], 2); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-emerald-600 font-semibold">
                                        ₹<?php echo number_format($s['paid'], 2); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-rose-600 font-semibold">
                                        ₹<?php echo number_format($s['due'], 2); ?>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <?php if ($s['due'] > 0): ?>
                                            <button onclick="openCollectModal(<?php echo $s['id']; ?>, '<?php echo htmlspecialchars(addslashes($s['first_name'] . ' ' . $s['last_name'])); ?>', <?php echo $s['due']; ?>)" class="bg-indigo-50 text-indigo-600 hover:bg-indigo-600 hover:text-white px-4 py-1.5 rounded-lg text-xs font-bold transition-colors">
                                                Collect
                                            </button>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-600">
                                                <i class="fa-solid fa-check-circle mr-1.5"></i> Paid
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Collect Fee Modal -->
<div id="collectModal" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm z-50 hidden items-center justify-center">
    <div class="bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-md mx-4 overflow-hidden fade-up">
        <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 class="font-bold text-gray-900 flex items-center">
                <i class="fa-solid fa-indian-rupee-sign text-indigo-500 mr-2"></i> Record Payment
            </h3>
            <button onclick="closeCollectModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <form method="POST" action="process-payment.php" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="student_id" id="modalStudentId">
            
            <div class="mb-5">
                <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Student</label>
                <div id="modalStudentName" class="text-sm font-semibold text-gray-800 bg-gray-50 px-4 py-2.5 rounded-xl border border-gray-200"></div>
            </div>
            
            <div class="mb-5">
                <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Amount to Pay <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fa-solid fa-indian-rupee-sign text-gray-400"></i>
                    </div>
                    <input type="number" step="0.01" name="amount" id="modalAmount" class="pl-9 w-full px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-sm font-semibold focus:ring-indigo-500 focus:border-indigo-500 transition-colors" required>
                </div>
            </div>

            <div class="mb-6">
                <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Payment Method <span class="text-rose-500">*</span></label>
                <select name="payment_method" class="w-full px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors" required>
                    <option value="Cash">Cash</option>
                    <option value="Card">Card</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="Offline UPI">Offline UPI (Direct to Bank)</option>
                    <option value="Online (Razorpay)">Online (Razorpay All Options)</option>
                    <option value="Razorpay UPI QR">Generate UPI QR (Razorpay)</option>
                </select>
            </div>

            <div class="flex items-center justify-end">
                <button type="button" onclick="closeCollectModal()" class="bg-white border border-gray-200 text-gray-600 px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-gray-50 transition-colors mr-3">
                    Cancel
                </button>
                <button type="submit" class="bg-indigo-600 text-white px-6 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-colors shadow-sm shadow-indigo-600/20">
                    Confirm Payment
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openCollectModal(studentId, studentName, dueAmount) {
    document.getElementById('modalStudentId').value = studentId;
    document.getElementById('modalStudentName').textContent = studentName;
    document.getElementById('modalAmount').value = dueAmount;
    
    const modal = document.getElementById('collectModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeCollectModal() {
    const modal = document.getElementById('collectModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
