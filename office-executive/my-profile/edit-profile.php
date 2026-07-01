<?php
$page = 'my-profile';
$pageTitle = 'Edit Profile - SchoolOS';
$topbarTitle = 'Edit Profile';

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
    <div class="max-w-3xl mx-auto">

        <!-- Back Link -->
        <div class="mb-6">
            <a href="profile.php" class="inline-flex items-center text-slate-500 hover:text-indigo-600 transition-colors text-sm font-semibold gap-1.5">
                <i class="fa-solid fa-arrow-left-long"></i> Back to Profile
            </a>
        </div>

        <!-- Form Card -->
        <div class="bg-white rounded-3xl border border-slate-100 shadow-xl shadow-indigo-950/5 overflow-hidden">
            <div class="bg-gradient-to-r from-slate-900 to-indigo-950 px-6 lg:px-8 py-5">
                <h3 class="text-lg font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-user-pen"></i> Edit Profile Settings
                </h3>
                <p class="text-indigo-200/80 text-xs mt-1">Keep your office executive details up-to-date.</p>
            </div>

            <form action="update-profile.php" method="POST" enctype="multipart/form-data" class="p-6 lg:p-8 space-y-6">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="action" value="update_profile">

                <!-- Profile Picture Upload Block -->
                <div class="flex flex-col sm:flex-row items-center gap-6 pb-6 border-b border-slate-100">
                    <div class="w-24 h-24 rounded-2xl bg-slate-100 overflow-hidden shrink-0 border border-slate-200/80 flex items-center justify-center">
                        <?php if (!empty($executive['photo']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/schoolos/uploads/school_' . $school_id . '/profiles/' . $executive['photo'])): ?>
                            <img id="photo-preview" src="/schoolos/uploads/school_<?php echo $school_id; ?>/profiles/<?php echo htmlspecialchars($executive['photo']); ?>" alt="Current Avatar" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div id="photo-placeholder" class="w-full h-full bg-gradient-to-br from-indigo-50 to-indigo-100/50 flex flex-col items-center justify-center text-indigo-400">
                                <i class="fa-solid fa-user text-3xl"></i>
                            </div>
                            <img id="photo-preview" src="#" alt="Preview" class="w-full h-full object-cover hidden">
                        <?php endif; ?>
                    </div>
                    
                    <div class="flex-1 text-center sm:text-left">
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">Profile Photo</label>
                        <input type="file" name="photo" id="photo-input" accept="image/*" class="hidden" onchange="previewImage(this)">
                        <button type="button" onclick="document.getElementById('photo-input').click()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl text-xs transition-colors shadow-sm inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-cloud-arrow-up"></i> Choose New Photo
                        </button>
                        <p class="text-[10px] text-slate-400 mt-2">Supports JPG, PNG, GIF or WebP. Max size: 2MB.</p>
                    </div>
                </div>

                <!-- Fields Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Full Name -->
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-2">Full Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($executive['name'] ?? ''); ?>" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-slate-800 font-semibold text-sm transition-all">
                    </div>

                    <!-- Mobile Number -->
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-2">Mobile Number</label>
                        <input type="text" name="mobile" value="<?php echo htmlspecialchars($executive['mobile'] ?? ''); ?>" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-slate-800 font-semibold text-sm transition-all" placeholder="Enter mobile number">
                    </div>

                    <!-- Employee ID (Read-only) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wide mb-2">Employee ID</label>
                        <input type="text" value="<?php echo htmlspecialchars($executive['employee_id'] ?: 'N/A'); ?>" disabled class="w-full px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-xl text-slate-500 text-sm font-semibold cursor-not-allowed">
                    </div>

                    <!-- Designation (Read-only) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wide mb-2">Designation</label>
                        <input type="text" value="<?php echo htmlspecialchars($executive['designation'] ?: 'Office Executive'); ?>" disabled class="w-full px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-xl text-slate-500 text-sm font-semibold cursor-not-allowed">
                    </div>

                    <!-- Address -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-2">Postal Address</label>
                        <textarea name="address" rows="3" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-slate-800 font-semibold text-sm transition-all" placeholder="Enter address"><?php echo htmlspecialchars($executive['address'] ?? ''); ?></textarea>
                    </div>
                </div>

                <!-- Actions -->
                <div class="mt-8 pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="profile.php" class="px-5 py-2.5 border border-slate-200 hover:bg-slate-50 text-slate-600 font-semibold rounded-xl text-sm transition-all">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl text-sm shadow-md shadow-indigo-600/10 hover:shadow-indigo-600/20 transition-all flex items-center gap-1.5">
                        <i class="fa-solid fa-floppy-disk"></i> Save Profile Settings
                    </button>
                </div>
            </form>
        </div>

    </div>
</main>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('photo-preview');
            const placeholder = document.getElementById('photo-placeholder');
            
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
