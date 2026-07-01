<?php
$page = 'teachers';
$pageTitle = 'Add New Teacher - Schoolos';
$topbarTitle = 'Teacher Registration';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../Super admin/config/smtp.php';

$school_id = $_SESSION['school_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

// Create teachers table if it doesn't exist
if ($conn) {
    try {
        $conn->exec("CREATE TABLE IF NOT EXISTS `teachers` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `school_id` int(11) NOT NULL,
            `employee_id` varchar(50) NOT NULL,
            `first_name` varchar(100) NOT NULL,
            `last_name` varchar(100) NOT NULL,
            `gender` varchar(20) NOT NULL,
            `dob` date NOT NULL,
            `mobile` varchar(20) DEFAULT NULL,
            `email` varchar(100) DEFAULT NULL,
            `address` text DEFAULT NULL,
            `qualifications` varchar(255) DEFAULT NULL,
            `status` varchar(20) DEFAULT 'active',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (PDOException $e) {}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = $_POST['employee_id'] ?? '';
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $dob = $_POST['dob'] ?? '';
    $mobile = $_POST['mobile'] ?? '';
    $email = $_POST['email'] ?? '';
    $address = $_POST['address'] ?? '';
    $qualifications = $_POST['qualifications'] ?? '';
    $status = 'active';
    
    $documents_delayed = isset($_POST['documents_delayed']) ? 1 : 0;
    $aadhaar_card = null;
    $passport_photo = null;

    if ($conn) {
        // Validate documents
        if (!$documents_delayed) {
            if (empty($_FILES['aadhaar_card']['name']) || empty($_FILES['passport_photo']['name'])) {
                $error = "Aadhaar Card and Passport Photo are required unless Delayed Submission is checked.";
            }
        }
        
        if (empty($error)) {
            $upload_dir = __DIR__ . '/../../uploads/school_' . $school_id . '/teachers/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            if (isset($_FILES['aadhaar_card']) && $_FILES['aadhaar_card']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['aadhaar_card']['name'], PATHINFO_EXTENSION));
                $aadhaar_card = 'aadhaar_' . uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['aadhaar_card']['tmp_name'], $upload_dir . $aadhaar_card);
            }
            if (isset($_FILES['passport_photo']) && $_FILES['passport_photo']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['passport_photo']['name'], PATHINFO_EXTENSION));
                $passport_photo = 'photo_' . uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['passport_photo']['tmp_name'], $upload_dir . $passport_photo);
            }

            try {
            // Check teacher capacity limit
            $subStmt = $conn->prepare("SELECT plan_name, extra_teachers FROM subscriptions WHERE school_id = :id AND status = 'active' AND end_date >= CURDATE() ORDER BY id DESC LIMIT 1");
            $subStmt->execute([':id' => $school_id]);
            $subscription = $subStmt->fetch(PDO::FETCH_ASSOC);
            
            $maxTeachers = 50; // Trial default
            $extraTeachers = 0;
            if ($subscription) {
                $extraTeachers = $subscription['extra_teachers'] ?? 0;
                $pStmt = $conn->prepare("SELECT max_teachers FROM plans WHERE plan_name = :pname LIMIT 1");
                $pStmt->execute([':pname' => $subscription['plan_name']]);
                $planData = $pStmt->fetch(PDO::FETCH_ASSOC);
                if ($planData) {
                    $maxTeachers = $planData['max_teachers'];
                }
            }
            $totalMaxTeachers = $maxTeachers + $extraTeachers;
            
            $countStmt = $conn->prepare("SELECT COUNT(*) as cnt FROM teachers WHERE school_id = :id");
            $countStmt->execute([':id' => $school_id]);
            $currentTeachers = $countStmt->fetch(PDO::FETCH_ASSOC)['cnt'];
            
            if ($currentTeachers >= $totalMaxTeachers) {
                throw new Exception("You have reached your maximum teacher capacity ({$totalMaxTeachers}). Please upgrade your plan or buy extra capacity to add more teachers.");
            }

            // Check if email already exists
            if (!empty($email)) {
                $checkEmail = $conn->prepare("SELECT id, role FROM users WHERE email = :email");
                $checkEmail->execute([':email' => $email]);
                if ($checkEmail->rowCount() > 0) {
                    $existingUser = $checkEmail->fetch(PDO::FETCH_ASSOC);
                    
                    // Check if it's an orphan account (exists in users but NOT in students/teachers table)
                    $is_orphan = false;
                    if ($existingUser['role'] === 'student') {
                        $profileCheck = $conn->prepare("SELECT COUNT(*) FROM students WHERE email = :email");
                        $profileCheck->execute([':email' => $email]);
                        if ($profileCheck->fetchColumn() == 0) {
                            $is_orphan = true;
                        }
                    } elseif ($existingUser['role'] === 'teacher') {
                        $profileCheck = $conn->prepare("SELECT COUNT(*) FROM teachers WHERE email = :email");
                        $profileCheck->execute([':email' => $email]);
                        if ($profileCheck->fetchColumn() == 0) {
                            $is_orphan = true;
                        }
                    }
                    
                    if ($is_orphan) {
                        // Automatically clean up the orphan user record
                        $delOrphan = $conn->prepare("DELETE FROM users WHERE id = :id");
                        $delOrphan->execute([':id' => $existingUser['id']]);
                    } else {
                        throw new Exception("The email address '{$email}' is already in use by another account. Please use a different email.");
                    }
                }
            }

            $query = "INSERT INTO teachers (school_id, employee_id, first_name, last_name, gender, dob, mobile, email, address, qualifications, aadhaar_card, passport_photo, documents_delayed, status) 
                      VALUES (:sid, :emp_id, :fname, :lname, :gender, :dob, :mobile, :email, :address, :qualifications, :aadhaar, :photo, :delayed, :status)";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':sid', $school_id);
            $stmt->bindParam(':emp_id', $employee_id);
            $stmt->bindParam(':fname', $first_name);
            $stmt->bindParam(':lname', $last_name);
            $stmt->bindParam(':gender', $gender);
            $stmt->bindParam(':dob', $dob);
            $stmt->bindParam(':mobile', $mobile);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':address', $address);
            $stmt->bindParam(':qualifications', $qualifications);
            $stmt->bindParam(':aadhaar', $aadhaar_card);
            $stmt->bindParam(':photo', $passport_photo);
            $stmt->bindParam(':delayed', $documents_delayed, PDO::PARAM_INT);
            $stmt->bindParam(':status', $status);
            
            $stmt->execute();
            
            // Generate a random password
            $raw_password = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*'), 0, 10);
            $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);
            $full_name = $first_name . ' ' . $last_name;
            
            // Create user account for login
            if (!empty($email)) {
                try {
                    $userQuery = "INSERT INTO users (school_id, role, name, email, password, status) VALUES (:sid, 'teacher', :uname, :uemail, :upass, 'active')";
                    $userStmt = $conn->prepare($userQuery);
                    $userStmt->execute([
                        ':sid' => $school_id,
                        ':uname' => $full_name,
                        ':uemail' => $email,
                        ':upass' => $hashed_password
                    ]);
                } catch (PDOException $e) {
                    // User account may already exist (duplicate email) – continue to send email anyway
                    error_log("User account creation notice for {$email}: " . $e->getMessage());
                }
                
                // Send Email with credentials
                $subject = "Welcome to SchoolOS - Your Teacher Account Details";
                $emailBody = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e5e7eb; border-radius: 8px;'>
                    <div style='text-align: center; margin-bottom: 20px;'>
                        <h1 style='color: #2563eb; margin: 0;'>SchoolOS</h1>
                        <p style='color: #6b7280; margin: 5px 0 0 0;'>Teacher Portal</p>
                    </div>
                    <h2 style='color: #1f2937;'>Welcome, {$full_name}!</h2>
                    <p style='color: #4b5563; line-height: 1.6;'>Your teacher account has been successfully created. You can use the following credentials to access the portal:</p>
                    <div style='background: linear-gradient(135deg, #eff6ff, #dbeafe); padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #2563eb;'>
                        <p style='margin: 0 0 12px 0; font-size: 15px;'><b>📧 Login Email:</b> {$email}</p>
                        <p style='margin: 0; font-size: 15px;'><b>🔑 Password:</b> {$raw_password}</p>
                    </div>
                    <p style='color: #dc2626; font-size: 13px; line-height: 1.5;'>⚠️ For security reasons, we strongly recommend changing your password after your first login.</p>
                    <hr style='border: none; border-top: 1px solid #e5e7eb; margin: 20px 0;'>
                    <p style='color: #9ca3af; font-size: 12px; text-align: center;'>This is an automated message from SchoolOS. Please do not reply to this email.</p>
                </div>";
                
                $emailSent = sendEmail($email, $subject, $emailBody);
                if ($emailSent) {
                    $_SESSION['success'] = "Teacher {$full_name} registered successfully! Login credentials have been emailed to {$email}.";
                } else {
                    $_SESSION['success'] = "Teacher {$full_name} registered successfully! However, the email could not be sent to {$email}. Login credentials — Email: {$email}, Password: {$raw_password}";
                }
            } else {
                $_SESSION['success'] = "Teacher {$full_name} registered! (No email provided for login credentials)";
            }
            
            echo "<script>window.location.href = 'index.php';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Error adding teacher: " . $e->getMessage();
        }
        } // End empty($error) check
    } else {
        $error = "Database connection failed.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="index.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Teachers</a>
                <h1 class="text-2xl font-bold text-gray-900">Teacher Registration</h1>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <form action="create.php" method="POST" enctype="multipart/form-data" class="p-8">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                
                <!-- Section 1: Employment Details -->
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-briefcase text-blue-500 mr-2"></i> Employment Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Employee ID *</label>
                        <input type="text" name="employee_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="TCH-2023-001">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Qualifications *</label>
                        <input type="text" name="qualifications" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="e.g., M.Sc, B.Ed">
                    </div>
                </div>

                <!-- Section 2: Personal Details -->
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-regular fa-user text-blue-500 mr-2"></i> Personal Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">First Name *</label>
                        <input type="text" name="first_name" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="John">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Last Name *</label>
                        <input type="text" name="last_name" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Doe">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Gender *</label>
                        <select name="gender" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date of Birth *</label>
                        <input type="date" name="dob" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

                <!-- Section 3: Contact Details -->
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-address-book text-blue-500 mr-2"></i> Contact Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Mobile Number *</label>
                        <input type="text" name="mobile" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="+91 00000 00000">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email Address *</label>
                        <input type="email" name="email" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="teacher@example.com">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Residential Address</label>
                        <textarea name="address" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Complete residential address..."></textarea>
                    </div>
                </div>

                <!-- Section 4: Documents & Compliance -->
                <div class="flex items-center justify-between mb-4 border-b pb-2 mt-8">
                    <h3 class="text-lg font-semibold text-gray-800"><i class="fa-solid fa-file-shield text-blue-500 mr-2"></i> Documents & Compliance</h3>
                    <label class="flex items-center text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" name="documents_delayed" id="documents_delayed" value="1" class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500 mr-2">
                        Delayed Submission (Submit Later)
                    </label>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Aadhaar Card <span id="aadhaar_req_star" class="text-red-500">*</span></label>
                        <input type="file" name="aadhaar_card" id="aadhaar_card" accept=".jpg,.jpeg,.png,.pdf" required class="w-full px-4 py-1.5 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white">
                        <p class="text-xs text-gray-500 mt-1">Upload scanned copy or PDF.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Passport Size Photo <span id="photo_req_star" class="text-red-500">*</span></label>
                        <input type="file" name="passport_photo" id="passport_photo" accept="image/*" required class="w-full px-4 py-1.5 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white">
                        <p class="text-xs text-gray-500 mt-1">Recent passport size color photograph.</p>
                    </div>
                </div>

                <div class="flex items-center justify-end border-t pt-6 mt-6">
                    <button type="reset" class="bg-white border border-gray-300 text-gray-700 px-6 py-2.5 rounded-lg font-medium hover:bg-gray-50 transition-colors mr-3">
                        Reset Form
                    </button>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-check mr-2"></i> Save Teacher
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
document.getElementById('documents_delayed').addEventListener('change', function() {
    const isDelayed = this.checked;
    document.getElementById('aadhaar_card').required = !isDelayed;
    document.getElementById('passport_photo').required = !isDelayed;
    
    document.getElementById('aadhaar_req_star').style.display = isDelayed ? 'none' : 'inline';
    document.getElementById('photo_req_star').style.display = isDelayed ? 'none' : 'inline';
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
