<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$statusFilter = $_GET['status'] ?? '';

// Fetch withdrawals
$query = "
    SELECT w.*, p.company_name as partner_name, p.partner_id as p_id, p.mobile
    FROM partner_withdrawals w
    JOIN partners p ON w.partner_id = p.id
";
$params = [];
if ($statusFilter) {
    $query .= " WHERE w.status = ?";
    $params[] = $statusFilter;
}
$query .= " ORDER BY w.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$withdrawals = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Partner Withdrawals - SchoolOS Super Admin';
$currentPage = 'partner_withdrawals';
$basePath = '/schoolos/Super admin/';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="content-wrapper bg-slate-50 min-h-screen p-6">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Withdrawal Requests</h2>
                <p class="text-sm text-slate-500 mt-1">Manage payout requests from partners</p>
            </div>
            <div class="mt-4 md:mt-0">
                <form action="" method="GET" class="flex gap-2">
                    <select name="status" onchange="this.form.submit()" class="bg-white border border-slate-200 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
                        <option value="">All Statuses</option>
                        <option value="Pending" <?php echo $statusFilter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Approved" <?php echo $statusFilter === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="Processing" <?php echo $statusFilter === 'Processing' ? 'selected' : ''; ?>>Processing</option>
                        <option value="Paid" <?php echo $statusFilter === 'Paid' ? 'selected' : ''; ?>>Paid</option>
                        <option value="Rejected" <?php echo $statusFilter === 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </form>
            </div>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="bg-emerald-100 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="p-4 border-b border-slate-100">Date & ID</th>
                            <th class="p-4 border-b border-slate-100">Partner</th>
                            <th class="p-4 border-b border-slate-100">Amount</th>
                            <th class="p-4 border-b border-slate-100">Payment Details</th>
                            <th class="p-4 border-b border-slate-100">Status</th>
                            <th class="p-4 border-b border-slate-100 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        <?php if(empty($withdrawals)): ?>
                            <tr>
                                <td colspan="6" class="p-8 text-center text-slate-500">No withdrawal requests found.</td>
                            </tr>
                        <?php else: foreach($withdrawals as $w): 
                            $statusColors = [
                                'Pending' => 'bg-amber-100 text-amber-800 border-amber-200',
                                'Approved' => 'bg-sky-100 text-sky-800 border-sky-200',
                                'Processing' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                                'Paid' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                'Rejected' => 'bg-rose-100 text-rose-800 border-rose-200',
                                'Cancelled' => 'bg-slate-100 text-slate-800 border-slate-200'
                            ];
                            $sc = $statusColors[$w['status']] ?? $statusColors['Pending'];
                        ?>
                        <tr class="hover:bg-slate-50 transition-colors group">
                            <td class="p-4">
                                <div class="font-medium text-slate-800"><?php echo date('d M Y', strtotime($w['created_at'])); ?></div>
                                <div class="text-[10px] font-mono text-slate-500">REQ-#<?php echo str_pad($w['id'], 5, '0', STR_PAD_LEFT); ?></div>
                            </td>
                            <td class="p-4">
                                <div class="font-bold text-sky-600"><?php echo htmlspecialchars($w['partner_name']); ?></div>
                                <div class="text-xs text-slate-500"><?php echo htmlspecialchars($w['p_id']); ?> • <?php echo htmlspecialchars($w['mobile']); ?></div>
                            </td>
                            <td class="p-4">
                                <div class="font-bold text-slate-800 text-base">₹<?php echo number_format($w['amount'], 2); ?></div>
                            </td>
                            <td class="p-4 max-w-[200px]">
                                <div class="font-semibold text-slate-700 text-xs mb-1"><i class="fa-solid <?php echo $w['payment_method'] === 'UPI' ? 'fa-mobile-screen' : 'fa-building-columns'; ?> mr-1"></i> <?php echo htmlspecialchars($w['payment_method']); ?></div>
                                <div class="text-[11px] text-slate-500 break-words leading-tight bg-slate-50 p-1.5 rounded border border-slate-100"><?php echo nl2br(htmlspecialchars($w['payment_details'])); ?></div>
                            </td>
                            <td class="p-4">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border <?php echo $sc; ?>"><?php echo $w['status']; ?></span>
                                <?php if($w['transaction_id']): ?>
                                    <div class="text-[10px] text-slate-500 mt-1 font-mono">UTR: <?php echo htmlspecialchars($w['transaction_id']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="p-4 text-right">
                                <?php if($w['status'] === 'Pending' || $w['status'] === 'Approved'): ?>
                                    <form method="POST" action="pay_withdrawal.php" class="inline-block mr-2">
                                        <input type="hidden" name="withdrawal_id" value="<?php echo $w['id']; ?>">
                                        <button type="submit" class="bg-indigo-50 text-indigo-600 hover:bg-indigo-100 border border-indigo-200 px-3 py-1.5 rounded-lg text-xs font-bold transition-colors shadow-sm">
                                            <i class="fa-brands fa-amazon-pay"></i> Pay Razorpay
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <button onclick="openActionModal(<?php echo htmlspecialchars(json_encode($w)); ?>)" class="bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 text-slate-700 px-3 py-1.5 rounded-lg text-xs font-bold transition-colors shadow-sm">
                                    Update <i class="fa-solid fa-chevron-down ml-1 text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Action Modal -->
<div id="actionModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[100] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
            <h3 class="font-bold text-slate-800">Update Withdrawal Status</h3>
            <button onclick="document.getElementById('actionModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="WithdrawalController.php" method="POST" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="withdrawal_id" id="modal_withdrawal_id">
            
            <div class="mb-4 bg-slate-50 p-3 rounded-lg border border-slate-100">
                <p class="text-xs text-slate-500">Partner: <span id="modal_partner" class="font-bold text-slate-700"></span></p>
                <p class="text-xs text-slate-500 mt-1">Amount: <span id="modal_amount" class="font-bold text-slate-800 text-sm"></span></p>
            </div>

            <div class="mb-4">
                <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                <select name="status" id="modal_status" class="w-full px-3 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-sky-500 bg-white text-sm" onchange="toggleFields()">
                    <option value="Pending">Pending</option>
                    <option value="Approved">Approved (Ready for payment)</option>
                    <option value="Processing">Processing (Bank processing)</option>
                    <option value="Paid">Paid (Money sent)</option>
                    <option value="Rejected">Rejected (Refund to wallet)</option>
                </select>
                <p class="text-[10px] text-slate-400 mt-1" id="status_help"></p>
            </div>

            <div class="mb-4 hidden" id="transaction_group">
                <label class="block text-xs font-bold text-slate-700 mb-1">Transaction ID / UTR Number</label>
                <input type="text" name="transaction_id" id="modal_transaction_id" class="w-full px-3 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-sky-500 text-sm" placeholder="e.g. UTR123456789">
            </div>

            <div class="mb-5">
                <label class="block text-xs font-bold text-slate-700 mb-1">Admin Remarks</label>
                <textarea name="remarks" id="modal_remarks" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-sky-500 text-sm" placeholder="Optional notes for partner..."></textarea>
            </div>

            <div class="flex justify-end gap-3">
                <button type="button" onclick="document.getElementById('actionModal').classList.add('hidden')" class="px-4 py-2 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Cancel</button>
                <button type="submit" class="px-4 py-2 text-sm font-bold text-white bg-sky-600 hover:bg-sky-700 rounded-lg shadow-sm">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openActionModal(data) {
    document.getElementById('modal_withdrawal_id').value = data.id;
    document.getElementById('modal_partner').innerText = data.partner_name;
    document.getElementById('modal_amount').innerText = '₹' + parseFloat(data.amount).toLocaleString('en-IN', {minimumFractionDigits: 2});
    document.getElementById('modal_status').value = data.status;
    document.getElementById('modal_transaction_id').value = data.transaction_id || '';
    document.getElementById('modal_remarks').value = data.remarks || '';
    
    toggleFields();
    document.getElementById('actionModal').classList.remove('hidden');
}

function toggleFields() {
    const status = document.getElementById('modal_status').value;
    const txGroup = document.getElementById('transaction_group');
    const help = document.getElementById('status_help');
    
    if (status === 'Paid') {
        txGroup.classList.remove('hidden');
        help.innerText = 'Required: Provide the Bank UTR or Transaction ID.';
    } else {
        txGroup.classList.add('hidden');
        if (status === 'Rejected') {
            help.innerText = 'Warning: This will refund the amount back to the partner\'s wallet.';
        } else {
            help.innerText = '';
        }
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
