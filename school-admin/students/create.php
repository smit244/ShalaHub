<?php
$page = 'students';
$pageTitle = 'Add New Student - Schoolos';
$topbarTitle = 'Student Registration';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../Super admin/config/smtp.php';

$school_id = $_SESSION['school_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $admission_no = $_POST['admission_no'] ?? '';
    $roll_no = $_POST['roll_no'] ?? '';
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $dob = $_POST['dob'] ?? '';
    $mobile = $_POST['mobile'] ?? '';
    $email = $_POST['email'] ?? '';
    $address = $_POST['address'] ?? '';
    $blood_group = $_POST['blood_group'] ?? null;
    $class_id = $_POST['class_id'] ?? null;
    $section_id = $_POST['section_id'] ?? null;
    $parent_name = $_POST['parent_name'] ?? '';
    $parent_mobile = $_POST['parent_mobile'] ?? '';
    $mother_mobile = $_POST['mother_mobile'] ?? '';
    $status = 'active'; // Default active
    $transport_opted = isset($_POST['transport_opted']) && $_POST['transport_opted'] === '1' ? 1 : 0;
    $transport_address = $_POST['transport_address'] ?? '';

    // Handle Document Data
    $upload_dir = __DIR__ . '/../../uploads/school_' . $school_id . '/documents/';
    if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
    
    $docs = ['passport', 'aadhar', 'lc', 'birth', 'prev_lc', 'marksheet', 'father_aadhar', 'mother_aadhar', 'parent_photo'];
    $doc_data = [];
    foreach ($docs as $doc) {
        $delayed = isset($_POST["doc_{$doc}_delayed"]) ? 1 : 0;
        $date = $_POST["doc_{$doc}_date"] ?? null;
        if (!$delayed || empty($date)) $date = null;
        
        $path = null;
        if (!$delayed && isset($_FILES["doc_{$doc}"]) && $_FILES["doc_{$doc}"]['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES["doc_{$doc}"]['name'], PATHINFO_EXTENSION);
            $filename = uniqid("{$doc}_") . '.' . $ext;
            if (move_uploaded_file($_FILES["doc_{$doc}"]['tmp_name'], $upload_dir . $filename)) {
                $path = 'uploads/documents/' . $filename;
            }
        }
        
        $doc_data["doc_{$doc}"] = $path;
        $doc_data["doc_{$doc}_delayed"] = $delayed;
        $doc_data["doc_{$doc}_date"] = $date;
    }

    if ($conn) {
        try {
            // Check student capacity limit
            $subStmt = $conn->prepare("SELECT plan_name, extra_students FROM subscriptions WHERE school_id = :id AND status = 'active' AND end_date >= CURDATE() ORDER BY id DESC LIMIT 1");
            $subStmt->execute([':id' => $school_id]);
            $subscription = $subStmt->fetch(PDO::FETCH_ASSOC);
            
            $maxStudents = 500; // Trial default
            $extraStudents = 0;
            if ($subscription) {
                $extraStudents = $subscription['extra_students'] ?? 0;
                $pStmt = $conn->prepare("SELECT max_students FROM plans WHERE plan_name = :pname LIMIT 1");
                $pStmt->execute([':pname' => $subscription['plan_name']]);
                $planData = $pStmt->fetch(PDO::FETCH_ASSOC);
                if ($planData) {
                    $maxStudents = $planData['max_students'];
                }
            }
            $totalMaxStudents = $maxStudents + $extraStudents;
            
            $countStmt = $conn->prepare("SELECT COUNT(*) as cnt FROM students WHERE school_id = :id");
            $countStmt->execute([':id' => $school_id]);
            $currentStudents = $countStmt->fetch(PDO::FETCH_ASSOC)['cnt'];
            
            if ($currentStudents >= $totalMaxStudents) {
                throw new Exception("You have reached your maximum student capacity ({$totalMaxStudents}). Please upgrade your plan or buy extra capacity to add more students.");
            }

            // Check if email already exists in users table to prevent silent failures
            if (!empty($email)) {
                $emailCheck = $conn->prepare("SELECT id, role FROM users WHERE email = :email");
                $emailCheck->execute([':email' => $email]);
                if ($emailCheck->rowCount() > 0) {
                    $existingUser = $emailCheck->fetch(PDO::FETCH_ASSOC);
                    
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
                        $error = "The email address '{$email}' is already in use by a '{$existingUser['role']}' account. Please use a unique email address for this student.";
                        throw new Exception($error); // Skip insertion
                    }
                }
            }

            $query = "INSERT INTO students (
                school_id, admission_no, roll_no, first_name, last_name, gender, blood_group, dob, mobile, email, address, class_id, section_id, parent_name, parent_mobile, mother_mobile, status, transport_opted, transport_address,
                doc_passport, doc_passport_delayed, doc_passport_date,
                doc_aadhar, doc_aadhar_delayed, doc_aadhar_date,
                doc_lc, doc_lc_delayed, doc_lc_date,
                doc_birth, doc_birth_delayed, doc_birth_date,
                doc_prev_lc, doc_prev_lc_delayed, doc_prev_lc_date,
                doc_marksheet, doc_marksheet_delayed, doc_marksheet_date,
                doc_father_aadhar, doc_father_aadhar_delayed, doc_father_aadhar_date,
                doc_mother_aadhar, doc_mother_aadhar_delayed, doc_mother_aadhar_date,
                doc_parent_photo, doc_parent_photo_delayed, doc_parent_photo_date
            ) VALUES (
                :sid, :adm_no, :roll, :fname, :lname, :gender, :blood_group, :dob, :mobile, :email, :address, :class_id, :sec_id, :pname, :pmob, :mmob, :status, :transport_opted, :transport_address,
                :doc_passport, :doc_passport_delayed, :doc_passport_date,
                :doc_aadhar, :doc_aadhar_delayed, :doc_aadhar_date,
                :doc_lc, :doc_lc_delayed, :doc_lc_date,
                :doc_birth, :doc_birth_delayed, :doc_birth_date,
                :doc_prev_lc, :doc_prev_lc_delayed, :doc_prev_lc_date,
                :doc_marksheet, :doc_marksheet_delayed, :doc_marksheet_date,
                :doc_father_aadhar, :doc_father_aadhar_delayed, :doc_father_aadhar_date,
                :doc_mother_aadhar, :doc_mother_aadhar_delayed, :doc_mother_aadhar_date,
                :doc_parent_photo, :doc_parent_photo_delayed, :doc_parent_photo_date
            )";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':sid', $school_id);
            $stmt->bindParam(':adm_no', $admission_no);
            $stmt->bindParam(':roll', $roll_no);
            $stmt->bindParam(':fname', $first_name);
            $stmt->bindParam(':lname', $last_name);
            $stmt->bindParam(':gender', $gender);
            $stmt->bindParam(':blood_group', $blood_group);
            $stmt->bindParam(':dob', $dob);
            $stmt->bindParam(':mobile', $mobile);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':address', $address);
            $stmt->bindParam(':class_id', $class_id);
            $stmt->bindParam(':sec_id', $section_id);
            $stmt->bindParam(':pname', $parent_name);
            $stmt->bindParam(':pmob', $parent_mobile);
            $stmt->bindParam(':mmob', $mother_mobile);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':transport_opted', $transport_opted);
            $stmt->bindParam(':transport_address', $transport_address);
            
            $stmt->bindParam(':doc_passport', $doc_data['doc_passport']);
            $stmt->bindParam(':doc_passport_delayed', $doc_data['doc_passport_delayed']);
            $stmt->bindParam(':doc_passport_date', $doc_data['doc_passport_date']);
            $stmt->bindParam(':doc_aadhar', $doc_data['doc_aadhar']);
            $stmt->bindParam(':doc_aadhar_delayed', $doc_data['doc_aadhar_delayed']);
            $stmt->bindParam(':doc_aadhar_date', $doc_data['doc_aadhar_date']);
            $stmt->bindParam(':doc_lc', $doc_data['doc_lc']);
            $stmt->bindParam(':doc_lc_delayed', $doc_data['doc_lc_delayed']);
            $stmt->bindParam(':doc_lc_date', $doc_data['doc_lc_date']);
            $stmt->bindParam(':doc_birth', $doc_data['doc_birth']);
            $stmt->bindParam(':doc_birth_delayed', $doc_data['doc_birth_delayed']);
            $stmt->bindParam(':doc_birth_date', $doc_data['doc_birth_date']);
            $stmt->bindParam(':doc_prev_lc', $doc_data['doc_prev_lc']);
            $stmt->bindParam(':doc_prev_lc_delayed', $doc_data['doc_prev_lc_delayed']);
            $stmt->bindParam(':doc_prev_lc_date', $doc_data['doc_prev_lc_date']);
            $stmt->bindParam(':doc_marksheet', $doc_data['doc_marksheet']);
            $stmt->bindParam(':doc_marksheet_delayed', $doc_data['doc_marksheet_delayed']);
            $stmt->bindParam(':doc_marksheet_date', $doc_data['doc_marksheet_date']);
            $stmt->bindParam(':doc_father_aadhar', $doc_data['doc_father_aadhar']);
            $stmt->bindParam(':doc_father_aadhar_delayed', $doc_data['doc_father_aadhar_delayed']);
            $stmt->bindParam(':doc_father_aadhar_date', $doc_data['doc_father_aadhar_date']);
            $stmt->bindParam(':doc_mother_aadhar', $doc_data['doc_mother_aadhar']);
            $stmt->bindParam(':doc_mother_aadhar_delayed', $doc_data['doc_mother_aadhar_delayed']);
            $stmt->bindParam(':doc_mother_aadhar_date', $doc_data['doc_mother_aadhar_date']);
            $stmt->bindParam(':doc_parent_photo', $doc_data['doc_parent_photo']);
            $stmt->bindParam(':doc_parent_photo_delayed', $doc_data['doc_parent_photo_delayed']);
            $stmt->bindParam(':doc_parent_photo_date', $doc_data['doc_parent_photo_date']);
            
            $stmt->execute();
            $new_student_id = $conn->lastInsertId();
            $_SESSION['new_student_id'] = $new_student_id;
            
            // Generate a random password
            $raw_password = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*'), 0, 10);
            $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);
            $full_name = $first_name . ' ' . $last_name;
            
            // Create user account for login
            if (!empty($email)) {
                try {
                    $userQuery = "INSERT INTO users (school_id, role, name, email, password, status) VALUES (:sid, 'student', :uname, :uemail, :upass, 'active')";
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
                $subject = "Welcome to SchoolOS - Your Student Account Details";
                $emailBody = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e5e7eb; border-radius: 8px;'>
                    <div style='text-align: center; margin-bottom: 20px;'>
                        <h1 style='color: #2563eb; margin: 0;'>SchoolOS</h1>
                        <p style='color: #6b7280; margin: 5px 0 0 0;'>Student Portal</p>
                    </div>
                    <h2 style='color: #1f2937;'>Welcome, {$full_name}!</h2>
                    <p style='color: #4b5563; line-height: 1.6;'>Your student account has been successfully created. You can use the following credentials to access the student portal:</p>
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
                    $_SESSION['success'] = "Student {$full_name} registered successfully! Login credentials have been emailed to {$email}.";
                } else {
                    $_SESSION['success'] = "Student {$full_name} registered successfully! However, the email could not be sent to {$email}. Login credentials — Email: {$email}, Password: {$raw_password}";
                }
            } else {
                $_SESSION['success'] = "Student {$full_name} registered! (No email provided for login credentials)";
            }
            
            echo "<script>window.location.href = 'index.php';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Error adding student: " . $e->getMessage();
            if ($e->getCode() == 23000) {
                $error = "Admission Number already exists!";
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    } else {
        $error = "Database connection failed.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="index.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Students</a>
                <h1 class="text-2xl font-bold text-gray-900">Student Registration</h1>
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
                
                <!-- Section 1: Academic Details -->
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-book-open text-blue-500 mr-2"></i> Academic Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Admission Number *</label>
                        <input type="text" name="admission_no" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="STU-2023-001">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Roll Number</label>
                        <input type="text" name="roll_no" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="101">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Class *</label>
                        <select name="class_id" id="class_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" onchange="fetchSections(this.value)">
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $c): ?>
                                <?php 
                                $details = [];
                                if(!empty($c['medium'])) $details[] = $c['medium'];
                                if(!empty($c['stream'])) $details[] = $c['stream'];
                                $display = htmlspecialchars($c['class_name']) . (!empty($details) ? ' (' . implode(', ', $details) . ')' : '');
                                ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo $display; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Section</label>
                        <select name="section_id" id="section_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Section</option>
                        </select>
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
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Student Mobile</label>
                        <input type="text" name="mobile" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="+91 00000 00000">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Student Email</label>
                        <input type="email" name="email" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="student@example.com">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                        <textarea name="address" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Complete residential address..."></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Blood Group</label>
                        <select name="blood_group" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Blood Group</option>
                            <option value="A+">A+</option>
                            <option value="A-">A-</option>
                            <option value="B+">B+</option>
                            <option value="B-">B-</option>
                            <option value="O+">O+</option>
                            <option value="O-">O-</option>
                            <option value="AB+">AB+</option>
                            <option value="AB-">AB-</option>
                        </select>
                    </div>
                </div>

                <!-- Section 3: Parent/Guardian Details -->
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-users text-blue-500 mr-2"></i> Parent/Guardian Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Parent/Guardian Name *</label>
                        <input type="text" name="parent_name" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Guardian Name">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Father Mobile Number *</label>
                        <input type="text" name="parent_mobile" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="+91 00000 00000">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Mother Mobile Number</label>
                        <input type="text" name="mother_mobile" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="+91 00000 00000">
                    </div>
                </div>

                <!-- Section: Transport Details -->
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-bus text-blue-500 mr-2"></i> Transport Details</h3>
                <div class="mb-8 bg-gray-50 p-4 rounded-lg border border-gray-200">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Is Transport Required? (Optional)</label>
                        <div class="flex items-center space-x-6">
                            <label class="flex items-center">
                                <input type="radio" name="transport_opted" value="1" class="text-blue-600 focus:ring-blue-500" onchange="toggleTransport(true)">
                                <span class="ml-2 text-sm text-gray-700">Yes</span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="transport_opted" value="0" checked class="text-blue-600 focus:ring-blue-500" onchange="toggleTransport(false)">
                                <span class="ml-2 text-sm text-gray-700">No</span>
                            </label>
                        </div>
                    </div>
                    <div id="transport_address_div" class="hidden">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Pickup/Drop Address or Route</label>
                        <textarea name="transport_address" rows="2" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Enter transport details..."></textarea>
                    </div>
                </div>

                <script>
                    function toggleTransport(show) {
                        const div = document.getElementById('transport_address_div');
                        if(show) {
                            div.classList.remove('hidden');
                        } else {
                            div.classList.add('hidden');
                        }
                    }
                </script>

                <!-- Section 4: Documents -->
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-file-invoice text-blue-500 mr-2"></i> Documents</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8 bg-gray-50 p-4 rounded-lg border border-gray-200">
                    
                    <!-- Passport Pic -->
                    <div class="bg-white p-4 rounded border border-gray-200">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Passport Size Photo *</label>
                        <input type="file" name="doc_passport" id="doc_passport" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <div class="mt-3 flex items-center">
                            <input type="checkbox" name="doc_passport_delayed" id="doc_passport_delayed" value="1" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="toggleDate('doc_passport')">
                            <label for="doc_passport_delayed" class="ml-2 text-sm text-gray-600">Delayed submission</label>
                        </div>
                        <div id="doc_passport_date_div" class="mt-2 hidden">
                            <label class="block text-xs font-medium text-gray-500 mb-1">Expected Submission Date *</label>
                            <input type="date" name="doc_passport_date" id="doc_passport_date" class="w-full px-3 py-1.5 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500 text-sm">
                        </div>
                    </div>

                    <!-- Aadhar Card -->
                    <div class="bg-white p-4 rounded border border-gray-200">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Aadhar Card *</label>
                        <input type="file" name="doc_aadhar" id="doc_aadhar" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <div class="mt-3 flex items-center">
                            <input type="checkbox" name="doc_aadhar_delayed" id="doc_aadhar_delayed" value="1" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="toggleDate('doc_aadhar')">
                            <label for="doc_aadhar_delayed" class="ml-2 text-sm text-gray-600">Delayed submission</label>
                        </div>
                        <div id="doc_aadhar_date_div" class="mt-2 hidden">
                            <label class="block text-xs font-medium text-gray-500 mb-1">Expected Submission Date *</label>
                            <input type="date" name="doc_aadhar_date" id="doc_aadhar_date" class="w-full px-3 py-1.5 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500 text-sm">
                        </div>
                    </div>

                    <!-- LC Certificate -->
                    <div class="bg-white p-4 rounded border border-gray-200">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Leaving Certificate (LC) *</label>
                        <input type="file" name="doc_lc" id="doc_lc" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <div class="mt-3 flex items-center">
                            <input type="checkbox" name="doc_lc_delayed" id="doc_lc_delayed" value="1" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="toggleDate('doc_lc')">
                            <label for="doc_lc_delayed" class="ml-2 text-sm text-gray-600">Delayed submission</label>
                        </div>
                        <div id="doc_lc_date_div" class="mt-2 hidden">
                            <label class="block text-xs font-medium text-gray-500 mb-1">Expected Submission Date *</label>
                            <input type="date" name="doc_lc_date" id="doc_lc_date" class="w-full px-3 py-1.5 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500 text-sm">
                        </div>
                    </div>

                    <!-- Birth Certificate -->
                    <div class="bg-white p-4 rounded border border-gray-200">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Birth Certificate *</label>
                        <input type="file" name="doc_birth" id="doc_birth" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <div class="mt-3 flex items-center">
                            <input type="checkbox" name="doc_birth_delayed" id="doc_birth_delayed" value="1" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="toggleDate('doc_birth')">
                            <label for="doc_birth_delayed" class="ml-2 text-sm text-gray-600">Delayed submission</label>
                        </div>
                        <div id="doc_birth_date_div" class="mt-2 hidden">
                            <label class="block text-xs font-medium text-gray-500 mb-1">Expected Submission Date *</label>
                            <input type="date" name="doc_birth_date" id="doc_birth_date" class="w-full px-3 py-1.5 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500 text-sm">
                        </div>
                    </div>

                    <!-- Previous School LC -->
                    <div class="bg-white p-4 rounded border border-gray-200">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Previous School LC <span class="text-xs font-normal text-gray-500">(If Transfer)</span></label>
                        <input type="file" name="doc_prev_lc" id="doc_prev_lc" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <div class="mt-3 flex items-center">
                            <input type="checkbox" name="doc_prev_lc_delayed" id="doc_prev_lc_delayed" value="1" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="toggleDate('doc_prev_lc')">
                            <label for="doc_prev_lc_delayed" class="ml-2 text-sm text-gray-600">Delayed submission</label>
                        </div>
                        <div id="doc_prev_lc_date_div" class="mt-2 hidden">
                            <label class="block text-xs font-medium text-gray-500 mb-1">Expected Submission Date *</label>
                            <input type="date" name="doc_prev_lc_date" id="doc_prev_lc_date" class="w-full px-3 py-1.5 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500 text-sm">
                        </div>
                    </div>

                    <!-- Previous Year Marksheet -->
                    <div class="bg-white p-4 rounded border border-gray-200">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Previous Year Marksheet</label>
                        <input type="file" name="doc_marksheet" id="doc_marksheet" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <div class="mt-3 flex items-center">
                            <input type="checkbox" name="doc_marksheet_delayed" id="doc_marksheet_delayed" value="1" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="toggleDate('doc_marksheet')">
                            <label for="doc_marksheet_delayed" class="ml-2 text-sm text-gray-600">Delayed submission</label>
                        </div>
                        <div id="doc_marksheet_date_div" class="mt-2 hidden">
                            <label class="block text-xs font-medium text-gray-500 mb-1">Expected Submission Date *</label>
                            <input type="date" name="doc_marksheet_date" id="doc_marksheet_date" class="w-full px-3 py-1.5 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500 text-sm">
                        </div>
                    </div>

                    <!-- Father Aadhar Card -->
                    <div class="bg-white p-4 rounded border border-gray-200">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Father Aadhar Card *</label>
                        <input type="file" name="doc_father_aadhar" id="doc_father_aadhar" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <div class="mt-3 flex items-center">
                            <input type="checkbox" name="doc_father_aadhar_delayed" id="doc_father_aadhar_delayed" value="1" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="toggleDate('doc_father_aadhar')">
                            <label for="doc_father_aadhar_delayed" class="ml-2 text-sm text-gray-600">Delayed submission</label>
                        </div>
                        <div id="doc_father_aadhar_date_div" class="mt-2 hidden">
                            <label class="block text-xs font-medium text-gray-500 mb-1">Expected Submission Date *</label>
                            <input type="date" name="doc_father_aadhar_date" id="doc_father_aadhar_date" class="w-full px-3 py-1.5 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500 text-sm">
                        </div>
                    </div>

                    <!-- Mother Aadhar Card -->
                    <div class="bg-white p-4 rounded border border-gray-200">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Mother Aadhar Card *</label>
                        <input type="file" name="doc_mother_aadhar" id="doc_mother_aadhar" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <div class="mt-3 flex items-center">
                            <input type="checkbox" name="doc_mother_aadhar_delayed" id="doc_mother_aadhar_delayed" value="1" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="toggleDate('doc_mother_aadhar')">
                            <label for="doc_mother_aadhar_delayed" class="ml-2 text-sm text-gray-600">Delayed submission</label>
                        </div>
                        <div id="doc_mother_aadhar_date_div" class="mt-2 hidden">
                            <label class="block text-xs font-medium text-gray-500 mb-1">Expected Submission Date *</label>
                            <input type="date" name="doc_mother_aadhar_date" id="doc_mother_aadhar_date" class="w-full px-3 py-1.5 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500 text-sm">
                        </div>
                    </div>

                    <!-- Parents Photo -->
                    <div class="bg-white p-4 rounded border border-gray-200">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Parents Photo (Both) *</label>
                        <input type="file" name="doc_parent_photo" id="doc_parent_photo" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <div class="mt-3 flex items-center">
                            <input type="checkbox" name="doc_parent_photo_delayed" id="doc_parent_photo_delayed" value="1" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="toggleDate('doc_parent_photo')">
                            <label for="doc_parent_photo_delayed" class="ml-2 text-sm text-gray-600">Delayed submission</label>
                        </div>
                        <div id="doc_parent_photo_date_div" class="mt-2 hidden">
                            <label class="block text-xs font-medium text-gray-500 mb-1">Expected Submission Date *</label>
                            <input type="date" name="doc_parent_photo_date" id="doc_parent_photo_date" class="w-full px-3 py-1.5 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500 text-sm">
                        </div>
                    </div>
                </div>

                <script>
                    function toggleDate(docType) {
                        const checkbox = document.getElementById(docType + '_delayed');
                        const fileInput = document.getElementById(docType);
                        const dateDiv = document.getElementById(docType + '_date_div');
                        const dateInput = document.getElementById(docType + '_date');
                        
                        if (checkbox.checked) {
                            fileInput.disabled = true;
                            fileInput.required = false;
                            dateDiv.classList.remove('hidden');
                            dateInput.required = true;
                        } else {
                            fileInput.disabled = false;
                            fileInput.required = true;
                            dateDiv.classList.add('hidden');
                            dateInput.required = false;
                        }
                    }
                    
                    // Initialize required state for file inputs
                    document.addEventListener('DOMContentLoaded', () => {
                        ['doc_passport', 'doc_aadhar', 'doc_lc', 'doc_birth', 'doc_father_aadhar', 'doc_mother_aadhar', 'doc_parent_photo'].forEach(id => {
                            const el = document.getElementById(id);
                            if(el) el.required = true;
                        });
                    });

                    // Dynamic sections based on class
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
                    <button type="reset" class="bg-white border border-gray-300 text-gray-700 px-6 py-2.5 rounded-lg font-medium hover:bg-gray-50 transition-colors mr-3">
                        Reset Form
                    </button>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-check mr-2"></i> Save Student
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
