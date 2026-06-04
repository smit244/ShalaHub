<?php
$page = 'students';
$pageTitle = 'View Student - Shalahub';
$topbarTitle = 'Student Profile';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$student_id = $_GET['id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$student = [];
if ($student_id && $conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM students WHERE id = :id AND school_id = :sid");
        $stmt->bindParam(':id', $student_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$student) {
            $_SESSION['error'] = "Student not found.";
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

$initial = strtoupper(substr($student['first_name'], 0, 1));
$fullName = htmlspecialchars($student['first_name'] . ' ' . $student['last_name']);
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="index.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Students</a>
                <h1 class="text-2xl font-bold text-gray-900">Student Profile</h1>
            </div>
            <div class="flex space-x-3">
                <a href="id-card.php?id=<?php echo $student['id']; ?>" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg font-medium hover:bg-gray-50 transition-colors flex items-center">
                    <i class="fa-regular fa-id-badge mr-2"></i> ID Card
                </a>
                <a href="edit.php?id=<?php echo $student['id']; ?>" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                    <i class="fa-regular fa-pen-to-square mr-2"></i> Edit Profile
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column: Quick Info Card -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden text-center p-6">
                    <div class="w-24 h-24 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center mx-auto text-4xl font-bold border-4 border-white shadow-md mb-4">
                        <?php echo $initial; ?>
                    </div>
                    <h2 class="text-xl font-bold text-gray-900"><?php echo $fullName; ?></h2>
                    <p class="text-sm text-gray-500 mb-4">Class <?php echo htmlspecialchars($student['class_id'] ?? '-'); ?></p>
                    
                    <div class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?php echo $student['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                        <?php echo ucfirst($student['status']); ?>
                    </div>

                    <div class="mt-6 border-t border-gray-100 pt-6">
                        <div class="flex justify-between text-sm mb-3">
                            <span class="text-gray-500 font-medium">Admission No</span>
                            <span class="text-gray-900 font-mono"><?php echo htmlspecialchars($student['admission_no']); ?></span>
                        </div>
                        <div class="flex justify-between text-sm mb-3">
                            <span class="text-gray-500 font-medium">Roll No</span>
                            <span class="text-gray-900"><?php echo htmlspecialchars($student['roll_no'] ?: '-'); ?></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500 font-medium">Gender</span>
                            <span class="text-gray-900"><?php echo htmlspecialchars($student['gender']); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions Menu -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 mt-6 overflow-hidden">
                    <div class="p-4 border-b border-gray-100">
                        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider">Quick Actions</h3>
                    </div>
                    <div class="divide-y divide-gray-100">
                        <a href="documents.php?id=<?php echo $student['id']; ?>" class="block p-4 text-sm text-gray-600 hover:bg-gray-50 hover:text-blue-600 transition-colors flex items-center">
                            <i class="fa-solid fa-folder-open w-6"></i> Manage Documents
                        </a>
                        <a href="transfer.php?id=<?php echo $student['id']; ?>" class="block p-4 text-sm text-gray-600 hover:bg-gray-50 hover:text-orange-600 transition-colors flex items-center">
                            <i class="fa-solid fa-file-export w-6"></i> Issue Transfer Certificate
                        </a>
                        <a href="#" class="block p-4 text-sm text-gray-600 hover:bg-gray-50 hover:text-green-600 transition-colors flex items-center">
                            <i class="fa-solid fa-indian-rupee-sign w-6"></i> Fee History
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right Column: Detailed Info -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    
                    <div class="p-6 border-b border-gray-100">
                        <h3 class="text-lg font-bold text-gray-800"><i class="fa-regular fa-address-card text-blue-500 mr-2"></i> Personal Information</h3>
                    </div>
                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8">
                        <div>
                            <p class="text-xs text-gray-500 font-medium uppercase tracking-wider mb-1">Date of Birth</p>
                            <p class="text-gray-900"><?php echo date('d M Y', strtotime($student['dob'])); ?></p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 font-medium uppercase tracking-wider mb-1">Student Mobile</p>
                            <p class="text-gray-900"><?php echo htmlspecialchars($student['mobile'] ?: 'N/A'); ?></p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 font-medium uppercase tracking-wider mb-1">Student Email</p>
                            <p class="text-gray-900"><?php echo htmlspecialchars($student['email'] ?: 'N/A'); ?></p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-xs text-gray-500 font-medium uppercase tracking-wider mb-1">Residential Address</p>
                            <p class="text-gray-900"><?php echo nl2br(htmlspecialchars($student['address'] ?: 'N/A')); ?></p>
                        </div>
                    </div>

                    <div class="p-6 border-y border-gray-100 bg-gray-50/50">
                        <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-users text-blue-500 mr-2"></i> Parent/Guardian Details</h3>
                    </div>
                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8">
                        <div>
                            <p class="text-xs text-gray-500 font-medium uppercase tracking-wider mb-1">Guardian Name</p>
                            <p class="text-gray-900"><?php echo htmlspecialchars($student['parent_name'] ?: 'N/A'); ?></p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 font-medium uppercase tracking-wider mb-1">Guardian Mobile</p>
                            <p class="text-gray-900"><?php echo htmlspecialchars($student['parent_mobile'] ?: 'N/A'); ?></p>
                        </div>
                    </div>
                    
                </div>
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
