<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../Super admin/config/database.php';
require_once __DIR__ . '/models/PartnerAuth.php';

if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();
$partner_id = $_SESSION['partner_id'];

// Fetch Partner & Wallet details
$partner = [];
try {
    $stmt = $conn->prepare("SELECT * FROM partners WHERE id = ?");
    $stmt->execute([$partner_id]);
    $partner = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Fetch Settings
$settings = ['minimum_payout' => 1000];
try {
    $stmtS = $conn->query("SELECT minimum_payout FROM partner_commission_settings LIMIT 1");
    $settings = $stmtS->fetch(PDO::FETCH_ASSOC) ?: $settings;
} catch (PDOException $e) {}

// Fetch Balances
$wallet_balance = (float)($partner['wallet_balance'] ?? 0);

$pending_balance = 0;
$lifetime_earnings = 0;
$total_withdrawn = 0;

try {
    // Pending Commissions
    $stmtP = $conn->prepare("SELECT SUM(COALESCE(NULLIF(net_amount, 0), amount)) FROM partner_commissions WHERE partner_id = ? AND status = 'Approved'");
    $stmtP->execute([$partner_id]);
    $pending_balance = (float)$stmtP->fetchColumn();

    // Lifetime Earnings (All Credits)
    $stmtL = $conn->prepare("SELECT SUM(amount) FROM partner_wallet_transactions WHERE partner_id = ? AND type = 'Credit'");
    $stmtL->execute([$partner_id]);
    $lifetime_earnings = (float)$stmtL->fetchColumn();

    // Total Withdrawn (All completed withdrawals)
    $stmtW = $conn->prepare("SELECT SUM(amount) FROM partner_withdrawals WHERE partner_id = ? AND status = 'Paid'");
    $stmtW->execute([$partner_id]);
    $total_withdrawn = (float)$stmtW->fetchColumn();
} catch (PDOException $e) {}

// Fetch Transactions
$transactions = [];
try {
    $stmtTx = $conn->prepare("SELECT * FROM partner_wallet_transactions WHERE partner_id = ? ORDER BY created_at DESC LIMIT 50");
    $stmtTx->execute([$partner_id]);
    $transactions = $stmtTx->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Fetch Withdrawals
$withdrawals = [];
try {
    $stmtWReq = $conn->prepare("SELECT * FROM partner_withdrawals WHERE partner_id = ? ORDER BY created_at DESC LIMIT 20");
    $stmtWReq->execute([$partner_id]);
    $withdrawals = $stmtWReq->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

$pageTitle = 'Wallet & Earnings - SchoolOS Partner Portal';
$page = 'wallet';
$topbarTitle = 'Wallet & Earnings';
$breadcrumbs = [
    ['name' => 'Dashboard', 'url' => 'dashboard.php'],
    ['name' => 'Wallet', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6">
    <?php require_once __DIR__ . '/includes/breadcrumbs.php'; ?>

    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-slate-800">My Wallet</h2>
        <?php if($wallet_balance >= $settings['minimum_payout']): ?>
        <button onclick="document.getElementById('withdrawModal').classList.remove('hidden')" class="bg-gradient-to-r from-emerald-500 to-teal-600 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-lg shadow-emerald-200 hover:-translate-y-0.5 hover:shadow-xl transition-all flex items-center">
            <i class="fa-solid fa-money-bill-transfer mr-2"></i> Request Withdrawal
        </button>
        <?php else: ?>
        <button disabled class="bg-slate-200 text-slate-500 cursor-not-allowed px-5 py-2.5 rounded-xl text-sm font-bold flex items-center" title="Minimum balance ₹<?php echo number_format($settings['minimum_payout']); ?> required">
            <i class="fa-solid fa-money-bill-transfer mr-2"></i> Withdraw (Min ₹<?php echo number_format($settings['minimum_payout']); ?>)
        </button>
        <?php endif; ?>
    </div>

    <?php if(isset($_SESSION['success'])): ?>
        <div class="bg-emerald-100 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded-lg shadow-sm flex items-center">
            <i class="fa-solid fa-circle-check mr-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    <?php if(isset($_SESSION['error'])): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg shadow-sm flex items-center">
            <i class="fa-solid fa-circle-exclamation mr-2"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Overview Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Available Balance -->
        <div class="bg-gradient-to-br from-emerald-500 to-teal-600 rounded-2xl p-6 text-white shadow-lg shadow-emerald-200 relative overflow-hidden">
            <div class="absolute top-0 right-0 p-4 opacity-20"><i class="fa-solid fa-wallet text-6xl"></i></div>
            <p class="text-emerald-100 text-sm font-semibold mb-1">Available Balance</p>
            <h3 class="text-3xl font-bold mb-4">₹<?php echo number_format($wallet_balance, 2); ?></h3>
            <p class="text-xs text-emerald-100 bg-black/10 inline-block px-2 py-1 rounded-md">Ready to withdraw</p>
        </div>

        <!-- Pending Balance -->
        <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm relative overflow-hidden group hover:border-amber-200 transition-colors">
            <div class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity"><i class="fa-solid fa-hourglass-half text-6xl text-amber-500"></i></div>
            <p class="text-slate-500 text-sm font-semibold mb-1">Pending Commissions</p>
            <h3 class="text-3xl font-bold text-slate-800 mb-4">₹<?php echo number_format($pending_balance, 2); ?></h3>
            <p class="text-xs text-amber-600 bg-amber-50 inline-block px-2 py-1 rounded-md">Awaiting Finance Approval</p>
        </div>

        <!-- Lifetime Earnings -->
        <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm relative overflow-hidden group hover:border-sky-200 transition-colors">
            <div class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity"><i class="fa-solid fa-chart-line text-6xl text-sky-500"></i></div>
            <p class="text-slate-500 text-sm font-semibold mb-1">Lifetime Earnings</p>
            <h3 class="text-3xl font-bold text-slate-800 mb-4">₹<?php echo number_format($lifetime_earnings, 2); ?></h3>
            <p class="text-xs text-sky-600 bg-sky-50 inline-block px-2 py-1 rounded-md">Total credits ever</p>
        </div>

        <!-- Total Withdrawn -->
        <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm relative overflow-hidden group hover:border-indigo-200 transition-colors">
            <div class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity"><i class="fa-solid fa-building-columns text-6xl text-indigo-500"></i></div>
            <p class="text-slate-500 text-sm font-semibold mb-1">Total Withdrawn</p>
            <h3 class="text-3xl font-bold text-slate-800 mb-4">₹<?php echo number_format($total_withdrawn, 2); ?></h3>
            <p class="text-xs text-indigo-600 bg-indigo-50 inline-block px-2 py-1 rounded-md">Successfully transferred</p>
        </div>
    </div>

    <!-- Tabs -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden mb-8">
        <div class="border-b border-slate-100 flex overflow-x-auto">
            <button onclick="switchTab('ledger')" id="tab-ledger" class="px-6 py-4 text-sm font-bold text-sky-600 border-b-2 border-sky-600 whitespace-nowrap"><i class="fa-solid fa-list-ul mr-2"></i> Transaction Ledger</button>
            <button onclick="switchTab('withdrawals')" id="tab-withdrawals" class="px-6 py-4 text-sm font-bold text-slate-500 hover:text-slate-700 whitespace-nowrap"><i class="fa-solid fa-money-bill-transfer mr-2"></i> Withdrawal History</button>
        </div>

        <!-- Ledger Tab -->
        <div id="content-ledger" class="p-0">
            <?php if(empty($transactions)): ?>
                <div class="p-8 text-center text-slate-500">No transactions found in your ledger.</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                <th class="p-4">Date & Time</th>
                                <th class="p-4">Type</th>
                                <th class="p-4">Description</th>
                                <th class="p-4 text-right">Amount (₹)</th>
                                <th class="p-4 text-right">Balance After (₹)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <?php foreach($transactions as $t): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="p-4">
                                    <div class="font-medium text-slate-800"><?php echo date('d M Y', strtotime($t['created_at'])); ?></div>
                                    <div class="text-xs text-slate-500"><?php echo date('h:i A', strtotime($t['created_at'])); ?></div>
                                </td>
                                <td class="p-4">
                                    <?php if($t['type'] === 'Credit'): ?>
                                        <span class="bg-emerald-100 text-emerald-700 px-2 py-1 rounded text-xs font-bold border border-emerald-200">CREDIT</span>
                                    <?php else: ?>
                                        <span class="bg-rose-100 text-rose-700 px-2 py-1 rounded text-xs font-bold border border-rose-200">DEBIT</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4">
                                    <div class="font-semibold text-slate-700"><?php echo htmlspecialchars($t['transaction_type']); ?></div>
                                    <div class="text-xs text-slate-500"><?php echo htmlspecialchars($t['description']); ?></div>
                                </td>
                                <td class="p-4 text-right font-bold <?php echo $t['type'] === 'Credit' ? 'text-emerald-600' : 'text-rose-600'; ?>">
                                    <?php echo $t['type'] === 'Credit' ? '+' : '-'; ?><?php echo number_format($t['amount'], 2); ?>
                                </td>
                                <td class="p-4 text-right font-bold text-slate-800">
                                    <?php echo number_format($t['balance_after'], 2); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Withdrawals Tab -->
        <div id="content-withdrawals" class="hidden p-0">
            <?php if(empty($withdrawals)): ?>
                <div class="p-8 text-center text-slate-500">No withdrawal requests found.</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                <th class="p-4">Date</th>
                                <th class="p-4">Amount (₹)</th>
                                <th class="p-4">Method & Details</th>
                                <th class="p-4">Status</th>
                                <th class="p-4">Admin Remarks / UTR</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <?php foreach($withdrawals as $w): 
                                $statusColors = [
                                    'Pending' => 'bg-amber-100 text-amber-800',
                                    'Approved' => 'bg-sky-100 text-sky-800',
                                    'Processing' => 'bg-indigo-100 text-indigo-800',
                                    'Paid' => 'bg-emerald-100 text-emerald-800',
                                    'Rejected' => 'bg-red-100 text-red-800',
                                    'Cancelled' => 'bg-slate-100 text-slate-800'
                                ];
                                $sc = $statusColors[$w['status']] ?? 'bg-slate-100 text-slate-800';
                            ?>
                            <tr class="hover:bg-slate-50">
                                <td class="p-4">
                                    <div class="font-medium text-slate-800"><?php echo date('d M Y', strtotime($w['created_at'])); ?></div>
                                    <div class="text-xs text-slate-500">Req ID: #<?php echo str_pad($w['id'], 5, '0', STR_PAD_LEFT); ?></div>
                                </td>
                                <td class="p-4 font-bold text-slate-800 text-base">
                                    <?php echo number_format($w['amount'], 2); ?>
                                </td>
                                <td class="p-4">
                                    <div class="font-semibold text-slate-700"><i class="fa-solid <?php echo $w['payment_method'] === 'UPI' ? 'fa-mobile-screen' : 'fa-building-columns'; ?> text-slate-400 w-4"></i> <?php echo htmlspecialchars($w['payment_method']); ?></div>
                                    <div class="text-xs text-slate-500 max-w-[200px] truncate" title="<?php echo htmlspecialchars($w['payment_details']); ?>"><?php echo htmlspecialchars($w['payment_details']); ?></div>
                                </td>
                                <td class="p-4">
                                    <span class="<?php echo $sc; ?> border border-black/5 px-2 py-1 rounded-full text-xs font-bold"><?php echo $w['status']; ?></span>
                                </td>
                                <td class="p-4">
                                    <?php if($w['transaction_id']): ?>
                                        <div class="text-xs font-bold text-slate-700">UTR: <?php echo htmlspecialchars($w['transaction_id']); ?></div>
                                    <?php endif; ?>
                                    <?php if($w['remarks']): ?>
                                        <div class="text-[11px] text-slate-500 italic mt-1"><?php echo htmlspecialchars($w['remarks']); ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Withdrawal Modal -->
<div id="withdrawModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[100] flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 flex justify-between items-center bg-slate-50">
            <h3 class="text-lg font-bold text-slate-800"><i class="fa-solid fa-money-bill-transfer text-emerald-500 mr-2"></i> Request Withdrawal</h3>
            <button type="button" onclick="document.getElementById('withdrawModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 transition-colors"><i class="fa-solid fa-xmark text-xl"></i></button>
        </div>
        <form action="controllers/WalletController.php" method="POST" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="request_withdrawal">

            <div class="mb-4 bg-emerald-50 border border-emerald-100 rounded-xl p-4 flex justify-between items-center">
                <div>
                    <p class="text-xs font-bold text-emerald-800 uppercase">Available</p>
                    <p class="text-xs text-emerald-600">to withdraw</p>
                </div>
                <div class="text-2xl font-bold text-emerald-700">₹<?php echo number_format($wallet_balance, 2); ?></div>
            </div>

            <div class="mb-4">
                <label class="block text-xs font-bold text-slate-500 mb-1">Withdrawal Amount (₹)</label>
                <input type="number" step="0.01" name="amount" min="<?php echo floatval($settings['minimum_payout']); ?>" max="<?php echo floatval($wallet_balance); ?>" required class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none font-bold text-slate-800 bg-slate-50" placeholder="e.g. 5000">
                <p class="text-[10px] text-slate-400 mt-1">Minimum withdrawal is ₹<?php echo number_format($settings['minimum_payout']); ?></p>
            </div>

            <div class="mb-4">
                <label class="block text-xs font-bold text-slate-500 mb-1">Payment Method</label>
                <select name="payment_method" id="payment_method" required class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none font-medium text-slate-700 bg-white" onchange="togglePaymentDetails()">
                    <option value="UPI" <?php echo $partner['upi_id'] ? 'selected' : ''; ?>>UPI</option>
                    <option value="Bank Transfer" <?php echo (!$partner['upi_id'] && $partner['bank_details']) ? 'selected' : ''; ?>>Bank Transfer</option>
                </select>
            </div>

            <div class="mb-4">
                <label class="block text-xs font-bold text-slate-500 mb-1" id="payment_details_label">UPI ID / Bank Details</label>
                <textarea name="payment_details" id="payment_details" rows="3" required class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none text-sm text-slate-700 bg-white"><?php echo htmlspecialchars($partner['upi_id'] ?: $partner['bank_details']); ?></textarea>
                <p class="text-[10px] text-slate-400 mt-1" id="payment_details_help">Enter your UPI ID (e.g. 9876543210@ybl).</p>
            </div>

            <div class="mb-6 flex items-center">
                <input type="checkbox" name="save_details" id="save_details" value="1" class="rounded border-slate-300 text-emerald-500 focus:ring-emerald-500" checked>
                <label for="save_details" class="ml-2 text-xs font-medium text-slate-600">Save payment details for future withdrawals</label>
            </div>

            <button type="submit" class="w-full bg-emerald-500 text-white font-bold py-3 rounded-xl hover:bg-emerald-600 transition-colors shadow-lg shadow-emerald-200">
                Submit Request
            </button>
        </form>
    </div>
</div>

<script>
    function switchTab(tab) {
        document.getElementById('content-ledger').classList.add('hidden');
        document.getElementById('content-withdrawals').classList.add('hidden');
        document.getElementById('tab-ledger').className = "px-6 py-4 text-sm font-bold text-slate-500 hover:text-slate-700 whitespace-nowrap";
        document.getElementById('tab-withdrawals').className = "px-6 py-4 text-sm font-bold text-slate-500 hover:text-slate-700 whitespace-nowrap";
        
        document.getElementById('content-' + tab).classList.remove('hidden');
        document.getElementById('tab-' + tab).className = "px-6 py-4 text-sm font-bold text-sky-600 border-b-2 border-sky-600 whitespace-nowrap";
    }

    function togglePaymentDetails() {
        const method = document.getElementById('payment_method').value;
        const label = document.getElementById('payment_details_label');
        const help = document.getElementById('payment_details_help');
        const input = document.getElementById('payment_details');
        
        const savedUpi = "<?php echo addslashes($partner['upi_id'] ?? ''); ?>";
        const savedBank = "<?php echo addslashes(str_replace(["\r", "\n"], ' ', $partner['bank_details'] ?? '')); ?>";

        if(method === 'UPI') {
            label.innerText = 'UPI ID';
            help.innerText = 'Enter your UPI ID (e.g. 9876543210@ybl)';
            input.value = savedUpi;
            input.placeholder = 'you@upi';
        } else {
            label.innerText = 'Bank Details';
            help.innerText = 'Account Name, Account Number, IFSC Code, Bank Name';
            input.value = savedBank;
            input.placeholder = "Acct Name: John Doe\nAcct No: 1234567890\nIFSC: SBIN0001234\nBank: SBI";
        }
    }
    
    // Init on load
    document.addEventListener('DOMContentLoaded', togglePaymentDetails);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
