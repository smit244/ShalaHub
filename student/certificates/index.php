<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}
$page = 'certificates';
$pageTitle = 'Certificates - Student Portal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'] ?? 0;

$certificates = [];

if ($conn && $student_id) {
    try {
        $query = "SELECT * FROM certificates WHERE student_id = :student_id ORDER BY id DESC";
        $stmt = $conn->prepare($query);
        $stmt->execute([':student_id' => $student_id]);
        $certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 lg:p-8">
    <div class="max-w-6xl mx-auto">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 fade-up">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 tracking-tight">Certificates</h1>
                <p class="text-sm text-gray-500 mt-1">Request and download official school documents</p>
            </div>
            <a href="request.php" class="mt-4 md:mt-0 flex items-center justify-center gap-2 bg-indigo-600 text-white px-5 py-2.5 rounded-xl hover:bg-indigo-700 transition-colors shadow-sm text-sm font-semibold">
                <i class="fa-solid fa-plus"></i>
                Request Certificate
            </a>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
        <div class="mb-6 bg-green-50 text-green-700 p-4 rounded-xl flex items-center border border-green-100 fade-up">
            <i class="fa-solid fa-check-circle mr-3 text-lg"></i>
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden fade-up fade-up-1">
            <div class="px-5 py-4 border-b border-gray-50 bg-gray-50/50 flex justify-between items-center">
                <h3 class="text-sm font-bold text-gray-800">My Requests</h3>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                            <th class="px-6 py-4 text-left">Document Type</th>
                            <th class="px-6 py-4 text-left">Request Date</th>
                            <th class="px-6 py-4 text-left">Status</th>
                            <th class="px-6 py-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php if(empty($certificates)): ?>
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                    <div class="w-12 h-12 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-3 text-gray-400">
                                        <i class="fa-regular fa-file-lines text-xl"></i>
                                    </div>
                                    <p class="text-sm font-medium">No certificates requested yet.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($certificates as $cert): ?>
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                                                <i class="fa-solid fa-certificate"></i>
                                            </div>
                                            <span class="text-sm font-bold text-gray-900"><?php echo htmlspecialchars($cert['certificate_type']); ?> Certificate</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600 font-medium">
                                        <?php echo !empty($cert['issue_date']) ? date('M d, Y', strtotime($cert['issue_date'])) : 'Pending'; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if(!empty($cert['file_path'])): ?>
                                            <span class="px-2.5 py-1 bg-green-50 text-green-700 text-xs font-bold uppercase tracking-wider rounded-md border border-green-100">Ready</span>
                                        <?php else: ?>
                                            <span class="px-2.5 py-1 bg-amber-50 text-amber-600 text-xs font-bold uppercase tracking-wider rounded-md border border-amber-100">Processing</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <?php if(!empty($cert['file_path'])): ?>
                                            <a href="<?php echo htmlspecialchars($cert['file_path']); ?>&download=1" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-50 text-indigo-700 hover:bg-indigo-600 hover:text-white rounded-lg text-xs font-bold transition-colors">
                                                <i class="fa-solid fa-download"></i> Download
                                            </a>
                                        <?php else: ?>
                                            <span class="text-xs text-gray-400 font-medium italic">Available soon</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
