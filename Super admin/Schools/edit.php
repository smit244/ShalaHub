<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$school_id = $_GET['id'] ?? 0;
$school = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update Logic
    $id = $_POST['id'];
    $school_name = $_POST['school_name'] ?? '';
    $school_code = $_POST['school_code'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $status = $_POST['status'] ?? 'active';
    
    // SaaS Fields
    $domain_type = $_POST['domain_type'] ?? 'custom';
    $custom_domain = null;
    $subdomain = null;
    if ($domain_type === 'subdomain') {
        $subdomain = !empty($_POST['subdomain_prefix']) ? trim($_POST['subdomain_prefix']) : null;
    } else {
        $custom_domain = !empty($_POST['custom_domain']) ? trim($_POST['custom_domain']) : null;
    }

    $theme_color = !empty($_POST['theme_color']) ? $_POST['theme_color'] : null;
    $trial_ends_at = !empty($_POST['trial_ends_at']) ? $_POST['trial_ends_at'] : null;
    $features = isset($_POST['features']) ? json_encode($_POST['features']) : json_encode([]);

    if (empty($school_name) || empty($school_code)) {
        $_SESSION['error'] = "School Name and Code are required.";
        header("Location: edit.php?id=$id");
        exit;
    }

    try {
        $updateQuery = "UPDATE schools SET school_name = :name, school_code = :code, phone = :phone, address = :address, status = :status, custom_domain = :cdomain, subdomain = :subdomain, theme_color = :tcolor, trial_ends_at = :trialends, features = :features WHERE id = :id";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bindParam(':name', $school_name);
        $stmt->bindParam(':code', $school_code);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':cdomain', $custom_domain);
        $stmt->bindParam(':subdomain', $subdomain);
        $stmt->bindParam(':tcolor', $theme_color);
        $stmt->bindParam(':trialends', $trial_ends_at);
        $stmt->bindParam(':features', $features);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        $_SESSION['success'] = "School updated successfully!";
        header("Location: index.php");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Update failed: " . $e->getMessage();
        header("Location: edit.php?id=$id");
        exit;
    }
} else {
    // Fetch School Logic
    try {
        $stmt = $conn->prepare("SELECT * FROM schools WHERE id = :id LIMIT 1");
        $stmt->bindParam(':id', $school_id);
        $stmt->execute();
        $school = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$school) {
            $_SESSION['error'] = "School not found.";
            header("Location: index.php");
            exit;
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error fetching school: " . $e->getMessage();
        header("Location: index.php");
        exit;
    }
}

$pageTitle = 'Edit School - ShalaHub';
$page = 'schools';
$topbarTitle = 'Edit School';
$backUrl = 'index.php';
$breadcrumbs = [
    ['name' => 'Schools', 'url' => 'index.php'],
    ['name' => htmlspecialchars($school['school_name']), 'url' => '']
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
                <div class="bg-blue-600 px-6 py-4">
                    <h3 class="text-lg font-bold text-white"><i class="fa-solid fa-pen-to-square mr-2"></i>Update School Details</h3>
                </div>
                
                <form action="edit.php" method="POST" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="id" value="<?php echo $school['id']; ?>">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        <!-- School Name -->
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">School Name <span class="text-red-500">*</span></label>
                            <input type="text" name="school_name" value="<?php echo htmlspecialchars($school['school_name']); ?>" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                        </div>

                        <!-- School Code -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">School Code <span class="text-red-500">*</span></label>
                            <input type="text" name="school_code" id="school_code" value="<?php echo htmlspecialchars($school['school_code']); ?>" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                        </div>

                        <!-- Status -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                            <select name="status" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none bg-white">
                                <option value="active" <?php echo ($school['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($school['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>

                        <!-- Email (Read Only - Typically you shouldn't change the main login email easily without extra logic) -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Admin Email (Read Only)</label>
                            <input type="email" value="<?php echo htmlspecialchars($school['email']); ?>" readonly class="w-full px-4 py-2 border border-gray-200 bg-gray-50 text-gray-500 rounded-lg cursor-not-allowed">
                        </div>

                        <!-- Phone -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Phone Number</label>
                            <input type="text" name="phone" value="<?php echo htmlspecialchars($school['phone'] ?? ''); ?>" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                        </div>

                        <!-- Address -->
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Full Address</label>
                            <textarea name="address" rows="3" class="form-input w-full p-4 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none"><?php echo htmlspecialchars($school['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <!-- SaaS Specific Settings -->
                        <div class="col-span-1 md:col-span-2 mt-4">
                            <h4 class="text-md font-bold text-gray-800 border-b pb-2 mb-4"><i class="fa-solid fa-cloud mr-2"></i>SaaS & Trial Configuration</h4>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                
                                <?php
                                $db_domain = $school['custom_domain'] ?? '';
                                $db_subdomain = $school['subdomain'] ?? '';
                                $is_sub = !empty($db_subdomain);
                                $sub_val = $db_subdomain;
                                $cust_val = $db_domain;
                                ?>
                                <!-- Custom Domain / Subdomain -->
                                <div class="md:col-span-2 bg-indigo-50/50 p-4 rounded-xl border border-indigo-100/50">
                                    <label class="block text-sm font-bold text-gray-800 mb-3">School Web Address</label>
                                    
                                    <div class="flex items-center space-x-6 mb-4">
                                        <label class="inline-flex items-center cursor-pointer">
                                            <input type="radio" name="domain_type" value="custom" class="form-radio h-4 w-4 text-indigo-600 focus:ring-indigo-500" <?php echo !$is_sub ? 'checked' : ''; ?> onchange="toggleDomainType()">
                                            <span class="ml-2 text-sm text-gray-700 font-medium">Custom Domain</span>
                                        </label>
                                        <label class="inline-flex items-center cursor-pointer">
                                            <input type="radio" name="domain_type" value="subdomain" class="form-radio h-4 w-4 text-indigo-600 focus:ring-indigo-500" <?php echo $is_sub ? 'checked' : ''; ?> onchange="toggleDomainType()">
                                            <span class="ml-2 text-sm text-gray-700 font-medium">ShalaHub Subdomain</span>
                                        </label>
                                    </div>

                                    <!-- Custom Domain Input -->
                                    <div id="custom_domain_container" class="<?php echo $is_sub ? 'hidden' : ''; ?>">
                                        <div class="relative max-w-md">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <i class="fa-solid fa-globe text-gray-400"></i>
                                            </div>
                                            <input type="text" name="custom_domain" id="custom_domain" value="<?php echo htmlspecialchars($cust_val); ?>" class="form-input w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="e.g. www.myschool.com">
                                        </div>
                                        <div id="domain_feedback" class="mt-1 text-sm font-medium"></div>
                                        <p class="text-[10px] text-gray-500 mt-1">Enter your own existing domain.</p>
                                    </div>

                                    <!-- Subdomain Input -->
                                    <div id="subdomain_container" class="<?php echo !$is_sub ? 'hidden' : ''; ?>">
                                        <div class="flex shadow-sm rounded-lg max-w-md">
                                            <input type="text" name="subdomain_prefix" id="subdomain_prefix" value="<?php echo htmlspecialchars($sub_val); ?>" class="form-input flex-1 block w-full px-4 py-2 border border-gray-300 rounded-none rounded-l-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="e.g. myschool">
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
                                        <input type="color" name="theme_color" value="<?php echo htmlspecialchars($school['theme_color'] ?? '#4f46e5'); ?>" class="h-10 w-12 rounded cursor-pointer border border-gray-300">
                                    </div>
                                </div>
                                
                                <!-- Trial End Date -->
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Trial Ends At</label>
                                    <input type="date" name="trial_ends_at" value="<?php echo htmlspecialchars($school['trial_ends_at'] ?? ''); ?>" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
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
                            $active_features = [];
                            if (!empty($school['features'])) {
                                $decoded = json_decode($school['features'], true);
                                if (is_array($decoded)) {
                                    $active_features = $decoded;
                                }
                            } else {
                                // Default all if empty for backward compatibility
                                $active_features = array_keys($modules);
                            }
                            
                            foreach ($modules as $key => $label):
                                $isChecked = in_array($key, $active_features) ? 'checked' : '';
                            ?>
                            <div class="flex items-center">
                                <input type="checkbox" name="features[]" id="feature_<?php echo $key; ?>" value="<?php echo $key; ?>" <?php echo $isChecked; ?> class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500">
                                <label for="feature_<?php echo $key; ?>" class="ml-2 text-sm font-medium text-gray-700"><?php echo $label; ?></label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mt-8 flex justify-end space-x-4 border-t border-gray-100 pt-6">
                        <a href="index.php" class="px-6 py-2 border border-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-50 transition-colors">Cancel</a>
                        <button type="submit" class="px-6 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 shadow-md transition-colors flex items-center">
                            <i class="fa-solid fa-floppy-disk mr-2"></i> Update School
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
    const currentSchoolId = <?php echo $school['id']; ?>;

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
            fetch(`check-domain.php?domain=${encodeURIComponent(fullDomain)}&exclude_id=${currentSchoolId}`)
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
