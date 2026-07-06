<?php
session_start();
// if (!isset($_SESSION['super_admin_id'])) { header("Location: login.php"); exit; }

require_once '../config/db.php';
$page_title = "Global Partner Reports";

// Fetch all partners
$stmt = $pdo->prepare("
    SELECT p.id, p.partner_id as code, p.company_name, p.mobile, p.city, p.state, p.status, p.created_at, l.name as level_name
    FROM partners p
    LEFT JOIN partner_levels l ON p.level_id = l.id
    ORDER BY p.created_at DESC
");
$stmt->execute();
$partners = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all commissions
$stmt = $pdo->prepare("
    SELECT c.id, p.company_name, c.amount, c.tax_amount, c.net_amount, c.status, c.created_at 
    FROM partner_commissions c
    JOIN partners p ON c.partner_id = p.id
    ORDER BY c.created_at DESC
");
$stmt->execute();
$commissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Partner Reports - Super Admin</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
    
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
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
</head>
<body class="bg-slate-50 text-slate-800">

    <?php include 'includes/header.php'; ?>

    <div class="flex h-screen overflow-hidden mt-16">
        <?php include 'includes/sidebar.php'; ?>

        <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 ml-0 md:ml-64 transition-all duration-300">
            
            <div class="mb-6 flex justify-between items-center">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Global Partner Reports</h1>
                    <p class="text-slate-500 text-sm">Exportable directory and financial data</p>
                </div>
                <a href="partner_analytics.php" class="bg-slate-200 hover:bg-slate-300 text-slate-800 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                    <i class="fa-solid fa-chart-pie mr-1"></i> Back to Dashboard
                </a>
            </div>

            <!-- Partners Directory -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6 mb-8 overflow-x-auto">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2">Partner Directory</h3>
                <table id="partnersTable" class="w-full text-left border-collapse stripe hover">
                    <thead>
                        <tr class="bg-slate-50 text-slate-600 text-sm">
                            <th class="p-3 border-b">Joined Date</th>
                            <th class="p-3 border-b">Partner Code</th>
                            <th class="p-3 border-b">Company Name</th>
                            <th class="p-3 border-b">City/State</th>
                            <th class="p-3 border-b">Level</th>
                            <th class="p-3 border-b">Status</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        <?php foreach($partners as $p): ?>
                        <tr>
                            <td class="p-3 border-b"><?php echo date('d M Y', strtotime($p['created_at'])); ?></td>
                            <td class="p-3 border-b font-mono text-xs"><?php echo htmlspecialchars($p['code']); ?></td>
                            <td class="p-3 border-b font-medium"><?php echo htmlspecialchars($p['company_name']); ?></td>
                            <td class="p-3 border-b"><?php echo htmlspecialchars($p['city'] . ', ' . $p['state']); ?></td>
                            <td class="p-3 border-b"><?php echo htmlspecialchars($p['level_name']); ?></td>
                            <td class="p-3 border-b">
                                <span class="px-2 py-1 rounded-full text-xs font-semibold
                                    <?php 
                                        if($p['status'] == 'active') echo 'bg-green-100 text-green-700';
                                        elseif($p['status'] == 'pending') echo 'bg-amber-100 text-amber-700';
                                        else echo 'bg-red-100 text-red-700';
                                    ?>
                                ">
                                    <?php echo ucfirst(htmlspecialchars($p['status'])); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Global Commissions Report -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6 overflow-x-auto">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2">Global Commission Report</h3>
                <table id="commissionsTable" class="w-full text-left border-collapse stripe hover">
                    <thead>
                        <tr class="bg-slate-50 text-slate-600 text-sm">
                            <th class="p-3 border-b">Date</th>
                            <th class="p-3 border-b">Partner</th>
                            <th class="p-3 border-b">Gross Amount</th>
                            <th class="p-3 border-b">Tax</th>
                            <th class="p-3 border-b">Net Payable</th>
                            <th class="p-3 border-b">Status</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        <?php foreach($commissions as $comm): ?>
                        <tr>
                            <td class="p-3 border-b"><?php echo date('d M Y', strtotime($comm['created_at'])); ?></td>
                            <td class="p-3 border-b font-medium"><?php echo htmlspecialchars($comm['company_name']); ?></td>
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
                pageLength: 25,
                order: [[0, 'desc']],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search records..."
                }
            };

            $('#partnersTable').DataTable(tableConfig);
            $('#commissionsTable').DataTable(tableConfig);
        });
    </script>
</body>
</html>
