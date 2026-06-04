<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$ticket_id = $_GET['id'] ?? 0;
$database = new Database();
$conn = $database->getConnection();
$ticket = null;

try {
    $query = "SELECT st.*, sch.school_name, sch.email as school_email, sch.phone as school_phone
              FROM support_tickets st 
              LEFT JOIN schools sch ON st.school_id = sch.id 
              WHERE st.id = :id LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $ticket_id);
    $stmt->execute();
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$ticket) {
        $_SESSION['error'] = "Ticket not found.";
        header("Location: index.php");
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching ticket details.";
    header("Location: index.php");
    exit;
}

$adminName = $_SESSION['admin_name'] ?? 'Super Admin';
?>
<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Ticket - ShalaHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .sidebar-item { transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
        .sidebar-item:hover { background-color: rgba(255,255,255,0.15); transform: translateX(8px); border-left: 3px solid #60a5fa; }
        .sidebar-active { background-color: rgba(255,255,255,0.2); border-left: 3px solid #60a5fa; }
        .glass-header { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255,255,255,0.3); }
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
            <a href="../plans/index.php" class="sidebar-item flex items-center px-4 py-3 text-indigo-200 rounded-lg font-medium">
                <i class="fa-solid fa-tags w-6"></i> Plans
            </a>
            <a href="index.php" class="sidebar-item sidebar-active flex items-center px-4 py-3 bg-indigo-800 rounded-lg text-white font-medium shadow-md">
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
                <h2 class="text-xl font-semibold text-gray-800">Ticket Details</h2>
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
            <?php if(isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
                </div>
            <?php endif; ?>

            <div class="max-w-5xl mx-auto grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Ticket Content -->
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                        <div class="flex justify-between items-start mb-4">
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($ticket['subject']); ?></h3>
                            <?php if ($ticket['status'] == 'open'): ?>
                                <span class="px-3 py-1 rounded-full text-sm font-semibold bg-red-100 text-red-800 border border-red-200">OPEN</span>
                            <?php elseif ($ticket['status'] == 'pending'): ?>
                                <span class="px-3 py-1 rounded-full text-sm font-semibold bg-yellow-100 text-yellow-800 border border-yellow-200">PENDING</span>
                            <?php else: ?>
                                <span class="px-3 py-1 rounded-full text-sm font-semibold bg-green-100 text-green-800 border border-green-200">CLOSED</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="prose max-w-none text-gray-600 mb-6 bg-gray-50 p-4 rounded-lg border border-gray-100 whitespace-pre-wrap"><?php echo htmlspecialchars($ticket['description']); ?></div>
                    </div>
                </div>

                <!-- Ticket Sidebar/Actions -->
                <div class="space-y-6">
                    <!-- School Info -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                        <h4 class="text-sm font-bold text-gray-400 uppercase tracking-wider mb-4">School Details</h4>
                        <div class="flex items-center mb-4">
                            <div class="h-10 w-10 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-lg mr-3">
                                <?php echo strtoupper(substr($ticket['school_name'] ?? 'U', 0, 1)); ?>
                            </div>
                            <div>
                                <p class="font-bold text-gray-800"><?php echo htmlspecialchars($ticket['school_name'] ?? 'Unknown School'); ?></p>
                            </div>
                        </div>
                        <div class="space-y-2 text-sm text-gray-600">
                            <p><i class="fa-regular fa-envelope w-5"></i> <?php echo htmlspecialchars($ticket['school_email'] ?? 'N/A'); ?></p>
                            <p><i class="fa-solid fa-phone w-5"></i> <?php echo htmlspecialchars($ticket['school_phone'] ?? 'N/A'); ?></p>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                        <h4 class="text-sm font-bold text-gray-400 uppercase tracking-wider mb-4">Update Status</h4>
                        <form action="update_status.php" method="POST">
                            <input type="hidden" name="id" value="<?php echo $ticket['id']; ?>">
                            <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white mb-4">
                                <option value="open" <?php echo ($ticket['status'] == 'open') ? 'selected' : ''; ?>>Open</option>
                                <option value="pending" <?php echo ($ticket['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                <option value="closed" <?php echo ($ticket['status'] == 'closed') ? 'selected' : ''; ?>>Closed (Resolved)</option>
                            </select>
                            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg shadow transition-colors">
                                Save Status
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </main>
    </div>

</body>
</html>
