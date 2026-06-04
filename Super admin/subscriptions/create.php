<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Fetch schools for dropdown
$schools = [];
try {
    $stmt = $conn->query("SELECT id, school_name FROM schools WHERE status = 'active' ORDER BY school_name ASC");
    if($stmt) $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {}

$adminName = $_SESSION['admin_name'] ?? 'Super Admin';
?>
<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Subscription - ShalaHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .sidebar-item { transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
        .sidebar-item:hover { background-color: rgba(255,255,255,0.15); transform: translateX(8px); border-left: 3px solid #60a5fa; }
        .sidebar-active { background-color: rgba(255,255,255,0.2); border-left: 3px solid #60a5fa; }
        .glass-header { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255,255,255,0.3); }
        .form-input { transition: all 0.3s ease; }
        .form-input:focus { transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.1); }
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
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col h-screen overflow-hidden relative">
        <header class="h-16 glass-header border-b border-gray-200 flex items-center justify-between px-6 z-10">
            <div class="flex items-center">
                <a href="index.php" class="text-gray-500 hover:text-indigo-600 mr-4"><i class="fa-solid fa-arrow-left"></i></a>
                <h2 class="text-xl font-semibold text-gray-800">Add Subscription</h2>
            </div>
            <div class="flex items-center">
                <a href="../controllers/AuthController.php?action=logout" class="text-gray-500 hover:text-red-600 font-medium text-sm flex items-center bg-gray-100 hover:bg-red-50 px-3 py-2 rounded-lg transition-colors">
                    <i class="fa-solid fa-right-from-bracket mr-2"></i> Logout
                </a>
            </div>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
            <?php if(isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                </div>
            <?php endif; ?>

            <div class="max-w-4xl mx-auto bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="bg-emerald-600 px-6 py-4">
                    <h3 class="text-lg font-bold text-white"><i class="fa-solid fa-file-invoice mr-2"></i>New Subscription Details</h3>
                </div>
                
                <form action="save.php" method="POST" class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        <!-- Select School -->
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Select School <span class="text-red-500">*</span></label>
                            <select name="school_id" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none bg-white">
                                <option value="">-- Choose a School --</option>
                                <?php foreach($schools as $sch): ?>
                                    <option value="<?php echo $sch['id']; ?>"><?php echo htmlspecialchars($sch['school_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Plan Name -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Plan Name <span class="text-red-500">*</span></label>
                            <select name="plan_name" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none bg-white">
                                <option value="Basic Plan">Basic Plan</option>
                                <option value="Pro Plan">Pro Plan</option>
                                <option value="Enterprise Plan">Enterprise Plan</option>
                            </select>
                        </div>

                        <!-- Amount -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Amount (₹) <span class="text-red-500">*</span></label>
                            <input type="number" step="0.01" name="amount" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none" placeholder="e.g. 5000">
                        </div>

                        <!-- Start Date -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Start Date <span class="text-red-500">*</span></label>
                            <input type="date" name="start_date" value="<?php echo date('Y-m-d'); ?>" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none">
                        </div>

                        <!-- End Date -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">End Date <span class="text-red-500">*</span></label>
                            <input type="date" name="end_date" value="<?php echo date('Y-m-d', strtotime('+1 year')); ?>" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none">
                        </div>

                    </div>

                    <div class="mt-8 flex justify-end space-x-4 border-t border-gray-100 pt-6">
                        <a href="index.php" class="px-6 py-2 border border-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-50 transition-colors">Cancel</a>
                        <button type="submit" class="px-6 py-2 bg-emerald-600 text-white font-semibold rounded-lg hover:bg-emerald-700 shadow-md transition-colors flex items-center">
                            <i class="fa-solid fa-floppy-disk mr-2"></i> Create Subscription
                        </button>
                    </div>
                </form>
            </div>

        </main>
    </div>

</body>
</html>
