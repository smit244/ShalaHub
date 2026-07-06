<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['partner_id'])) {
    header("Location: ../login.php");
    exit;
}

$pageTitle = 'Document Center - SchoolOS Partner Portal';
$page = 'documents';
$topbarTitle = 'Document Center';
$breadcrumbs = [
    ['name' => 'Dashboard', 'url' => '../dashboard.php'],
    ['name' => 'Document Center', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

// Mock documents since there is no DB table yet
$categories = [
    'Marketing Materials' => [
        ['name' => 'SchoolOS Product Brochure 2026', 'type' => 'pdf', 'size' => '2.4 MB', 'date' => '2026-06-15'],
        ['name' => 'Digital Marketing Assets Pack', 'type' => 'zip', 'size' => '15.8 MB', 'date' => '2026-06-10'],
        ['name' => 'Social Media Post Templates', 'type' => 'figma', 'size' => '8.2 MB', 'date' => '2026-06-22'],
    ],
    'Sales & Proposals' => [
        ['name' => 'Standard School Proposal Template', 'type' => 'docx', 'size' => '1.1 MB', 'date' => '2026-05-20'],
        ['name' => 'SchoolOS Pricing & Plans Guide', 'type' => 'pdf', 'size' => '0.8 MB', 'date' => '2026-06-01'],
        ['name' => 'Email Pitch Templates', 'type' => 'docx', 'size' => '0.3 MB', 'date' => '2026-05-18'],
    ],
    'Training & Guides' => [
        ['name' => 'Partner Onboarding Manual', 'type' => 'pdf', 'size' => '4.5 MB', 'date' => '2026-04-10'],
        ['name' => 'Feature Walkthrough Deck', 'type' => 'pptx', 'size' => '12.6 MB', 'date' => '2026-06-05'],
        ['name' => 'Objection Handling Guide', 'type' => 'pdf', 'size' => '1.2 MB', 'date' => '2026-05-25'],
    ]
];

function getIconForType($type) {
    switch(strtolower($type)) {
        case 'pdf': return '<i class="fa-solid fa-file-pdf text-red-500"></i>';
        case 'docx': return '<i class="fa-solid fa-file-word text-blue-500"></i>';
        case 'pptx': return '<i class="fa-solid fa-file-powerpoint text-orange-500"></i>';
        case 'zip': return '<i class="fa-solid fa-file-zipper text-gray-600"></i>';
        case 'figma': return '<i class="fa-brands fa-figma text-pink-500"></i>';
        default: return '<i class="fa-solid fa-file text-slate-400"></i>';
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6">
    <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-indigo-600 to-purple-600 rounded-2xl shadow-lg p-8 mb-8 text-white relative overflow-hidden">
        <div class="absolute right-0 top-0 opacity-20 transform translate-x-1/4 -translate-y-1/4">
            <i class="fa-solid fa-folder-open text-9xl"></i>
        </div>
        <div class="relative z-10">
            <h2 class="text-3xl font-black mb-2">Document Center</h2>
            <p class="text-indigo-100 max-w-xl">Access all the marketing materials, pitch decks, and training resources you need to successfully onboard schools.</p>
        </div>
    </div>

    <!-- Document Categories -->
    <div class="space-y-8">
        <?php foreach($categories as $categoryName => $docs): ?>
        <div>
            <h3 class="text-lg font-bold text-slate-800 mb-4 flex items-center">
                <i class="fa-solid fa-folder text-indigo-500 mr-2"></i> <?php echo $categoryName; ?>
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach($docs as $doc): ?>
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 hover:shadow-md transition-shadow group flex flex-col h-full">
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-12 h-12 bg-slate-50 rounded-xl flex items-center justify-center text-2xl shadow-sm ring-1 ring-slate-100">
                            <?php echo getIconForType($doc['type']); ?>
                        </div>
                        <button class="w-8 h-8 rounded-full bg-slate-50 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 flex items-center justify-center transition-colors" title="Download">
                            <i class="fa-solid fa-download"></i>
                        </button>
                    </div>
                    <div class="flex-1">
                        <h4 class="font-bold text-slate-800 mb-1 group-hover:text-indigo-600 transition-colors line-clamp-2"><?php echo htmlspecialchars($doc['name']); ?></h4>
                        <div class="flex items-center text-xs text-slate-500 mt-2 font-medium">
                            <span class="uppercase tracking-wider mr-3 bg-slate-100 px-2 py-0.5 rounded"><?php echo htmlspecialchars($doc['type']); ?></span>
                            <span class="mr-3"><i class="fa-solid fa-hard-drive mr-1"></i><?php echo $doc['size']; ?></span>
                            <span><i class="fa-solid fa-calendar mr-1"></i><?php echo date('M d, Y', strtotime($doc['date'])); ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
