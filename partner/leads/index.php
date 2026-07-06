<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['partner_id'])) {
    header("Location: ../login.php");
    exit;
}

$pageTitle = 'Leads - SchoolOS Partner Portal';
$page = 'leads';
$topbarTitle = 'Lead Management';
$breadcrumbs = [
    ['name' => 'Dashboard', 'url' => '../dashboard.php'],
    ['name' => 'Leads', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6">
    <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-800">My Leads</h2>
        <a href="create.php" class="bg-sky-600 hover:bg-sky-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow-sm">
            <i class="fa-solid fa-plus mr-2"></i> Add New Lead
        </a>
    </div>

    <!-- Filters -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-100 mb-6 flex flex-wrap gap-4 items-end">
        <div class="w-full md:w-auto">
            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Status</label>
            <select id="filterStatus" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-sky-500 focus:border-sky-500 block w-full p-2">
                <option value="">All Statuses</option>
                <option value="New">New</option>
                <option value="Contacted">Contacted</option>
                <option value="Interested">Interested</option>
                <option value="Demo Scheduled">Demo Scheduled</option>
                <option value="Demo Completed">Demo Completed</option>
                <option value="Proposal Sent">Proposal Sent</option>
                <option value="Negotiation">Negotiation</option>
                <option value="Waiting">Waiting</option>
                <option value="Won">Won</option>
                <option value="Lost">Lost</option>
                <option value="Inactive">Inactive</option>
            </select>
        </div>
        <div class="w-full md:w-auto">
            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Priority</label>
            <select id="filterPriority" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-sky-500 focus:border-sky-500 block w-full p-2">
                <option value="">All Priorities</option>
                <option value="Low">Low</option>
                <option value="Medium">Medium</option>
                <option value="High">High</option>
                <option value="Urgent">Urgent</option>
            </select>
        </div>
        <div class="w-full md:w-auto mt-2 md:mt-0">
            <button id="resetFilters" class="text-gray-500 hover:text-gray-700 text-sm font-medium border border-gray-200 bg-gray-50 hover:bg-gray-100 px-4 py-2 rounded-lg transition-colors">
                <i class="fa-solid fa-rotate-right mr-1"></i> Reset
            </button>
        </div>
    </div>

    <!-- DataTable -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-0">
            <table id="leadsTable" class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase tracking-wider border-b border-slate-100">
                        <th class="p-4">ID</th>
                        <th class="p-4">School Details</th>
                        <th class="p-4">Contact</th>
                        <th class="p-4">Status</th>
                        <th class="p-4">Priority</th>
                        <th class="p-4">Added On</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <!-- Data loaded via AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- DataTables CSS & JS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<style>
    .dataTables_wrapper .dataTables_length select, .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #e2e8f0; border-radius: 0.5rem; padding: 0.25rem 0.5rem; outline: none;
    }
    .dataTables_wrapper .dataTables_filter input:focus { border-color: #0ea5e9; box-shadow: 0 0 0 2px rgba(14, 165, 233, 0.2); }
    table.dataTable.no-footer { border-bottom: 1px solid #f1f5f9; }
    table.dataTable thead th, table.dataTable thead td { border-bottom: 1px solid #f1f5f9; }
</style>
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    var table = $('#leadsTable').DataTable({
        "processing": true,
        "serverSide": true,
        "ajax": {
            "url": "ajax_leads.php",
            "type": "POST",
            "data": function(d) {
                d.status = $('#filterStatus').val();
                d.priority = $('#filterPriority').val();
            }
        },
        "order": [[5, "desc"]], // Sort by Added On by default
        "columns": [
            { "data": "id" },
            { 
                "data": "school_name",
                "render": function(data, type, row) {
                    return `
                        <div class="font-bold text-gray-800">${data}</div>
                        <div class="text-xs text-gray-500"><i class="fa-solid fa-location-dot mr-1"></i>${row.city || 'N/A'}</div>
                    `;
                }
            },
            { 
                "data": "principal_name",
                "render": function(data, type, row) {
                    return `
                        <div class="font-semibold text-gray-700">${data || row.contact_person || 'N/A'}</div>
                        <div class="text-xs text-gray-500"><i class="fa-solid fa-phone mr-1"></i>${row.mobile}</div>
                    `;
                }
            },
            { 
                "data": "status",
                "render": function(data) {
                    let color = 'bg-gray-100 text-gray-800';
                    if (['Won'].includes(data)) color = 'bg-emerald-100 text-emerald-800 border border-emerald-200';
                    else if (['Lost', 'Inactive'].includes(data)) color = 'bg-red-100 text-red-800';
                    else if (['New'].includes(data)) color = 'bg-blue-100 text-blue-800';
                    else if (['Contacted', 'Interested'].includes(data)) color = 'bg-purple-100 text-purple-800';
                    else if (['Demo Scheduled', 'Demo Completed', 'Proposal Sent', 'Negotiation'].includes(data)) color = 'bg-amber-100 text-amber-800';
                    
                    return `<span class="px-2.5 py-0.5 rounded-full text-xs font-semibold ${color}">${data}</span>`;
                }
            },
            { 
                "data": "priority",
                "render": function(data) {
                    let badge = '';
                    if (data === 'Urgent') badge = '<i class="fa-solid fa-fire text-red-500 mr-1"></i> <span class="text-red-600 font-bold">Urgent</span>';
                    else if (data === 'High') badge = '<span class="text-orange-500 font-semibold">High</span>';
                    else if (data === 'Medium') badge = '<span class="text-blue-500">Medium</span>';
                    else badge = '<span class="text-gray-500">Low</span>';
                    return badge;
                }
            },
            { "data": "created_at" },
            { 
                "data": "id",
                "orderable": false,
                "render": function(data, type, row) {
                    return `
                        <div class="flex justify-end space-x-2">
                            <a href="view.php?id=${data}" class="text-sky-600 hover:bg-sky-50 p-2 rounded-lg transition-colors" title="View Lead">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                            <a href="edit.php?id=${data}" class="text-amber-500 hover:bg-amber-50 p-2 rounded-lg transition-colors" title="Edit Lead">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                        </div>
                    `;
                }
            }
        ]
    });

    $('#filterStatus, #filterPriority').on('change', function() {
        table.draw();
    });

    $('#resetFilters').on('click', function() {
        $('#filterStatus').val('');
        $('#filterPriority').val('');
        table.search('').draw();
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
