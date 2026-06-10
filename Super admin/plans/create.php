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
                        
                        <!-- Plan Name -->
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Plan Name <span class="text-red-500">*</span></label>
                            <input type="text" name="plan_name" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="e.g. Pro Plan">
                        </div>

                        <!-- Monthly Price -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Monthly Price (₹) <span class="text-red-500">*</span></label>
                            <input type="number" step="0.01" name="monthly_price" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="0.00">
                        </div>

                        <!-- Yearly Price -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Yearly Price (₹) <span class="text-red-500">*</span></label>
                            <input type="number" step="0.01" name="yearly_price" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="0.00">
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
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Extra Student Price /mo (₹)</label>
                            <input type="number" step="0.01" name="extra_student_price" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="100.00">
                        </div>

                        <!-- Extra Teacher Price -->
                        <div>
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
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
