<?php
session_start();
require_once __DIR__ . '/config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Fetch Statistics safely handling if tables don't exist yet
$totalSchools = 0;
$activeSubscriptions = 0;
$totalRevenue = 0;
$pendingTickets = 0;
$recentSchools = [];

try {
    // 1. Total Schools
    $schoolStmt = $conn->query("SELECT COUNT(*) as total FROM schools");
    if($schoolStmt) $totalSchools = $schoolStmt->fetch(PDO::FETCH_ASSOC)['total'];

    // 2. Active Subscriptions
    $subStmt = $conn->query("SELECT COUNT(*) as active_subs FROM subscriptions WHERE status = 'active'");
    if($subStmt) $activeSubscriptions = $subStmt->fetch(PDO::FETCH_ASSOC)['active_subs'];

    // 3. Total Revenue
    $revStmt = $conn->query("SELECT SUM(amount) as total_revenue FROM subscriptions");
    if($revStmt) $totalRevenue = $revStmt->fetch(PDO::FETCH_ASSOC)['total_revenue'] ?? 0;

    // 4. Pending Support Tickets
    $ticketStmt = $conn->query("SELECT COUNT(*) as pending_tickets FROM support_tickets WHERE status = 'open' OR status = 'pending'");
    if($ticketStmt) $pendingTickets = $ticketStmt->fetch(PDO::FETCH_ASSOC)['pending_tickets'];

    // 5. Recent Schools
    $recentSchoolsStmt = $conn->query("SELECT school_name, email, status, created_at FROM schools ORDER BY created_at DESC LIMIT 5");
    if($recentSchoolsStmt) $recentSchools = $recentSchoolsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Silently ignore if some tables are not yet present during early setup
}

$adminName = $_SESSION['admin_name'] ?? 'Super Admin';
?>
<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard - ShalaHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .sidebar-item { transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
        .sidebar-item:hover { background-color: rgba(255,255,255,0.15); transform: translateX(8px); border-left: 3px solid #60a5fa; }
        .sidebar-active { background-color: rgba(255,255,255,0.2); border-left: 3px solid #60a5fa; }
        
        .card-hover { transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.4s ease; border-left: 4px solid transparent; }
        .card-hover:hover { transform: translateY(-8px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); }
        
        .card-schools:hover { border-left-color: #3b82f6; } /* Blue */
        .card-subs:hover { border-left-color: #10b981; } /* Emerald */
        .card-rev:hover { border-left-color: #8b5cf6; } /* Purple */
        .card-tickets:hover { border-left-color: #f97316; } /* Orange */

        .glass-header { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255,255,255,0.3); }
        .gradient-text { background: linear-gradient(135deg, #4f46e5, #9333ea); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
            100% { transform: translateY(0px); }
        }
        .animate-float { animation: float 4s ease-in-out infinite; }
        .animate-pulse-slow { animation: pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-gray-800">

    <!-- Sidebar -->
    <aside class="w-64 bg-indigo-900 text-white flex flex-col shadow-2xl z-20 hidden md:flex">
        <div class="h-16 flex items-center justify-center border-b border-indigo-800">
            <h1 class="text-2xl font-bold tracking-wider"><i class="fa-solid fa-graduation-cap mr-2"></i>ShalaHub</h1>
        </div>
        <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
            <a href="dashboard.php" class="sidebar-item sidebar-active flex items-center px-4 py-3 bg-indigo-800 rounded-lg text-white font-medium shadow-md">
                <i class="fa-solid fa-chart-pie w-6"></i> Dashboard
            </a>
            <a href="Schools/index.php" class="sidebar-item flex items-center px-4 py-3 text-indigo-200 rounded-lg font-medium">
                <i class="fa-solid fa-school w-6"></i> Schools
            </a>
            <a href="subscriptions/index.php" class="sidebar-item flex items-center px-4 py-3 text-indigo-200 rounded-lg font-medium">
                <i class="fa-solid fa-credit-card w-6"></i> Subscriptions
            </a>
            <a href="plans/index.php" class="sidebar-item flex items-center px-4 py-3 text-indigo-200 rounded-lg font-medium">
                <i class="fa-solid fa-tags w-6"></i> Plans
            </a>
            <a href="support/index.php" class="sidebar-item flex items-center px-4 py-3 text-indigo-200 rounded-lg font-medium">
                <i class="fa-solid fa-headset w-6"></i> Support Tickets
            </a>
            <a href="settings/index.php" class="sidebar-item flex items-center px-4 py-3 text-indigo-200 rounded-lg font-medium">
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
                <h2 class="text-xl font-semibold text-gray-800 ml-4 md:ml-0">Dashboard Overview</h2>
            </div>
            <div class="flex items-center space-x-4">
                <button class="text-gray-400 hover:text-indigo-600 relative">
                    <i class="fa-solid fa-bell text-xl"></i>
                    <span class="absolute top-0 right-0 -mt-1 -mr-1 bg-red-500 text-white text-xs font-bold px-1.5 py-0.5 rounded-full">3</span>
                </button>
                <div class="relative">
                    <a href="controllers/AuthController.php?action=logout" class="text-gray-500 hover:text-red-600 font-medium text-sm flex items-center bg-gray-100 hover:bg-red-50 px-3 py-2 rounded-lg transition-colors">
                        <i class="fa-solid fa-right-from-bracket mr-2"></i> Logout
                    </a>
                </div>
            </div>
        </header>

        <!-- Main Dashboard Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
            
            <!-- Welcome Banner -->
            <div class="bg-gradient-to-r from-indigo-600 via-purple-600 to-indigo-700 rounded-3xl p-8 text-white mb-8 shadow-xl relative overflow-hidden">
                <!-- Decorative circles -->
                <div class="absolute top-0 right-0 -mt-10 -mr-10 w-40 h-40 bg-white opacity-10 rounded-full blur-2xl animate-pulse-slow"></div>
                <div class="absolute bottom-0 right-20 -mb-10 w-32 h-32 bg-purple-400 opacity-20 rounded-full blur-xl animate-float"></div>
                
                <div class="relative z-10 flex justify-between items-center">
                    <div>
                        <h3 class="text-3xl font-bold mb-2">Welcome back, <span class="text-indigo-200"><?php echo htmlspecialchars($adminName); ?>!</span> 👋</h3>
                        <p class="text-indigo-100 text-lg">Here is what's happening with your ShalaHub system today.</p>
                    </div>
                    <div class="hidden md:block animate-float">
                        <i class="fa-solid fa-rocket text-6xl text-white opacity-80"></i>
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                
                <!-- Card 1 -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 card-hover card-schools flex items-center justify-between group">
                    <div>
                        <p class="text-sm font-medium text-gray-500 mb-1 group-hover:text-blue-500 transition-colors">Total Schools</p>
                        <h4 class="text-3xl font-bold text-gray-800"><?php echo number_format($totalSchools); ?></h4>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-blue-50 flex items-center justify-center text-blue-500 text-2xl group-hover:bg-blue-500 group-hover:text-white transition-all duration-300 transform group-hover:rotate-12">
                        <i class="fa-solid fa-school"></i>
                    </div>
                </div>

                <!-- Card 2 -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 card-hover card-subs flex items-center justify-between group">
                    <div>
                        <p class="text-sm font-medium text-gray-500 mb-1 group-hover:text-emerald-500 transition-colors">Active Subscriptions</p>
                        <h4 class="text-3xl font-bold text-gray-800"><?php echo number_format($activeSubscriptions); ?></h4>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-emerald-50 flex items-center justify-center text-emerald-500 text-2xl group-hover:bg-emerald-500 group-hover:text-white transition-all duration-300 transform group-hover:-rotate-12">
                        <i class="fa-solid fa-check-circle"></i>
                    </div>
                </div>

                <!-- Card 3 -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 card-hover card-rev flex items-center justify-between group">
                    <div>
                        <p class="text-sm font-medium text-gray-500 mb-1 group-hover:text-purple-500 transition-colors">Total Revenue (₹)</p>
                        <h4 class="text-3xl font-bold text-gray-800">₹<?php echo number_format($totalRevenue, 2); ?></h4>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-purple-50 flex items-center justify-center text-purple-500 text-2xl group-hover:bg-purple-500 group-hover:text-white transition-all duration-300 transform group-hover:scale-110">
                        <i class="fa-solid fa-indian-rupee-sign"></i>
                    </div>
                </div>

                <!-- Card 4 -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 card-hover card-tickets flex items-center justify-between group">
                    <div>
                        <p class="text-sm font-medium text-gray-500 mb-1 group-hover:text-orange-500 transition-colors">Pending Tickets</p>
                        <h4 class="text-3xl font-bold text-gray-800"><?php echo number_format($pendingTickets); ?></h4>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-orange-50 flex items-center justify-center text-orange-500 text-2xl group-hover:bg-orange-500 group-hover:text-white transition-all duration-300 transform group-hover:rotate-12">
                        <i class="fa-solid fa-ticket"></i>
                    </div>
                </div>

            </div>

            <!-- Bottom Section (Charts & Tables) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Chart placeholder -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 lg:col-span-2">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-bold text-gray-800">Revenue Overview</h3>
                        <select class="bg-gray-50 border border-gray-200 text-gray-600 text-sm rounded-lg focus:ring-indigo-500 focus:border-indigo-500 block p-2">
                            <option>Last 6 Months</option>
                            <option>This Year</option>
                        </select>
                    </div>
                    <div class="h-64 flex items-center justify-center bg-gray-50 rounded-xl border border-dashed border-gray-200">
                        <p class="text-gray-400 font-medium"><i class="fa-solid fa-chart-line mr-2"></i>Chart will be rendered here</p>
                    </div>
                </div>

                <!-- Recent Schools Table -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-bold text-gray-800">Recent Schools</h3>
                        <a href="#" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">View All</a>
                    </div>
                    
                    <div class="overflow-hidden">
                        <?php if (count($recentSchools) > 0): ?>
                            <ul class="divide-y divide-gray-100">
                                <?php foreach ($recentSchools as $school): ?>
                                    <li class="py-3 flex items-center justify-between">
                                        <div class="flex items-center">
                                            <div class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold mr-3">
                                                <?php echo strtoupper(substr($school['school_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($school['school_name']); ?></p>
                                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($school['email']); ?></p>
                                            </div>
                                        </div>
                                        <div>
                                            <?php if ($school['status'] == 'active'): ?>
                                                <span class="px-2.5 py-1 bg-green-100 text-green-700 rounded-full text-xs font-semibold">Active</span>
                                            <?php else: ?>
                                                <span class="px-2.5 py-1 bg-gray-100 text-gray-600 rounded-full text-xs font-semibold">Inactive</span>
                                            <?php endif; ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div class="text-center py-6">
                                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <i class="fa-solid fa-school-flag text-gray-400 text-2xl"></i>
                                </div>
                                <p class="text-gray-500 text-sm">No schools registered yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

        </main>
    </div>

</body>
</html>
