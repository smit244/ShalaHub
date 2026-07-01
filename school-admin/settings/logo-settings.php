<?php
$page = 'settings';
$pageTitle = 'Logo Settings - Schoolos';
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
        $stmt = $conn->prepare("SELECT logo FROM schools WHERE id = :sid");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $school = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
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
                <a href="general.php" class="px-6 py-4 text-sm font-semibold text-gray-500 hover:text-gray-700 hover:bg-gray-50 transition-colors flex items-center">
                    <i class="fa-solid fa-building mr-2"></i> General Info
                </a>
                <a href="logo-settings.php" class="px-6 py-4 text-sm font-bold text-blue-600 border-b-2 border-blue-600 bg-blue-50/30 flex items-center">
                    <i class="fa-solid fa-image mr-2"></i> Branding & Logo
                </a>
            </div>
        </div>

        <!-- Settings Content -->
        <div class="bg-white rounded-b-xl shadow-sm border border-gray-200 border-t-0 p-8">
            <form action="save.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="setting_type" value="logo">
                
                <h3 class="text-lg font-semibold text-gray-800 mb-6 border-b pb-2">School Logo</h3>
                
                <div class="mb-8 p-6 bg-gray-50 border border-gray-200 rounded-lg flex flex-col items-center">
                    <div class="w-40 h-40 rounded-lg border-2 border-dashed border-gray-300 bg-white mb-6 flex items-center justify-center overflow-hidden p-2 shadow-inner">
                        <?php if (!empty($school['logo'])): ?>
                            <img id="logo-preview" src="../../uploads/logos/<?php echo htmlspecialchars($school['logo']); ?>" class="w-full h-full object-contain">
                        <?php else: ?>
                            <img id="logo-preview" src="" class="w-full h-full object-contain hidden">
                            <div id="logo-placeholder" class="text-gray-400 flex flex-col items-center">
                                <i class="fa-solid fa-cloud-arrow-up text-3xl mb-2"></i>
                                <span class="text-xs font-medium uppercase">No Logo Uploaded</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="w-full max-w-sm text-center">
                        <label class="block w-full">
                            <span class="sr-only">Choose profile photo</span>
                            <input type="file" name="logo" required accept="image/png, image/jpeg, image/jpg" onchange="previewImage(this)" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-6 file:rounded-full file:border-0 file:text-sm file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                        </label>
                        <p class="text-xs text-gray-500 mt-3">
                            <i class="fa-solid fa-circle-info text-blue-500 mr-1"></i> Recommended size: 250x250px. Max size: 2MB.<br>Formats: PNG (transparent preferred), JPG.
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end border-t pt-6">
                    <button type="submit" class="bg-blue-600 text-white px-8 py-2.5 rounded-lg font-bold hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-upload mr-2"></i> Upload & Save Logo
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
