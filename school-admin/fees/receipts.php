<?php
$page = 'fees';
$pageTitle = 'Fee Receipts - Schoolos';
$topbarTitle = 'Receipts';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Fee Receipts</h1>
            <p class="text-sm text-gray-500 mt-1">View and print past fee receipts.</p>
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                        <th class="p-4">Receipt No</th>
                        <th class="p-4">Date</th>
                        <th class="p-4">Student</th>
                        <th class="p-4">Amount</th>
                        <th class="p-4">Mode</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php
                    $database = new Database();
                    $conn = $database->getConnection();
                    $school_id = $_SESSION['school_id'] ?? 0;
                    
                    if ($conn) {
                        try {
                            $query = "SELECT fp.*, s.first_name, s.last_name, c.class_name 
                                      FROM fee_payments fp 
                                      JOIN students s ON fp.student_id = s.id 
                                      LEFT JOIN classes c ON s.class_id = c.id
                                      WHERE s.school_id = :sid ORDER BY fp.id DESC LIMIT 50";
                            $stmt = $conn->prepare($query);
                            $stmt->execute([':sid' => $school_id]);
                            $receipts = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } catch (PDOException $e) {}
                    }
                    ?>
                    
                    <?php if (empty($receipts)): ?>
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-500">
                                <i class="fa-solid fa-receipt text-4xl mb-3 text-gray-300"></i>
                                <p>No receipts found.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($receipts as $r): ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="p-4 font-semibold text-gray-900"><?php echo htmlspecialchars($r['receipt_no']); ?></td>
                            <td class="p-4 text-sm text-gray-500"><?php echo date('d M, Y', strtotime($r['payment_date'])); ?></td>
                            <td class="p-4">
                                <p class="font-medium text-gray-900"><?php echo htmlspecialchars($r['first_name'] . ' ' . $r['last_name']); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($r['class_name'] ?? ''); ?></p>
                            </td>
                            <td class="p-4 font-bold text-indigo-600">₹<?php echo number_format($r['amount'], 2); ?></td>
                            <td class="p-4 text-sm text-gray-600"><?php echo htmlspecialchars($r['payment_mode']); ?></td>
                            <td class="p-4 text-right">
                                <a href="view-receipt.php?id=<?php echo htmlspecialchars($r['receipt_no']); ?>" class="text-indigo-600 hover:text-indigo-800 transition-colors font-medium text-sm border border-indigo-200 px-3 py-1 rounded hover:bg-indigo-50">
                                    <i class="fa-solid fa-eye mr-1"></i> View
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
