<?php
session_start();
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

    if (empty($school_name) || empty($school_code)) {
        $_SESSION['error'] = "School Name and Code are required.";
        header("Location: edit.php?id=$id");
        exit;
    }

    try {
        $updateQuery = "UPDATE schools SET school_name = :name, school_code = :code, phone = :phone, address = :address, status = :status WHERE id = :id";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bindParam(':name', $school_name);
        $stmt->bindParam(':code', $school_code);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':status', $status);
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

$adminName = $_SESSION['admin_name'] ?? 'Super Admin';
?>
<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit School - ShalaHub</title>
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
            <a href="index.php" class="sidebar-item sidebar-active flex items-center px-4 py-3 bg-indigo-800 rounded-lg text-white font-medium shadow-md">
                <i class="fa-solid fa-school w-6"></i> Schools
            </a>
            <a href="../subscriptions/index.php" class="sidebar-item flex items-center px-4 py-3 text-indigo-200 rounded-lg font-medium">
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
        <!-- Top Header -->
        <header class="h-16 glass-header border-b border-gray-200 flex items-center justify-between px-6 z-10">
            <div class="flex items-center">
                <a href="index.php" class="text-gray-500 hover:text-indigo-600 mr-4"><i class="fa-solid fa-arrow-left"></i></a>
                <h2 class="text-xl font-semibold text-gray-800">Edit School</h2>
            </div>
            <div class="flex items-center">
                <a href="../controllers/AuthController.php?action=logout" class="text-gray-500 hover:text-red-600 font-medium text-sm flex items-center bg-gray-100 hover:bg-red-50 px-3 py-2 rounded-lg transition-colors">
                    <i class="fa-solid fa-right-from-bracket mr-2"></i> Logout
                </a>
            </div>
        </header>

        <!-- Main Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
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
                            <input type="text" name="school_code" value="<?php echo htmlspecialchars($school['school_code']); ?>" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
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
    </div>

</body>
</html>
