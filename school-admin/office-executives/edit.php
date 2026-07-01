<?php
$page = 'office-executives';
$pageTitle = 'Edit Office Executive - Schoolos';
$topbarTitle = 'Edit Office Executive';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$id = $_GET['id'] ?? null;
$error = '';
$executive = null;

if ($id && $conn) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = :id AND school_id = :sid AND role = 'office_executive'");
    $stmt->execute([':id' => $id, ':sid' => $school_id]);
    $executive = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$executive) {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $employee_id = trim($_POST['employee_id'] ?? '');
    $designation = trim($_POST['designation'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $status = $_POST['status'] ?? 'active';

    if (empty($name)) {
        $error = "Name is required.";
    } else {
        try {
            $photo_name = $executive['photo'];
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = __DIR__ . '/../../uploads/school_' . $school_id . '/profiles/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                
                $file_ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                $photo_name = 'exec_' . uniqid() . '.' . $file_ext;
                move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $photo_name);
            }

            $query = "UPDATE users SET name = :name, mobile = :mobile, employee_id = :employee_id, designation = :designation, address = :address, status = :status, photo = :photo WHERE id = :id AND school_id = :school_id";
            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':name' => $name,
                ':mobile' => $mobile,
                ':employee_id' => $employee_id,
                ':designation' => $designation,
                ':address' => $address,
                ':status' => $status,
                ':photo' => $photo_name,
                ':id' => $id,
                ':school_id' => $school_id
            ]);
            
            $_SESSION['success'] = "Office Executive updated successfully.";
            echo "<script>window.location.href='index.php';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        <div class="flex items-center mb-6">
            <a href="index.php" class="text-gray-500 hover:text-blue-600 transition-colors mr-3">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Edit Office Executive</h1>
                <p class="text-sm text-gray-500 mt-1">Update profile details for <?php echo htmlspecialchars($executive['name']); ?>.</p>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data" class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <div class="p-6">
                
                <h3 class="text-lg font-bold text-gray-800 mb-4 border-b pb-2"><i class="fa-regular fa-id-badge text-blue-500 mr-2"></i> Professional Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
                        <input type="text" name="name" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($_POST['name'] ?? $executive['name']); ?>">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Employee ID</label>
                        <input type="text" name="employee_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($_POST['employee_id'] ?? $executive['employee_id']); ?>">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Designation</label>
                        <input type="text" name="designation" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($_POST['designation'] ?? $executive['designation']); ?>">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Profile Photo</label>
                        <div class="flex items-center">
                            <?php if(!empty($executive['photo'])): ?>
                                <img src="/schoolos/uploads/school_<?php echo $school_id; ?>/profiles/<?php echo htmlspecialchars($executive['photo']); ?>" class="w-10 h-10 rounded-full mr-3 object-cover">
                            <?php endif; ?>
                            <input type="file" name="photo" accept="image/*" class="w-full px-4 py-1.5 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>
                </div>

                <h3 class="text-lg font-bold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-address-book text-blue-500 mr-2"></i> Contact & Status</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                        <input type="email" disabled class="w-full px-4 py-2 border border-gray-200 bg-gray-50 rounded-lg text-gray-500" value="<?php echo htmlspecialchars($executive['email']); ?>">
                        <p class="text-xs text-gray-500 mt-1">Email cannot be changed.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Mobile Number</label>
                        <input type="text" name="mobile" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($_POST['mobile'] ?? $executive['mobile']); ?>">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Full Address</label>
                        <textarea name="address" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($_POST['address'] ?? $executive['address']); ?></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Account Status</label>
                        <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="active" <?php echo ($executive['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($executive['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>

            </div>
            
            <div class="bg-gray-50 px-6 py-4 border-t border-gray-100 flex justify-end">
                <a href="index.php" class="bg-white text-gray-700 px-6 py-2 rounded-lg font-medium border border-gray-300 hover:bg-gray-50 transition-colors mr-3">Cancel</a>
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                    <i class="fa-solid fa-floppy-disk mr-2"></i> Update Executive
                </button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
