<?php
$page = 'classes';
$pageTitle = 'Add Class - Schoolos';
$topbarTitle = 'Add Class';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

// Fetch institution type
$stmt = $conn->prepare("SELECT institution_type FROM schools WHERE id = ?");
$stmt->execute([$school_id]);
$school_data = $stmt->fetch(PDO::FETCH_ASSOC);
$institution_type = $school_data['institution_type'] ?? 'school';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $medium = trim($_POST['medium'] ?? '');
    $sections_input = trim($_POST['sections'] ?? '');
    $sections_array = array_filter(array_map('trim', explode(',', $sections_input)));
    
    if ($institution_type === 'college') {
        $stream_name = trim($_POST['stream_name'] ?? '');
        $years = $_POST['years'] ?? []; // Array of selected years
        
        if ($conn && !empty($stream_name) && !empty($years)) {
            try {
                $conn->beginTransaction();
                $query = "INSERT INTO classes (school_id, class_name, medium, stream) VALUES (:sid, :cname, :medium, :stream)";
                $stmt = $conn->prepare($query);
                
                $sec_query = "INSERT INTO sections (class_id, section_name) VALUES (:cid, :sname)";
                $sec_stmt = $conn->prepare($sec_query);
                
                foreach ($years as $year) {
                    $cname = $stream_name . ' ' . $year;
                    $stmt->execute([
                        ':sid' => $school_id,
                        ':cname' => $cname,
                        ':medium' => $medium,
                        ':stream' => $stream_name
                    ]);
                    $class_id = $conn->lastInsertId();
                    
                    if (!empty($sections_array)) {
                        foreach ($sections_array as $sec_name) {
                            $sec_stmt->execute([':cid' => $class_id, ':sname' => $sec_name]);
                        }
                    }
                }
                
                $conn->commit();
                $_SESSION['success'] = "College classes and sections generated successfully!";
                echo "<script>window.location.href = 'index.php';</script>";
                exit;
            } catch (PDOException $e) {
                $conn->rollBack();
                $error = "Error adding college classes: " . $e->getMessage();
            }
        } else {
            $error = "Stream Name and at least one Year are required.";
        }
    } else {
        $class_name = trim($_POST['class_name'] ?? '');
        $school_section = trim($_POST['school_section'] ?? '');
        $stream = trim($_POST['stream'] ?? '');
        $board = trim($_POST['board'] ?? '');
        if ($stream == '') $stream = null;
        if ($board == '') $board = null;

        if ($conn && !empty($class_name) && !empty($medium) && !empty($school_section)) {
            try {
                $conn->beginTransaction();

                $query = "INSERT INTO classes (school_id, class_name, medium, school_section, stream, board) VALUES (:sid, :cname, :medium, :s_sec, :stream, :board)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':sid', $school_id);
                $stmt->bindParam(':cname', $class_name);
                $stmt->bindParam(':medium', $medium);
                $stmt->bindParam(':s_sec', $school_section);
                $stmt->bindParam(':stream', $stream);
                $stmt->bindParam(':board', $board);
                $stmt->execute();
                
                $class_id = $conn->lastInsertId();

                if (!empty($sections_array)) {
                    $sec_query = "INSERT INTO sections (class_id, section_name) VALUES (:cid, :sname)";
                    $sec_stmt = $conn->prepare($sec_query);
                    foreach ($sections_array as $sec_name) {
                        $sec_stmt->execute([':cid' => $class_id, ':sname' => $sec_name]);
                    }
                }

                $conn->commit();
                
                $_SESSION['success'] = "Class '{$class_name}' and sections added successfully!";
                echo "<script>window.location.href = 'index.php';</script>";
                exit;
            } catch (PDOException $e) {
                $conn->rollBack();
                $error = "Error adding class: " . $e->getMessage();
            }
        } else {
            $error = "Database connection failed or missing required fields.";
        }
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-3xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="index.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Classes</a>
                <h1 class="text-2xl font-bold text-gray-900">Add Class</h1>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <form action="create.php" method="POST" class="p-8">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-layer-group text-blue-500 mr-2"></i> Class Details</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Medium (Optional)</label>
                        <select name="medium" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Medium</option>
                            <option value="Gujarati">Gujarati</option>
                            <option value="English">English</option>
                        </select>
                    </div>

                    <?php if ($institution_type === 'school'): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Board (Optional)</label>
                            <select name="board" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Select Board</option>
                                <option value="GSEB">GSEB</option>
                                <option value="CBSE">CBSE</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">School Section *</label>
                            <select name="school_section" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Select Section</option>
                                <option value="Pre-Primary">Pre-Primary</option>
                                <option value="Primary">Primary</option>
                                <option value="Secondary">Secondary</option>
                                <option value="Higher Secondary">Higher Secondary</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Standard / Class Name *</label>
                            <select name="class_name" id="class_name_select" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Select Standard</option>
                                <option value="Play group">Play group</option>
                                <option value="Nursery">Nursery</option>
                                <option value="Jr.kg">Jr.kg</option>
                                <option value="Sr.kg">Sr.kg</option>
                                <option value="Bal vatika">Bal vatika</option>
                                <option value="1">1</option>
                                <option value="2">2</option>
                                <option value="3">3</option>
                                <option value="4">4</option>
                                <option value="5">5</option>
                                <option value="6">6</option>
                                <option value="7">7</option>
                                <option value="8">8</option>
                                <option value="9">9</option>
                                <option value="10">10</option>
                                <option value="11">11</option>
                                <option value="12">12</option>
                            </select>
                        </div>
                        <div id="stream_container" style="display: none;">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Stream</label>
                            <select name="stream" id="stream_select" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Select Stream</option>
                                <option value="Science">Science</option>
                                <option value="Commerce">Commerce</option>
                                <option value="Arts">Arts</option>
                            </select>
                        </div>
                    <?php else: ?>
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Stream / Degree Name *</label>
                            <input type="text" name="stream_name" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="e.g. BCA, BCom, B.Tech">
                        </div>
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Select Years *</label>
                            <div class="flex flex-wrap gap-4">
                                <?php 
                                $yearsList = ['1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year'];
                                foreach ($yearsList as $yr): 
                                ?>
                                <label class="inline-flex items-center space-x-2 cursor-pointer bg-gray-50 border border-gray-200 px-4 py-2 rounded-lg hover:bg-gray-100">
                                    <input type="checkbox" name="years[]" value="<?= $yr ?>" class="rounded text-blue-600 focus:ring-blue-500 w-4 h-4">
                                    <span class="text-sm font-medium text-gray-700"><?= $yr ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">A separate class will be created for each selected year.</p>
                        </div>
                    <?php endif; ?>

                    <div class="col-span-1 md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Sections / Divisions</label>
                        <input type="text" name="sections" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="e.g. A, B, C">
                        <p class="text-xs text-gray-500 mt-1">Comma separated sections (e.g. A, B, C). These sections will be created for each generated class.</p>
                    </div>
                </div>

                <div class="flex items-center justify-end border-t pt-6 mt-6">
                    <button type="reset" class="bg-white border border-gray-300 text-gray-700 px-6 py-2.5 rounded-lg font-medium hover:bg-gray-50 transition-colors mr-3">
                        Reset Form
                    </button>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-check mr-2"></i> Save Class
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
var classNameSelect = document.getElementById('class_name_select');
if (classNameSelect) {
    classNameSelect.addEventListener('change', function() {
        var val = this.value;
        var streamContainer = document.getElementById('stream_container');
        var streamSelect = document.getElementById('stream_select');
        if (val === '11' || val === '12') {
            streamContainer.style.display = 'block';
        } else {
            streamContainer.style.display = 'none';
            streamSelect.value = '';
        }
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
