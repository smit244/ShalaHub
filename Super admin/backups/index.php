<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$backups = [];
try {
    $stmt = $conn->query("SELECT * FROM system_backups ORDER BY created_at DESC");
    if($stmt) $backups = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

$pageTitle = 'System Backups - ShalaHub';
$page = 'settings'; 
$topbarTitle = 'Database Backups';
$breadcrumbs = [
    ['name' => 'Settings', 'url' => ''],
    ['name' => 'Backups', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 md:p-8">
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <div>
                    <h3 class="text-2xl font-bold text-gray-900 flex items-center">
                        <i class="fa-solid fa-database text-blue-600 mr-3"></i> Database Backups
                    </h3>
                    <p class="text-gray-500 mt-1">Generate and download secure `.sql` backups of your entire system.</p>
                </div>
                <div class="mt-4 md:mt-0">
                    <form action="generate.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg shadow transition-colors flex items-center">
                            <i class="fa-solid fa-plus mr-2"></i> Generate New Backup
                        </button>
                    </form>
                </div>
            </div>

            <?php if(isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
                    <p><i class="fa-solid fa-circle-check mr-2"></i><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                    <p><i class="fa-solid fa-circle-exclamation mr-2"></i><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100">
                                <th class="px-6 py-4 font-semibold text-gray-600 text-sm uppercase tracking-wider">#</th>
                                <th class="px-6 py-4 font-semibold text-gray-600 text-sm uppercase tracking-wider">File Name</th>
                                <th class="px-6 py-4 font-semibold text-gray-600 text-sm uppercase tracking-wider">Size</th>
                                <th class="px-6 py-4 font-semibold text-gray-600 text-sm uppercase tracking-wider">Generated At</th>
                                <th class="px-6 py-4 font-semibold text-gray-600 text-sm uppercase tracking-wider text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if(empty($backups)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                    <i class="fa-solid fa-folder-open text-4xl mb-3 text-gray-300"></i>
                                    <p>No backups found. Generate one now!</p>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach($backups as $index => $b): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4 text-gray-600"><?php echo $index + 1; ?></td>
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-gray-800 flex items-center">
                                            <i class="fa-solid fa-file-sql text-blue-500 mr-2"></i>
                                            <?php echo htmlspecialchars($b['file_name']); ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-gray-600">
                                        <span class="bg-gray-100 text-gray-700 px-3 py-1 rounded-full text-sm">
                                            <?php echo htmlspecialchars($b['file_size']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-gray-600">
                                        <?php echo date('d M Y, h:i A', strtotime($b['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <a href="download.php?id=<?php echo $b['id']; ?>" class="text-blue-600 hover:text-blue-800 bg-blue-50 hover:bg-blue-100 px-3 py-2 rounded transition-colors" title="Download">
                                            <i class="fa-solid fa-download"></i> Download
                                        </a>
                                        <a href="delete.php?id=<?php echo $b['id']; ?>" class="text-red-600 hover:text-red-800 bg-red-50 hover:bg-red-100 px-3 py-2 rounded transition-colors ml-2" title="Delete" onclick="return confirm('Are you sure you want to delete this backup file?');">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
