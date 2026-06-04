<?php
$page = 'teachers';
$pageTitle = 'Teacher Profile - Shalahub';
$topbarTitle = 'Teacher Details';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_GET['id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$teacher = [];
if ($teacher_id && $conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM teachers WHERE id = :id AND school_id = :sid");
        $stmt->bindParam(':id', $teacher_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$teacher) {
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

$fullName = htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']);
$initial = strtoupper(substr($teacher['first_name'], 0, 1));
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-5xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="index.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Teachers</a>
                <h1 class="text-2xl font-bold text-gray-900">Teacher Profile</h1>
            </div>
            <div class="flex gap-2">
                <a href="edit.php?id=<?php echo $teacher_id; ?>" class="bg-white text-gray-700 px-4 py-2 rounded-lg font-medium border border-gray-200 hover:bg-gray-50 transition-colors shadow-sm flex items-center">
                    <i class="fa-solid fa-pen-to-square mr-2"></i> Edit
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Left Column: Profile Card -->
            <div class="lg:col-span-1 space-y-6">
                <!-- Main Profile Info -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden text-center p-6 relative">
                    <div class="absolute top-4 right-4">
                        <?php if ($teacher['status'] === 'active'): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Active</span>
                        <?php else: ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Inactive</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="w-24 h-24 bg-blue-100 rounded-full mx-auto flex items-center justify-center text-3xl font-bold text-blue-600 mb-4 shadow-inner">
                        <?php echo $initial; ?>
                    </div>
                    
                    <h2 class="text-xl font-bold text-gray-900"><?php echo $fullName; ?></h2>
                    <p class="text-sm text-blue-600 font-medium mb-1"><?php echo htmlspecialchars($teacher['qualifications'] ?? 'Teacher'); ?></p>
                    <p class="text-xs text-gray-500 font-mono mb-4">Emp ID: <?php echo htmlspecialchars($teacher['employee_id']); ?></p>
                    
                    <div class="flex justify-center space-x-2">
                        <a href="mailto:<?php echo htmlspecialchars($teacher['email']); ?>" class="w-10 h-10 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center hover:bg-blue-100 transition-colors" title="Send Email">
                            <i class="fa-solid fa-envelope"></i>
                        </a>
                        <a href="tel:<?php echo htmlspecialchars($teacher['mobile']); ?>" class="w-10 h-10 rounded-full bg-green-50 text-green-600 flex items-center justify-center hover:bg-green-100 transition-colors" title="Call">
                            <i class="fa-solid fa-phone"></i>
                        </a>
                    </div>
                </div>

                <!-- Quick Actions / Navigation -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-4 border-b border-gray-100 bg-gray-50 font-bold text-gray-800">
                        <i class="fa-solid fa-bolt text-yellow-500 mr-2"></i> Quick Actions
                    </div>
                    <div class="p-2 space-y-1">
                        <a href="assign-class.php?id=<?php echo $teacher_id; ?>" class="block px-4 py-3 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-700 rounded-lg transition-colors flex items-center">
                            <i class="fa-solid fa-chalkboard-user w-6"></i> Assign Class Teacher
                        </a>
                        <a href="assign-subject.php?id=<?php echo $teacher_id; ?>" class="block px-4 py-3 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-700 rounded-lg transition-colors flex items-center">
                            <i class="fa-solid fa-book w-6"></i> Assign Subjects
                        </a>
                        <a href="attendance.php?id=<?php echo $teacher_id; ?>" class="block px-4 py-3 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-700 rounded-lg transition-colors flex items-center">
                            <i class="fa-solid fa-clipboard-user w-6"></i> View Attendance
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right Column: Detailed Info -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Personal Details -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100 flex justify-between items-center">
                        <h3 class="font-bold text-gray-800"><i class="fa-regular fa-user text-blue-500 mr-2"></i> Personal Information</h3>
                    </div>
                    <div class="p-5">
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-6">
                            <div>
                                <dt class="text-xs font-medium text-gray-500 uppercase">Full Name</dt>
                                <dd class="mt-1 text-sm text-gray-900"><?php echo $fullName; ?></dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-gray-500 uppercase">Gender</dt>
                                <dd class="mt-1 text-sm text-gray-900"><?php echo htmlspecialchars($teacher['gender']); ?></dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-gray-500 uppercase">Date of Birth</dt>
                                <dd class="mt-1 text-sm text-gray-900"><?php echo date('d M Y', strtotime($teacher['dob'])); ?></dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-gray-500 uppercase">Qualifications</dt>
                                <dd class="mt-1 text-sm text-gray-900"><?php echo htmlspecialchars($teacher['qualifications'] ?? '-'); ?></dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Contact Details -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100">
                        <h3 class="font-bold text-gray-800"><i class="fa-solid fa-address-book text-blue-500 mr-2"></i> Contact Information</h3>
                    </div>
                    <div class="p-5">
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-6">
                            <div>
                                <dt class="text-xs font-medium text-gray-500 uppercase">Mobile Number</dt>
                                <dd class="mt-1 text-sm text-gray-900"><?php echo htmlspecialchars($teacher['mobile'] ?? '-'); ?></dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-gray-500 uppercase">Email Address</dt>
                                <dd class="mt-1 text-sm text-gray-900"><?php echo htmlspecialchars($teacher['email'] ?? '-'); ?></dd>
                            </div>
                            <div class="md:col-span-2">
                                <dt class="text-xs font-medium text-gray-500 uppercase">Residential Address</dt>
                                <dd class="mt-1 text-sm text-gray-900 whitespace-pre-line"><?php echo htmlspecialchars($teacher['address'] ?? '-'); ?></dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Assigned Classes & Subjects (Placeholder logic for visual completeness) -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100 flex justify-between items-center">
                        <h3 class="font-bold text-gray-800"><i class="fa-solid fa-chalkboard text-blue-500 mr-2"></i> Current Assignments</h3>
                    </div>
                    <div class="p-5">
                        <div class="bg-blue-50 rounded-lg p-4 border border-blue-100 text-sm text-blue-800 flex items-start">
                            <i class="fa-solid fa-circle-info mt-0.5 mr-3"></i>
                            <div>
                                <p class="font-medium">No active assignments found.</p>
                                <p class="text-xs mt-1 opacity-80">Use the Quick Actions menu to assign this teacher as a Class Teacher or to specific subjects.</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
