<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['school_admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
$database = new Database();
$conn = $database->getConnection();

// Fetch Active Subscription
$subscription = null;
try {
    $stmt = $conn->prepare("SELECT * FROM subscriptions WHERE school_id = :id AND status = 'active' AND end_date >= CURDATE() ORDER BY id DESC LIMIT 1");
    $stmt->bindParam(':id', $school_id);
    $stmt->execute();
    $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

if (!$subscription) {
    $_SESSION['error'] = "You must have an active subscription to buy extra capacity.";
    header("Location: index.php");
    exit;
}

// Fetch Plan Details for Overage Pricing
$extraStudentPrice = 100.00;
$extraTeacherPrice = 200.00;

try {
    $pStmt = $conn->prepare("SELECT extra_student_price, extra_teacher_price FROM plans WHERE plan_name = :pname LIMIT 1");
    $pStmt->bindParam(':pname', $subscription['plan_name']);
    $pStmt->execute();
    $planData = $pStmt->fetch(PDO::FETCH_ASSOC);
    if ($planData) {
        $extraStudentPrice = $planData['extra_student_price'];
        $extraTeacherPrice = $planData['extra_teacher_price'];
    }
} catch (PDOException $e) {}

$pageTitle = 'Buy Extra Capacity - SchoolOS';
$page = 'subscription';
$topbarTitle = 'Buy Extra Capacity';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 md:p-8">
            <div class="max-w-3xl mx-auto">
                <div class="mb-8">
                    <a href="index.php" class="text-indigo-600 hover:text-indigo-800 font-medium text-sm flex items-center">
                        <i class="fa-solid fa-arrow-left mr-2"></i> Back to Subscription
                    </a>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-gradient-to-r from-indigo-600 to-indigo-800 px-8 py-6">
                        <h2 class="text-2xl font-black text-white mb-2">Increase Your Limits</h2>
                        <p class="text-indigo-100 text-sm">Need more capacity? Buy extra students or teachers to expand your current plan (<?php echo htmlspecialchars($subscription['plan_name']); ?>).</p>
                    </div>

                    <form action="process_extra.php" method="POST" class="p-8">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="subscription_id" value="<?php echo $subscription['id']; ?>">
                        
                        <!-- Cost References -->
                        <div class="flex gap-4 mb-8">
                            <div class="flex-1 bg-indigo-50 rounded-lg p-4 border border-indigo-100">
                                <span class="text-xs font-bold text-indigo-500 uppercase tracking-wider block mb-1">Extra Student Cost</span>
                                <span class="text-2xl font-black text-indigo-700" id="disp_stu_price">₹<?php echo number_format($extraStudentPrice, 2); ?> <span class="text-sm font-medium text-indigo-500">each</span></span>
                            </div>
                            <div class="flex-1 bg-purple-50 rounded-lg p-4 border border-purple-100">
                                <span class="text-xs font-bold text-purple-500 uppercase tracking-wider block mb-1">Extra Teacher Cost</span>
                                <span class="text-2xl font-black text-purple-700" id="disp_tch_price">₹<?php echo number_format($extraTeacherPrice, 2); ?> <span class="text-sm font-medium text-purple-500">each</span></span>
                            </div>
                        </div>

                        <!-- Inputs -->
                        <div class="space-y-6 mb-8">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">How many Extra Students?</label>
                                <div class="flex items-center">
                                    <input type="number" id="qty_students" name="qty_students" value="0" min="0" class="form-input w-32 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none text-xl font-bold text-center">
                                    <span class="ml-4 text-gray-500 text-sm">Will add to your current limit.</span>
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">How many Extra Teachers?</label>
                                <div class="flex items-center">
                                    <input type="number" id="qty_teachers" name="qty_teachers" value="0" min="0" class="form-input w-32 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none text-xl font-bold text-center">
                                    <span class="ml-4 text-gray-500 text-sm">Will add to your current limit.</span>
                                </div>
                            </div>
                        </div>

                        <!-- Total Calculation -->
                        <div class="border-t border-gray-100 pt-6 flex justify-between items-end mb-8">
                            <div>
                                <h4 class="text-lg font-bold text-gray-800">Total Amount Payable</h4>
                                <p class="text-sm text-gray-500">Billed once for the remainder of the subscription.</p>
                            </div>
                            <div class="text-right">
                                <span class="text-4xl font-black text-gray-900" id="total_amount">₹0.00</span>
                                <input type="hidden" name="total_amount" id="hidden_total_amount" value="0">
                            </div>
                        </div>

                        <button type="submit" id="pay_btn" class="w-full py-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-lg transition-colors shadow-lg shadow-indigo-200" disabled>
                            Complete Purchase
                        </button>
                    </form>
                </div>
            </div>
        </main>

<script>
    const stuPrice = <?php echo $extraStudentPrice; ?>;
    const tchPrice = <?php echo $extraTeacherPrice; ?>;
    
    const qtyStudents = document.getElementById('qty_students');
    const qtyTeachers = document.getElementById('qty_teachers');
    const totalDisplay = document.getElementById('total_amount');
    const hiddenTotal = document.getElementById('hidden_total_amount');
    const payBtn = document.getElementById('pay_btn');

    function calculateTotal() {
        const stuQty = parseInt(qtyStudents.value) || 0;
        const tchQty = parseInt(qtyTeachers.value) || 0;
        
        const total = (stuQty * stuPrice) + (tchQty * tchPrice);
        
        totalDisplay.textContent = '₹' + total.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        hiddenTotal.value = total;

        if (total > 0) {
            payBtn.disabled = false;
            payBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        } else {
            payBtn.disabled = true;
            payBtn.classList.add('opacity-50', 'cursor-not-allowed');
        }
    }

    qtyStudents.addEventListener('input', calculateTotal);
    qtyTeachers.addEventListener('input', calculateTotal);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
