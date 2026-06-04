<?php
session_start();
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
    $stmt = $conn->query("SELECT * FROM plans ORDER BY monthly_price ASC");
    if($stmt) $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching plans: " . $e->getMessage();
}

$adminName = $_SESSION['admin_name'] ?? 'Super Admin';
?>
<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Plans - ShalaHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .sidebar-item { transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
        .sidebar-item:hover { background-color: rgba(255,255,255,0.15); transform: translateX(8px); border-left: 3px solid #60a5fa; }
        .sidebar-active { background-color: rgba(255,255,255,0.2); border-left: 3px solid #60a5fa; }
        .glass-header { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255,255,255,0.3); }
        .plan-card:hover { transform: translateY(-5px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-gray-800">

    <!-- Sidebar -->
    <aside class="w-64 bg-indigo-900 text-white flex flex-col shadow-2xl z-20 hidden md:flex">
        <div class="h-16 flex items-center justify-center border-b border-indigo-800">
            <h1 class="text-2xl font-bold tracking-wider"><i class="fa-solid fa-graduation-cap mr-2"></i>ShalaHub</h1>
        </div>
        <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
            <a href="../dashboard.php" class="sidebar-item flex items-center px-4 py-3 text-indigo-200 rounded-lg font-medium">
                <i class="fa-solid fa-chart-pie w-6"></i> Dashboard
            </a>
            <a href="../Schools/index.php" class="sidebar-item flex items-center px-4 py-3 text-indigo-200 rounded-lg font-medium">
                <i class="fa-solid fa-school w-6"></i> Schools
            </a>
            <a href="../subscriptions/index.php" class="sidebar-item flex items-center px-4 py-3 text-indigo-200 rounded-lg font-medium">
                <i class="fa-solid fa-credit-card w-6"></i> Subscriptions
            </a>
            <a href="index.php" class="sidebar-item sidebar-active flex items-center px-4 py-3 bg-indigo-800 rounded-lg text-white font-medium shadow-md">
                <i class="fa-solid fa-tags w-6"></i> Plans
            </a>
            <a href="../support/index.php" class="sidebar-item flex items-center px-4 py-3 text-indigo-200 rounded-lg font-medium">
                <i class="fa-solid fa-headset w-6"></i> Support Tickets
            </a>
            <a href="../settings/index.php" class="sidebar-item flex items-center px-4 py-3 text-indigo-200 rounded-lg font-medium">
                <i class="fa-solid fa-gear w-6"></i> Settings
            </a>
        </nav>
        <div class="p-4 border-t border-indigo-800">
            <div class="flex items-center text-indigo-200">
                <div class="w-8 h-8 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold mr-3">
                    <?php echo strtoupper(substr($adminName, 0, 1)); ?>
                </div>
                <div>
                    <p class="text-sm font-medium text-white"><?php echo htmlspecialchars($adminName); ?></p>
                    <p class="text-xs">Super Admin</p>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col h-screen overflow-hidden relative">
        
        <!-- Top Header -->
        <header class="h-16 glass-header border-b border-gray-200 flex items-center justify-between px-6 z-10">
            <div class="flex items-center">
                <button class="md:hidden text-gray-500 hover:text-indigo-600 focus:outline-none">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <h2 class="text-xl font-semibold text-gray-800 ml-4 md:ml-0">Manage Pricing Plans</h2>
            </div>
            <div class="flex items-center space-x-4">
                <div class="relative">
                    <a href="../controllers/AuthController.php?action=logout" class="text-gray-500 hover:text-red-600 font-medium text-sm flex items-center bg-gray-100 hover:bg-red-50 px-3 py-2 rounded-lg transition-colors">
                        <i class="fa-solid fa-right-from-bracket mr-2"></i> Logout
                    </a>
                </div>
            </div>
        </header>

        <!-- Main Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
            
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
                                <h4 class="text-xl font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($plan['plan_name']); ?></h4>
                                <div class="flex items-end mb-1">
                                    <span class="text-3xl font-extrabold text-indigo-600">₹<?php echo number_format($plan['monthly_price']); ?></span>
                                    <span class="text-gray-500 ml-1 font-medium">/mo</span>
                                </div>
                                <p class="text-sm text-gray-500 font-medium">or ₹<?php echo number_format($plan['yearly_price']); ?> /year</p>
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
                                    <a href="edit.php?id=<?php echo $plan['id']; ?>" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-800 font-semibold py-2 px-4 rounded-lg text-center transition-colors">
                                        <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                                    </a>
                                    <?php if ($plan['status'] == 'active'): ?>
                                    <a href="delete.php?id=<?php echo $plan['id']; ?>" class="flex-1 bg-red-50 hover:bg-red-100 text-red-600 font-semibold py-2 px-4 rounded-lg text-center transition-colors" onclick="return confirm('Are you sure you want to deactivate this plan?');">
                                        <i class="fa-solid fa-power-off mr-1"></i> Disable
                                    </a>
                                    <?php endif; ?>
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
    </div>

</body>
</html>
