<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/services/HostingService.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$service = new HostingService();
$records = $service->getHostingRecords();

$pageTitle = 'Manage Hosting - SchoolOS';
$page = 'hosting_manage';
$topbarTitle = 'Hosting Management';
$breadcrumbs = [
    ['name' => 'Hosting', 'url' => 'index.php'],
    ['name' => 'Manage', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

    <div class="flex justify-between items-center mb-6">
        <div>
            <h3 class="text-2xl font-bold text-gray-800">Hosting Management</h3>
            <p class="text-sm text-gray-500 mt-1">Manage domain and hosting configurations for all schools</p>
        </div>
        <a href="add-school.php" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg shadow-md transition-colors flex items-center">
            <i class="fa-solid fa-plus mr-2"></i> Add School Hosting
        </a>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-gray-500 text-sm font-semibold uppercase tracking-wider">
                        <th class="px-6 py-4">School</th>
                        <th class="px-6 py-4">Domain/Subdomain</th>
                        <th class="px-6 py-4">Type</th>
                        <th class="px-6 py-4">DNS</th>
                        <th class="px-6 py-4">SSL</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (count($records) > 0): ?>
                        <?php foreach ($records as $record): ?>
                            <tr class="table-row-hover transition-colors">
                                <td class="px-6 py-4">
                                    <p class="font-bold text-gray-800 text-sm"><?php echo htmlspecialchars($record['school_name']); ?></p>
                                    <p class="text-xs text-gray-500 mt-1"><i class="fa-solid fa-envelope mr-1"></i><?php echo htmlspecialchars($record['email']); ?></p>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($record['hosting_type'] === 'free_subdomain'): ?>
                                        <a href="http://<?php echo htmlspecialchars($record['subdomain']); ?>.schoolos.mandaliyatechnologies.in" target="_blank" class="text-indigo-600 font-medium hover:underline flex items-center">
                                            <?php echo htmlspecialchars($record['subdomain']); ?>.schoolos.mandaliyatechnologies.in <i class="fa-solid fa-arrow-up-right-from-square text-[10px] ml-1"></i>
                                        </a>
                                    <?php else: ?>
                                        <a href="https://<?php echo htmlspecialchars($record['custom_domain']); ?>" target="_blank" class="text-orange-600 font-medium hover:underline flex items-center">
                                            <?php echo htmlspecialchars($record['custom_domain']); ?> <i class="fa-solid fa-arrow-up-right-from-square text-[10px] ml-1"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?php if ($record['hosting_type'] === 'free_subdomain'): ?>
                                        <span class="bg-indigo-50 text-indigo-700 px-2.5 py-1 rounded-full text-xs font-semibold">Subdomain</span>
                                    <?php else: ?>
                                        <span class="bg-orange-50 text-orange-700 px-2.5 py-1 rounded-full text-xs font-semibold">Custom</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($record['dns_status'] === 'verified'): ?>
                                        <span class="text-green-600 text-sm font-semibold flex items-center"><i class="fa-solid fa-circle-check mr-1.5"></i> Verified</span>
                                    <?php elseif ($record['dns_status'] === 'pending'): ?>
                                        <span class="text-amber-600 text-sm font-semibold flex items-center"><i class="fa-solid fa-clock mr-1.5"></i> Pending</span>
                                    <?php else: ?>
                                        <span class="text-red-600 text-sm font-semibold flex items-center"><i class="fa-solid fa-triangle-exclamation mr-1.5"></i> Failed</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($record['ssl_status'] === 'active'): ?>
                                        <span class="text-green-600 text-sm font-semibold flex items-center"><i class="fa-solid fa-lock mr-1.5"></i> Active</span>
                                    <?php else: ?>
                                        <span class="text-gray-400 text-sm font-semibold flex items-center"><i class="fa-solid fa-lock-open mr-1.5"></i> Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($record['hosting_status'] === 'active'): ?>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">Active</span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-800">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <?php if ($record['hosting_type'] === 'custom_domain' && $record['dns_status'] !== 'verified'): ?>
                                        <a href="dns-verification.php?id=<?php echo $record['id']; ?>" class="text-white bg-indigo-600 hover:bg-indigo-700 mx-1 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors shadow-sm">
                                            Verify DNS
                                        </a>
                                    <?php endif; ?>
                                    <a href="deployment-logs.php?id=<?php echo $record['id']; ?>" class="text-gray-500 hover:text-indigo-600 mx-1 bg-gray-50 hover:bg-indigo-50 p-2 rounded-lg transition-colors" title="View Logs">
                                        <i class="fa-solid fa-terminal"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-gray-500">
                                <i class="fa-solid fa-server text-4xl mb-3 text-gray-300"></i>
                                <p class="text-lg font-medium">No hosting records found</p>
                                <p class="text-sm mt-1">Start by adding a new school with a domain setup.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
