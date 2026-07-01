<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$message = '';
$error = '';

$database = new Database();
$conn = $database->getConnection();

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // Upload Banner
    if ($_POST['action'] === 'upload') {
        if (isset($_FILES['banner']) && $_FILES['banner']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $filename = $_FILES['banner']['name'];
            $filetype = pathinfo($filename, PATHINFO_EXTENSION);
            
            if (in_array(strtolower($filetype), $allowed)) {
                $newName = uniqid('banner_') . '.' . $filetype;
                $uploadDir = __DIR__ . '/../../uploads/school_' . $school_id . '/banners/';
                
                if (move_uploaded_file($_FILES['banner']['tmp_name'], $uploadDir . $newName)) {
                    // Make all other banners inactive if this is the first one, or we can just leave it inactive by default.
                    $stmt = $conn->prepare("INSERT INTO school_banners (school_id, image_path, is_active) VALUES (?, ?, 0)");
                    if ($stmt->execute([$school_id, $newName])) {
                        $_SESSION['message'] = 'Banner uploaded successfully. You can activate it now.';
                        header("Location: index.php");
                        exit;
                    } else {
                        $error = 'Failed to save to database.';
                    }
                } else {
                    $error = 'Failed to upload file.';
                }
            } else {
                $error = 'Invalid file type. Only JPG, PNG, GIF, WEBP allowed.';
            }
        } else {
            $error = 'Please select a file to upload.';
        }
    }
    
    // Toggle Active
    if ($_POST['action'] === 'activate') {
        $id = $_POST['id'] ?? 0;
        // First deactivate all banners for this school
        $conn->prepare("UPDATE school_banners SET is_active = 0 WHERE school_id = ?")->execute([$school_id]);
        // Then activate the chosen one
        $stmt = $conn->prepare("UPDATE school_banners SET is_active = 1 WHERE id = ? AND school_id = ?");
        $stmt->execute([$id, $school_id]);
        $_SESSION['message'] = 'Banner activated successfully. It will now appear on the login page popup.';
        header("Location: index.php");
        exit;
    }
    
    if ($_POST['action'] === 'deactivate') {
        $id = $_POST['id'] ?? 0;
        $stmt = $conn->prepare("UPDATE school_banners SET is_active = 0 WHERE id = ? AND school_id = ?");
        $stmt->execute([$id, $school_id]);
        $_SESSION['message'] = 'Banner deactivated.';
        header("Location: index.php");
        exit;
    }

    // Delete Banner
    if ($_POST['action'] === 'delete') {
        $id = $_POST['id'] ?? 0;
        $stmt = $conn->prepare("SELECT image_path FROM school_banners WHERE id = ? AND school_id = ?");
        $stmt->execute([$id, $school_id]);
        $banner = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($banner) {
            $filePath = __DIR__ . '/../../uploads/school_' . $school_id . '/banners/' . $banner['image_path'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            $stmt = $conn->prepare("DELETE FROM school_banners WHERE id = ? AND school_id = ?");
            $stmt->execute([$id, $school_id]);
            $_SESSION['message'] = 'Banner deleted successfully.';
            header("Location: index.php");
            exit;
        }
    }
}

// Fetch Banners
$banners = [];
if ($conn) {
    $stmt = $conn->prepare("SELECT * FROM school_banners WHERE school_id = ? ORDER BY id DESC");
    $stmt->execute([$school_id]);
    $banners = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$page = 'banners';
$pageTitle = 'Manage Banners - SchoolOS';
$topbarTitle = 'Banners';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 fade-up">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Manage Welcome Banners</h1>
            <p class="text-sm text-gray-500 mt-1">Upload and activate a banner that will appear as a popup when users visit the login page.</p>
        </div>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
    <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-xl flex items-start gap-3 fade-up">
        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i>
        <div>
            <p class="text-sm font-bold text-emerald-800"><?php echo htmlspecialchars($_SESSION['message']); ?></p>
        </div>
    </div>
    <?php unset($_SESSION['message']); endif; ?>
    
    <?php if ($error): ?>
    <div class="mb-6 p-4 bg-red-50 border border-red-100 rounded-xl flex items-start gap-3 fade-up">
        <i class="fa-solid fa-circle-exclamation text-red-500 mt-0.5"></i>
        <div>
            <p class="text-sm font-bold text-red-800"><?php echo htmlspecialchars($error); ?></p>
        </div>
    </div>
    <?php endif; ?>

    <!-- Upload Form -->
    <div class="panel border border-gray-100 shadow-sm rounded-2xl p-6 bg-white fade-up mb-8">
        <h2 class="text-lg font-bold text-gray-900 mb-4">Upload New Banner</h2>
        <form method="POST" enctype="multipart/form-data" class="flex flex-col md:flex-row gap-4 items-end">
            <input type="hidden" name="action" value="upload">
            <div class="flex-1 w-full">
                <label class="block text-sm font-bold text-gray-700 mb-1">Select Banner Image</label>
                <input type="file" name="banner" accept="image/*" required class="w-full px-4 py-1.5 bg-gray-50 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors">
                <p class="text-xs text-gray-500 mt-1">Recommended size: 800x600 px (Landscape or Square)</p>
            </div>
            <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg text-sm font-bold shadow-sm hover:bg-indigo-700 transition-colors h-10 w-full md:w-auto">
                <i class="fa-solid fa-upload mr-2"></i> Upload Banner
            </button>
        </form>
    </div>

    <!-- Banners Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 fade-up fade-up-1">
        <?php if (empty($banners)): ?>
            <div class="col-span-full p-12 text-center border border-gray-100 rounded-2xl bg-white shadow-sm">
                <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                    <i class="fa-solid fa-bullhorn text-2xl text-gray-400"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1">No Banners Found</h3>
                <p class="text-sm text-gray-500">Upload a banner image to display on the login page.</p>
            </div>
        <?php else: ?>
            <?php foreach ($banners as $banner): ?>
                <div class="border border-gray-200 shadow-sm rounded-2xl bg-white overflow-hidden flex flex-col <?php echo $banner['is_active'] ? 'ring-2 ring-indigo-500' : ''; ?>">
                    <div class="aspect-video relative overflow-hidden bg-gray-100">
                        <img src="/schoolos/uploads/school_<?php echo $school_id; ?>/banners/<?php echo htmlspecialchars($banner['image_path']); ?>" alt="Banner" class="w-full h-full object-cover">
                        <?php if ($banner['is_active']): ?>
                            <div class="absolute top-2 right-2 bg-indigo-600 text-white text-[10px] font-bold px-2 py-1 rounded-md uppercase tracking-wide">
                                Active Banner
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="p-4 flex items-center justify-between gap-3 mt-auto bg-gray-50 border-t border-gray-100">
                        <?php if ($banner['is_active']): ?>
                            <form method="POST" class="flex-1">
                                <input type="hidden" name="action" value="deactivate">
                                <input type="hidden" name="id" value="<?php echo $banner['id']; ?>">
                                <button type="submit" class="w-full py-1.5 text-sm font-bold text-gray-600 bg-gray-200 rounded-lg hover:bg-gray-300 transition-colors">
                                    Deactivate
                                </button>
                            </form>
                        <?php else: ?>
                            <form method="POST" class="flex-1">
                                <input type="hidden" name="action" value="activate">
                                <input type="hidden" name="id" value="<?php echo $banner['id']; ?>">
                                <button type="submit" class="w-full py-1.5 text-sm font-bold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition-colors">
                                    Activate
                                </button>
                            </form>
                        <?php endif; ?>
                        
                        <form method="POST" onsubmit="return confirm('Are you sure you want to delete this banner?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $banner['id']; ?>">
                            <button type="submit" class="w-9 h-9 rounded-lg flex items-center justify-center text-red-500 bg-white border border-red-200 hover:bg-red-50 hover:border-red-300 transition-colors" title="Delete">
                                <i class="fa-solid fa-trash-can text-sm"></i>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
