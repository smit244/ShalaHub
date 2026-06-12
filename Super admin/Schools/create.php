<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$pageTitle = 'Add New School - ShalaHub';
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
                        
                        <!-- SaaS Specific Settings -->
                        <div class="col-span-1 md:col-span-2 mt-4">
                            <h4 class="text-md font-bold text-gray-800 border-b pb-2 mb-4"><i class="fa-solid fa-cloud mr-2"></i>SaaS & Trial Configuration</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                
                                <!-- Custom Domain / Subdomain -->
                                <div class="md:col-span-2 bg-indigo-50/50 p-4 rounded-xl border border-indigo-100/50">
                                    <label class="block text-sm font-bold text-gray-800 mb-3">School Web Address</label>
                                    
                                    <div class="flex items-center space-x-6 mb-4">
                                        <label class="inline-flex items-center cursor-pointer">
                                            <input type="radio" name="domain_type" value="custom" class="form-radio h-4 w-4 text-indigo-600 focus:ring-indigo-500" checked onchange="toggleDomainType()">
                                            <span class="ml-2 text-sm text-gray-700 font-medium">Custom Domain</span>
                                        </label>
                                        <label class="inline-flex items-center cursor-pointer">
                                            <input type="radio" name="domain_type" value="subdomain" class="form-radio h-4 w-4 text-indigo-600 focus:ring-indigo-500" onchange="toggleDomainType()">
                                            <span class="ml-2 text-sm text-gray-700 font-medium">ShalaHub Subdomain</span>
                                        </label>
                                    </div>

                                    <!-- Custom Domain Input -->
                                    <div id="custom_domain_container">
                                        <div class="relative max-w-md">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <i class="fa-solid fa-globe text-gray-400"></i>
                                            </div>
                                            <input type="text" name="custom_domain" id="custom_domain" class="form-input w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="e.g. www.myschool.com">
                                        </div>
                                        <div id="domain_feedback" class="mt-1 text-sm font-medium"></div>
                                        <p class="text-[10px] text-gray-500 mt-1">Enter your own existing domain.</p>
                                    </div>

                                    <!-- Subdomain Input -->
                                    <div id="subdomain_container" class="hidden">
                                        <div class="flex shadow-sm rounded-lg max-w-md">
                                            <input type="text" name="subdomain_prefix" id="subdomain_prefix" class="form-input flex-1 block w-full px-4 py-2 border border-gray-300 rounded-none rounded-l-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="e.g. myschool">
                                            <span class="inline-flex items-center px-4 rounded-r-lg border border-l-0 border-gray-300 bg-gray-200 text-gray-600 font-bold text-sm">
                                                .shalahub.com
                                            </span>
                                        </div>
                                        <div id="subdomain_feedback" class="mt-1 text-sm font-medium"></div>
                                        <p class="text-[10px] text-gray-500 mt-1">We will provide this subdomain for free.</p>
                                    </div>
                                </div>
                                
                                <!-- Theme Color -->
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Theme Color</label>
                                    <div class="flex items-center space-x-2">
                                        <input type="color" name="theme_color" value="#4f46e5" class="h-10 w-12 rounded cursor-pointer border border-gray-300">
                                        <span class="text-xs text-gray-500">Select base brand color</span>
                                    </div>
                                </div>
                                
                                <!-- Trial End Date -->
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Trial Ends At</label>
                                    <input type="date" name="trial_ends_at" value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                                    <p class="text-[10px] text-gray-500 mt-1">Defaults to 14 days from today.</p>
                                </div>
                                
                            </div>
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
<script>
    let domainTimer;
    const domainInput = document.getElementById('custom_domain');
    const subdomainInput = document.getElementById('subdomain_prefix');
    const domainFeedback = document.getElementById('domain_feedback');
    const subdomainFeedback = document.getElementById('subdomain_feedback');

    function toggleDomainType() {
        const type = document.querySelector('input[name="domain_type"]:checked').value;
        if (type === 'custom') {
            document.getElementById('custom_domain_container').classList.remove('hidden');
            document.getElementById('subdomain_container').classList.add('hidden');
        } else {
            document.getElementById('custom_domain_container').classList.add('hidden');
            document.getElementById('subdomain_container').classList.remove('hidden');
            
            // Auto-fill subdomain based on school code if empty
            if (subdomainInput.value === '') {
                const code = document.getElementById('school_code').value.trim().toLowerCase();
                if (code) {
                    subdomainInput.value = code;
                    subdomainInput.dispatchEvent(new Event('input'));
                }
            }
        }
    }

    function checkAvailability(value, type, feedbackEl) {
        clearTimeout(domainTimer);
        const domain = value.trim();
        
        if (domain === '') {
            feedbackEl.innerHTML = '';
            return;
        }

        const fullDomain = type === 'subdomain' ? `${domain}.shalahub.com` : domain;

        feedbackEl.innerHTML = '<span class="text-gray-500"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Checking...</span>';

        domainTimer = setTimeout(() => {
            fetch(`check-domain.php?domain=${encodeURIComponent(fullDomain)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'available') {
                        feedbackEl.innerHTML = '<span class="text-green-600"><i class="fa-solid fa-check-circle mr-1"></i> Available</span>';
                    } else if (data.status === 'taken') {
                        feedbackEl.innerHTML = `<span class="text-red-600"><i class="fa-solid fa-times-circle mr-1"></i> Not Available</span>`;
                    }
                })
                .catch(err => {
                    feedbackEl.innerHTML = '<span class="text-red-500">Error checking availability.</span>';
                });
        }, 500);
    }

    domainInput.addEventListener('input', function() {
        checkAvailability(this.value, 'custom', domainFeedback);
    });

    subdomainInput.addEventListener('input', function() {
        checkAvailability(this.value, 'subdomain', subdomainFeedback);
    });
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
