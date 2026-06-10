<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Fetch invoices
$invoices = [];
try {
    $stmt = $conn->query("
        SELECT i.*, s.school_name 
        FROM school_invoices i 
        JOIN schools s ON i.school_id = s.id 
        ORDER BY i.created_at DESC
    ");
    if($stmt) $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching invoices: " . $e->getMessage();
}

$pageTitle = 'Billing & Invoices - ShalaHub';
$page = 'billing';
$topbarTitle = 'Billing Management';
$breadcrumbs = [
    ['name' => 'Billing', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <!-- Main Dashboard Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 md:p-8">
            
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900">School Invoices</h2>
                    <p class="text-gray-500 text-sm">Manage billing and payments across all schools.</p>
                </div>
                <button class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg font-medium transition-colors shadow-sm flex items-center">
                    <i class="fa-solid fa-plus mr-2"></i> Create Invoice
                </button>
            </div>

            <?php if(isset($error)): ?>
                <div class="bg-red-50 text-red-600 p-4 rounded-lg mb-6 shadow-sm border border-red-100">
                    <i class="fa-solid fa-circle-exclamation mr-2"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100">
                                <th class="py-3 px-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Invoice #</th>
                                <th class="py-3 px-4 text-xs font-bold text-gray-500 uppercase tracking-wider">School Name</th>
                                <th class="py-3 px-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Amount</th>
                                <th class="py-3 px-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Due Date</th>
                                <th class="py-3 px-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="py-3 px-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php if (count($invoices) > 0): ?>
                                <?php foreach ($invoices as $inv): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="py-3 px-4 text-sm font-medium text-gray-900"><?php echo htmlspecialchars($inv['invoice_number'] ?? 'INV-'.$inv['id']); ?></td>
                                        <td class="py-3 px-4 text-sm text-gray-600 font-bold"><?php echo htmlspecialchars($inv['school_name']); ?></td>
                                        <td class="py-3 px-4 text-sm font-bold text-gray-900">₹<?php echo number_format($inv['amount'], 2); ?></td>
                                        <td class="py-3 px-4 text-sm text-gray-500"><?php echo htmlspecialchars($inv['due_date'] ?? 'N/A'); ?></td>
                                        <td class="py-3 px-4">
                                            <?php if ($inv['status'] == 'paid'): ?>
                                                <span class="px-2.5 py-1 bg-green-50 text-green-700 text-xs font-bold rounded-md">Paid</span>
                                            <?php elseif ($inv['status'] == 'unpaid'): ?>
                                                <span class="px-2.5 py-1 bg-yellow-50 text-yellow-700 text-xs font-bold rounded-md">Unpaid</span>
                                            <?php elseif ($inv['status'] == 'overdue'): ?>
                                                <span class="px-2.5 py-1 bg-red-50 text-red-700 text-xs font-bold rounded-md">Overdue</span>
                                            <?php else: ?>
                                                <span class="px-2.5 py-1 bg-gray-50 text-gray-700 text-xs font-bold rounded-md capitalize"><?php echo htmlspecialchars($inv['status']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            <button class="text-blue-600 hover:text-blue-800 text-sm font-medium mr-3">Mark Paid</button>
                                            <button class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-gray-500">
                                        <i class="fa-solid fa-file-invoice text-4xl mb-3 text-gray-300"></i>
                                        <p>No invoices generated yet.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
