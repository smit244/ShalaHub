<?php
$page = 'classes';
$pageTitle = 'Edit Class - Schoolos';
$topbarTitle = 'Edit Class';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$class_id = $_GET['id'] ?? null;

if (!$class_id) {
    header('Location: index.php');
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Fetch existing data
$class = null;
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM classes WHERE id = :id AND school_id = :sid");
        $stmt->bindParam(':id', $class_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $class = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$class) {
            $_SESSION['error'] = "Class not found.";
            echo "<script>window.location.href = 'index.php';</script>";
            exit;
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        echo "<script>window.location.href = 'index.php';</script>";
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_name = trim($_POST['class_name'] ?? '');
    $medium = trim($_POST['medium'] ?? '');
    $school_section = trim($_POST['school_section'] ?? '');
    $stream = trim($_POST['stream'] ?? '');
    $board = trim($_POST['board'] ?? '');
    if ($stream == '') $stream = null;
    if ($board == '') $board = null;

    if ($conn && !empty($class_name) && !empty($medium) && !empty($school_section)) {
        try {
            $query = "UPDATE classes SET class_name = :cname, medium = :medium, school_section = :s_sec, stream = :stream, board = :board WHERE id = :id AND school_id = :sid";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':cname', $class_name);
            $stmt->bindParam(':medium', $medium);
            $stmt->bindParam(':s_sec', $school_section);
            $stmt->bindParam(':stream', $stream);
            $stmt->bindParam(':board', $board);
            $stmt->bindParam(':id', $class_id);
            $stmt->bindParam(':sid', $school_id);
            $stmt->execute();
            
            $_SESSION['success'] = "Class updated successfully!";
            echo "<script>window.location.href = 'index.php';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Error updating class: " . $e->getMessage();
        }
    } else {
        $error = "Database connection failed or class name is empty.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-3xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="index.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Classes</a>
                <h1 class="text-2xl font-bold text-gray-900">Edit Class</h1>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <form action="edit.php?id=<?php echo htmlspecialchars($class_id); ?>" method="POST" class="p-8">
                
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-pen-to-square text-blue-500 mr-2"></i> Update Details</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Medium *</label>
                        <select name="medium" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Medium</option>
                            <option value="Gujarati" <?php echo $class['medium'] == 'Gujarati' ? 'selected' : ''; ?>>Gujarati</option>
                            <option value="English" <?php echo $class['medium'] == 'English' ? 'selected' : ''; ?>>English</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Board (Optional)</label>
                        <select name="board" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Board</option>
                            <option value="GSEB" <?php echo ($class['board'] ?? '') == 'GSEB' ? 'selected' : ''; ?>>GSEB</option>
                            <option value="CBSE" <?php echo ($class['board'] ?? '') == 'CBSE' ? 'selected' : ''; ?>>CBSE</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">School Section *</label>
                        <select name="school_section" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Section</option>
                            <option value="Pre-Primary" <?php echo $class['school_section'] == 'Pre-Primary' ? 'selected' : ''; ?>>Pre-Primary</option>
                            <option value="Primary" <?php echo $class['school_section'] == 'Primary' ? 'selected' : ''; ?>>Primary</option>
                            <option value="Secondary" <?php echo $class['school_section'] == 'Secondary' ? 'selected' : ''; ?>>Secondary</option>
                            <option value="Higher Secondary" <?php echo $class['school_section'] == 'Higher Secondary' ? 'selected' : ''; ?>>Higher Secondary</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Standard / Class Name *</label>
                        <select name="class_name" id="class_name_select" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Standard</option>
                            <?php 
                            $stds = ['Play group', 'Nursery', 'Jr.kg', 'Sr.kg', 'Bal vatika', '1','2','3','4','5','6','7','8','9','10','11','12'];
                            foreach($stds as $s) {
                                $sel = $class['class_name'] == $s ? 'selected' : '';
                                echo "<option value=\"$s\" $sel>$s</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div id="stream_container" style="<?php echo in_array($class['class_name'], ['11','12']) ? 'display: block;' : 'display: none;'; ?>">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Stream</label>
                        <select name="stream" id="stream_select" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Stream</option>
                            <option value="Science" <?php echo $class['stream'] == 'Science' ? 'selected' : ''; ?>>Science</option>
                            <option value="Commerce" <?php echo $class['stream'] == 'Commerce' ? 'selected' : ''; ?>>Commerce</option>
                            <option value="Arts" <?php echo $class['stream'] == 'Arts' ? 'selected' : ''; ?>>Arts</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end border-t pt-6 mt-6">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-check mr-2"></i> Update Class
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
document.getElementById('class_name_select').addEventListener('change', function() {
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
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
