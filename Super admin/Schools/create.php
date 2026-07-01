<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$pageTitle = 'Add New School - SchoolOS';
$page = 'schools';
$topbarTitle = 'Add New School';
$backUrl = 'index.php';
$breadcrumbs = [
    ['name' => 'Schools', 'url' => 'index.php'],
    ['name' => 'Add New', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <!-- Main Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
            
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
            <?php if(isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                </div>
            <?php endif; ?>

            <div class="max-w-4xl mx-auto bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="bg-indigo-600 px-6 py-4">
                    <h3 class="text-lg font-bold text-white"><i class="fa-solid fa-building-columns mr-2"></i>School Registration Form</h3>
                    <p class="text-indigo-100 text-sm mt-1">Fill out the details below to register a new school. A School Admin account will be automatically created.</p>
                </div>
                
                <form action="school-save.php" method="POST" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        <!-- Institution Type -->
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Institution Type <span class="text-red-500">*</span></label>
                            <div class="flex gap-4">
                                <label class="flex items-center space-x-2 cursor-pointer bg-gray-50 border border-gray-200 px-4 py-2 rounded-lg hover:bg-gray-100">
                                    <input type="radio" name="institution_type" value="school" checked class="text-indigo-600 focus:ring-indigo-500">
                                    <span class="font-medium text-gray-700"><i class="fa-solid fa-school mr-2 text-gray-400"></i>School</span>
                                </label>
                                <label class="flex items-center space-x-2 cursor-pointer bg-gray-50 border border-gray-200 px-4 py-2 rounded-lg hover:bg-gray-100">
                                    <input type="radio" name="institution_type" value="college" class="text-indigo-600 focus:ring-indigo-500">
                                    <span class="font-medium text-gray-700"><i class="fa-solid fa-building-columns mr-2 text-gray-400"></i>College</span>
                                </label>
                            </div>
                        </div>

                        <!-- School Name -->
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">School Name <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fa-solid fa-school text-gray-400"></i>
                                </div>
                                <input type="text" name="school_name" required class="form-input w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="e.g. Delhi Public School">
                            </div>
                        </div>

                        <!-- School Code -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">School Code <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fa-solid fa-hashtag text-gray-400"></i>
                                </div>
                                <input type="text" name="school_code" id="school_code" required class="form-input w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="e.g. DPS001">
                            </div>
                            <p class="text-xs text-gray-500 mt-1">A unique identifier for the school.</p>
                        </div>

                        <!-- Status -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                            <select name="status" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        
                        <!-- Trial End Date -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Trial End Date (Optional)</label>
                            <input type="date" name="trial_ends_at" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                            <p class="text-xs text-gray-500 mt-1">Leave empty if no trial expiration.</p>
                        </div>

                        <!-- Email -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Admin Email <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fa-regular fa-envelope text-gray-400"></i>
                                </div>
                                <input type="email" name="email" required class="form-input w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="admin@school.com">
                            </div>
                            <p class="text-xs text-gray-500 mt-1">This email will be used for School Admin login.</p>
                        </div>

                        <!-- Phone -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Phone Number</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fa-solid fa-phone text-gray-400"></i>
                                </div>
                                <input type="text" name="phone" class="form-input w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="+91 9876543210">
                            </div>
                        </div>

                        <!-- Address -->
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Full Address</label>
                            <textarea name="address" rows="3" class="form-input w-full p-4 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="Enter full address here..."></textarea>
                        </div>
                        


                    </div>

                    <!-- Features Selection -->
                    <div class="mt-8 border-t border-gray-100 pt-6">
                        <h4 class="text-md font-bold text-gray-800 mb-4"><i class="fa-solid fa-layer-group mr-2"></i>Module Features (Enable/Disable)</h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
                            <?php
                            $modules = [
                                'student_management' => 'Student Management',
                                'hr_payroll' => 'HR & Payroll',
                                'exams' => 'Exams & Results',
                                'fees' => 'Fee Management',
                                'digital_locker' => 'Digital Locker',
                                'homework' => 'Homework',
                                'study_materials' => 'Study Materials',
                                'attendance' => 'Attendance'
                            ];
                            foreach ($modules as $key => $label):
                            ?>
                            <div class="flex items-center">
                                <input type="checkbox" name="features[]" id="feature_<?php echo $key; ?>" value="<?php echo $key; ?>" checked class="w-4 h-4 text-indigo-600 bg-gray-100 border-gray-300 rounded focus:ring-indigo-500">
                                <label for="feature_<?php echo $key; ?>" class="ml-2 text-sm font-medium text-gray-700"><?php echo $label; ?></label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mt-8 flex justify-end space-x-4 border-t border-gray-100 pt-6">
                        <a href="index.php" class="px-6 py-2 border border-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-50 transition-colors">Cancel</a>
                        <button type="submit" class="px-6 py-2 bg-indigo-600 text-white font-semibold rounded-lg hover:bg-indigo-700 shadow-md transition-colors flex items-center">
                            <i class="fa-solid fa-floppy-disk mr-2"></i> Save School
                        </button>
                    </div>
                </form>
            </div>

        </main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
