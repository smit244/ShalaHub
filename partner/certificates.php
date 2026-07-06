<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../Super admin/config/database.php';

if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();
$partner_id = $_SESSION['partner_id'];

// Fetch Certificates
$stmt = $conn->prepare("SELECT * FROM partner_certificates WHERE partner_id = ? ORDER BY issued_at DESC");
$stmt->execute([$partner_id]);
$certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'My Certificates - SchoolOS Partner Portal';
$page = 'certificates';
$topbarTitle = 'My Certificates';
$breadcrumbs = [
    ['name' => 'Dashboard', 'url' => 'dashboard.php'],
    ['name' => 'Certificates', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6">
    <?php require_once __DIR__ . '/includes/breadcrumbs.php'; ?>

    <div class="mb-8 flex justify-between items-end">
        <div>
            <h2 class="text-2xl font-black text-slate-800 tracking-tight">Digital Certificates</h2>
            <p class="text-sm text-slate-500 mt-1">View, download, and print your earned certificates.</p>
        </div>
    </div>

    <?php if(empty($certificates)): ?>
        <div class="bg-white rounded-3xl p-12 shadow-sm border border-slate-100 text-center">
            <div class="w-24 h-24 bg-slate-50 text-slate-300 rounded-full flex items-center justify-center mx-auto mb-6 text-5xl">
                <i class="fa-solid fa-award"></i>
            </div>
            <h3 class="text-xl font-bold text-slate-800 mb-2">No Certificates Yet</h3>
            <p class="text-slate-500 mb-6 max-w-md mx-auto">You haven't earned any certificates yet. Add leads, give demos, and convert schools to earn achievements and get promoted!</p>
            <a href="dashboard.php" class="inline-block bg-sky-600 hover:bg-sky-700 text-white font-bold px-6 py-3 rounded-xl transition">Go to Dashboard</a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
            <?php foreach($certificates as $cert): ?>
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden group hover:shadow-md transition">
                    <div class="bg-gradient-to-br from-slate-800 to-slate-900 p-8 text-center relative overflow-hidden">
                        <div class="absolute right-0 top-0 opacity-10 transform translate-x-4 -translate-y-4">
                            <i class="fa-solid fa-certificate text-9xl"></i>
                        </div>
                        <div class="relative z-10">
                            <i class="fa-solid fa-award text-4xl text-amber-400 mb-3 drop-shadow-md"></i>
                            <h3 class="text-xl font-bold text-white mb-1"><?php echo htmlspecialchars($cert['title']); ?></h3>
                            <p class="text-xs text-slate-400 uppercase tracking-widest font-bold"><?php echo htmlspecialchars($cert['type']); ?></p>
                        </div>
                    </div>
                    <div class="p-6">
                        <div class="flex justify-between items-center mb-4">
                            <div>
                                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Issued</p>
                                <p class="text-sm font-bold text-slate-700"><?php echo date('d M Y', strtotime($cert['issued_at'])); ?></p>
                            </div>
                            <div class="text-right">
                                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Status</p>
                                <?php if($cert['status'] === 'Valid'): ?>
                                    <span class="text-emerald-600 font-bold text-sm"><i class="fa-solid fa-check-circle mr-1"></i> Valid</span>
                                <?php else: ?>
                                    <span class="text-red-500 font-bold text-sm"><i class="fa-solid fa-ban mr-1"></i> Revoked</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php if($cert['status'] === 'Valid'): ?>
                            <a href="certificate_view.php?id=<?php echo $cert['id']; ?>" target="_blank" class="block w-full text-center bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold py-3 px-4 rounded-xl transition text-sm">
                                <i class="fa-solid fa-eye mr-2"></i> View & Download
                            </a>
                        <?php else: ?>
                            <button disabled class="block w-full text-center bg-slate-100 border border-slate-200 text-slate-400 font-bold py-3 px-4 rounded-xl text-sm cursor-not-allowed">
                                Revoked
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
