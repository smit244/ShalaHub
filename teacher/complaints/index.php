<?php
$page = 'complaints';
$pageTitle = 'My Complaints - Teacher Portal';
$topbarTitle = 'Complaints';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$teacher_id = $_SESSION['teacher_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$complaints = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT c.*, s.first_name, s.last_name, s.admission_no, cls.class_name 
            FROM student_complaints c 
            JOIN students s ON c.student_id = s.id 
            LEFT JOIN classes cls ON s.class_id = cls.id 
            WHERE c.teacher_id = :teacher_id AND c.school_id = :school_id
            ORDER BY c.id DESC
        ");
        $stmt->bindParam(':teacher_id', $teacher_id);
        $stmt->bindParam(':school_id', $school_id);
        $stmt->execute();
        $complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Complaints</h1>
            <p class="text-sm text-gray-500 mt-1">Manage disciplinary complaints against students</p>
        </div>
        <div class="mt-4 md:mt-0">
            <a href="create.php" class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-indigo-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-plus mr-2"></i> File New Complaint
            </a>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="mb-6 bg-green-50 text-green-700 p-4 rounded-xl flex items-center border border-green-100">
            <i class="fa-solid fa-check-circle mr-3"></i>
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="mb-6 bg-red-50 text-red-700 p-4 rounded-xl flex items-center border border-red-100">
            <i class="fa-solid fa-circle-exclamation mr-3"></i>
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
            <h3 class="text-base font-bold text-gray-800">
                <i class="fa-solid fa-list-ul text-indigo-500 mr-2"></i> My Complaints
            </h3>
        </div>
        
        <?php if(empty($complaints)): ?>
            <div class="p-12 text-center">
                <i class="fa-solid fa-triangle-exclamation text-4xl text-gray-300 mb-3 block"></i>
                <h4 class="text-lg font-medium text-gray-600">No complaints filed yet.</h4>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold bg-white">
                            <th class="p-4 w-16">#</th>
                            <th class="p-4">Student</th>
                            <th class="p-4">Class</th>
                            <th class="p-4">Subject</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-right">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach($complaints as $index => $comp): ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="p-4 text-sm text-gray-500"><?php echo $index + 1; ?></td>
                            <td class="p-4 font-medium text-gray-900">
                                <div class="flex flex-col">
                                    <span><?php echo htmlspecialchars($comp['first_name'] . ' ' . $comp['last_name']); ?></span>
                                    <span class="text-xs text-gray-500 font-normal">Adm: <?php echo htmlspecialchars($comp['admission_no'] ?: '-'); ?></span>
                                </div>
                            </td>
                            <td class="p-4 text-sm text-gray-600"><?php echo htmlspecialchars($comp['class_name'] ?: '-'); ?></td>
                            <td class="p-4 text-sm text-gray-900 font-semibold">
                                <?php echo htmlspecialchars($comp['subject']); ?>
                            </td>
                            <td class="p-4">
                                <?php if($comp['status'] == 'Resolved'): ?>
                                    <span class="px-2.5 py-1 bg-green-50 text-green-700 text-xs font-bold uppercase tracking-wider rounded-md border border-green-100">Resolved</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 bg-red-50 text-red-700 text-xs font-bold uppercase tracking-wider rounded-md border border-red-100">Open</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-4 text-right text-sm text-gray-500">
                                <?php echo date('M d, Y', strtotime($comp['created_at'])); ?>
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
