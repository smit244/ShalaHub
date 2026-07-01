<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Fetch Schools
$schools = [];
try {
    $stmt = $conn->query("SELECT id, school_name, school_code, features FROM schools ORDER BY school_name ASC");
    if($stmt) $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handling error
}

$pageTitle = 'Manage Features - SchoolOS';
$page = 'manage_features';
$topbarTitle = 'Bulk Feature Management';
$breadcrumbs = [
    ['name' => 'Schools', 'url' => 'index.php'],
    ['name' => 'Manage Features', 'url' => '']
];

$all_features = [
    'student_management' => 'Students',
    'hr_payroll' => 'HR',
    'exams' => 'Exams',
    'fees' => 'Fees',
    'digital_locker' => 'Locker',
    'homework' => 'Homework',
    'study_materials' => 'Study',
    'attendance' => 'Attendance',
    'timetable' => 'Timetable',
    'communication' => 'Communication',
    'reports' => 'Reports',
    'teachers' => 'Teachers',
    'office_executives' => 'Executives',
    'academics' => 'Academics'
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <!-- Main Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 relative">
            
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

            <!-- Toast Notification Area -->
            <div id="toast-container" class="fixed top-20 right-6 z-50 flex flex-col gap-2 pointer-events-none"></div>

            <div class="flex justify-between items-center mb-6">
                <div>
                    <h3 class="text-2xl font-bold text-gray-800">Bulk Feature Management</h3>
                    <p class="text-sm text-gray-500 mt-1">Instantly enable or disable premium modules for any school.</p>
                </div>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-200 text-gray-500 text-sm font-semibold uppercase tracking-wider">
                                <th class="px-6 py-4 sticky left-0 bg-gray-50 z-10 border-r border-gray-200 shadow-[10px_0_15px_-15px_rgba(0,0,0,0.1)]">School Name</th>
                                <?php foreach ($all_features as $key => $label): ?>
                                    <th class="px-4 py-4 text-center min-w-[100px]"><?php echo $label; ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (count($schools) > 0): ?>
                                <?php foreach ($schools as $school): ?>
                                    <?php 
                                        $active_features = [];
                                        if (!empty($school['features'])) {
                                            $active_features = json_decode($school['features'], true) ?: [];
                                        } else {
                                            $active_features = array_keys($all_features); // Default all if NULL
                                        }
                                    ?>
                                    <tr class="table-row-hover transition-colors">
                                        <td class="px-6 py-4 sticky left-0 bg-white z-10 border-r border-gray-100 shadow-[10px_0_15px_-15px_rgba(0,0,0,0.1)]">
                                            <div class="flex items-center">
                                                <div>
                                                    <p class="font-bold text-gray-800 text-sm whitespace-nowrap"><?php echo htmlspecialchars($school['school_name']); ?></p>
                                                    <p class="text-[10px] text-gray-400">ID: <?php echo $school['id']; ?> | Code: <?php echo htmlspecialchars($school['school_code']); ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <?php foreach ($all_features as $key => $label): ?>
                                            <?php $is_active = in_array($key, $active_features); ?>
                                            <td class="px-4 py-4 text-center">
                                                <label class="relative inline-flex items-center cursor-pointer" title="Toggle <?php echo $label; ?>">
                                                    <input type="checkbox" value="" class="sr-only peer feature-toggle" 
                                                        data-school="<?php echo $school['id']; ?>" 
                                                        data-feature="<?php echo $key; ?>"
                                                        <?php echo $is_active ? 'checked' : ''; ?>>
                                                    <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-indigo-600"></div>
                                                </label>
                                            </td>
                                        <?php endforeach; ?>
                                        
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="<?php echo count($all_features) + 1; ?>" class="px-6 py-10 text-center text-gray-500">
                                        <p class="text-lg font-medium">No schools found</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>

        <script>
            function showToast(message, isSuccess = true) {
                const container = document.getElementById('toast-container');
                const toast = document.createElement('div');
                toast.className = `transform transition-all duration-300 translate-x-full px-4 py-3 rounded-xl shadow-lg flex items-center gap-3 text-sm font-semibold border ${isSuccess ? 'bg-white border-green-200 text-green-700' : 'bg-white border-red-200 text-red-700'}`;
                
                const icon = document.createElement('i');
                icon.className = isSuccess ? 'fa-solid fa-circle-check text-green-500 text-lg' : 'fa-solid fa-circle-xmark text-red-500 text-lg';
                
                const text = document.createElement('span');
                text.textContent = message;

                toast.appendChild(icon);
                toast.appendChild(text);
                container.appendChild(toast);

                // Animate in
                setTimeout(() => toast.classList.remove('translate-x-full'), 10);

                // Remove after 3 seconds
                setTimeout(() => {
                    toast.classList.add('opacity-0');
                    setTimeout(() => toast.remove(), 300);
                }, 3000);
            }

            document.querySelectorAll('.feature-toggle').forEach(toggle => {
                toggle.addEventListener('change', function() {
                    const schoolId = this.getAttribute('data-school');
                    const feature = this.getAttribute('data-feature');
                    const state = this.checked;
                    
                    // Add a tiny loading effect
                    this.parentElement.style.opacity = '0.5';

                    const formData = new FormData();
                    formData.append('school_id', schoolId);
                    formData.append('feature', feature);
                    formData.append('state', state);

                    fetch('update-feature.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        this.parentElement.style.opacity = '1';
                        if (data.success) {
                            showToast(data.message, true);
                        } else {
                            // Revert switch if failed
                            this.checked = !state;
                            showToast(data.message || 'Update failed', false);
                        }
                    })
                    .catch(error => {
                        this.parentElement.style.opacity = '1';
                        this.checked = !state;
                        showToast('Network error occurred', false);
                    });
                });
            });
        </script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
