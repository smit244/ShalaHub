<?php
session_start();
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

require_once '../config/db.php';
$partner_id = $_SESSION['partner_id'];
$pageTitle = "Detailed Reports";

// Fetch leads for the report
$stmt = $pdo->prepare("SELECT id, school_name, contact_person, mobile, status, created_at, source FROM partner_leads WHERE partner_id = ? ORDER BY created_at DESC");
$stmt->execute([$partner_id]);
$leads = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch commissions
$stmt = $pdo->prepare("SELECT id, amount, tax_amount, net_amount, status, created_at, description FROM partner_commissions WHERE partner_id = ? AND status != 'Pending' ORDER BY created_at DESC");
$stmt->execute([$partner_id]);
$commissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-4 md:p-6 lg:p-8">
            
            <div class="mb-6 flex justify-between items-center">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Detailed Reports</h1>
                    <p class="text-slate-500 text-sm">Exportable data for Leads and Commissions</p>
                </div>
                <a href="analytics.php" class="bg-slate-200 hover:bg-slate-300 text-slate-800 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                    <i class="fa-solid fa-chart-pie mr-1"></i> Back to Dashboard
                </a>
            </div>

            <!-- Leads Report -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6 mb-8 overflow-x-auto">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2">Leads Report</h3>
                <table id="leadsTable" class="w-full text-left border-collapse stripe hover">
                    <thead>
                        <tr class="bg-slate-50 text-slate-600 text-sm">
                            <th class="p-3 border-b">Date</th>
                            <th class="p-3 border-b">School Name</th>
                            <th class="p-3 border-b">Contact Person</th>
                            <th class="p-3 border-b">Mobile</th>
                            <th class="p-3 border-b">Source</th>
                            <th class="p-3 border-b">Status</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        <?php foreach($leads as $lead): ?>
                        <tr>
                            <td class="p-3 border-b"><?php echo date('d M Y', strtotime($lead['created_at'])); ?></td>
                            <td class="p-3 border-b font-medium"><?php echo htmlspecialchars($lead['school_name']); ?></td>
                            <td class="p-3 border-b"><?php echo htmlspecialchars($lead['contact_person']); ?></td>
                            <td class="p-3 border-b"><?php echo htmlspecialchars($lead['mobile']); ?></td>
                            <td class="p-3 border-b"><?php echo htmlspecialchars($lead['source']); ?></td>
                            <td class="p-3 border-b">
                                <span class="px-2 py-1 rounded-full text-xs font-semibold
                                    <?php 
                                        if($lead['status'] == 'Won') echo 'bg-green-100 text-green-700';
                                        elseif($lead['status'] == 'Lost') echo 'bg-red-100 text-red-700';
                                        else echo 'bg-blue-100 text-blue-700';
                                    ?>
                                ">
                                    <?php echo htmlspecialchars($lead['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Commissions Report -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6 overflow-x-auto">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2">Commissions & Earnings Report</h3>
                <table id="commissionsTable" class="w-full text-left border-collapse stripe hover">
                    <thead>
                        <tr class="bg-slate-50 text-slate-600 text-sm">
                            <th class="p-3 border-b">Date</th>
                            <th class="p-3 border-b">Description</th>
                            <th class="p-3 border-b">Gross Amount</th>
                            <th class="p-3 border-b">Tax</th>
                            <th class="p-3 border-b">Net Earned</th>
                            <th class="p-3 border-b">Status</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        <?php foreach($commissions as $comm): ?>
                        <tr>
                            <td class="p-3 border-b"><?php echo date('d M Y', strtotime($comm['created_at'])); ?></td>
                            <td class="p-3 border-b"><?php echo htmlspecialchars($comm['description']); ?></td>
                            <td class="p-3 border-b">₹<?php echo number_format($comm['amount'], 2); ?></td>
                            <td class="p-3 border-b text-red-500">-₹<?php echo number_format($comm['tax_amount'], 2); ?></td>
                            <td class="p-3 border-b font-bold text-green-600">₹<?php echo number_format($comm['net_amount'], 2); ?></td>
                            <td class="p-3 border-b">
                                <span class="px-2 py-1 rounded-full text-xs font-semibold
                                    <?php 
                                        if($comm['status'] == 'Paid') echo 'bg-purple-100 text-purple-700';
                                        elseif($comm['status'] == 'Approved') echo 'bg-green-100 text-green-700';
                                        elseif($comm['status'] == 'Rejected') echo 'bg-red-100 text-red-700';
                                        else echo 'bg-orange-100 text-orange-700';
                                    ?>
                                ">
                                    <?php echo htmlspecialchars($comm['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    
    <!-- DataTables Buttons for Export -->
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>

    <script>
        $(document).ready(function() {
            const tableConfig = {
                dom: 'Bfrtip',
                buttons: [
                    'copy', 'csv', 'excel', 'pdf', 'print'
                ],
                pageLength: 10,
                order: [[0, 'desc']],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search records..."
                }
            };

            $('#leadsTable').DataTable(tableConfig);
            $('#commissionsTable').DataTable(tableConfig);
        });
    </script>
    <style>
        /* Tailwind styling for DataTables */
        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid #cbd5e1;
            border-radius: 0.375rem;
            padding: 0.25rem 0.5rem;
            outline: none;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #3b82f6 !important;
            color: white !important;
            border: none;
            border-radius: 0.375rem;
        }
    </style>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
