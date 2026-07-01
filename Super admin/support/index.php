<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$tickets = [];
try {
    $query = "SELECT st.*, sch.school_name 
              FROM support_tickets st 
              LEFT JOIN schools sch ON st.school_id = sch.id 
              ORDER BY st.id DESC";
    $stmt = $conn->query($query);
    if($stmt) $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching tickets: " . $e->getMessage();
}

$pageTitle = 'Manage Support Tickets - SchoolOS';
$page = 'support';
$topbarTitle = 'Support Tickets';
$breadcrumbs = [
    ['name' => 'Support', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <!-- Main Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
            
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
            <?php if(isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
                </div>
            <?php endif; ?>

            <div class="flex justify-between items-center mb-6">
                <div>
                    <h3 class="text-2xl font-bold text-gray-800">All Support Tickets</h3>
                    <p class="text-sm text-gray-500 mt-1">Manage issues reported by schools</p>
                </div>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-200 text-gray-500 text-sm font-semibold uppercase tracking-wider">
                                <th class="px-6 py-4">Ticket ID</th>
                                <th class="px-6 py-4">School Name</th>
                                <th class="px-6 py-4">Subject</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (count($tickets) > 0): ?>
                                <?php foreach ($tickets as $ticket): ?>
                                    <tr class="table-row-hover transition-colors">
                                        <td class="px-6 py-4 text-sm font-bold text-indigo-600">
                                            #TKT-<?php echo str_pad($ticket['id'], 4, '0', STR_PAD_LEFT); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm font-bold text-gray-800">
                                            <?php echo htmlspecialchars($ticket['school_name'] ?? 'Unknown'); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600 font-medium truncate max-w-xs">
                                            <?php echo htmlspecialchars($ticket['subject']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <?php if ($ticket['status'] == 'open'): ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                                    <i class="fa-solid fa-circle text-[8px] mr-1.5"></i> Open
                                                </span>
                                            <?php elseif ($ticket['status'] == 'pending'): ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                                    <i class="fa-solid fa-circle text-[8px] mr-1.5"></i> Pending
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                    <i class="fa-solid fa-circle text-[8px] mr-1.5"></i> Closed
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-right text-sm font-medium">
                                            <a href="view.php?id=<?php echo $ticket['id']; ?>" class="text-indigo-600 hover:text-indigo-900 mx-1 bg-indigo-50 hover:bg-indigo-100 p-2 rounded-lg transition-colors" title="View & Reply">
                                                <i class="fa-solid fa-eye"></i> View Details
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                        <i class="fa-solid fa-inbox text-4xl mb-3 text-gray-300"></i>
                                        <p class="text-lg font-medium">Inbox Zero!</p>
                                        <p class="text-sm mt-1">There are no support tickets from schools right now.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
