<?php
$page = 'certificates';
$pageTitle = 'Certificate Requests - Shalahub';
$topbarTitle = 'Certificate Requests';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$database = new Database();
$conn = $database->getConnection();

$requests = [];
if ($conn) {
    try {
        $query = "SELECT c.id as request_id, c.student_id, c.certificate_type, c.issue_date, c.file_path,
                         s.first_name, s.last_name, s.admission_no, cls.class_name
                  FROM certificates c
                  JOIN students s ON c.student_id = s.id
                  LEFT JOIN classes cls ON s.class_id = cls.id
                  WHERE s.school_id = :school_id
                  ORDER BY c.file_path IS NULL DESC, c.id DESC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':school_id', $school_id);
        $stmt->execute();
        $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Certificate Requests</h1>
            <p class="text-sm text-gray-500 mt-1">Manage and generate certificates requested by students.</p>
        </div>
        <div class="mt-4 md:mt-0 flex gap-3">
            <a href="templates.php" class="bg-white text-gray-700 px-4 py-2 rounded-lg font-medium border border-gray-200 hover:bg-gray-50 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-file-invoice mr-2 text-gray-400"></i> View Templates
            </a>
            <a href="generate.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-plus mr-2"></i> Generate New
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
            <h3 class="text-base font-bold text-gray-800">
                <i class="fa-solid fa-bell text-amber-500 mr-2"></i> Student Requests
            </h3>
        </div>
        
        <?php if (empty($requests)): ?>
            <div class="p-12 text-center">
                <i class="fa-solid fa-clipboard-check text-4xl text-gray-300 mb-3 block"></i>
                <h4 class="text-lg font-medium text-gray-600">No requests found</h4>
                <p class="text-gray-500 text-sm mt-1">Students haven't submitted any certificate requests yet.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold bg-white">
                            <th class="p-4 w-16">#</th>
                            <th class="p-4">Student</th>
                            <th class="p-4">Class</th>
                            <th class="p-4">Certificate Type</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach($requests as $index => $req): ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="p-4 text-sm text-gray-500"><?php echo $index + 1; ?></td>
                            <td class="p-4 font-medium text-gray-900">
                                <div class="flex flex-col">
                                    <span><?php echo htmlspecialchars($req['first_name'] . ' ' . $req['last_name']); ?></span>
                                    <span class="text-xs text-gray-500 font-normal">Adm: <?php echo htmlspecialchars($req['admission_no'] ?: '-'); ?></span>
                                </div>
                            </td>
                            <td class="p-4 text-sm text-gray-600"><?php echo htmlspecialchars($req['class_name'] ?: '-'); ?></td>
                            <td class="p-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-gray-100 text-gray-700 text-xs font-bold border border-gray-200">
                                    <i class="fa-solid fa-certificate text-gray-400"></i>
                                    <?php echo htmlspecialchars($req['certificate_type']); ?>
                                </span>
                            </td>
                            <td class="p-4">
                                <?php if(empty($req['file_path'])): ?>
                                    <span class="px-2.5 py-1 bg-amber-50 text-amber-600 text-xs font-bold uppercase tracking-wider rounded-md border border-amber-100">Pending</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 bg-green-50 text-green-700 text-xs font-bold uppercase tracking-wider rounded-md border border-green-100">Processed</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-4 text-right">
                                <?php if(empty($req['file_path'])): ?>
                                    <?php
                                        // Map type to script
                                        $script = 'generate.php';
                                        if (strtolower($req['certificate_type']) == 'bonafide') $script = 'bonafide.php';
                                        elseif (strtolower($req['certificate_type']) == 'character') $script = 'character.php';
                                        elseif (strtolower($req['certificate_type']) == 'leaving') $script = 'leaving.php';
                                    ?>
                                    <a href="<?php echo $script; ?>?student_id=<?php echo $req['student_id']; ?>&request_id=<?php echo $req['request_id']; ?>" class="bg-blue-50 text-blue-700 hover:bg-blue-100 px-3 py-1.5 rounded text-xs font-bold transition-colors border border-blue-100 inline-block">
                                        Generate
                                    </a>
                                <?php else: ?>
                                    <a href="<?php echo htmlspecialchars($req['file_path']); ?>" target="_blank" class="bg-gray-50 text-gray-600 hover:bg-gray-100 px-3 py-1.5 rounded text-xs font-bold transition-colors border border-gray-200 inline-block" title="View Document">
                                        <i class="fa-solid fa-eye"></i> View
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
