<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$schools = [];

try {
    $query = "SELECT s.*, sub.plan_name 
              FROM schools s 
              LEFT JOIN subscriptions sub ON s.id = sub.school_id AND sub.status = 'active'
              ORDER BY s.created_at DESC";
    $stmt = $conn->query($query);
    if($stmt) {
        $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $error = "Error fetching data: " . $e->getMessage();
}

$pageTitle = 'School Reports - ShalaHub';
$page = 'reports'; // Will highlight if there's a reports link
$topbarTitle = 'School Reports';
$breadcrumbs = [
    ['name' => 'Reports', 'url' => ''],
    ['name' => 'Schools', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 md:p-8">
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <div>
                    <h3 class="text-2xl font-bold text-gray-900">School Data Report</h3>
                    <p class="text-sm text-gray-500 mt-1">Detailed list of all registered schools</p>
                </div>
                <div class="mt-4 md:mt-0 flex space-x-3">
                    <button onclick="window.print()" class="bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-print mr-2"></i> Print
                    </button>
                    <a href="export-excel.php?type=schools" class="bg-gray-900 hover:bg-black text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-download mr-2"></i> Export CSV
                    </a>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100 text-gray-500 text-xs font-semibold uppercase tracking-wider">
                                <th class="px-6 py-4">School Name</th>
                                <th class="px-6 py-4">Email / Phone</th>
                                <th class="px-6 py-4">Active Plan</th>
                                <th class="px-6 py-4">Joined Date</th>
                                <th class="px-6 py-4">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <?php if (count($schools) > 0): ?>
                                <?php foreach ($schools as $s): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="font-bold text-gray-800"><?php echo htmlspecialchars($s['school_name']); ?></div>
                                            <div class="text-xs text-gray-500"><?php echo htmlspecialchars($s['address'] ?? 'No Address'); ?></div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-gray-800 font-medium"><?php echo htmlspecialchars($s['email']); ?></div>
                                            <div class="text-xs text-gray-500"><?php echo htmlspecialchars($s['phone'] ?? '-'); ?></div>
                                        </td>
                                        <td class="px-6 py-4 text-gray-600 font-medium">
                                            <?php echo htmlspecialchars($s['plan_name'] ?? 'Free/None'); ?>
                                        </td>
                                        <td class="px-6 py-4 text-gray-500">
                                            <?php echo date('d M Y', strtotime($s['created_at'])); ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <?php if ($s['status'] == 'active'): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                    Active
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                    Inactive
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                        <p class="text-sm font-medium">No schools found.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
