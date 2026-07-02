<?php
$page = 'profile';
$pageTitle = 'My Profile - SchoolOS';
$topbarTitle = 'My Profile';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$admin_id = $_SESSION['school_admin_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$admin = null;
if ($conn && $admin_id) {
    try {
        $stmt = $conn->prepare("
            SELECT u.*, s.school_name 
            FROM users u
            JOIN schools s ON u.school_id = s.id
            WHERE u.id = :id AND u.role = 'school_admin' AND u.school_id = :sid
            LIMIT 1
        ");
        $stmt->bindParam(':id', $admin_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Handle error silently
    }
}

if (!$admin) {
    echo "<main class='flex-1 p-6 bg-[var(--bg-app)]'><div class='bg-red-50 text-red-800 p-4 rounded-xl border border-red-200'>Error: Admin details not found.</div></main>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-[var(--bg-app)] p-6 lg:p-8">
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
        <div class="panel border-0 overflow-hidden">
            
            <!-- Cover Banner -->
            <div class="relative h-44 bg-gradient-to-r from-blue-900 to-indigo-950">
                <div class="absolute -top-24 -right-24 w-80 h-80 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>
            </div>
            
            <div class="px-6 lg:px-10 pb-10">
                <!-- Photo & Basic Info -->
                <div class="relative z-10 flex flex-col sm:flex-row items-center sm:items-start mb-8 gap-6 pt-2">
                    <div class="-mt-16 sm:-mt-20 w-32 h-32 shrink-0 rounded-3xl border-4 border-[var(--bg-panel)] shadow-lg bg-[var(--bg-panel)] overflow-hidden flex items-center justify-center">
                        <?php if (!empty($admin['photo']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/schoolos/uploads/school_' . $school_id . '/profiles/' . $admin['photo'])): ?>
                            <img src="/schoolos/uploads/school_<?php echo $school_id; ?>/profiles/<?php echo htmlspecialchars($admin['photo']); ?>" alt="Profile Picture" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="w-full h-full bg-blue-50 flex flex-col items-center justify-center text-blue-400">
                                <i class="fa-solid fa-user-shield text-4xl"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="text-center sm:text-left flex-1 mt-2 sm:mt-0">
                        <h2 class="text-2xl font-extrabold text-[var(--text-main)] tracking-tight">
                            <?php echo htmlspecialchars($admin['name']); ?>
                        </h2>
                        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-4 mt-2 text-sm text-[var(--text-muted)] font-medium">
                            <span class="flex items-center gap-1.5 bg-blue-50 text-blue-700 px-3 py-1 rounded-full text-xs font-semibold">
                                <i class="fa-solid fa-user-tie text-[10px]"></i> Principal
                            </span>
                            <span class="flex items-center gap-1.5">
                                <i class="fa-solid fa-school text-[var(--text-muted)]"></i> <?php echo htmlspecialchars($admin['school_name']); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-wrap justify-center gap-3">
                        <button onclick="toggleEditModal(true)" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-300 shadow-sm flex items-center gap-2">
                            <i class="fa-solid fa-user-pen"></i> Edit Profile
                        </button>
                        <a href="change-password.php" class="bg-[var(--border-color)] hover:bg-[var(--bg-app)] text-[var(--text-main)] text-[var(--text-main)] px-5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-300 flex items-center gap-2">
                            <i class="fa-solid fa-key"></i> Change Password
                        </a>
                    </div>
                </div>

                <!-- Profile Info Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-8">
                    <!-- Contact Details Card -->
                    <div class="border border-[var(--border-color)] rounded-2xl p-6 bg-[var(--bg-app)]">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--text-muted)] mb-5 flex items-center gap-2">
                            <i class="fa-solid fa-address-book text-[var(--text-muted)] text-sm"></i> Contact Details
                        </h3>
                        <ul class="space-y-4">
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-envelope text-xs"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wide">Email Address</p>
                                    <p class="text-[var(--text-main)] text-sm font-semibold truncate"><?php echo htmlspecialchars($admin['email']); ?></p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-phone text-xs"></i>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wide">Mobile Number</p>
                                    <p class="text-[var(--text-main)] text-sm font-semibold"><?php echo htmlspecialchars($admin['mobile'] ?: 'Not Provided'); ?></p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-location-dot text-xs"></i>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wide">Postal Address</p>
                                    <p class="text-[var(--text-main)] text-sm font-semibold leading-relaxed whitespace-pre-line"><?php echo htmlspecialchars($admin['address'] ?: 'Not Provided'); ?></p>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <!-- System Information Card -->
                    <div class="border border-[var(--border-color)] rounded-2xl p-6 bg-[var(--bg-app)] flex flex-col justify-between">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--text-muted)] mb-5 flex items-center gap-2">
                                <i class="fa-solid fa-server text-[var(--text-muted)] text-sm"></i> System details
                            </h3>
                            <div class="space-y-4">
                                <div class="flex items-center justify-between text-sm py-1 border-b border-[var(--border-color)]">
                                    <span class="text-[var(--text-muted)] font-medium">Account Status</span>
                                    <span class="bg-emerald-100 text-emerald-800 px-2.5 py-0.5 rounded-full text-xs font-bold flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                                    </span>
                                </div>
                                <div class="flex items-center justify-between text-sm py-1 border-b border-[var(--border-color)]">
                                    <span class="text-[var(--text-muted)] font-medium">Registered On</span>
                                    <span class="text-[var(--text-main)] font-semibold"><?php echo date('d M, Y', strtotime($admin['created_at'])); ?></span>
                                </div>
                                <div class="flex items-center justify-between text-sm py-1">
                                    <span class="text-[var(--text-muted)] font-medium">Principal ID</span>
                                    <span class="text-[var(--text-muted)] font-mono text-xs bg-[var(--border-color)] px-2 py-0.5 rounded">#<?php echo str_pad($admin['id'], 4, '0', STR_PAD_LEFT); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
</main>

<!-- Edit Profile Modal (Tailwind CSS Modal) -->
<div id="editModal" class="fixed inset-0 z-50 overflow-y-auto hidden">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <!-- Overlay -->
        <div class="fixed inset-0 transition-opacity bg-slate-900/40" onclick="toggleEditModal(false)"></div>
        <!-- Modal Centerer -->
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
        <!-- Modal Card -->
        <div class="inline-block align-bottom bg-[var(--bg-panel)] rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-[var(--border-color)]">
            <div class="bg-gradient-to-r from-blue-900 to-indigo-950 px-6 py-4">
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-user-pen"></i> Edit Profile Settings
                </h3>
            </div>
            
            <form action="update-profile.php" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="action" value="update_profile">

                <!-- Profile Photo Preview -->
                <div class="flex items-center gap-4 pb-4 border-b border-[var(--border-color)]">
                    <div class="w-16 h-16 rounded-2xl bg-[var(--bg-app)] overflow-hidden flex items-center justify-center border border-slate-200">
                        <?php if (!empty($admin['photo']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/schoolos/uploads/school_' . $school_id . '/profiles/' . $admin['photo'])): ?>
                            <img id="modal-photo-preview" src="/schoolos/uploads/school_<?php echo $school_id; ?>/profiles/<?php echo htmlspecialchars($admin['photo']); ?>" alt="Preview" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div id="modal-photo-placeholder" class="text-blue-500 font-bold"><i class="fa-solid fa-user-shield text-xl"></i></div>
                            <img id="modal-photo-preview" src="#" alt="Preview" class="w-full h-full object-cover hidden">
                        <?php endif; ?>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[var(--text-main)]">Change Photo</label>
                        <input type="file" name="photo" id="modal-photo-input" accept="image/*" class="hidden" onchange="previewModalImage(this)">
                        <button type="button" onclick="document.getElementById('modal-photo-input').click()" class="mt-1 px-3 py-1.5 bg-[var(--border-color)] hover:bg-[var(--bg-app)] text-[var(--text-main)] text-[var(--text-main)] font-semibold rounded-lg text-xs transition-colors shadow-sm inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-cloud-arrow-up"></i> Upload
                        </button>
                    </div>
                </div>

                <!-- Full Name -->
                <div>
                    <label class="block text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide mb-1.5">Full Name</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($admin['name'] ?? ''); ?>" required class="w-full px-3.5 py-2 bg-[var(--bg-app)] border border-[var(--border-color)] rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none text-[var(--text-main)] font-semibold text-sm transition-all">
                </div>

                <!-- Mobile -->
                <div>
                    <label class="block text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide mb-1.5">Mobile Number</label>
                    <input type="text" name="mobile" value="<?php echo htmlspecialchars($admin['mobile'] ?? ''); ?>" class="w-full px-3.5 py-2 bg-[var(--bg-app)] border border-[var(--border-color)] rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none text-[var(--text-main)] font-semibold text-sm transition-all">
                </div>

                <!-- Address -->
                <div>
                    <label class="block text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide mb-1.5">Postal Address</label>
                    <textarea name="address" rows="3" class="w-full px-3.5 py-2 bg-[var(--bg-app)] border border-[var(--border-color)] rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none text-[var(--text-main)] font-semibold text-sm transition-all"><?php echo htmlspecialchars($admin['address'] ?? ''); ?></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-4 border-t border-[var(--border-color)]">
                    <button type="button" onclick="toggleEditModal(false)" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-[var(--text-main)] font-semibold rounded-xl text-xs transition-all">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl text-xs transition-all shadow-md">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleEditModal(show) {
    const modal = document.getElementById('editModal');
    if (show) {
        modal.classList.remove('hidden');
    } else {
        modal.classList.add('hidden');
    }
}

function previewModalImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('modal-photo-preview');
            const placeholder = document.getElementById('modal-photo-placeholder');
            
            preview.src = e.target.result;
            preview.classList.remove('hidden');
            if (placeholder) {
                placeholder.classList.add('hidden');
            }
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
