<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../Super admin/config/database.php';
require_once __DIR__ . '/models/PartnerAuth.php';

if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();
$partner_id = $_SESSION['partner_id'];

// Filter parameters
$type_filter = $_GET['type'] ?? 'All';

$whereClause = "WHERE status = 'Active'";
$params = [];
if ($type_filter !== 'All') {
    $whereClause .= " AND asset_type = ?";
    $params[] = $type_filter;
}

// Fetch assets
$assets = [];
try {
    $stmt = $conn->prepare("SELECT * FROM partner_marketing_assets $whereClause ORDER BY created_at DESC");
    $stmt->execute($params);
    $assets = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

$pageTitle = 'Marketing Assets - SchoolOS Partner Portal';
$page = 'marketing';
$topbarTitle = 'Marketing Assets';
$breadcrumbs = [
    ['name' => 'Dashboard', 'url' => 'dashboard.php'],
    ['name' => 'Marketing Assets', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6">
    <?php require_once __DIR__ . '/includes/breadcrumbs.php'; ?>

    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Marketing & Sales Assets</h2>
            <p class="text-slate-500 text-sm mt-1">Download official brochures, pitch decks, and logos to help you close more sales.</p>
        </div>
        
        <div class="flex bg-white rounded-xl shadow-sm border border-slate-100 p-1">
            <a href="?type=All" class="px-4 py-2 text-sm font-bold rounded-lg <?php echo $type_filter === 'All' ? 'bg-indigo-50 text-indigo-700' : 'text-slate-500 hover:text-slate-800'; ?>">All</a>
            <a href="?type=Brochure" class="px-4 py-2 text-sm font-bold rounded-lg <?php echo $type_filter === 'Brochure' ? 'bg-indigo-50 text-indigo-700' : 'text-slate-500 hover:text-slate-800'; ?>">Brochures</a>
            <a href="?type=Pitch Deck" class="px-4 py-2 text-sm font-bold rounded-lg <?php echo $type_filter === 'Pitch Deck' ? 'bg-indigo-50 text-indigo-700' : 'text-slate-500 hover:text-slate-800'; ?>">Pitch Decks</a>
            <a href="?type=Logo" class="px-4 py-2 text-sm font-bold rounded-lg <?php echo $type_filter === 'Logo' ? 'bg-indigo-50 text-indigo-700' : 'text-slate-500 hover:text-slate-800'; ?>">Logos</a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        <?php foreach ($assets as $asset): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden flex flex-col group hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
            <div class="h-48 bg-slate-100 relative overflow-hidden flex items-center justify-center">
                <?php if ($asset['thumbnail']): ?>
                    <img src="/schoolos/uploads/marketing_assets/<?php echo htmlspecialchars($asset['thumbnail']); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                <?php else: ?>
                    <div class="w-20 h-20 rounded-full bg-white shadow-sm flex items-center justify-center text-3xl text-indigo-300">
                        <?php if ($asset['asset_type'] === 'Brochure') echo '<i class="fa-solid fa-file-pdf"></i>';
                              elseif ($asset['asset_type'] === 'Pitch Deck') echo '<i class="fa-solid fa-file-powerpoint"></i>';
                              elseif ($asset['asset_type'] === 'Logo') echo '<i class="fa-solid fa-image"></i>';
                              elseif ($asset['asset_type'] === 'Video') echo '<i class="fa-solid fa-file-video"></i>';
                              else echo '<i class="fa-solid fa-file"></i>';
                        ?>
                    </div>
                <?php endif; ?>
                
                <div class="absolute top-3 right-3">
                    <span class="bg-white/95 backdrop-blur text-xs font-bold px-3 py-1.5 rounded-full shadow-sm text-indigo-700 border border-indigo-50">
                        <?php echo htmlspecialchars($asset['asset_type']); ?>
                    </span>
                </div>
            </div>
            
            <div class="p-5 flex-1 flex flex-col">
                <h3 class="font-bold text-slate-800 text-lg mb-2 line-clamp-1" title="<?php echo htmlspecialchars($asset['title']); ?>"><?php echo htmlspecialchars($asset['title']); ?></h3>
                <p class="text-sm text-slate-500 flex-1 line-clamp-2 mb-5"><?php echo htmlspecialchars($asset['description']); ?></p>
                
                <a href="/schoolos/uploads/marketing_assets/<?php echo htmlspecialchars($asset['file_path']); ?>" target="_blank" download class="w-full bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-100 font-bold py-2.5 rounded-xl flex items-center justify-center transition-colors">
                    <i class="fa-solid fa-cloud-arrow-down mr-2"></i> Download Asset
                </a>
            </div>
        </div>
        <?php endforeach; ?>
        
        <?php if (empty($assets)): ?>
            <div class="col-span-full bg-white p-12 text-center rounded-2xl border border-dashed border-slate-200">
                <div class="w-20 h-20 bg-indigo-50 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl text-indigo-300">
                    <i class="fa-solid fa-folder-open"></i>
                </div>
                <h3 class="text-xl font-bold text-slate-800 mb-2">No Assets Found</h3>
                <p class="text-slate-500">Check back later for new marketing materials!</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
