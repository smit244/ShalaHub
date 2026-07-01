<?php
$page = 'settings';
$pageTitle = 'General Settings - Schoolos';
$topbarTitle = 'School Settings';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$database = new Database();
$conn = $database->getConnection();

$school = null;
if ($conn && $school_id) {
    try {
        $stmt = $conn->prepare("SELECT * FROM schools WHERE id = :sid");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $school = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

if (!$school) {
    echo "<div class='p-6'>Error: School details not found.</div>";
    exit;
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">School Settings</h1>
            <p class="text-sm text-gray-500 mt-1">Manage your institution's general information and branding.</p>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Settings Navigation -->
        <div class="bg-white rounded-t-xl shadow-sm border border-gray-200 border-b-0 overflow-hidden">
            <div class="flex border-b border-gray-200">
                <a href="general.php" class="px-6 py-4 text-sm font-bold text-blue-600 border-b-2 border-blue-600 bg-blue-50/30 flex items-center">
                    <i class="fa-solid fa-building mr-2"></i> General Info
                </a>
                <a href="logo-settings.php" class="px-6 py-4 text-sm font-semibold text-gray-500 hover:text-gray-700 hover:bg-gray-50 transition-colors flex items-center">
                    <i class="fa-solid fa-image mr-2"></i> Branding & Logo
                </a>
            </div>
        </div>

        <!-- Settings Content -->
        <div class="bg-white rounded-b-xl shadow-sm border border-gray-200 border-t-0 p-8">
            <form action="save.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="setting_type" value="general">
                
                <h3 class="text-lg font-semibold text-gray-800 mb-6 border-b pb-2">Institution Details</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">School Name *</label>
                        <input type="text" name="school_name" value="<?php echo htmlspecialchars($school['school_name']); ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($school['email']); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($school['phone']); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Complete Address</label>
                        <textarea name="address" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($school['address']); ?></textarea>
                    </div>
                </div>

                <div class="flex items-center justify-end border-t pt-6">
                    <button type="submit" class="bg-blue-600 text-white px-8 py-2.5 rounded-lg font-bold hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-save mr-2"></i> Save General Info
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
