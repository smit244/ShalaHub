<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
}
$page = 'complaints';
$pageTitle = 'My Complaints - Student Portal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;

$complaints = [];

if ($conn && $student_id) {
    try {
        $query = "
            SELECT c.*, t.first_name, t.last_name 
            FROM student_complaints c 
            LEFT JOIN teachers t ON c.teacher_id = t.id 
            WHERE c.student_id = :student_id AND c.school_id = :school_id
            ORDER BY c.id DESC
        ";
        $stmt = $conn->prepare($query);
        $stmt->execute([':student_id' => $student_id, ':school_id' => $school_id]);
        $complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 lg:p-8">
    <div class="max-w-6xl mx-auto">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 fade-up">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 tracking-tight text-red-600">Disciplinary Notices</h1>
                <p class="text-sm text-gray-500 mt-1">View complaints and disciplinary actions filed by teachers</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden fade-up fade-up-1">
            <div class="px-5 py-4 border-b border-gray-50 bg-red-50 flex justify-between items-center">
                <h3 class="text-sm font-bold text-red-800">
                    <i class="fa-solid fa-triangle-exclamation mr-2"></i> Important Notices
                </h3>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-500 uppercase tracking-wider bg-white">
                            <th class="px-6 py-4 text-left">Date Filed</th>
                            <th class="px-6 py-4 text-left">Reported By</th>
                            <th class="px-6 py-4 text-left">Subject</th>
                            <th class="px-6 py-4 text-left w-1/3">Description</th>
                            <th class="px-6 py-4 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php if(empty($complaints)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                    <div class="w-16 h-16 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-4 text-green-500 shadow-inner">
                                        <i class="fa-solid fa-face-smile text-2xl"></i>
                                    </div>
                                    <h4 class="text-lg font-bold text-gray-700 mb-1">Excellent Conduct!</h4>
                                    <p class="text-sm font-medium">You have no disciplinary notices or complaints.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($complaints as $comp): ?>
                                <tr class="hover:bg-red-50/20 transition-colors">
                                    <td class="px-6 py-4 text-sm text-gray-600 font-medium">
                                        <?php echo date('M d, Y', strtotime($comp['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-xs">
                                                <?php echo strtoupper(substr($comp['first_name'], 0, 1)); ?>
                                            </div>
                                            <span class="text-sm font-bold text-gray-900">
                                                <?php echo htmlspecialchars($comp['first_name'] . ' ' . $comp['last_name']); ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-800 font-bold">
                                        <?php echo htmlspecialchars($comp['subject']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        <p class="line-clamp-3" title="<?php echo htmlspecialchars($comp['description']); ?>">
                                            <?php echo nl2br(htmlspecialchars($comp['description'])); ?>
                                        </p>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <?php if($comp['status'] == 'Resolved'): ?>
                                            <span class="px-2.5 py-1 bg-green-50 text-green-700 text-xs font-bold uppercase tracking-wider rounded-md border border-green-100">Resolved</span>
                                        <?php else: ?>
                                            <span class="px-2.5 py-1 bg-red-100 text-red-700 text-xs font-bold uppercase tracking-wider rounded-md border border-red-200 shadow-sm"><i class="fa-solid fa-circle-exclamation text-[10px] mr-1"></i> Open</span>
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
