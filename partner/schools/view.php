<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['partner_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_GET['id'] ?? 0;
$partner_id = $_SESSION['partner_id'];

$database = new Database();
$conn = $database->getConnection();

// Fetch School
$stmt = $conn->prepare("SELECT * FROM schools WHERE id = ? AND partner_id = ? LIMIT 1");
$stmt->execute([$school_id, $partner_id]);
$school = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$school) {
    $_SESSION['error'] = "School not found or you don't have permission to view it.";
    header("Location: index.php");
    exit;
}

$pageTitle = $school['school_name'] . ' - School Profile';
$page = 'schools';
$topbarTitle = 'School Profile';
$breadcrumbs = [
    ['name' => 'Dashboard', 'url' => '../dashboard.php'],
    ['name' => 'My Schools', 'url' => 'index.php'],
    ['name' => htmlspecialchars($school['school_name']), 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6">
    <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

    <div class="max-w-6xl mx-auto">
        <!-- Profile Header -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 mb-6 flex flex-col md:flex-row justify-between items-start md:items-center">
            <div class="flex items-center gap-4 mb-4 md:mb-0">
                <div class="w-16 h-16 rounded-xl bg-gradient-to-br from-sky-500 to-indigo-600 flex items-center justify-center text-white text-2xl font-bold shadow-md">
                    <?php echo strtoupper(substr($school['school_name'], 0, 1)); ?>
                </div>
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-800"><?php echo htmlspecialchars($school['school_name']); ?></h1>
                    <p class="text-slate-500 font-medium mt-1">Code: <span class="text-sky-600 font-bold"><?php echo htmlspecialchars($school['school_code']); ?></span></p>
                </div>
            </div>
            
            <div class="flex flex-col items-end gap-3">
                <?php if ($school['status'] == 'active'): ?>
                    <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider border bg-emerald-100 text-emerald-800 border-emerald-200">
                        Active
                    </span>
                <?php else: ?>
                    <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider border bg-red-100 text-red-800 border-red-200">
                        Inactive
                    </span>
                <?php endif; ?>
                
                <div class="text-sm font-medium text-slate-500">
                    <i class="fa-solid fa-calendar-days mr-1"></i> Joined: <?php echo date('M d, Y', strtotime($school['created_at'])); ?>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <!-- Contact Info -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2"><i class="fa-solid fa-address-card mr-2 text-slate-400"></i>Contact Information</h3>
                <div class="space-y-4">
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase">Admin Email</p>
                        <p class="text-slate-800 font-medium mt-1"><i class="fa-regular fa-envelope mr-2 text-slate-400"></i><?php echo htmlspecialchars($school['email'] ?: 'N/A'); ?></p>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase">Phone Number</p>
                        <p class="text-slate-800 font-medium mt-1"><i class="fa-solid fa-phone mr-2 text-slate-400"></i><?php echo htmlspecialchars($school['phone'] ?: 'N/A'); ?></p>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase">Full Address</p>
                        <p class="text-slate-800 font-medium mt-1"><i class="fa-solid fa-location-dot mr-2 text-slate-400"></i><?php echo nl2br(htmlspecialchars($school['address'] ?: 'N/A')); ?></p>
                    </div>
                </div>
            </div>

            <!-- Subscription & Features -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2"><i class="fa-solid fa-layer-group mr-2 text-slate-400"></i>Subscription & Features</h3>
                <div class="space-y-4">
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase">Institution Type</p>
                        <p class="text-slate-800 font-medium mt-1 capitalize"><i class="fa-solid fa-building-columns mr-2 text-slate-400"></i><?php echo htmlspecialchars($school['institution_type'] ?: 'school'); ?></p>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase">Trial Status</p>
                        <p class="text-slate-800 font-medium mt-1">
                            <?php if(!empty($school['trial_ends_at'])): ?>
                                <i class="fa-solid fa-clock-rotate-left mr-2 text-amber-500"></i> Ends on <?php echo date('M d, Y', strtotime($school['trial_ends_at'])); ?>
                            <?php else: ?>
                                <i class="fa-solid fa-infinity mr-2 text-emerald-500"></i> No Trial Expiration (Lifetime/Paid)
                            <?php endif; ?>
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase mb-2">Enabled Modules</p>
                        <div class="flex flex-wrap gap-2">
                            <?php
                            $feature_labels = [
                                'student_management' => 'Students',
                                'hr_payroll' => 'HR & Payroll',
                                'exams' => 'Exams',
                                'fees' => 'Fee Management',
                                'digital_locker' => 'Digital Locker',
                                'homework' => 'Homework',
                                'study_materials' => 'Study Materials',
                                'attendance' => 'Attendance'
                            ];
                            $active_features = [];
                            if (!empty($school['features'])) {
                                $decoded = json_decode($school['features'], true);
                                if (is_array($decoded)) $active_features = $decoded;
                            } else {
                                $active_features = array_keys($feature_labels);
                            }
                            
                            foreach ($active_features as $f) {
                                if (isset($feature_labels[$f])) {
                                    echo '<span class="px-2.5 py-1 text-xs bg-sky-50 text-sky-700 border border-sky-100 rounded-lg font-medium whitespace-nowrap"><i class="fa-solid fa-check text-[10px] mr-1"></i>' . $feature_labels[$f] . '</span>';
                                }
                            }
                            if (empty($active_features)) {
                                echo '<span class="text-sm text-slate-500 italic">No specific modules configured.</span>';
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
