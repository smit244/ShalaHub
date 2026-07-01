<?php
$page = 'certificates';
$pageTitle = 'Generate Certificate - Schoolos';
$topbarTitle = 'Generate Certificate';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$database = new Database();
$conn = $database->getConnection();

$classes = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name ASC");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

$selected_class_id = $_GET['class_id'] ?? '';
$students = [];

if ($conn && $selected_class_id) {
    try {
        $stmt = $conn->prepare("SELECT id, admission_no, roll_no, first_name, last_name, parent_name FROM students WHERE school_id = :sid AND class_id = :cid AND status = 'active' ORDER BY first_name ASC");
        $stmt->bindParam(':sid', $school_id);
        $stmt->bindParam(':cid', $selected_class_id);
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Generate Certificate</h1>
            <p class="text-sm text-gray-500 mt-1">Select a student and certificate type to generate.</p>
        </div>
        <div class="mt-4 md:mt-0 flex gap-3">
            <a href="templates.php" class="bg-white text-gray-700 px-4 py-2 rounded-lg font-medium border border-gray-200 hover:bg-gray-50 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-file-invoice mr-2 text-gray-400"></i> View Templates
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 mb-6">
        <form action="generate.php" method="GET" class="flex flex-col md:flex-row gap-4 items-end">
            <div class="w-full md:w-64">
                <label class="block text-sm font-medium text-gray-700 mb-1">Select Class *</label>
                <select name="class_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    <option value="">-- Choose Class --</option>
                    <?php foreach($classes as $cls): ?>
                        <option value="<?php echo $cls['id']; ?>" <?php echo $selected_class_id == $cls['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cls['class_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="bg-gray-900 text-white px-6 py-2 rounded-lg font-medium hover:bg-black transition-colors shadow-sm">
                <i class="fa-solid fa-magnifying-glass mr-1.5"></i> Find Students
            </button>
        </form>
    </div>

    <?php if ($selected_class_id): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                <h3 class="text-base font-bold text-gray-800">
                    <i class="fa-solid fa-user-graduate text-blue-500 mr-2"></i> Students List
                </h3>
            </div>
            
            <?php if (empty($students)): ?>
                <div class="p-12 text-center">
                    <i class="fa-solid fa-users-slash text-4xl text-gray-300 mb-3 block"></i>
                    <h4 class="text-lg font-medium text-gray-600">No students found</h4>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold bg-white">
                                <th class="p-4 w-16">#</th>
                                <th class="p-4">Admission No</th>
                                <th class="p-4">Student Name</th>
                                <th class="p-4">Parent Name</th>
                                <th class="p-4 text-right">Generate Certificate</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php foreach($students as $index => $student): ?>
                            <tr class="hover:bg-gray-50/50 transition-colors">
                                <td class="p-4 text-sm text-gray-500"><?php echo $index + 1; ?></td>
                                <td class="p-4 text-sm text-gray-600 font-mono"><?php echo htmlspecialchars($student['admission_no'] ?: '-'); ?></td>
                                <td class="p-4 font-medium text-gray-900">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-xs font-bold">
                                            <?php echo strtoupper(substr($student['first_name'], 0, 1)); ?>
                                        </div>
                                        <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                    </div>
                                </td>
                                <td class="p-4 text-sm text-gray-600"><?php echo htmlspecialchars($student['parent_name'] ?: '-'); ?></td>
                                <td class="p-4 text-right">
                                    <div class="flex justify-end gap-2 flex-wrap max-w-[280px] ml-auto">
                                        <a href="bonafide.php?student_id=<?php echo $student['id']; ?>" target="_blank" class="bg-indigo-50 text-indigo-700 hover:bg-indigo-100 px-2 py-1 rounded text-[10px] font-bold uppercase transition-colors border border-indigo-100" title="Bonafide Certificate">Bonafide</a>
                                        <a href="character.php?student_id=<?php echo $student['id']; ?>" target="_blank" class="bg-green-50 text-green-700 hover:bg-green-100 px-2 py-1 rounded text-[10px] font-bold uppercase transition-colors border border-green-100" title="Character Certificate">Character</a>
                                        <a href="leaving.php?student_id=<?php echo $student['id']; ?>" target="_blank" class="bg-red-50 text-red-700 hover:bg-red-100 px-2 py-1 rounded text-[10px] font-bold uppercase transition-colors border border-red-100" title="School Leaving Certificate">Leaving</a>
                                        <a href="conduct.php?student_id=<?php echo $student['id']; ?>" target="_blank" class="bg-blue-50 text-blue-700 hover:bg-blue-100 px-2 py-1 rounded text-[10px] font-bold uppercase transition-colors border border-blue-100" title="Conduct Certificate">Conduct</a>
                                        <a href="study.php?student_id=<?php echo $student['id']; ?>" target="_blank" class="bg-purple-50 text-purple-700 hover:bg-purple-100 px-2 py-1 rounded text-[10px] font-bold uppercase transition-colors border border-purple-100" title="Study Certificate">Study</a>
                                        <a href="scholarship.php?student_id=<?php echo $student['id']; ?>" target="_blank" class="bg-yellow-50 text-yellow-700 hover:bg-yellow-100 px-2 py-1 rounded text-[10px] font-bold uppercase transition-colors border border-yellow-100" title="Scholarship Certificate">Scholarship</a>
                                        <a href="participation.php?student_id=<?php echo $student['id']; ?>" target="_blank" class="bg-orange-50 text-orange-700 hover:bg-orange-100 px-2 py-1 rounded text-[10px] font-bold uppercase transition-colors border border-orange-100" title="Participation Certificate">Participation</a>
                                        <a href="excellence.php?student_id=<?php echo $student['id']; ?>" target="_blank" class="bg-teal-50 text-teal-700 hover:bg-teal-100 px-2 py-1 rounded text-[10px] font-bold uppercase transition-colors border border-teal-100" title="Excellence Certificate">Excellence</a>
                                        <a href="attendance.php?student_id=<?php echo $student['id']; ?>" target="_blank" class="bg-pink-50 text-pink-700 hover:bg-pink-100 px-2 py-1 rounded text-[10px] font-bold uppercase transition-colors border border-pink-100" title="Attendance Certificate">Attendance</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <i class="fa-solid fa-certificate text-5xl text-gray-200 mb-4 block"></i>
            <h2 class="text-lg font-semibold text-gray-700 mb-2">Select a class to find students</h2>
            <p class="text-gray-500 text-sm">Choose a class from the filter above to view students and generate their certificates.</p>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
