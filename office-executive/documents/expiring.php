<?php
$page = 'expiring_documents';
$pageTitle = 'Expiring Documents - Schoolos';
$topbarTitle = 'Document Expiry Tracking';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$expiring_docs = [];
if ($conn) {
    // Get documents expiring within 30 days or already expired
    // We join students and teachers to get the names
    $q = "
        SELECT d.*, 
               s.first_name as s_first, s.last_name as s_last, s.admission_no,
               t.first_name as t_first, t.last_name as t_last, t.employee_id
        FROM documents d
        LEFT JOIN students s ON d.user_type = 'student' AND d.user_id = s.id
        LEFT JOIN teachers t ON d.user_type = 'staff' AND d.user_id = t.id
        WHERE d.school_id = :sid 
          AND d.expiry_date IS NOT NULL 
          AND d.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
        ORDER BY d.expiry_date ASC
    ";
    
    $stmt = $conn->prepare($q);
    $stmt->execute([':sid' => $school_id]);
    $expiring_docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$today = date('Y-m-d');
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Document Expiry Tracking</h1>
                <p class="text-sm text-gray-500 mt-1">Monitor documents that are expired or expiring in the next 30 days.</p>
            </div>
            <div class="flex gap-2">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                    <span class="w-2 h-2 bg-red-500 rounded-full mr-2"></span> Expired
                </span>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-orange-100 text-orange-800">
                    <span class="w-2 h-2 bg-orange-500 rounded-full mr-2"></span> Expiring Soon (< 30 days)
                </span>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50 border-b border-gray-100">
                <h3 class="font-semibold text-gray-800"><i class="fa-solid fa-clock text-orange-500 mr-2"></i> Action Required Documents</h3>
            </div>
            
            <?php if (empty($expiring_docs)): ?>
                <div class="p-12 text-center">
                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-green-100 text-green-600 mb-4">
                        <i class="fa-solid fa-check text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900">All Clear!</h3>
                    <p class="text-gray-500 mt-1">No documents are expiring in the next 30 days.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                                <th class="p-4">Owner</th>
                                <th class="p-4">Document Details</th>
                                <th class="p-4">Expiry Date</th>
                                <th class="p-4">Status</th>
                                <th class="p-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach($expiring_docs as $doc): 
                                $isExpired = $doc['expiry_date'] < $today;
                                $rowClass = $isExpired ? 'bg-red-50/30' : 'bg-orange-50/30';
                            ?>
                                <tr class="<?php echo $rowClass; ?> hover:bg-gray-50 transition-colors">
                                    <td class="p-4">
                                        <div class="flex items-center gap-3">
                                            <?php if($doc['user_type'] === 'student'): ?>
                                                <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-xs">S</div>
                                                <div>
                                                    <p class="font-medium text-gray-900"><?php echo htmlspecialchars($doc['s_first'] . ' ' . $doc['s_last']); ?></p>
                                                    <p class="text-xs text-gray-500">Student (<?php echo htmlspecialchars($doc['admission_no']); ?>)</p>
                                                </div>
                                            <?php else: ?>
                                                <div class="w-8 h-8 rounded-full bg-purple-100 text-purple-600 flex items-center justify-center font-bold text-xs">T</div>
                                                <div>
                                                    <p class="font-medium text-gray-900"><?php echo htmlspecialchars($doc['t_first'] . ' ' . $doc['t_last']); ?></p>
                                                    <p class="text-xs text-gray-500">Staff (<?php echo htmlspecialchars($doc['employee_id']); ?>)</p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <div class="flex items-center gap-2">
                                            <i class="fa-regular fa-file-lines text-gray-400"></i>
                                            <span class="font-medium text-gray-900"><?php echo htmlspecialchars($doc['document_name']); ?></span>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <span class="font-medium <?php echo $isExpired ? 'text-red-600' : 'text-orange-600'; ?>">
                                            <?php echo date('d M Y', strtotime($doc['expiry_date'])); ?>
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <?php if($isExpired): ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800">Expired</span>
                                        <?php else: ?>
                                            <?php 
                                                $daysLeft = (strtotime($doc['expiry_date']) - strtotime($today)) / (60 * 60 * 24);
                                            ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-orange-100 text-orange-800">
                                                In <?php echo floor($daysLeft); ?> days
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 text-right">
                                        <?php if($doc['user_type'] === 'student'): ?>
                                            <a href="students.php?student_id=<?php echo $doc['user_id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm font-medium">Update</a>
                                        <?php else: ?>
                                            <a href="staff.php?staff_id=<?php echo $doc['user_id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm font-medium">Update</a>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
