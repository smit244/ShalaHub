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

$subscriptions = [];
try {
    // Join schools to get school_name
    $query = "SELECT sub.*, sch.school_name 
              FROM subscriptions sub 
              LEFT JOIN schools sch ON sub.school_id = sch.id 
              ORDER BY sub.id DESC";
    $stmt = $conn->query($query);
    if($stmt) $subscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching subscriptions: " . $e->getMessage();
}

$adminName = $_SESSION['admin_name'] ?? 'Super Admin';
?>
<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subscriptions - ShalaHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .sidebar-item { transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
        .sidebar-item:hover { background-color: rgba(255,255,255,0.15); transform: translateX(8px); border-left: 3px solid #60a5fa; }
        .sidebar-active { background-color: rgba(255,255,255,0.2); border-left: 3px solid #60a5fa; }
        .glass-header { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255,255,255,0.3); }
        .table-row-hover:hover { background-color: #f1f5f9; }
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
            <a href="index.php" class="sidebar-item sidebar-active flex items-center px-4 py-3 bg-indigo-800 rounded-lg text-white font-medium shadow-md">
                <i class="fa-solid fa-credit-card w-6"></i> Subscriptions
            </a>
            <a href="../plans/index.php" class="sidebar-item flex items-center px-4 py-3 text-indigo-200 rounded-lg font-medium">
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
                <h2 class="text-xl font-semibold text-gray-800 ml-4 md:ml-0">Manage Subscriptions</h2>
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
                <h3 class="text-2xl font-bold text-gray-800">All Subscriptions</h3>
                <a href="create.php" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2 px-4 rounded-lg shadow-md transition-colors flex items-center">
                    <i class="fa-solid fa-plus mr-2"></i> Add Subscription
                </a>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-200 text-gray-500 text-sm font-semibold uppercase tracking-wider">
                                <th class="px-6 py-4">School</th>
                                <th class="px-6 py-4">Plan Name</th>
                                <th class="px-6 py-4 text-center">Dates</th>
                                <th class="px-6 py-4 text-right">Amount</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (count($subscriptions) > 0): ?>
                                <?php foreach ($subscriptions as $sub): ?>
                                    <tr class="table-row-hover transition-colors">
                                        <td class="px-6 py-4 font-bold text-gray-800">
                                            <?php echo htmlspecialchars($sub['school_name'] ?? 'Unknown School'); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm font-medium text-emerald-600">
                                            <i class="fa-solid fa-tag text-emerald-400 mr-1"></i> <?php echo htmlspecialchars($sub['plan_name']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <p class="text-xs text-gray-500">Start: <?php echo date('d M Y', strtotime($sub['start_date'])); ?></p>
                                            <p class="text-xs font-semibold text-gray-700 mt-1">End: <?php echo date('d M Y', strtotime($sub['end_date'])); ?></p>
                                        </td>
                                        <td class="px-6 py-4 text-right font-bold text-gray-800">
                                            ₹<?php echo number_format($sub['amount'], 2); ?>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <?php if ($sub['status'] == 'active'): ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                    Active
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-800">
                                                    Expired
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-right text-sm font-medium">
                                            <a href="renew.php?id=<?php echo $sub['id']; ?>" class="text-emerald-600 hover:text-emerald-900 mx-1 bg-emerald-50 hover:bg-emerald-100 p-2 rounded-lg transition-colors" title="Renew">
                                                <i class="fa-solid fa-rotate-right"></i>
                                            </a>
                                            <?php if ($sub['status'] == 'active'): ?>
                                                <a href="expired.php?id=<?php echo $sub['id']; ?>" class="text-red-600 hover:text-red-900 mx-1 bg-red-50 hover:bg-red-100 p-2 rounded-lg transition-colors" title="Cancel / Expire" onclick="return confirm('Are you sure you want to expire this subscription?');">
                                                    <i class="fa-solid fa-ban"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                                        <i class="fa-solid fa-file-invoice text-4xl mb-3 text-gray-300"></i>
                                        <p class="text-lg">No subscriptions found.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

</body>
</html>
