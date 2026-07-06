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

// Fetch Levels for Filter
$levels = [];
try {
    $stmt = $conn->query("SELECT id, name FROM partner_levels ORDER BY commission_percent ASC");
    if($stmt) $levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {}

$pageTitle = 'Manage Partners - SchoolOS';
$page = 'partners';
$topbarTitle = 'Partners Management';
$breadcrumbs = [
    ['name' => 'Partners', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<!-- DataTables CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.tailwindcss.min.css">
<!-- DataTables JS & Buttons -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.tailwindcss.min.js"></script>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    
    <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

    <?php if(isset($_SESSION['success'])): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <p><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
        </div>
    <?php endif; ?>

    <?php if(isset($_SESSION['error'])): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
            <p><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
        </div>
    <?php endif; ?>

    <div class="flex justify-between items-center mb-6">
        <div>
            <h3 class="text-2xl font-bold text-gray-800">All Partners</h3>
            <p class="text-sm text-gray-500 mt-1">Manage sales partners, levels, and commissions.</p>
        </div>
        <div class="flex space-x-3">
            <button onclick="copyPartnerRegLink()" class="bg-sky-600 hover:bg-sky-700 text-white font-semibold py-2 px-4 rounded-lg shadow-md transition-colors flex items-center">
                <i class="fa-solid fa-link mr-2"></i> Copy Registration Link
            </button>
            <a href="export.php?format=csv" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2 px-4 rounded-lg shadow-md transition-colors flex items-center">
                <i class="fa-solid fa-file-csv mr-2"></i> Export CSV
            </a>
            <a href="create.php" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg shadow-md transition-colors flex items-center">
                <i class="fa-solid fa-plus mr-2"></i> Add New Partner
            </a>
            
            <script>
            function copyPartnerRegLink() {
                const protocol = window.location.protocol;
                const host = window.location.host;
                const link = protocol + "//" + host + "/schoolos/partner-register.php";
                navigator.clipboard.writeText(link).then(() => {
                    alert("Partner Registration Link copied to clipboard:\n" + link);
                });
            }
            </script>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex items-center gap-4">
        <div>
            <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wider">Status</label>
            <select id="filterStatus" class="border border-gray-200 rounded-lg px-3 py-1.5 text-sm outline-none focus:border-indigo-500 min-w-[150px]">
                <option value="">All Statuses</option>
                <option value="Active">Active</option>
                <option value="Pending">Pending</option>
                <option value="Suspended">Suspended</option>
                <option value="Inactive">Inactive</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wider">Level</label>
            <select id="filterLevel" class="border border-gray-200 rounded-lg px-3 py-1.5 text-sm outline-none focus:border-indigo-500 min-w-[150px]">
                <option value="">All Levels</option>
                <?php foreach($levels as $lvl): ?>
                    <option value="<?php echo htmlspecialchars($lvl['name']); ?>"><?php echo htmlspecialchars($lvl['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden p-6">
        <table id="partnersTable" class="w-full text-left border-collapse stripe hover" style="width:100%">
            <thead>
                <tr class="text-gray-500 text-xs uppercase tracking-wider">
                    <th>Partner</th>
                    <th>ID & Details</th>
                    <th>Level</th>
                    <th>Wallet</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <!-- Populated via AJAX -->
            </tbody>
        </table>
    </div>
</main>

<script>
$(document).ready(function() {
    var table = $('#partnersTable').DataTable({
        "processing": true,
        "serverSide": true,
        "ajax": {
            "url": "ajax_partners.php",
            "type": "POST",
            "data": function(d) {
                d.status = $('#filterStatus').val();
                d.level = $('#filterLevel').val();
            }
        },
        "columns": [
            { 
                "data": "partner_name",
                "render": function(data, type, row) {
                    let initialsUrl = `https://ui-avatars.com/api/?name=${encodeURIComponent(data)}&background=random&color=fff`;
                    let photo = row.profile_photo ? `/schoolos/uploads/partners/${row.profile_photo}` : initialsUrl;
                    return `
                    <div class="flex items-center space-x-3">
                        <img src="${photo}" onerror="this.src='${initialsUrl}'" class="w-10 h-10 rounded-full object-cover bg-gray-100 border">
                        <div>
                            <p class="text-sm font-semibold text-gray-800">${data}</p>
                            <p class="text-xs text-gray-500">${row.company_name || 'Individual'}</p>
                        </div>
                    </div>`;
                }
            },
            { 
                "data": "partner_id",
                "render": function(data, type, row) {
                    return `
                        <span class="font-mono text-sm font-semibold text-indigo-600 bg-indigo-50 px-2 py-1 rounded">${data}</span>
                        <p class="text-xs text-gray-500 mt-1"><i class="fa-solid fa-phone mr-1"></i> ${row.mobile}</p>
                    `;
                }
            },
            { 
                "data": "level_name",
                "render": function(data, type, row) {
                    return `
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800 border border-amber-200 shadow-sm">${data}</span>
                        <p class="text-xs font-semibold text-gray-600 mt-1">${row.commission_percent}% Comm.</p>
                    `;
                }
            },
            { 
                "data": "wallet_balance",
                "render": function(data, type, row) {
                    return `<span class="font-semibold text-emerald-600">₹${data}</span>`;
                }
            },
            { 
                "data": "status",
                "render": function(data, type, row) {
                    let badgeClass = 'bg-gray-100 text-gray-800';
                    if(data == 'active') badgeClass = 'bg-emerald-100 text-emerald-800';
                    if(data == 'inactive') badgeClass = 'bg-red-100 text-red-800';
                    if(data == 'suspended') badgeClass = 'bg-orange-100 text-orange-800';
                    if(data == 'pending') badgeClass = 'bg-blue-100 text-blue-800';
                    
                    return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize ${badgeClass}">${data}</span>`;
                }
            },
            { "data": "created_at" },
            { 
                "data": "id",
                "orderable": false,
                "className": "text-right",
                "render": function(data, type, row) {
                    return `
                        <div class="flex justify-end space-x-2">
                            <a href="profile.php?id=${data}" class="text-indigo-500 hover:text-indigo-700 bg-indigo-50 hover:bg-indigo-100 p-2 rounded-lg transition-colors" title="View Profile">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                            <a href="edit.php?id=${data}" class="text-blue-500 hover:text-blue-700 bg-blue-50 hover:bg-blue-100 p-2 rounded-lg transition-colors" title="Edit">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </a>
                        </div>
                    `;
                }
            }
        ],
        "order": [[5, "desc"]], // Sort by created_at desc
        "language": {
            "search": "",
            "searchPlaceholder": "Search partners..."
        }
    });

    // Custom Filters
    $('#filterStatus, #filterLevel').on('change', function() {
        table.draw();
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
