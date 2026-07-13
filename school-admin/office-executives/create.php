<?php
$page = 'office-executives';
$pageTitle = 'Add Office Executive - Schoolos';
$topbarTitle = 'Add New Office Executive';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer-master/src/SMTP.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;
$schoolName = $_SESSION['school_name'] ?? 'School';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $employee_id = trim($_POST['employee_id'] ?? '');
    $designation = trim($_POST['designation'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $documents_delayed = isset($_POST['documents_delayed']) ? 1 : 0;

    if (empty($name) || empty($email) || empty($password)) {
        $error = "Name, Email, and Password are required fields.";
    } elseif (!$documents_delayed && (empty($_FILES['photo']['name']) || empty($_FILES['aadhaar_card']['name']))) {
        $error = "Aadhaar Card and Passport Size Photo are required unless Delayed Submission is checked.";
    } else {
        try {
            // Check if email already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->execute([':email' => $email]);
            if ($stmt->fetch()) {
                $error = "An account with this email already exists.";
            } else {
                
                $photo_name = null;
                $aadhaar_card = null;
                
                $upload_dir = __DIR__ . '/../../uploads/school_' . $school_id . '/profiles/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $file_ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                    $photo_name = 'exec_' . uniqid() . '.' . $file_ext;
                    move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $photo_name);
                }
                if (isset($_FILES['aadhaar_card']) && $_FILES['aadhaar_card']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['aadhaar_card']['name'], PATHINFO_EXTENSION));
                    $aadhaar_card = 'aadhaar_' . uniqid() . '.' . $ext;
                    move_uploaded_file($_FILES['aadhaar_card']['tmp_name'], $upload_dir . $aadhaar_card);
                }

                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $query = "INSERT INTO users (name, email, password, role, school_id, status, mobile, employee_id, designation, photo, address, aadhaar_card, documents_delayed) 
                          VALUES (:name, :email, :password, 'office_executive', :school_id, 'active', :mobile, :employee_id, :designation, :photo, :address, :aadhaar, :delayed)";
                $stmt = $conn->prepare($query);
                $stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':password' => $hashed_password,
                    ':school_id' => $school_id,
                    ':mobile' => $mobile,
                    ':employee_id' => $employee_id,
                    ':designation' => $designation,
                    ':photo' => $photo_name,
                    ':address' => $address,
                    ':aadhaar' => $aadhaar_card,
                    ':delayed' => $documents_delayed
                ]);
                
                // Send Email
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com'; 
                    $mail->SMTPAuth   = true;
                    $mail->Username = 'ssm07.tdec@gmail.com'; 
                    $mail->Password = 'wnkwpzzrukmcgoxw'; 
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;

                    $mail->setFrom('ssm07.tdec@gmail.com', 'SchoolOS Admin');
                    $mail->addAddress($email, $name);

                    $mail->isHTML(true);
                    $mail->Subject = 'Your Office Executive Account Details';
                    
                    require_once __DIR__ . '/../../includes/EmailTemplate.php';
                    
                    $contentHtml = "<div class=\"info-box\"><p>Welcome to {$schoolName}</p></div>";
                    $contentHtml .= "<p>Your Office Executive account has been successfully created. You can now log in to the portal using the following credentials:</p>";
                    $contentHtml .= "<div style=\"background-color: #f8fafc; padding: 15px; border-radius: 6px; margin: 20px 0; border: 1px solid #e2e8f0;\">";
                    $contentHtml .= "<p style=\"margin: 5px 0;\"><strong>Login ID (Email):</strong> {$email}</p>";
                    $contentHtml .= "<p style=\"margin: 5px 0;\"><strong>Password:</strong> {$password}</p>";
                    $contentHtml .= "</div>";
                    $contentHtml .= "<p>Please log in and change your password as soon as possible.</p>";
                    
                    $mail->Body = EmailTemplate::getTemplate($name, $contentHtml);
                    $mail->send();
if (!function_exists('createNotificationFromEmail')) {
    $smtp_path = $_SERVER['DOCUMENT_ROOT'] . '/schoolos/Super admin/config/smtp.php';
    if (file_exists($smtp_path)) require_once $smtp_path;
}
if (function_exists('createNotificationFromEmail')) {
    $recipients = array_keys($mail->getAllRecipientAddresses());
    foreach ($recipients as $rec_email) {
        createNotificationFromEmail($rec_email, $mail->Subject, $mail->Body);
    }
}
                    
                    $_SESSION['success'] = "Office Executive added successfully. Login details sent to their email.";
                } catch (Exception $e) {
                    $_SESSION['success'] = "Office Executive added, but failed to send email: " . $mail->ErrorInfo;
                }

                echo "<script>window.location.href='index.php';</script>";
                exit;
            }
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
                <h1 class="text-2xl font-bold text-gray-900">Add New Office Executive</h1>
                <p class="text-sm text-gray-500 mt-1">Create a new office executive account and assign details.</p>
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
                        <input type="text" name="name" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Employee ID</label>
                        <input type="text" name="employee_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($_POST['employee_id'] ?? ''); ?>" placeholder="e.g. EMP-001">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Designation</label>
                        <input type="text" name="designation" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($_POST['designation'] ?? ''); ?>" placeholder="e.g. Front Desk Manager">
                    </div>

                    <div>
                        <!-- Empty placeholder to keep grid aligned -->
                    </div>
                </div>

                <h3 class="text-lg font-bold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-address-book text-blue-500 mr-2"></i> Contact & Login Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email Address *</label>
                        <input type="email" name="email" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        <p class="text-xs text-blue-500 mt-1"><i class="fa-solid fa-circle-info mr-1"></i> Login details will be sent to this email.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Mobile Number</label>
                        <input type="text" name="mobile" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($_POST['mobile'] ?? ''); ?>">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Password *</label>
                        <input type="password" name="password" required minlength="6" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        <p class="text-xs text-gray-500 mt-1">Minimum 6 characters</p>
                    </div>
                </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Full Address</label>
                        <textarea name="address" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                    </div>
                </div>

                <h3 class="text-lg font-bold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-file-shield text-blue-500 mr-2"></i> Documents & Compliance</h3>
                <div class="flex items-center justify-end mb-4">
                    <label class="flex items-center text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" name="documents_delayed" id="documents_delayed" value="1" class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500 mr-2">
                        Delayed Submission (Submit Later)
                    </label>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Aadhaar Card <span id="aadhaar_req_star" class="text-red-500">*</span></label>
                        <input type="file" name="aadhaar_card" id="aadhaar_card" accept=".jpg,.jpeg,.png,.pdf" required class="w-full px-4 py-1.5 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white">
                        <p class="text-xs text-gray-500 mt-1">Upload scanned copy or PDF.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Passport Size Photo <span id="photo_req_star" class="text-red-500">*</span></label>
                        <input type="file" name="photo" id="photo" accept="image/*" required class="w-full px-4 py-1.5 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white">
                        <p class="text-xs text-gray-500 mt-1">Recent passport size color photograph.</p>
                    </div>
                </div>

            </div>
            
            <div class="bg-gray-50 px-6 py-4 border-t border-gray-100 flex justify-end">
                <a href="index.php" class="bg-white text-gray-700 px-6 py-2 rounded-lg font-medium border border-gray-300 hover:bg-gray-50 transition-colors mr-3">Cancel</a>
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                    <i class="fa-solid fa-paper-plane mr-2"></i> Save & Send Email
                </button>
            </div>
        </form>
    </div>
</main>

<script>
document.getElementById('documents_delayed').addEventListener('change', function() {
    const isDelayed = this.checked;
    document.getElementById('aadhaar_card').required = !isDelayed;
    document.getElementById('photo').required = !isDelayed;
    
    document.getElementById('aadhaar_req_star').style.display = isDelayed ? 'none' : 'inline';
    document.getElementById('photo_req_star').style.display = isDelayed ? 'none' : 'inline';
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
