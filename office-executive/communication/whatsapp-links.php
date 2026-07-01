<?php
$page = 'communication';
$pageTitle = 'WhatsApp Links - Schoolos';
$topbarTitle = 'WhatsApp Links';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$wa_links = $_SESSION['wa_links'] ?? [];
unset($_SESSION['wa_links']);
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto fade-up">

        <div class="mb-7">
            <a href="notices.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Notices</a>
            <div class="flex items-center gap-3 mt-1">
                <div class="w-10 h-10 rounded-xl bg-green-100 text-green-500 flex items-center justify-center">
                    <i class="fa-brands fa-whatsapp text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">WhatsApp Message Links</h1>
                    <p class="text-sm text-gray-500">Click each link to open WhatsApp and send the message.</p>
                </div>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-check text-emerald-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></span>
            </div>
        <?php endif; ?>

        <?php if (empty($wa_links)): ?>
            <div class="bg-white p-12 text-center rounded-2xl shadow-sm border border-gray-100">
                <div class="w-20 h-20 rounded-full bg-gray-50 flex items-center justify-center text-gray-300 mx-auto mb-5">
                    <i class="fa-brands fa-whatsapp text-4xl"></i>
                </div>
                <h2 class="text-xl font-bold text-gray-900 mb-2">No Links Available</h2>
                <p class="text-gray-500">No WhatsApp links were generated. Please go back and try again.</p>
                <a href="notices.php" class="inline-flex items-center mt-4 bg-indigo-600 text-white px-6 py-2 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-colors">Go Back</a>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                    <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-brands fa-whatsapp text-green-500 mr-2"></i> <?php echo count($wa_links); ?> Recipients</h3>
                    <button onclick="openAllLinks()" class="bg-green-600 text-white px-4 py-2 rounded-xl text-xs font-semibold hover:bg-green-700 transition-colors shadow-sm">
                        <i class="fa-solid fa-paper-plane mr-1"></i> Open All Links
                    </button>
                </div>
                <div class="divide-y divide-gray-100">
                    <?php foreach ($wa_links as $i => $link): ?>
                    <div class="p-4 flex items-center justify-between hover:bg-gray-50/50 transition-colors">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-green-50 text-green-500 flex items-center justify-center text-sm font-bold shrink-0">
                                <?php echo $i + 1; ?>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900 text-sm"><?php echo htmlspecialchars($link['name']); ?></p>
                                <p class="text-xs text-gray-400 font-mono">+<?php echo $link['phone']; ?></p>
                            </div>
                        </div>
                        <a href="<?php echo htmlspecialchars($link['url']); ?>" target="_blank" class="bg-green-50 text-green-600 hover:bg-green-100 px-4 py-2 rounded-xl text-xs font-bold transition-colors border border-green-100 flex items-center wa-link">
                            <i class="fa-brands fa-whatsapp mr-1.5"></i> Send
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</main>

<script>
function openAllLinks() {
    const links = document.querySelectorAll('.wa-link');
    let delay = 0;
    links.forEach(link => {
        setTimeout(() => {
            window.open(link.href, '_blank');
        }, delay);
        delay += 800; // Stagger opening so browser doesn't block popups
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
