<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$pageTitle = 'Commission Ledger - SchoolOS';
$page = 'partner_commissions';
$topbarTitle = 'Finance & Commissions';
$breadcrumbs = [
    ['name' => 'Partners', 'url' => 'index.php'],
    ['name' => 'Commissions', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

// Fetch all commissions
$commissions = [];
try {
    $stmt = $conn->query("
        SELECT c.*, p.company_name, p.partner_id as partner_code, s.school_name, u.name as user_name
        FROM partner_commissions c
        JOIN partners p ON c.partner_id = p.id
        JOIN users u ON p.user_id = u.id
        LEFT JOIN schools s ON c.school_id = s.id
        ORDER BY c.created_at DESC
    ");
    $commissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Commissions Ledger Error: " . $e->getMessage());
}

// Helper for status badge
function getStatusBadge($status) {
    switch($status) {
        case 'Pending': return '<span class="bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold px-2 py-1 rounded-full"><i class="fa-solid fa-clock mr-1"></i> Pending</span>';
        case 'Approved': return '<span class="bg-sky-100 text-sky-800 border border-sky-200 text-xs font-bold px-2 py-1 rounded-full"><i class="fa-solid fa-thumbs-up mr-1"></i> Approved</span>';
        case 'Paid': return '<span class="bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold px-2 py-1 rounded-full"><i class="fa-solid fa-check-double mr-1"></i> Paid</span>';
        case 'Rejected': return '<span class="bg-red-100 text-red-800 border border-red-200 text-xs font-bold px-2 py-1 rounded-full"><i class="fa-solid fa-ban mr-1"></i> Rejected</span>';
        case 'Hold': return '<span class="bg-slate-100 text-slate-800 border border-slate-200 text-xs font-bold px-2 py-1 rounded-full"><i class="fa-solid fa-pause mr-1"></i> Hold</span>';
        case 'Reversed': return '<span class="bg-purple-100 text-purple-800 border border-purple-200 text-xs font-bold px-2 py-1 rounded-full"><i class="fa-solid fa-arrow-rotate-left mr-1"></i> Reversed</span>';
        default: return '<span class="bg-slate-100 text-slate-800 border border-slate-200 text-xs font-bold px-2 py-1 rounded-full">'.$status.'</span>';
    }
}
?>

<!-- Include DataTables -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.tailwindcss.min.css">
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.tailwindcss.min.js"></script>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6 md:p-8">
    <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

    <div class="flex justify-between items-center mb-6">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Commission Ledger</h2>
            <p class="text-slate-500 text-sm mt-1">Manage partner earnings, approvals, and payouts.</p>
        </div>
        <a href="settings.php" class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow-sm">
            <i class="fa-solid fa-gear mr-2"></i> Finance Settings
        </a>
    </div>

    <?php if(isset($_SESSION['success'])): ?>
        <div class="bg-emerald-100 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded shadow-sm flex justify-between items-center">
            <p><i class="fa-solid fa-circle-check mr-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
        </div>
    <?php endif; ?>
    <?php if(isset($_SESSION['error'])): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm flex justify-between items-center">
            <p><i class="fa-solid fa-circle-exclamation mr-2"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-6 overflow-x-auto">
            <table id="commissionsTable" class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="p-4 rounded-tl-lg">Date</th>
                        <th class="p-4">Partner</th>
                        <th class="p-4">School / Source</th>
                        <th class="p-4">Type</th>
                        <th class="p-4">Gross (₹)</th>
                        <th class="p-4">Tax (₹)</th>
                        <th class="p-4">Net (₹)</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 rounded-tr-lg text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <?php foreach($commissions as $c): ?>
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="p-4 whitespace-nowrap">
                            <span class="font-medium text-slate-800"><?php echo date('d M Y', strtotime($c['created_at'])); ?></span>
                            <span class="block text-xs text-slate-500"><?php echo date('h:i A', strtotime($c['created_at'])); ?></span>
                        </td>
                        <td class="p-4">
                            <div class="font-bold text-slate-800"><?php echo htmlspecialchars($c['company_name'] ?: $c['user_name']); ?></div>
                            <div class="text-xs text-sky-600 font-medium"><?php echo htmlspecialchars($c['partner_code']); ?></div>
                        </td>
                        <td class="p-4">
                            <div class="font-bold text-slate-700"><?php echo htmlspecialchars($c['school_name'] ?: 'N/A'); ?></div>
                            <div class="text-[10px] text-slate-400 max-w-[200px] truncate" title="<?php echo htmlspecialchars($c['description']); ?>"><?php echo htmlspecialchars($c['description']); ?></div>
                        </td>
                        <td class="p-4">
                            <span class="bg-slate-100 text-slate-700 px-2 py-0.5 rounded text-xs font-semibold border border-slate-200">
                                <?php echo htmlspecialchars($c['commission_type']); ?>
                            </span>
                        </td>
                        <td class="p-4 font-semibold text-slate-800">
                            <?php echo number_format($c['amount'], 2); ?>
                            <span class="block text-[10px] text-slate-400">@ <?php echo floatval($c['commission_percent']); ?>%</span>
                        </td>
                        <td class="p-4 text-red-500 font-medium">-<?php echo number_format($c['tax_amount'], 2); ?></td>
                        <td class="p-4 font-bold text-emerald-600 text-base">₹<?php echo number_format($c['net_amount'], 2); ?></td>
                        <td class="p-4">
                            <?php echo getStatusBadge($c['status']); ?>
                        </td>
                        <td class="p-4 text-center">
                            <div class="flex flex-col gap-1.5 items-center">
                            <?php if($c['status'] === 'Pending' || $c['status'] === 'Hold'): ?>
                                <button onclick="openActionModal(<?php echo $c['id']; ?>, 'Approved')" class="bg-emerald-50 text-emerald-600 hover:bg-emerald-100 px-3 py-1.5 rounded text-xs font-bold transition-colors w-[100px] text-left"><i class="fa-solid fa-check w-4"></i> Approve</button>
                                <button onclick="openActionModal(<?php echo $c['id']; ?>, 'Rejected')" class="bg-red-50 text-red-600 hover:bg-red-100 px-3 py-1.5 rounded text-xs font-bold transition-colors w-[100px] text-left"><i class="fa-solid fa-xmark w-4"></i> Reject</button>
                            <?php elseif($c['status'] === 'Approved'): ?>
                                <button onclick="openActionModal(<?php echo $c['id']; ?>, 'Paid')" class="bg-blue-50 text-blue-600 hover:bg-blue-100 px-3 py-1.5 rounded text-xs font-bold transition-colors w-[120px] text-left"><i class="fa-solid fa-money-bill-wave w-4"></i> Mark Paid</button>
                                <form method="POST" action="pay_commission.php" onsubmit="return confirm('Process payout via Razorpay?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <input type="hidden" name="action" value="pay_razorpay">
                                    <input type="hidden" name="commission_id" value="<?php echo $c['id']; ?>">
                                    <button type="submit" class="bg-indigo-50 text-indigo-600 hover:bg-indigo-100 px-3 py-1.5 rounded text-xs font-bold transition-colors w-[120px] text-left"><i class="fa-brands fa-cc-amazon-pay w-4"></i> Pay Razorpay</button>
                                </form>
                            <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- Action Modal -->
<div id="actionModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm overflow-hidden">
        <form action="CommissionController.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="commission_id" id="modal_commission_id" value="">
            <input type="hidden" name="status" id="modal_status" value="">
            
            <div class="p-6 text-center">
                <div class="w-16 h-16 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center mx-auto mb-4 text-2xl" id="modal_icon">
                    <i class="fa-solid fa-question"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800 mb-2" id="modal_title">Confirm Action</h3>
                <p class="text-sm text-slate-500 mb-6" id="modal_message">Are you sure you want to update this commission?</p>
                
                <div class="flex justify-center gap-3">
                    <button type="button" onclick="document.getElementById('actionModal').classList.add('hidden')" class="px-4 py-2 text-slate-600 font-semibold hover:bg-slate-50 rounded-lg transition-colors border border-slate-200">Cancel</button>
                    <button type="submit" class="px-4 py-2 text-white font-semibold rounded-lg transition-colors" id="modal_btn">Confirm</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('#commissionsTable').DataTable({
            "order": [],
            "pageLength": 25,
            "dom": '<"flex flex-col md:flex-row justify-between items-center mb-4"lf>rt<"flex flex-col md:flex-row justify-between items-center mt-4"ip>',
            "language": {
                "search": "",
                "searchPlaceholder": "Search ledger...",
                "lengthMenu": "Show _MENU_"
            }
        });
        
        // Tailwind styling for DataTable inputs
        $('.dataTables_filter input').addClass('border border-slate-200 rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-sky-500 outline-none ml-2');
        $('.dataTables_length select').addClass('border border-slate-200 rounded-lg px-3 py-1.5 text-sm focus:ring-2 focus:ring-sky-500 outline-none ml-2');
    });

    function openActionModal(id, status) {
        document.getElementById('modal_commission_id').value = id;
        document.getElementById('modal_status').value = status;
        document.getElementById('actionModal').classList.remove('hidden');
        
        let icon = document.getElementById('modal_icon');
        let btn = document.getElementById('modal_btn');
        let title = document.getElementById('modal_title');
        
        if(status === 'Approved') {
            icon.innerHTML = '<i class="fa-solid fa-check text-emerald-500"></i>';
            icon.className = "w-16 h-16 rounded-full bg-emerald-50 flex items-center justify-center mx-auto mb-4 text-2xl";
            btn.className = "px-6 py-2 bg-emerald-500 hover:bg-emerald-600 text-white font-semibold rounded-lg transition-colors";
            btn.innerText = "Approve";
            title.innerText = "Approve Commission";
        } else if(status === 'Rejected') {
            icon.innerHTML = '<i class="fa-solid fa-xmark text-red-500"></i>';
            icon.className = "w-16 h-16 rounded-full bg-red-50 flex items-center justify-center mx-auto mb-4 text-2xl";
            btn.className = "px-6 py-2 bg-red-500 hover:bg-red-600 text-white font-semibold rounded-lg transition-colors";
            btn.innerText = "Reject";
            title.innerText = "Reject Commission";
        } else if(status === 'Paid') {
            icon.innerHTML = '<i class="fa-solid fa-money-bill-wave text-blue-500"></i>';
            icon.className = "w-16 h-16 rounded-full bg-blue-50 flex items-center justify-center mx-auto mb-4 text-2xl";
            btn.className = "px-6 py-2 bg-blue-500 hover:bg-blue-600 text-white font-semibold rounded-lg transition-colors";
            btn.innerText = "Mark Paid";
            title.innerText = "Mark as Paid";
        }
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
