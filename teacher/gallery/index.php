<?php
$page = 'gallery';
$pageTitle = 'School Gallery - SchoolOS';
$topbarTitle = 'Gallery';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

// Fetch Gallery
$photos = [];
if ($conn) {
    $stmt = $conn->prepare("SELECT * FROM school_gallery WHERE school_id = ? ORDER BY id DESC");
    $stmt->execute([$school_id]);
    $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 fade-up">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">School Gallery</h1>
            <p class="text-sm text-gray-500 mt-1">View latest event photos from the school.</p>
        </div>
    </div>

    <!-- Gallery Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 fade-up">
        <?php if (empty($photos)): ?>
            <div class="col-span-full p-12 text-center border border-gray-100 rounded-2xl bg-white shadow-sm">
                <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                    <i class="fa-solid fa-images text-2xl text-gray-400"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1">No Photos Yet</h3>
                <p class="text-sm text-gray-500">School admins haven't uploaded any photos yet.</p>
            </div>
        <?php else: ?>
            <?php foreach ($photos as $photo): ?>
                <div class="border border-gray-100 shadow-sm rounded-2xl bg-white overflow-hidden group">
                    <div class="aspect-video relative overflow-hidden bg-gray-100">
                        <img src="/schoolos/uploads/school_<?php echo $school_id; ?>/gallery/<?php echo htmlspecialchars($photo['image_path']); ?>" alt="<?php echo htmlspecialchars($photo['title']); ?>" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    </div>
                    <div class="p-4">
                        <h3 class="font-bold text-gray-900 text-sm line-clamp-1" title="<?php echo htmlspecialchars($photo['title']); ?>"><?php echo htmlspecialchars($photo['title']); ?></h3>
                        <p class="text-xs text-gray-500 mt-1"><i class="fa-regular fa-clock mr-1"></i><?php echo date('M d, Y', strtotime($photo['created_at'])); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
