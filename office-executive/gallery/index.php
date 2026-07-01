<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$exec_id = $_SESSION['office_executive_id'] ?? 0;
$message = '';
$error = '';

$database = new Database();
$conn = $database->getConnection();

// Handle Image Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload') {
    $title = trim($_POST['title']);
    
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['photo']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        if (in_array(strtolower($filetype), $allowed)) {
            $newName = uniqid('gallery_') . '.' . $filetype;
            $uploadDir = __DIR__ . '/../../uploads/school_' . $school_id . '/gallery/';
            
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $newName)) {
                $stmt = $conn->prepare("INSERT INTO school_gallery (school_id, title, image_path, uploaded_by, uploaded_role) VALUES (?, ?, ?, ?, 'Office Executive')");
                if ($stmt->execute([$school_id, $title, $newName, $exec_id])) {
                    $_SESSION['message'] = 'Photo uploaded successfully.';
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

// Handle Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = $_POST['id'] ?? 0;
    $stmt = $conn->prepare("SELECT image_path FROM school_gallery WHERE id = ? AND school_id = ?");
    $stmt->execute([$id, $school_id]);
    $photo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($photo) {
        $filePath = __DIR__ . '/../../uploads/school_' . $school_id . '/gallery/' . $photo['image_path'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        $stmt = $conn->prepare("DELETE FROM school_gallery WHERE id = ? AND school_id = ?");
        $stmt->execute([$id, $school_id]);
        $_SESSION['message'] = 'Photo deleted successfully.';
        header("Location: index.php");
        exit;
    }
}

// Fetch Gallery
$photos = [];
if ($conn) {
    $stmt = $conn->prepare("SELECT * FROM school_gallery WHERE school_id = ? ORDER BY id DESC");
    $stmt->execute([$school_id]);
    $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$page = 'gallery';
$pageTitle = 'School Gallery - SchoolOS';
$topbarTitle = 'Gallery';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 fade-up">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">School Gallery</h1>
            <p class="text-sm text-gray-500 mt-1">Manage event photos and gallery for the school.</p>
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
        <h2 class="text-lg font-bold text-gray-900 mb-4">Upload New Photo</h2>
        <form method="POST" enctype="multipart/form-data" class="flex flex-col md:flex-row gap-4 items-end">
            <input type="hidden" name="action" value="upload">
            <div class="flex-1 w-full">
                <label class="block text-sm font-bold text-gray-700 mb-1">Event/Photo Title</label>
                <input type="text" name="title" required class="w-full px-4 py-2 bg-gray-50 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors" placeholder="e.g. Annual Sports Day 2026">
            </div>
            <div class="flex-1 w-full">
                <label class="block text-sm font-bold text-gray-700 mb-1">Select Photo</label>
                <input type="file" name="photo" accept="image/*" required class="w-full px-4 py-1.5 bg-gray-50 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors">
            </div>
            <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg text-sm font-bold shadow-sm hover:bg-indigo-700 transition-colors h-10 w-full md:w-auto">
                <i class="fa-solid fa-upload mr-2"></i> Upload
            </button>
        </form>
    </div>

    <!-- Gallery Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 fade-up fade-up-1">
        <?php if (empty($photos)): ?>
            <div class="col-span-full p-12 text-center border border-gray-100 rounded-2xl bg-white shadow-sm">
                <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                    <i class="fa-solid fa-images text-2xl text-gray-400"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1">No Photos Uploaded</h3>
                <p class="text-sm text-gray-500">Upload event photos to showcase them to students and teachers.</p>
            </div>
        <?php else: ?>
            <?php foreach ($photos as $photo): ?>
                <div class="border border-gray-100 shadow-sm rounded-2xl bg-white overflow-hidden group">
                    <div class="aspect-video relative overflow-hidden bg-gray-100">
                        <img src="/schoolos/uploads/school_<?php echo $school_id; ?>/gallery/<?php echo htmlspecialchars($photo['image_path']); ?>" alt="<?php echo htmlspecialchars($photo['title']); ?>" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    </div>
                    <div class="p-4 flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-bold text-gray-900 text-sm line-clamp-1" title="<?php echo htmlspecialchars($photo['title']); ?>"><?php echo htmlspecialchars($photo['title']); ?></h3>
                            <p class="text-xs text-gray-500 mt-1"><i class="fa-regular fa-clock mr-1"></i><?php echo date('M d, Y', strtotime($photo['created_at'])); ?></p>
                        </div>
                        <form method="POST" onsubmit="return confirm('Are you sure you want to delete this photo?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $photo['id']; ?>">
                            <button type="submit" class="w-8 h-8 rounded-lg flex items-center justify-center text-red-500 bg-red-50 hover:bg-red-500 hover:text-white transition-colors" title="Delete">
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
