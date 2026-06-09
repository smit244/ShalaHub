<?php
$page = 'school-profile';
$pageTitle = 'Edit School Profile - Shalahub';
$topbarTitle = 'Edit School Profile';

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
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="index.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Profile</a>
                <h1 class="text-2xl font-bold text-gray-900">Edit School Profile</h1>
            </div>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <form action="update.php" method="POST" enctype="multipart/form-data" class="p-8">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                
                <h3 class="text-lg font-semibold text-gray-800 mb-6 border-b pb-2"><i class="fa-solid fa-school text-blue-500 mr-2"></i> General Information</h3>
                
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

                <h3 class="text-lg font-semibold text-gray-800 mb-6 border-b pb-2"><i class="fa-solid fa-image text-blue-500 mr-2"></i> Branding</h3>
                
                <div class="mb-8 flex items-start gap-6">
                    <div class="w-24 h-24 rounded border-2 border-gray-200 overflow-hidden bg-gray-50 flex-shrink-0">
                        <?php if (!empty($school['logo'])): ?>
                            <img id="logo-preview" src="../../uploads/logos/<?php echo htmlspecialchars($school['logo']); ?>" class="w-full h-full object-contain">
                        <?php else: ?>
                            <img id="logo-preview" src="" class="w-full h-full object-contain hidden">
                            <div id="logo-placeholder" class="w-full h-full flex items-center justify-center text-gray-400 text-xs text-center p-2">No Logo</div>
                        <?php endif; ?>
                    </div>
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-gray-700 mb-1">School Logo</label>
                        <input type="file" name="logo" accept="image/png, image/jpeg, image/jpg" onchange="previewImage(this)" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-sm focus:outline-none file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <p class="text-xs text-gray-500 mt-2">Recommended size: 250x250 pixels. PNG or JPG format. Max size: 2MB.</p>
                    </div>
                </div>

                <div class="flex items-center justify-end border-t pt-6">
                    <a href="index.php" class="bg-white border border-gray-300 text-gray-700 px-6 py-2.5 rounded-lg font-medium hover:bg-gray-50 transition-colors mr-3">Cancel</a>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-save mr-2"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('logo-preview').src = e.target.result;
            document.getElementById('logo-preview').classList.remove('hidden');
            let ph = document.getElementById('logo-placeholder');
            if(ph) ph.style.display = 'none';
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
