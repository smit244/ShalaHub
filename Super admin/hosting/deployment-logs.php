<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/services/HostingService.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$service = new HostingService();
$id = $_GET['id'] ?? null;
$records = $service->getHostingRecords();
$hosting = null;

if ($id) {
    foreach ($records as $r) {
        if ($r['id'] == $id) {
            $hosting = $r;
            break;
        }
    }
}

$pageTitle = 'Deployment Logs - ShalaHub';
$page = 'hosting_logs';
$topbarTitle = 'Deployment Logs';
$breadcrumbs = [
    ['name' => 'Hosting', 'url' => 'index.php'],
    ['name' => 'Logs', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

    <?php if (!$hosting): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 text-center max-w-2xl mx-auto">
            <i class="fa-solid fa-terminal text-gray-300 text-4xl mb-4"></i>
            <h3 class="text-xl font-bold text-gray-800">Select a Hosting Record</h3>
            <p class="text-gray-500 mt-2">Please go to <a href="index.php" class="text-indigo-600 font-semibold hover:underline">Hosting Management</a> and click on logs for a specific school.</p>
        </div>
    <?php else: ?>
        <div class="flex justify-between items-center mb-4">
            <div>
                <h3 class="text-xl font-bold text-gray-800">System Logs: <?php echo htmlspecialchars($hosting['school_name']); ?></h3>
                <p class="text-sm text-gray-500">Live provisioning and deployment events</p>
            </div>
            <div class="flex items-center space-x-3">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold <?php echo ($hosting['deployment_status']=='deployed') ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800'; ?>">
                    <i class="fa-solid fa-circle text-[8px] mr-1.5 <?php echo ($hosting['deployment_status']=='deployed') ? 'animate-pulse' : ''; ?>"></i> 
                    <?php echo ucfirst($hosting['deployment_status']); ?>
                </span>
                <a href="index.php" class="bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 font-semibold py-2 px-4 rounded-lg shadow-sm transition-colors text-sm">
                    Back
                </a>
            </div>
        </div>

        <div class="bg-gray-900 rounded-2xl shadow-lg overflow-hidden border border-gray-800 max-w-5xl">
            <!-- Terminal Header -->
            <div class="bg-gray-800 px-4 py-2 border-b border-gray-700 flex items-center">
                <div class="flex space-x-2">
                    <div class="w-3 h-3 rounded-full bg-red-500"></div>
                    <div class="w-3 h-3 rounded-full bg-yellow-500"></div>
                    <div class="w-3 h-3 rounded-full bg-green-500"></div>
                </div>
                <div class="mx-auto text-gray-400 text-xs font-mono tracking-wider">
                    root@shalahub-deployer:~
                </div>
            </div>
            
            <!-- Terminal Body -->
            <div class="p-6 font-mono text-sm leading-relaxed overflow-y-auto max-h-[600px] text-gray-300">
                <?php
                if (empty($hosting['deployment_logs'])) {
                    echo "<span class='text-gray-500'>No logs available.</span>";
                } else {
                    $logs = explode("\n", trim($hosting['deployment_logs']));
                    foreach ($logs as $log) {
                        if (empty(trim($log))) continue;
                        
                        $log = htmlspecialchars($log);
                        // Simple highlighting
                        $log = str_replace('[', '<span class="text-blue-400">[', $log);
                        $log = str_replace(']', ']</span>', $log);
                        
                        if (stripos($log, 'error') !== false || stripos($log, 'failed') !== false) {
                            $log = "<span class='text-red-400'>" . $log . "</span>";
                        } elseif (stripos($log, 'success') !== false || stripos($log, 'verified') !== false || stripos($log, 'active') !== false) {
                            $log = "<span class='text-green-400'>" . $log . "</span>";
                        }
                        
                        echo "<div>" . $log . "</div>";
                    }
                    if ($hosting['deployment_status'] !== 'failed') {
                        echo "<div class='mt-2 animate-pulse'>_</div>";
                    }
                }
                ?>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
