<?php
$page = 'students';
$pageTitle = 'Edit Student - Schoolos';
$topbarTitle = 'Edit Student Registration';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$student_id = $_GET['id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['student_id'] ?? 0;
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $dob = $_POST['dob'] ?? '';
    $mobile = $_POST['mobile'] ?? '';
    $email = $_POST['email'] ?? '';
    $address = $_POST['address'] ?? '';
    $class_id = $_POST['class_id'] ?? null;
    $section_id = $_POST['section_id'] ?? null;
    $parent_name = $_POST['parent_name'] ?? '';
    $parent_mobile = $_POST['parent_mobile'] ?? '';
    $status = $_POST['status'] ?? 'active';

    if ($conn) {
        try {
            $query = "UPDATE students SET 
                        first_name = :fname, last_name = :lname, gender = :gender, 
                        dob = :dob, mobile = :mobile, email = :email, address = :address, 
                        class_id = :class_id, section_id = :sec_id, parent_name = :pname, 
                        parent_mobile = :pmob, status = :status 
                      WHERE id = :id AND school_id = :sid";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':fname', $first_name);
            $stmt->bindParam(':lname', $last_name);
            $stmt->bindParam(':gender', $gender);
            $stmt->bindParam(':dob', $dob);
            $stmt->bindParam(':mobile', $mobile);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':address', $address);
            $stmt->bindParam(':class_id', $class_id);
            $stmt->bindParam(':sec_id', $section_id);
            $stmt->bindParam(':pname', $parent_name);
            $stmt->bindParam(':pmob', $parent_mobile);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':sid', $school_id);
            
            $stmt->execute();
            
            $_SESSION['success'] = "Student {$first_name} {$last_name} updated successfully!";
            echo "<script>window.location.href = 'index.php';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Error updating student: " . $e->getMessage();
        }
    }
}

// Fetch classes for dropdown
$classes = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT id, class_name, medium, stream FROM classes WHERE school_id = :sid ORDER BY id ASC");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

// Fetch sections for dropdown
$sections = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT id, class_id, section_name FROM sections WHERE class_id IN (SELECT id FROM classes WHERE school_id = :sid)");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

// Fetch student data for pre-filling the form
$student = [];
if ($student_id && $conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM students WHERE id = :id AND school_id = :sid");
        $stmt->bindParam(':id', $student_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$student) {
            echo "<script>window.location.href = 'index.php';</script>";
            exit;
        }
    } catch (PDOException $e) {
        echo "Error fetching data.";
        exit;
    }
} else {
    echo "<script>window.location.href = 'index.php';</script>";
    exit;
}

?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="index.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Students</a>
                <h1 class="text-2xl font-bold text-gray-900">Edit Student</h1>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <form action="edit.php?id=<?php echo $student_id; ?>" method="POST" class="p-8">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                
                <!-- Section 1: Academic Details -->
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-book-open text-blue-500 mr-2"></i> Academic Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Admission Number</label>
                        <input type="text" disabled value="<?php echo htmlspecialchars($student['admission_no']); ?>" class="w-full px-4 py-2 border border-gray-300 bg-gray-100 rounded-lg text-gray-500 cursor-not-allowed">
                        <p class="text-xs text-gray-400 mt-1">Admission number cannot be changed.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="active" <?php echo ($student['status'] === 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($student['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Class *</label>
                        <select name="class_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="1" <?php echo ($student['class_id'] == 1) ? 'selected' : ''; ?>>Class 1</option>
                            <option value="2" <?php echo ($student['class_id'] == 2) ? 'selected' : ''; ?>>Class 2</option>
                            <option value="3" <?php echo ($student['class_id'] == 3) ? 'selected' : ''; ?>>Class 3</option>
                            <option value="4" <?php echo ($student['class_id'] == 4) ? 'selected' : ''; ?>>Class 4</option>
                            <option value="5" <?php echo ($student['class_id'] == 5) ? 'selected' : ''; ?>>Class 5</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Section</label>
                        <select name="section_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Section</option>
                            <option value="1" <?php echo ($student['section_id'] == 1) ? 'selected' : ''; ?>>Section A</option>
                            <option value="2" <?php echo ($student['section_id'] == 2) ? 'selected' : ''; ?>>Section B</option>
                        </select>
                    </div>
                </div>

                <!-- Section 2: Personal Details -->
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-regular fa-user text-blue-500 mr-2"></i> Personal Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">First Name *</label>
                        <input type="text" name="first_name" value="<?php echo htmlspecialchars($student['first_name']); ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Last Name *</label>
                        <input type="text" name="last_name" value="<?php echo htmlspecialchars($student['last_name']); ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Gender *</label>
                        <select name="gender" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="Male" <?php echo ($student['gender'] === 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo ($student['gender'] === 'Female') ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo ($student['gender'] === 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date of Birth *</label>
                        <input type="date" name="dob" value="<?php echo htmlspecialchars($student['dob']); ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Student Mobile</label>
                        <input type="text" name="mobile" value="<?php echo htmlspecialchars($student['mobile'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Student Email</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                        <textarea name="address" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($student['address'] ?? ''); ?></textarea>
                    </div>
                </div>

                <!-- Section 3: Parent/Guardian Details -->
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-users text-blue-500 mr-2"></i> Parent/Guardian Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Parent/Guardian Name *</label>
                        <input type="text" name="parent_name" value="<?php echo htmlspecialchars($student['parent_name'] ?? ''); ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Parent Mobile Number *</label>
                        <input type="text" name="parent_mobile" value="<?php echo htmlspecialchars($student['parent_mobile'] ?? ''); ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

                <script>
                    const allSections = <?php echo json_encode($sections); ?>;
                    function fetchSections(classId) {
                        const sectionSelect = document.getElementById('section_id');
                        sectionSelect.innerHTML = '<option value="">Select Section</option>';
                        if (!classId) return;
                        
                        const filtered = allSections.filter(s => s.class_id == classId);
                        filtered.forEach(s => {
                            const opt = document.createElement('option');
                            opt.value = s.id;
                            opt.textContent = s.section_name;
                            sectionSelect.appendChild(opt);
                        });
                    }
                </script>

                <div class="flex items-center justify-end border-t pt-6 mt-6">
                    <a href="index.php" class="bg-white border border-gray-300 text-gray-700 px-6 py-2.5 rounded-lg font-medium hover:bg-gray-50 transition-colors mr-3">
                        Cancel
                    </a>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-check mr-2"></i> Update Student
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
