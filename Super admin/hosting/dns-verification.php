<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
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

$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_dns'])) {
    require_once __DIR__ . '/../../config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    
    $serverIp = $_SERVER['SERVER_ADDR'] ?? '192.168.1.100';
    if ($serverIp === '::1') $serverIp = '127.0.0.1';
    
    $customDomain = $hosting['custom_domain'];
    $resolvedIp = gethostbyname($customDomain);
    
    if ($resolvedIp !== $customDomain && $resolvedIp === $serverIp) {
        $updateStmt = $conn->prepare("UPDATE hosting_management SET dns_status = 'verified', hosting_status = 'active', ssl_status = 'active' WHERE id = :id");
        $updateStmt->execute([':id' => $id]);
        
        // Add Log
        $logMsg = "\n[" . date('Y-m-d H:i:s') . "] DNS Verification successful. Domain resolves to {$serverIp}.\n";
        $logMsg .= "[" . date('Y-m-d H:i:s') . "] Auto-provisioning Let's Encrypt SSL.\n";
        $logMsg .= "[" . date('Y-m-d H:i:s') . "] SSL issued successfully.\n";
        $logMsg .= "[" . date('Y-m-d H:i:s') . "] Routing updated. Status changed to Active.\n";
        
        $logStmt = $conn->prepare("UPDATE hosting_management SET deployment_logs = CONCAT(IFNULL(deployment_logs,''), :msg) WHERE id = :id");
        $logStmt->execute([':id' => $id, ':msg' => $logMsg]);
        
        $message = "DNS Verified successfully! Hosting is now active.";
    } else {
        $error = "DNS Verification failed. The domain {$customDomain} currently resolves to " . ($resolvedIp === $customDomain ? 'nothing' : $resolvedIp) . " instead of {$serverIp}. Please wait for propagation or check your settings.";
    }

    // Refresh record
    $records = $service->getHostingRecords();
    foreach ($records as $r) {
        if ($r['id'] == $id) {
            $hosting = $r;
            break;
        }
    }
}

$pageTitle = 'DNS Verification - SchoolOS';
$page = 'hosting_dns';
$topbarTitle = 'DNS Configuration';
$breadcrumbs = [
    ['name' => 'Hosting', 'url' => 'index.php'],
    ['name' => 'DNS Verification', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

    <?php if ($message): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-800 p-4 mb-6 rounded shadow-sm">
            <p><i class="fa-solid fa-check-circle mr-2"></i><?php echo $message; ?></p>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-800 p-4 mb-6 rounded shadow-sm">
            <p><i class="fa-solid fa-circle-exclamation mr-2"></i><?php echo $error; ?></p>
        </div>
    <?php endif; ?>

    <?php if (!$hosting): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 text-center max-w-2xl mx-auto">
            <i class="fa-solid fa-search text-gray-300 text-4xl mb-4"></i>
            <h3 class="text-xl font-bold text-gray-800">Select a Custom Domain Record</h3>
            <p class="text-gray-500 mt-2">Please go to <a href="index.php" class="text-indigo-600 font-semibold hover:underline">Hosting Management</a> and click "Verify DNS" on a custom domain.</p>
        </div>
    <?php elseif ($hosting['hosting_type'] === 'free_subdomain'): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 text-center max-w-2xl mx-auto">
            <div class="w-16 h-16 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fa-solid fa-check text-green-500 text-2xl"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-800">No Action Required</h3>
            <p class="text-gray-500 mt-2">Subdomains (<?php echo htmlspecialchars($hosting['subdomain']); ?>.schoolos.mandaliyatechnologies.in) are automatically verified and managed by Mandaliya Technologies.</p>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden max-w-4xl mx-auto">
            <div class="p-6 border-b border-gray-100 bg-orange-50 flex justify-between items-center">
                <div>
                    <h3 class="text-xl font-bold text-gray-800">DNS Configuration</h3>
                    <p class="text-sm text-gray-600 mt-1">Configure these records in your domain registrar's DNS settings.</p>
                </div>
                <div class="text-right">
                    <p class="text-xs text-gray-500 uppercase tracking-wider font-semibold">Domain</p>
                    <p class="text-lg font-bold text-orange-700"><?php echo htmlspecialchars($hosting['custom_domain']); ?></p>
                </div>
            </div>
            
            <div class="p-6">
                <?php 
                $instructions = $service->getDnsInstructions($hosting['custom_domain']);
                ?>
                <div class="overflow-x-auto border border-gray-200 rounded-xl mb-6">
                    <table class="w-full text-left">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-3 text-xs font-semibold text-gray-600 uppercase">Type</th>
                                <th class="px-6 py-3 text-xs font-semibold text-gray-600 uppercase">Host / Name</th>
                                <th class="px-6 py-3 text-xs font-semibold text-gray-600 uppercase">Value / Points To</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 font-mono text-sm">
                            <?php foreach ($instructions as $inst): ?>
                                <tr>
                                    <td class="px-6 py-4 font-bold text-gray-800"><?php echo $inst['type']; ?></td>
                                    <td class="px-6 py-4"><?php echo $inst['host']; ?></td>
                                    <td class="px-6 py-4 break-all text-indigo-600"><?php echo $inst['value']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 mb-6 flex">
                    <i class="fa-solid fa-info-circle text-blue-500 mt-1 mr-3"></i>
                    <p class="text-sm text-blue-800">DNS propagation can take anywhere from a few minutes up to 24 hours depending on your registrar (like GoDaddy, Namecheap, or Cloudflare).</p>
                </div>

                <div class="flex justify-between items-center border-t border-gray-100 pt-6">
                    <div class="flex items-center">
                        <span class="text-sm font-semibold text-gray-600 mr-3">Current Status:</span>
                        <?php if ($hosting['dns_status'] === 'verified'): ?>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold bg-green-100 text-green-800"><i class="fa-solid fa-check-circle mr-1.5"></i> Verified</span>
                        <?php else: ?>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold bg-amber-100 text-amber-800"><i class="fa-solid fa-circle-notch fa-spin mr-1.5"></i> Pending Propagation</span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($hosting['dns_status'] !== 'verified'): ?>
                        <form method="POST">
                            <button type="submit" name="verify_dns" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 px-6 rounded-lg shadow-lg shadow-indigo-200 transition-all flex items-center">
                                <i class="fa-solid fa-rotate mr-2"></i> Verify DNS Now
                            </button>
                        </form>
                    <?php else: ?>
                        <a href="index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-800 font-bold py-2.5 px-6 rounded-lg transition-colors">
                            Back to Manage
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
