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
    $stmt = $conn->query("SELECT * FROM schools ORDER BY created_at DESC");
    if($stmt) $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handling error
}

$pageTitle = 'Manage Schools - SchoolOS';
$page = 'schools';
$topbarTitle = 'Schools Management';
$breadcrumbs = [
    ['name' => 'Schools', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <!-- Main Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
            
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

            <!-- Success/Error Messages -->
            <?php if(isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                </div>
            <?php endif; ?>

            <div class="flex justify-between items-center mb-6">
                <div>
                    <h3 class="text-2xl font-bold text-gray-800">All Schools</h3>
                    <p class="text-sm text-gray-500 mt-1">Manage registered schools across the system</p>
                </div>
                <a href="create.php" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg shadow-md transition-colors flex items-center">
                    <i class="fa-solid fa-plus mr-2"></i> Add New School
                </a>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-200 text-gray-500 text-sm font-semibold uppercase tracking-wider">
                                <th class="px-6 py-4">School Details</th>
                                <th class="px-6 py-4">Contact</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4">Features</th>
                                <th class="px-6 py-4">Joined Date</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (count($schools) > 0): ?>
                                <?php foreach ($schools as $school): ?>
                                    <tr class="table-row-hover transition-colors <?php echo ($school['status'] == 'inactive') ? 'opacity-70 bg-gray-50' : ''; ?>">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center">
                                                <div class="h-10 w-10 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-lg mr-3">
                                                    <?php echo strtoupper(substr($school['school_name'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <p class="font-bold text-gray-800 text-sm"><?php echo htmlspecialchars($school['school_name']); ?></p>
                                                    <p class="text-xs text-gray-500">Code: <?php echo htmlspecialchars($school['school_code']); ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <p class="text-sm text-gray-800"><i class="fa-regular fa-envelope text-gray-400 mr-1 w-4"></i> <?php echo htmlspecialchars($school['email']); ?></p>
                                            <p class="text-xs text-gray-500 mt-1"><i class="fa-solid fa-phone text-gray-400 mr-1 w-4"></i> <?php echo htmlspecialchars($school['phone']); ?></p>
                                        </td>
                                        <td class="px-6 py-4">
                                            <?php if ($school['status'] == 'active'): ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                    <i class="fa-solid fa-circle text-[8px] mr-1.5"></i> Active
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                                    <i class="fa-solid fa-circle text-[8px] mr-1.5"></i> Inactive
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="flex flex-wrap gap-1">
                                                <?php
                                                $feature_labels = [
                                                    'student_management' => 'Students',
                                                    'hr_payroll' => 'HR',
                                                    'exams' => 'Exams',
                                                    'fees' => 'Fees',
                                                    'digital_locker' => 'Locker',
                                                    'homework' => 'Homework',
                                                    'study_materials' => 'Study',
                                                    'attendance' => 'Attendance'
                                                ];
                                                $active_features = [];
                                                if (!empty($school['features'])) {
                                                    $active_features = json_decode($school['features'], true) ?: [];
                                                } else {
                                                    $active_features = array_keys($feature_labels); // Default all
                                                }
                                                $count = 0;
                                                foreach ($active_features as $f) {
                                                    if ($count < 3 && isset($feature_labels[$f])) {
                                                        echo '<span class="px-2 py-0.5 text-[10px] bg-blue-50 text-blue-600 border border-blue-100 rounded-full font-medium whitespace-nowrap">' . $feature_labels[$f] . '</span>';
                                                    }
                                                    $count++;
                                                }
                                                if ($count > 3) {
                                                    echo '<span class="px-2 py-0.5 text-[10px] bg-gray-100 text-gray-600 border border-gray-200 rounded-full font-medium">+' . ($count - 3) . ' more</span>';
                                                }
                                                ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600 font-medium">
                                            <?php echo date('M d, Y', strtotime($school['created_at'])); ?>
                                        </td>
                                        <td class="px-6 py-4 text-right text-sm font-medium">
                                            <a href="resend-credentials.php?id=<?php echo $school['id']; ?>" class="text-blue-600 hover:text-blue-900 mx-1 bg-blue-50 hover:bg-blue-100 p-2 rounded-lg transition-colors" onclick="return confirm('Are you sure you want to reset and resend login credentials for this school?');" title="Resend Credentials">
                                                <i class="fa-solid fa-envelope"></i>
                                            </a>
                                            <a href="edit.php?id=<?php echo $school['id']; ?>" class="text-indigo-600 hover:text-indigo-900 mx-1 bg-indigo-50 hover:bg-indigo-100 p-2 rounded-lg transition-colors" title="Edit">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </a>
                                            <?php if ($school['status'] == 'active'): ?>
                                            <a href="delete.php?id=<?php echo $school['id']; ?>" class="text-red-600 hover:text-red-900 mx-1 bg-red-50 hover:bg-red-100 p-2 rounded-lg transition-colors" onclick="return confirm('Are you sure you want to deactivate this school?');" title="Deactivate">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                        <i class="fa-solid fa-school-flag text-4xl mb-3 text-gray-300"></i>
                                        <p class="text-lg font-medium">No schools found</p>
                                        <p class="text-sm mt-1">Get started by creating your first school.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
