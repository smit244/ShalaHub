<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Fetch assets
$assets = [];
try {
    $stmt = $conn->query("SELECT * FROM partner_marketing_assets ORDER BY created_at DESC");
    $assets = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

$pageTitle = 'Marketing Assets - SchoolOS Super Admin';
$page = 'partners_marketing';
$topbarTitle = 'Marketing Assets';
$breadcrumbs = [
    ['name' => 'Partners', 'url' => 'index.php'],
    ['name' => 'Marketing Assets', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Marketing Assets</h2>
        <button onclick="openAssetModal()" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-indigo-700 transition-colors shadow-sm">
            <i class="fa-solid fa-plus mr-2"></i> Add Asset
        </button>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-100 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-6 flex items-center">
            <i class="fa-solid fa-circle-check mr-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="bg-red-100 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-6 flex items-center">
            <i class="fa-solid fa-triangle-exclamation mr-2"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Assets Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        <?php foreach ($assets as $asset): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col group hover:shadow-md transition-shadow">
            <div class="h-40 bg-gray-100 relative overflow-hidden flex items-center justify-center">
                <?php if ($asset['thumbnail']): ?>
                    <img src="/schoolos/uploads/marketing_assets/<?php echo htmlspecialchars($asset['thumbnail']); ?>" class="w-full h-full object-cover">
                <?php else: ?>
                    <i class="fa-solid fa-file-image text-4xl text-gray-300"></i>
                <?php endif; ?>
                
                <div class="absolute top-2 right-2 flex space-x-1">
                    <span class="bg-white/90 backdrop-blur text-xs font-bold px-2 py-1 rounded shadow-sm text-gray-700">
                        <?php echo htmlspecialchars($asset['asset_type']); ?>
                    </span>
                    <span class="<?php echo $asset['status'] === 'Active' ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-700'; ?> text-xs font-bold px-2 py-1 rounded shadow-sm">
                        <?php echo $asset['status']; ?>
                    </span>
                </div>
            </div>
            
            <div class="p-4 flex-1 flex flex-col">
                <h3 class="font-bold text-gray-800 text-lg mb-1 truncate" title="<?php echo htmlspecialchars($asset['title']); ?>"><?php echo htmlspecialchars($asset['title']); ?></h3>
                <p class="text-sm text-gray-500 flex-1 line-clamp-2 mb-4"><?php echo htmlspecialchars($asset['description']); ?></p>
                
                <div class="flex justify-between items-center pt-4 border-t border-gray-50">
                    <a href="/schoolos/uploads/marketing_assets/<?php echo htmlspecialchars($asset['file_path']); ?>" target="_blank" class="text-indigo-600 hover:text-indigo-800 text-sm font-semibold flex items-center">
                        <i class="fa-solid fa-download mr-1"></i> Download
                    </a>
                    <div class="flex space-x-2 opacity-0 group-hover:opacity-100 transition-opacity">
                        <button onclick='openAssetModal(<?php echo json_encode($asset); ?>)' class="w-8 h-8 rounded-full bg-gray-50 text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 flex items-center justify-center transition-colors">
                            <i class="fa-solid fa-pen"></i>
                        </button>
                        <form action="MarketingAssetController.php" method="POST" class="m-0" onsubmit="return confirm('Delete this asset?');">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="asset_id" value="<?php echo $asset['id']; ?>">
                            <button type="submit" class="w-8 h-8 rounded-full bg-gray-50 text-gray-500 hover:text-red-600 hover:bg-red-50 flex items-center justify-center transition-colors">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        
        <?php if (empty($assets)): ?>
            <div class="col-span-full bg-white p-12 text-center rounded-xl border border-dashed border-gray-300">
                <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl text-gray-400">
                    <i class="fa-solid fa-folder-open"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-800 mb-1">No Assets Found</h3>
                <p class="text-sm text-gray-500 mb-4">Upload brochures, pitch decks, and logos for your partners.</p>
                <button onclick="openAssetModal()" class="text-indigo-600 font-semibold hover:underline">Add First Asset</button>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Asset Modal -->
<div id="assetModal" class="hidden fixed inset-0 bg-gray-900/50 backdrop-blur-sm z-[100] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800" id="modalTitle">Add Marketing Asset</h3>
            <button type="button" onclick="closeAssetModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark text-xl"></i></button>
        </div>
        <form action="MarketingAssetController.php" method="POST" enctype="multipart/form-data" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" id="modalAction" value="create">
            <input type="hidden" name="asset_id" id="modalAssetId" value="">
            <input type="hidden" name="current_file_path" id="modalCurrentFile" value="">
            <input type="hidden" name="current_thumbnail" id="modalCurrentThumb" value="">

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Asset Title *</label>
                    <input type="text" name="title" id="modalAssetTitle" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none bg-gray-50 focus:bg-white transition-colors">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Description</label>
                    <textarea name="description" id="modalAssetDesc" rows="2" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none bg-gray-50 focus:bg-white transition-colors"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Asset Type</label>
                        <select name="asset_type" id="modalAssetType" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none bg-white">
                            <option value="Brochure">Brochure (PDF)</option>
                            <option value="Pitch Deck">Pitch Deck</option>
                            <option value="Logo">Logo / Image</option>
                            <option value="Template">Template</option>
                            <option value="Video">Video</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Status</label>
                        <select name="status" id="modalAssetStatus" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none bg-white">
                            <option value="Active">Active (Visible)</option>
                            <option value="Inactive">Inactive (Hidden)</option>
                        </select>
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-100">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Upload Main File *</label>
                    <input type="file" name="asset_file" id="modalAssetFile" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 mb-1">
                    <p class="text-xs text-gray-400" id="modalFileHelp">Allowed: PDF, Images, ZIP, MP4, DOCX, PPTX.</p>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Upload Thumbnail (Optional)</label>
                    <input type="file" name="thumbnail" accept="image/png, image/jpeg" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-gray-50 file:text-gray-700 hover:file:bg-gray-100 mb-1">
                    <p class="text-xs text-gray-400">Allowed: JPG, PNG. Recommended size: 600x400px.</p>
                </div>
            </div>

            <div class="mt-6">
                <button type="submit" class="w-full bg-indigo-600 text-white font-bold py-2.5 rounded-lg hover:bg-indigo-700 transition-colors shadow-md">
                    Save Asset
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openAssetModal(asset = null) {
    const modal = document.getElementById('assetModal');
    
    if (asset) {
        document.getElementById('modalTitle').innerText = 'Edit Asset';
        document.getElementById('modalAction').value = 'update';
        document.getElementById('modalAssetId').value = asset.id;
        document.getElementById('modalAssetTitle').value = asset.title;
        document.getElementById('modalAssetDesc').value = asset.description;
        document.getElementById('modalAssetType').value = asset.asset_type;
        document.getElementById('modalAssetStatus').value = asset.status;
        document.getElementById('modalCurrentFile').value = asset.file_path;
        document.getElementById('modalCurrentThumb').value = asset.thumbnail;
        
        document.getElementById('modalAssetFile').required = false;
        document.getElementById('modalFileHelp').innerText = `Leave empty to keep existing file: ${asset.file_path}`;
    } else {
        document.getElementById('modalTitle').innerText = 'Add Marketing Asset';
        document.getElementById('modalAction').value = 'create';
        document.getElementById('modalAssetId').value = '';
        document.getElementById('modalAssetTitle').value = '';
        document.getElementById('modalAssetDesc').value = '';
        document.getElementById('modalAssetType').value = 'Brochure';
        document.getElementById('modalAssetStatus').value = 'Active';
        document.getElementById('modalCurrentFile').value = '';
        document.getElementById('modalCurrentThumb').value = '';
        
        document.getElementById('modalAssetFile').required = true;
        document.getElementById('modalFileHelp').innerText = 'Allowed: PDF, Images, ZIP, MP4, DOCX, PPTX.';
    }
    
    modal.classList.remove('hidden');
}

function closeAssetModal() {
    document.getElementById('assetModal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
