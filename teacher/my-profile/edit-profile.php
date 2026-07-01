<?php
$page = 'my-profile';
$pageTitle = 'Edit Profile - SchoolOS';
$topbarTitle = 'Edit Profile';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$teacher_id = $_SESSION['teacher_id'] ?? 0;
$user_id = $_SESSION['user_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$teacher = null;
if ($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT t.*, u.photo 
            FROM teachers t
            JOIN users u ON t.email = u.email
            WHERE t.id = :tid AND t.school_id = :sid 
            LIMIT 1
        ");
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Handle error silently
    }
}

if (!$teacher) {
    echo "<main class='flex-1 p-6 bg-[#f8fafc]'><div class='bg-red-50 text-red-800 p-4 rounded-xl border border-red-200'>Error: Teacher details not found.</div></main>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-[#f8fafc] p-6 lg:p-8">
    <div class="max-w-3xl mx-auto">

        <!-- Back Link -->
        <div class="mb-6">
            <a href="index.php" class="inline-flex items-center text-slate-500 hover:text-indigo-600 transition-colors text-sm font-semibold gap-1.5">
                <i class="fa-solid fa-arrow-left-long"></i> Back to Profile
            </a>
        </div>

        <!-- Form Card -->
        <div class="bg-white rounded-3xl border border-slate-100 shadow-xl shadow-indigo-950/5 overflow-hidden">
            <div class="bg-gradient-to-r from-indigo-900 to-indigo-950 px-6 lg:px-8 py-5">
                <h3 class="text-lg font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-user-pen"></i> Edit Personal Profile
                </h3>
                <p class="text-indigo-200/80 text-xs mt-1">Modify your contact details, profile picture, and qualifications.</p>
            </div>

            <form action="update-profile.php" method="POST" enctype="multipart/form-data" class="p-6 lg:p-8 space-y-6">
                <!-- CSRF and Form actions -->
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="action" value="update_profile">

                <!-- Profile Picture Upload Block -->
                <div class="flex flex-col sm:flex-row items-center gap-6 pb-6 border-b border-slate-100">
                    <div class="w-24 h-24 rounded-2xl bg-slate-100 overflow-hidden shrink-0 border border-slate-200/80 flex items-center justify-center">
                        <?php if (!empty($teacher['photo']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/schoolos/uploads/school_' . $school_id . '/profiles/' . $teacher['photo'])): ?>
                            <img id="photo-preview" src="/schoolos/uploads/school_<?php echo $school_id; ?>/profiles/<?php echo htmlspecialchars($teacher['photo']); ?>" alt="Current Avatar" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div id="photo-placeholder" class="w-full h-full bg-gradient-to-br from-indigo-50 to-indigo-100/50 flex flex-col items-center justify-center text-indigo-400">
                                <i class="fa-solid fa-user-tie text-3xl"></i>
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
                    <!-- First Name -->
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-2">First Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="first_name" value="<?php echo htmlspecialchars($teacher['first_name'] ?? ''); ?>" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-slate-800 font-semibold text-sm transition-all">
                    </div>

                    <!-- Last Name -->
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-2">Last Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="last_name" value="<?php echo htmlspecialchars($teacher['last_name'] ?? ''); ?>" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-slate-800 font-semibold text-sm transition-all">
                    </div>

                    <!-- Mobile Number -->
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-2">Mobile Number</label>
                        <input type="text" name="mobile" value="<?php echo htmlspecialchars($teacher['mobile'] ?? ''); ?>" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-slate-800 font-semibold text-sm transition-all" placeholder="Enter mobile number">
                    </div>

                    <!-- Qualifications -->
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-2">Qualifications</label>
                        <input type="text" name="qualifications" value="<?php echo htmlspecialchars($teacher['qualifications'] ?? ''); ?>" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-slate-800 font-semibold text-sm transition-all" placeholder="e.g., M.Sc in Mathematics, B.Ed">
                    </div>

                    <!-- Gender -->
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-2">Gender</label>
                        <select name="gender" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-slate-800 font-semibold text-sm transition-all">
                            <option value="">Select Gender</option>
                            <option value="male" <?php echo (strtolower($teacher['gender'] ?? '') === 'male') ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo (strtolower($teacher['gender'] ?? '') === 'female') ? 'selected' : ''; ?>>Female</option>
                            <option value="other" <?php echo (strtolower($teacher['gender'] ?? '') === 'other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>

                    <!-- Date of Birth -->
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-2">Date of Birth</label>
                        <input type="date" name="dob" value="<?php echo htmlspecialchars($teacher['dob'] ?? ''); ?>" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-slate-800 font-semibold text-sm transition-all">
                    </div>

                    <!-- Address -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-2">Address</label>
                        <textarea name="address" rows="3" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-slate-800 font-semibold text-sm transition-all" placeholder="Enter postal address"><?php echo htmlspecialchars($teacher['address'] ?? ''); ?></textarea>
                    </div>
                </div>

                <!-- Actions -->
                <div class="mt-8 pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="index.php" class="px-5 py-2.5 border border-slate-200 hover:bg-slate-50 text-slate-600 font-semibold rounded-xl text-sm transition-all">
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
