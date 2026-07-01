<?php
$page = 'my-profile';
$pageTitle = 'My Profile - SchoolOS';
$topbarTitle = 'My Profile';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$executive_id = $_SESSION['office_executive_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$executive = null;
if ($conn && $executive_id) {
    try {
        $stmt = $conn->prepare("
            SELECT u.*, s.school_name 
            FROM users u
            JOIN schools s ON u.school_id = s.id
            WHERE u.id = :id AND u.role = 'office_executive' AND u.school_id = :sid
            LIMIT 1
        ");
        $stmt->bindParam(':id', $executive_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $executive = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Handle error silently
    }
}

if (!$executive) {
    echo "<main class='flex-1 p-6 bg-[#f8fafc]'><div class='bg-red-50 text-red-800 p-4 rounded-xl border border-red-200'>Error: Executive details not found.</div></main>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-[#f8fafc] p-6 lg:p-8">
    <div class="max-w-4xl mx-auto">
        
        <!-- Flash Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="mb-6 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-r-xl shadow-sm flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-emerald-500 text-lg"></i>
                    <p class="text-sm font-medium"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
                </div>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-xl shadow-sm flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-triangle-exclamation text-red-500 text-lg"></i>
                    <p class="text-sm font-medium"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Premium Profile Container -->
        <div class="bg-white rounded-3xl border border-slate-100 shadow-xl shadow-indigo-950/5 overflow-hidden">
            
            <!-- Cover Banner -->
            <div class="relative h-44 bg-gradient-to-r from-slate-900 to-indigo-950">
                <div class="absolute -top-24 -right-24 w-80 h-80 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>
            </div>
            
            <div class="px-6 lg:px-10 pb-10">
                <!-- Photo & Basic Info -->
                <div class="flex flex-col sm:flex-row items-center sm:items-end -mt-16 sm:-mt-20 mb-8 gap-6">
                    <div class="w-32 h-32 rounded-3xl border-4 border-white shadow-lg bg-white overflow-hidden flex items-center justify-center">
                        <?php if (!empty($executive['photo']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/schoolos/uploads/school_' . $school_id . '/profiles/' . $executive['photo'])): ?>
                            <img src="/schoolos/uploads/school_<?php echo $school_id; ?>/profiles/<?php echo htmlspecialchars($executive['photo']); ?>" alt="Profile Picture" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="w-full h-full bg-slate-50 flex flex-col items-center justify-center text-slate-400">
                                <i class="fa-solid fa-user text-4xl"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="text-center sm:text-left flex-1 pb-2">
                        <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                            <?php echo htmlspecialchars($executive['name']); ?>
                        </h2>
                        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-4 mt-2 text-sm text-slate-500 font-medium">
                            <span class="flex items-center gap-1.5 bg-indigo-50 text-indigo-700 px-3 py-1 rounded-full text-xs font-semibold">
                                <i class="fa-solid fa-briefcase text-[10px]"></i> <?php echo htmlspecialchars($executive['designation'] ?: 'Office Executive'); ?>
                            </span>
                            <span class="flex items-center gap-1.5">
                                <i class="fa-solid fa-id-card text-slate-400"></i> Emp ID: <span class="font-bold text-slate-800 font-mono"><?php echo htmlspecialchars($executive['employee_id'] ?: 'N/A'); ?></span>
                            </span>
                            <span class="flex items-center gap-1.5">
                                <i class="fa-solid fa-school text-slate-400"></i> <?php echo htmlspecialchars($executive['school_name']); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-wrap justify-center gap-3">
                        <a href="edit-profile.php" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-300 shadow-sm flex items-center gap-2">
                            <i class="fa-solid fa-user-pen"></i> Edit Profile
                        </a>
                        <a href="change-password.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-300 flex items-center gap-2">
                            <i class="fa-solid fa-key"></i> Change Password
                        </a>
                    </div>
                </div>

                <!-- Profile Info Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-8">
                    <!-- Contact Details Card -->
                    <div class="border border-slate-100 rounded-2xl p-6 bg-slate-50/50">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-5 flex items-center gap-2">
                            <i class="fa-solid fa-address-book text-slate-400 text-sm"></i> Contact Details
                        </h3>
                        <ul class="space-y-4">
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-envelope text-xs"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Email Address</p>
                                    <p class="text-slate-800 text-sm font-semibold truncate"><?php echo htmlspecialchars($executive['email']); ?></p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-phone text-xs"></i>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Mobile Number</p>
                                    <p class="text-slate-800 text-sm font-semibold"><?php echo htmlspecialchars($executive['mobile'] ?: 'Not Provided'); ?></p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-location-dot text-xs"></i>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Postal Address</p>
                                    <p class="text-slate-800 text-sm font-semibold leading-relaxed whitespace-pre-line"><?php echo htmlspecialchars($executive['address'] ?: 'Not Provided'); ?></p>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <!-- Work Details Card -->
                    <div class="border border-slate-100 rounded-2xl p-6 bg-slate-50/50 flex flex-col justify-between">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-5 flex items-center gap-2">
                                <i class="fa-solid fa-briefcase text-slate-400 text-sm"></i> Employment & System Details
                            </h3>
                            <div class="space-y-4">
                                <div class="flex items-center justify-between text-sm py-1 border-b border-slate-100">
                                    <span class="text-slate-500 font-medium">Designation</span>
                                    <span class="text-slate-800 font-bold"><?php echo htmlspecialchars($executive['designation'] ?: 'Office Executive'); ?></span>
                                </div>
                                <div class="flex items-center justify-between text-sm py-1 border-b border-slate-100">
                                    <span class="text-slate-500 font-medium">Employee Number</span>
                                    <span class="text-slate-800 font-bold"><?php echo htmlspecialchars($executive['employee_id'] ?: 'Not Assigned'); ?></span>
                                </div>
                                <div class="flex items-center justify-between text-sm py-1 border-b border-slate-100">
                                    <span class="text-slate-500 font-medium">Account Status</span>
                                    <span class="bg-emerald-100 text-emerald-800 px-2.5 py-0.5 rounded-full text-xs font-bold flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                                    </span>
                                </div>
                                <div class="flex items-center justify-between text-sm py-1">
                                    <span class="text-slate-500 font-medium">System Role</span>
                                    <span class="text-slate-800 font-semibold">Office Executive</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
