<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['school_admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
$database = new Database();
$conn = $database->getConnection();

// Fetch Payments
$payments = [];
try {
    $stmt = $conn->prepare("SELECT sp.*, sub.plan_name FROM subscription_payments sp LEFT JOIN subscriptions sub ON sp.subscription_id = sub.id WHERE sp.school_id = :sid ORDER BY sp.created_at DESC");
    $stmt->bindParam(':sid', $school_id);
    $stmt->execute();
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Fetch Invoices
$invoices = [];
try {
    $stmt = $conn->prepare("SELECT si.*, sub.plan_name FROM school_invoices si LEFT JOIN subscriptions sub ON si.subscription_id = sub.id WHERE si.school_id = :sid ORDER BY si.created_at DESC");
    $stmt->bindParam(':sid', $school_id);
    $stmt->execute();
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

$pageTitle = 'Billing History - ShalaHub';
$page = 'subscription';
$topbarTitle = 'Billing & Invoices';
$breadcrumbs = [
    ['name' => 'Subscription', 'url' => 'index.php'],
    ['name' => 'Billing', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">

            
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-gray-900">Billing History</h1>
                <p class="text-gray-500">View your past payments and download invoices.</p>
            </div>

            <!-- Invoices Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-8">
                <div class="bg-gray-50 px-6 py-4 border-b border-gray-100">
                    <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-file-invoice mr-2 text-indigo-600"></i>Invoices</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider">
                                <th class="p-4 font-semibold border-b border-gray-100">Invoice No</th>
                                <th class="p-4 font-semibold border-b border-gray-100">Date</th>
                                <th class="p-4 font-semibold border-b border-gray-100">Plan</th>
                                <th class="p-4 font-semibold border-b border-gray-100">Total Amount</th>
                                <th class="p-4 font-semibold border-b border-gray-100">Status</th>
                                <th class="p-4 font-semibold border-b border-gray-100 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-gray-100">
                            <?php if(count($invoices) > 0): foreach($invoices as $inv): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="p-4 font-medium text-gray-900"><?php echo htmlspecialchars($inv['invoice_number']); ?></td>
                                <td class="p-4 text-gray-600"><?php echo date('d M Y', strtotime($inv['created_at'])); ?></td>
                                <td class="p-4 text-gray-600"><?php echo htmlspecialchars($inv['plan_name'] ?? 'Custom Plan'); ?></td>
                                <td class="p-4 font-semibold text-gray-900">₹<?php echo number_format($inv['total_amount'], 2); ?></td>
                                <td class="p-4">
                                    <?php if($inv['status'] == 'paid'): ?>
                                        <span class="bg-green-100 text-green-800 text-xs font-bold px-2 py-1 rounded-full"><i class="fa-solid fa-check mr-1"></i> Paid</span>
                                    <?php else: ?>
                                        <span class="bg-red-100 text-red-800 text-xs font-bold px-2 py-1 rounded-full"><i class="fa-solid fa-xmark mr-1"></i> <?php echo ucfirst($inv['status']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-right">
                                    <button class="text-indigo-600 hover:text-indigo-800 font-medium text-sm transition-colors" onclick="alert('PDF Generation would be triggered here.')">
                                        <i class="fa-solid fa-download mr-1"></i> Download
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr>
                                <td colspan="6" class="p-8 text-center text-gray-500">
                                    <i class="fa-solid fa-file-invoice-dollar text-4xl mb-3 text-gray-300 block"></i>
                                    No invoices found.
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Payment Logs -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="bg-gray-50 px-6 py-4 border-b border-gray-100">
                    <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-clock-rotate-left mr-2 text-indigo-600"></i>Payment Transactions</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider">
                                <th class="p-4 font-semibold border-b border-gray-100">Txn ID</th>
                                <th class="p-4 font-semibold border-b border-gray-100">Date & Time</th>
                                <th class="p-4 font-semibold border-b border-gray-100">Gateway</th>
                                <th class="p-4 font-semibold border-b border-gray-100">Amount</th>
                                <th class="p-4 font-semibold border-b border-gray-100">Status</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-gray-100">
                            <?php if(count($payments) > 0): foreach($payments as $pay): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="p-4 font-medium text-gray-600 font-mono text-xs"><?php echo htmlspecialchars($pay['transaction_id'] ?? $pay['razorpay_order_id']); ?></td>
                                <td class="p-4 text-gray-600"><?php echo date('d M Y, h:i A', strtotime($pay['created_at'])); ?></td>
                                <td class="p-4 text-gray-600 capitalize"><?php echo htmlspecialchars($pay['gateway_name']); ?></td>
                                <td class="p-4 font-semibold text-gray-900">₹<?php echo number_format($pay['amount'], 2); ?></td>
                                <td class="p-4">
                                    <?php if($pay['payment_status'] == 'success'): ?>
                                        <span class="text-green-600 font-semibold"><i class="fa-solid fa-circle-check mr-1"></i> Success</span>
                                    <?php elseif($pay['payment_status'] == 'failed'): ?>
                                        <span class="text-red-600 font-semibold"><i class="fa-solid fa-circle-xmark mr-1"></i> Failed</span>
                                    <?php else: ?>
                                        <span class="text-yellow-600 font-semibold"><i class="fa-solid fa-clock mr-1"></i> Pending</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr>
                                <td colspan="5" class="p-8 text-center text-gray-500">
                                    No payment transactions found.
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
