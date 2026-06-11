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
    $custom_domain = !empty($_POST['custom_domain']) ? $_POST['custom_domain'] : null;
    $theme_color = !empty($_POST['theme_color']) ? $_POST['theme_color'] : null;
    $trial_ends_at = !empty($_POST['trial_ends_at']) ? $_POST['trial_ends_at'] : null;
    $features = isset($_POST['features']) ? json_encode($_POST['features']) : json_encode([]);

    if (empty($school_name) || empty($school_code)) {
        $_SESSION['error'] = "School Name and Code are required.";
        header("Location: edit.php?id=$id");
        exit;
    }

    try {
        $updateQuery = "UPDATE schools SET school_name = :name, school_code = :code, phone = :phone, address = :address, status = :status, custom_domain = :cdomain, theme_color = :tcolor, trial_ends_at = :trialends, features = :features WHERE id = :id";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bindParam(':name', $school_name);
        $stmt->bindParam(':code', $school_code);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':cdomain', $custom_domain);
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
                                
                                <!-- Custom Domain -->
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Custom Domain</label>
                                    <input type="text" name="custom_domain" id="custom_domain" value="<?php echo htmlspecialchars($school['custom_domain'] ?? ''); ?>" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none" placeholder="e.g. school.com">
                                    <div id="domain_feedback" class="mt-1 text-sm font-medium"></div>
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
    const codeInput = document.getElementById('school_code');
    const feedback = document.getElementById('domain_feedback');
    const currentSchoolId = <?php echo $school['id']; ?>;

    domainInput.addEventListener('input', function() {
        clearTimeout(domainTimer);
        const domain = this.value.trim();
        
        if (domain === '') {
            feedback.innerHTML = '';
            return;
        }

        feedback.innerHTML = '<span class="text-gray-500"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Checking availability...</span>';

        domainTimer = setTimeout(() => {
            fetch(`check-domain.php?domain=${encodeURIComponent(domain)}&exclude_id=${currentSchoolId}`)
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'available') {
                        feedback.innerHTML = '<span class="text-green-600"><i class="fa-solid fa-check-circle mr-1"></i> Available</span>';
                    } else if (data.status === 'taken') {
                        const code = codeInput.value.trim().toLowerCase() || 'school';
                        const suggested = `${code}.shalahub.com`;
                        feedback.innerHTML = `<span class="text-red-600"><i class="fa-solid fa-times-circle mr-1"></i> Not Available.</span> <button type="button" onclick="useSubdomain('${suggested}')" class="text-indigo-600 hover:underline ml-1 font-semibold">Use ${suggested} instead?</button>`;
                    }
                })
                .catch(err => {
                    feedback.innerHTML = '<span class="text-red-500">Error checking domain.</span>';
                });
        }, 500);
    });

    function useSubdomain(domain) {
        domainInput.value = domain;
        domainInput.dispatchEvent(new Event('input'));
    }
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
