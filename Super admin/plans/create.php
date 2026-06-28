<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$pageTitle = 'Create Plan - ShalaHub';
$page = 'plans';
$topbarTitle = 'Create New Plan';
$backUrl = 'index.php';
$breadcrumbs = [
    ['name' => 'Plans', 'url' => 'index.php'],
    ['name' => 'Create', 'url' => '']
];

require_once __DIR__ . '/../config/database.php';
$database = new Database();
$conn = $database->getConnection();
$schools = [];
try {
    $stmt = $conn->query("SELECT id, school_name FROM schools WHERE status = 'active' ORDER BY school_name ASC");
    if($stmt) $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
            <?php if(isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                </div>
            <?php endif; ?>

            <div class="max-w-4xl mx-auto bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="bg-indigo-600 px-6 py-4">
                    <h3 class="text-lg font-bold text-white"><i class="fa-solid fa-tag mr-2"></i>Plan Details</h3>
                    <p class="text-indigo-100 text-sm mt-1">Define pricing, limits, and features for this tier.</p>
                </div>
                
                <form action="save.php" method="POST" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                        <!-- Select School (Optional) -->
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Assign to School (Optional)</label>
                            <select name="school_id" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white">
                                <option value="">-- All Schools (Global Plan) --</option>
                                <?php foreach($schools as $sch): ?>
                                    <option value="<?php echo $sch['id']; ?>"><?php echo htmlspecialchars($sch['school_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">If you select a school, this plan will only be visible to them.</p>
                        </div>
                        
                        <!-- Plan Name -->
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Plan Name <span class="text-red-500">*</span></label>
                            <input type="text" name="plan_name" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="e.g. Pro Plan">
                        </div>

                        <!-- Billing Type -->
                        <div class="col-span-1 md:col-span-2 mb-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Billing Type <span class="text-red-500">*</span></label>
                            <div class="flex items-center space-x-6">
                                <label class="flex items-center">
                                    <input type="radio" name="billing_type" value="package" checked class="w-4 h-4 text-indigo-600 border-gray-300 focus:ring-indigo-500" onchange="toggleBillingFields()">
                                    <span class="ml-2 text-sm text-gray-700">Package Wise (Flat Fee)</span>
                                </label>
                                <label class="flex items-center">
                                    <input type="radio" name="billing_type" value="student" class="w-4 h-4 text-indigo-600 border-gray-300 focus:ring-indigo-500" onchange="toggleBillingFields()">
                                    <span class="ml-2 text-sm text-gray-700">Student Wise (Per Student / Year)</span>
                                </label>
                            </div>
                        </div>

                        <!-- Monthly Price (Package Wise) -->
                        <div class="pkg-field">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Monthly Price (₹)</label>
                            <input type="number" step="0.01" name="monthly_price" id="monthly_price" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="0.00">
                        </div>

                        <!-- Yearly Price (Package Wise) -->
                        <div class="pkg-field">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Yearly Price (₹)</label>
                            <input type="number" step="0.01" name="yearly_price" id="yearly_price" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="0.00">
                        </div>

                        <!-- Per Student Price (Student Wise) -->
                        <div class="stu-field" style="display: none;">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Per Student Price / Year (₹) <span class="text-red-500">*</span></label>
                            <input type="number" step="0.01" name="per_student_price" id="per_student_price" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="100.00">
                        </div>

                        <!-- Per Teacher Price (Student Wise) -->
                        <div class="stu-field" style="display: none;">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Per Teacher Price / Year (₹)</label>
                            <input type="number" step="0.01" name="per_teacher_price" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="0.00">
                        </div>

                        <!-- Max Students -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Maximum Students <span class="text-red-500">*</span></label>
                            <input type="number" name="max_students" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="e.g. 500">
                        </div>

                        <!-- Max Teachers -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Maximum Teachers <span class="text-red-500">*</span></label>
                            <input type="number" name="max_teachers" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="e.g. 25">
                        </div>

                        <!-- Extra Student Price -->
                        <div class="pkg-field">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Extra Student Price /mo (₹)</label>
                            <input type="number" step="0.01" name="extra_student_price" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="100.00">
                        </div>

                        <!-- Extra Teacher Price -->
                        <div class="pkg-field">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Extra Teacher Price /mo (₹)</label>
                            <input type="number" step="0.01" name="extra_teacher_price" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="200.00">
                        </div>

                        <!-- Features -->
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Features Included <span class="text-red-500">*</span></label>
                            <textarea name="features" rows="5" required class="form-input w-full p-4 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="Enter one feature per line...
Online Exams
SMS Notifications
Premium Support"></textarea>
                            <p class="text-xs text-gray-500 mt-1">Please enter one feature per line.</p>
                        </div>

                    </div>

                    <div class="mt-8 flex justify-end space-x-4 border-t border-gray-100 pt-6">
                        <a href="index.php" class="px-6 py-2 border border-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-50 transition-colors">Cancel</a>
                        <button type="submit" class="px-6 py-2 bg-indigo-600 text-white font-semibold rounded-lg hover:bg-indigo-700 shadow-md transition-colors flex items-center">
                            <i class="fa-solid fa-floppy-disk mr-2"></i> Save Plan
                        </button>
                    </div>
                </form>
            </div>

        </main>
<script>
function toggleBillingFields() {
    const isStudentWise = document.querySelector('input[name="billing_type"]:checked').value === 'student';
    
    document.querySelectorAll('.pkg-field').forEach(el => el.style.display = isStudentWise ? 'none' : 'block');
    document.querySelectorAll('.stu-field').forEach(el => el.style.display = isStudentWise ? 'block' : 'none');
    
    document.getElementById('monthly_price').required = !isStudentWise;
    document.getElementById('yearly_price').required = !isStudentWise;
    document.getElementById('per_student_price').required = isStudentWise;
}
document.addEventListener('DOMContentLoaded', toggleBillingFields);
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
