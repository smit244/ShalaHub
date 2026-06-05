<?php
$page = 'homework';
$pageTitle = 'Homework - Teacher Portal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$teacher_id = $_SESSION['teacher_id'] ?? 0;

// Fetch homework assigned by this teacher
$homeworks = [];
if ($conn) {
    try {
        $query = "SELECT h.*, c.class_name, s.section_name, sub.subject_name 
                  FROM homework h 
                  JOIN classes c ON h.class_id = c.id 
                  LEFT JOIN sections s ON h.section_id = s.id 
                  JOIN subjects sub ON h.subject_id = sub.id 
                  WHERE h.teacher_id = :tid 
                  ORDER BY h.created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->execute();
        $homeworks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8">
    <div class="flex items-center justify-between mb-7 fade-up">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Homework</h1>
            <p class="text-sm text-gray-400 mt-1">Manage and track homework assignments</p>
        </div>
        <a href="create.php" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-indigo-700 transition-colors shadow-lg shadow-indigo-200 flex items-center gap-2">
            <i class="fa-solid fa-plus"></i> Assign Homework
        </a>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-6 flex items-center gap-3 fade-up">
            <i class="fa-solid fa-circle-check"></i>
            <p class="text-sm font-medium"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
        </div>
    <?php endif; ?>

    <div class="panel overflow-hidden fade-up fade-up-1">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50/50 border-b border-gray-100 text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                        <th class="px-6 py-4 text-left">Title & Subject</th>
                        <th class="px-6 py-4 text-left">Class</th>
                        <th class="px-6 py-4 text-left">Due Date</th>
                        <th class="px-6 py-4 text-left">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (!empty($homeworks)): ?>
                        <?php foreach($homeworks as $hw): 
                            $dueDate = strtotime($hw['due_date']);
                            $now = time();
                            $status = ($dueDate >= $now) ? 'Active' : 'Past Due';
                            $statusClass = ($status == 'Active') ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600';
                        ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-4">
                                <p class="text-sm font-bold text-gray-800"><?php echo htmlspecialchars($hw['title']); ?></p>
                                <p class="text-[11px] text-gray-500 mt-0.5"><i class="fa-solid fa-book mr-1"></i> <?php echo htmlspecialchars($hw['subject_name']); ?></p>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold bg-gray-100 text-gray-700">
                                    Class <?php echo htmlspecialchars($hw['class_name']); ?> <?php echo $hw['section_name'] ? ' - '.$hw['section_name'] : ''; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-sm text-gray-700 font-medium"><?php echo date('M d, Y', strtotime($hw['due_date'])); ?></p>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold <?php echo $statusClass; ?>">
                                    <?php echo $status; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="edit.php?id=<?php echo $hw['id']; ?>" class="w-8 h-8 rounded-lg bg-gray-50 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 flex items-center justify-center transition-colors" title="Edit">
                                        <i class="fa-solid fa-pen-to-square text-sm"></i>
                                    </a>
                                    <a href="submissions.php?id=<?php echo $hw['id']; ?>" class="w-8 h-8 rounded-lg bg-gray-50 text-gray-400 hover:text-emerald-600 hover:bg-emerald-50 flex items-center justify-center transition-colors" title="Submissions">
                                        <i class="fa-solid fa-users text-sm"></i>
                                    </a>
                                    <a href="delete.php?id=<?php echo $hw['id']; ?>" onclick="return confirm('Are you sure you want to delete this homework?');" class="w-8 h-8 rounded-lg bg-gray-50 text-gray-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-colors" title="Delete">
                                        <i class="fa-solid fa-trash text-sm"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <i class="fa-solid fa-book-open text-2xl text-gray-300"></i>
                                </div>
                                <p class="text-sm font-medium text-gray-600">No homework assigned yet.</p>
                                <p class="text-xs text-gray-400 mt-1">Click the button above to assign homework to your students.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
