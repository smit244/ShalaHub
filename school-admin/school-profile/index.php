<?php
$page = 'school-profile';
$pageTitle = 'School Profile - Schoolos';
$topbarTitle = 'School Profile';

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
    <div class="max-w-4xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">School Profile</h1>
            <p class="text-sm text-gray-500 mt-1">View and manage your institution's details.</p>
        </div>
        <div class="mt-4 md:mt-0 flex gap-3">
            <a href="edit.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-pen-to-square mr-2"></i> Edit Profile
            </a>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden relative">
        <!-- Cover Banner -->
        <div class="h-32 bg-gradient-to-r from-blue-700 to-indigo-800"></div>
        
        <div class="px-8 pb-8">
            <!-- Logo & Header -->
            <div class="flex flex-col sm:flex-row items-center sm:items-end -mt-12 sm:-mt-16 mb-8 gap-6">
                <div class="w-32 h-32 rounded-xl border-4 border-white shadow-md bg-white flex items-center justify-center overflow-hidden">
                    <?php if (!empty($school['logo'])): ?>
                        <img src="../../uploads/logos/<?php echo htmlspecialchars($school['logo']); ?>" alt="School Logo" class="w-full h-full object-contain">
                    <?php else: ?>
                        <div class="w-full h-full bg-blue-50 flex flex-col items-center justify-center text-blue-300">
                            <i class="fa-solid fa-school text-4xl mb-1"></i>
                            <span class="text-xs font-semibold uppercase">No Logo</span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="text-center sm:text-left flex-1 pb-2">
                    <h2 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($school['school_name']); ?></h2>
                    <p class="text-gray-500 font-medium flex items-center justify-center sm:justify-start gap-2 mt-1">
                        <i class="fa-solid fa-fingerprint text-gray-400"></i> School Code: <span class="text-gray-800 font-bold font-mono"><?php echo htmlspecialchars($school['school_code']); ?></span>
                    </p>
                </div>
            </div>

            <!-- Details Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                
                <!-- Contact Info -->
                <div class="border border-gray-100 rounded-lg p-6 bg-gray-50/50">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-4 flex items-center">
                        <i class="fa-solid fa-address-book mr-2 text-gray-400"></i> Contact Information
                    </h3>
                    
                    <ul class="space-y-4">
                        <li class="flex items-start">
                            <div class="w-8 h-8 rounded bg-blue-100 text-blue-600 flex items-center justify-center shrink-0 mr-3">
                                <i class="fa-solid fa-envelope text-sm"></i>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-gray-500 uppercase">Email Address</p>
                                <p class="text-gray-900 font-medium"><?php echo htmlspecialchars($school['email'] ?: 'Not Provided'); ?></p>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <div class="w-8 h-8 rounded bg-green-100 text-green-600 flex items-center justify-center shrink-0 mr-3">
                                <i class="fa-solid fa-phone text-sm"></i>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-gray-500 uppercase">Phone Number</p>
                                <p class="text-gray-900 font-medium"><?php echo htmlspecialchars($school['phone'] ?: 'Not Provided'); ?></p>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <div class="w-8 h-8 rounded bg-orange-100 text-orange-600 flex items-center justify-center shrink-0 mr-3">
                                <i class="fa-solid fa-location-dot text-sm"></i>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-gray-500 uppercase">School Address</p>
                                <p class="text-gray-900 font-medium leading-relaxed"><?php echo nl2br(htmlspecialchars($school['address'] ?: 'Not Provided')); ?></p>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- System Info -->
                <div class="border border-gray-100 rounded-lg p-6 bg-gray-50/50">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-4 flex items-center">
                        <i class="fa-solid fa-server mr-2 text-gray-400"></i> System Information
                    </h3>
                    
                    <ul class="space-y-4">
                        <li class="flex items-center justify-between border-b border-gray-200 pb-3">
                            <span class="text-gray-600 font-medium text-sm">Account Status</span>
                            <?php if ($school['status'] == 'active'): ?>
                                <span class="bg-green-100 text-green-700 px-2.5 py-1 rounded-full text-xs font-bold flex items-center"><div class="w-1.5 h-1.5 rounded-full bg-green-500 mr-1.5"></div> Active</span>
                            <?php else: ?>
                                <span class="bg-red-100 text-red-700 px-2.5 py-1 rounded-full text-xs font-bold flex items-center"><div class="w-1.5 h-1.5 rounded-full bg-red-500 mr-1.5"></div> Inactive</span>
                            <?php endif; ?>
                        </li>
                        <li class="flex items-center justify-between border-b border-gray-200 pb-3">
                            <span class="text-gray-600 font-medium text-sm">Registered On</span>
                            <span class="text-gray-900 font-bold text-sm"><?php echo date('d M, Y', strtotime($school['created_at'])); ?></span>
                        </li>
                        <li class="flex items-center justify-between border-b border-gray-200 pb-3">
                            <span class="text-gray-600 font-medium text-sm">System ID</span>
                            <span class="text-gray-500 font-mono text-sm bg-gray-200 px-2 rounded">#<?php echo str_pad($school['id'], 4, '0', STR_PAD_LEFT); ?></span>
                        </li>
                    </ul>
                </div>
                
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
