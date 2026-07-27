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

$plans = [];
try {
    $stmt = $conn->query("SELECT p.*, s.school_name FROM plans p LEFT JOIN schools s ON p.school_id = s.id ORDER BY p.monthly_price ASC");
    if($stmt) $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching plans: " . $e->getMessage();
}

$pageTitle = 'Manage Plans - SchoolOS';
$page = 'plans';
$topbarTitle = 'Manage Pricing Plans';
$breadcrumbs = [
    ['name' => 'Plans', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <!-- Main Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
            
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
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
                    <h3 class="text-2xl font-bold text-gray-800">Available Plans</h3>
                    <p class="text-sm text-gray-500 mt-1">Configure subscription tiers for schools</p>
                </div>
                <a href="create.php" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg shadow-md transition-colors flex items-center">
                    <i class="fa-solid fa-plus mr-2"></i> Create New Plan
                </a>
            </div>

            <!-- Plans Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php if (count($plans) > 0): ?>
                    <?php foreach ($plans as $plan): ?>
                        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden plan-card transition-all duration-300 relative">
                            <?php if ($plan['status'] == 'inactive'): ?>
                                <div class="absolute top-0 right-0 bg-red-500 text-white text-xs font-bold px-3 py-1 rounded-bl-lg z-10">INACTIVE</div>
                            <?php endif; ?>
                            
                            <div class="p-6 border-b border-gray-100 bg-gray-50/50">
                                <div class="flex justify-between items-start mb-2">
                                    <div>
                                        <h4 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($plan['plan_name']); ?></h4>
                                        <?php if(!empty($plan['school_id'])): ?>
                                            <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">
                                                <i class="fa-solid fa-lock mr-1"></i> <?php echo htmlspecialchars($plan['school_name']); ?> Only
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded text-[10px] font-bold bg-gray-200 text-gray-700">
                                                <i class="fa-solid fa-globe mr-1"></i> Global
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if(($plan['billing_type'] ?? 'package') == 'student'): ?>
                                        <span class="bg-blue-100 text-blue-800 text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wider">Student Wise</span>
                                    <?php else: ?>
                                        <span class="bg-indigo-100 text-indigo-800 text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wider">Package Wise</span>
                                    <?php endif; ?>
                                </div>
                                <?php if(($plan['billing_type'] ?? 'package') == 'student'): ?>
                                    <div class="flex items-end mb-1">
                                        <span class="text-3xl font-extrabold text-blue-600">₹<?php echo number_format($plan['per_student_price']); ?></span>
                                        <span class="text-gray-500 ml-1 font-medium">/student/year</span>
                                    </div>
                                    <p class="text-sm text-gray-500 font-medium">Teacher: ₹<?php echo number_format($plan['per_teacher_price']); ?>/year</p>
                                <?php else: ?>
                                    <div class="flex items-end mb-1">
                                        <span class="text-3xl font-extrabold text-indigo-600">₹<?php echo number_format($plan['monthly_price']); ?></span>
                                        <span class="text-gray-500 ml-1 font-medium">/mo</span>
                                    </div>
                                    <p class="text-sm text-gray-500 font-medium">or ₹<?php echo number_format($plan['yearly_price']); ?> /year</p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="p-6">
                                <ul class="space-y-3 mb-6">
                                    <li class="flex items-center text-gray-600 text-sm">
                                        <i class="fa-solid fa-check text-green-500 mr-3"></i>
                                        <span class="font-medium">Up to <?php echo htmlspecialchars($plan['max_students']); ?> Students</span>
                                    </li>
                                    <li class="flex items-center text-gray-600 text-sm">
                                        <i class="fa-solid fa-check text-green-500 mr-3"></i>
                                        <span class="font-medium">Up to <?php echo htmlspecialchars($plan['max_teachers']); ?> Teachers</span>
                                    </li>
                                    <?php if(($plan['billing_type'] ?? 'package') == 'package'): ?>
                                    <li class="flex items-center text-gray-600 text-sm">
                                        <i class="fa-solid fa-plus text-indigo-500 mr-3"></i>
                                        <span class="font-medium">Extra Student: ₹<?php echo htmlspecialchars($plan['extra_student_price'] ?? 0); ?>/mo</span>
                                    </li>
                                    <li class="flex items-center text-gray-600 text-sm">
                                        <i class="fa-solid fa-plus text-indigo-500 mr-3"></i>
                                        <span class="font-medium">Extra Teacher: ₹<?php echo htmlspecialchars($plan['extra_teacher_price'] ?? 0); ?>/mo</span>
                                    </li>
                                    <?php endif; ?>
                                    <?php 
                                        $features = explode("\n", $plan['features']);
                                        foreach($features as $feature): 
                                            if(trim($feature) != ''):
                                    ?>
                                    <li class="flex items-start text-gray-600 text-sm">
                                        <i class="fa-solid fa-check text-green-500 mr-3 mt-1"></i>
                                        <span><?php echo htmlspecialchars(trim($feature)); ?></span>
                                    </li>
                                    <?php endif; endforeach; ?>
                                </ul>
                                
                                <div class="flex space-x-2 pt-4 border-t border-gray-100">
                                    <a href="edit.php?id=<?php echo $plan['id']; ?>" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-800 font-semibold py-2 px-2 rounded-lg text-center transition-colors text-sm">
                                        <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                                    </a>
                                    <?php if ($plan['status'] == 'active'): ?>
                                    <a href="delete.php?id=<?php echo $plan['id']; ?>" class="flex-1 bg-orange-50 hover:bg-orange-100 text-orange-600 font-semibold py-2 px-2 rounded-lg text-center transition-colors text-sm" onclick="return confirm('Are you sure you want to deactivate this plan?');">
                                        <i class="fa-solid fa-power-off mr-1"></i> Disable
                                    </a>
                                    <?php endif; ?>
                                    <a href="destroy.php?id=<?php echo $plan['id']; ?>" class="flex-1 bg-red-50 hover:bg-red-100 text-red-600 font-semibold py-2 px-2 rounded-lg text-center transition-colors text-sm" onclick="return confirm('Are you sure you want to permanently delete this plan?');">
                                        <i class="fa-solid fa-trash mr-1"></i> Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-span-1 md:col-span-2 lg:col-span-3 text-center py-12 bg-white rounded-2xl border border-gray-200">
                        <i class="fa-solid fa-tags text-5xl mb-4 text-gray-300"></i>
                        <h4 class="text-xl font-bold text-gray-700">No plans configured yet</h4>
                        <p class="text-gray-500 mt-2 mb-6">Create your first pricing plan to start offering subscriptions to schools.</p>
                        <a href="create.php" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-6 rounded-lg shadow-md transition-colors">
                            <i class="fa-solid fa-plus mr-2"></i> Create Plan
                        </a>
                    </div>
                <?php endif; ?>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
