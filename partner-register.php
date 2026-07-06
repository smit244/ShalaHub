<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Basic Details
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $partner_name = $first_name . ' ' . $last_name;
    $company_name = trim($_POST['company_name'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $dob = trim($_POST['dob'] ?? null);

    // Contact Details
    $partner_email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $partner_mobile = trim($_POST['mobile'] ?? '');
    $alt_mobile = trim($_POST['alt_mobile'] ?? '');
    $website = trim($_POST['website'] ?? '');

    // Location
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $country = trim($_POST['country'] ?? 'India');
    $pin_code = trim($_POST['pin_code'] ?? '');

    // Business & KYC
    $business_type = trim($_POST['business_type'] ?? '');
    $aadhaar = trim($_POST['aadhaar'] ?? '');
    $pan = trim($_POST['pan'] ?? '');
    $gst = trim($_POST['gst'] ?? '');

    // Bank Details
    $account_holder_name = trim($_POST['account_holder_name'] ?? '');
    $bank_name = trim($_POST['bank_name'] ?? '');
    $branch = trim($_POST['branch'] ?? '');
    $account_number = trim($_POST['account_number'] ?? '');
    $ifsc = trim($_POST['ifsc'] ?? '');
    $upi = trim($_POST['upi'] ?? '');

    if (empty($first_name) || empty($last_name) || empty($partner_email) || empty($password) || empty($partner_mobile) || empty($city) || empty($state)) {
        $error = "Please fill all the required fields (First Name, Last Name, Email, Password, Mobile, City, State).";
    } else {
        try {
            $conn->beginTransaction();

            // 1. Duplicate Checks
            $stmtEmail = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmtEmail->execute([$partner_email]);
            if ($stmtEmail->fetch()) {
                throw new Exception("Email address is already registered.");
            }

            // Generate unique partner code
            $partner_code = 'PRT' . date('Ym') . rand(1000, 9999);
            
            // 2. Create User
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmtUser = $conn->prepare("
                INSERT INTO users (role, name, email, mobile, password, status, created_at)
                VALUES ('partner', ?, ?, ?, ?, 'active', NOW())
            ");
            $stmtUser->execute([
                $partner_name,
                $partner_email,
                $partner_mobile,
                $hashedPassword
            ]);
            $user_id = $conn->lastInsertId();

            // 3. Get Base Partner Level
            $stmtLevel = $conn->query("SELECT id FROM partner_levels ORDER BY target_schools ASC LIMIT 1");
            $level_id = $stmtLevel->fetchColumn();
            if (!$level_id) {
                // Fallback to 1 if no levels found
                $level_id = 1;
            }

            // 4. Create Partner
            $stmtPartner = $conn->prepare("
                INSERT INTO partners (
                    user_id, partner_id, company_name, gender, dob, 
                    mobile, alt_mobile, website, business_type, 
                    address, city, state, country, pin_code, 
                    pan, gst, aadhaar, profile_photo,
                    account_holder_name, bank_name, branch, account_number, ifsc, upi, 
                    level_id, status
                ) VALUES (
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    ?, 'Active'
                )
            ");
            $stmtPartner->execute([
                $user_id, $partner_code, $company_name, $gender, $dob ?: null,
                $partner_mobile, $alt_mobile, $website, $business_type,
                $address, $city, $state, $country, $pin_code,
                $pan, $gst, $aadhaar, null, // temporarily null, will update after upload
                $account_holder_name, $bank_name, $branch, $account_number, $ifsc, $upi,
                $level_id
            ]);
            $new_partner_id = $conn->lastInsertId();

            // Handle Profile Photo Upload
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
                $ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
                $profile_photo = $new_partner_id . '_photo.' . $ext;
                $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/schoolos/uploads/partners/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_dir . $profile_photo)) {
                    $conn->query("UPDATE partners SET profile_photo = '$profile_photo' WHERE id = $new_partner_id");
                }
            }

            // 6. Generate Welcome Certificate
            require_once __DIR__ . '/partner/services/CertificateService.php';
            $certService = new CertificateService($conn);
            $certService->generateCertificate($new_partner_id, 'Welcome', 'Welcome to SchoolOS');

            $conn->commit();
            $success = "Registration successful! You can now log in to your Partner Portal.";
            
            // Redirect after 3s
            header("refresh:3;url=/schoolos/partner/login.php");

        } catch (Exception $e) {
            $conn->rollBack();
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Partner Registration - SchoolOS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            background: #f8fafc;
            min-height: 100vh;
        }
    </style>
</head>
<body class="flex items-center justify-center p-4">

    <!-- Premium Background Blobs -->
    <div class="fixed z-0 filter blur-[80px] opacity-40 top-[-10%] left-[-10%] bg-indigo-300 w-[500px] h-[500px] rounded-full"></div>
    <div class="fixed z-0 filter blur-[80px] opacity-40 bottom-[-10%] right-[-10%] bg-sky-200 w-[400px] h-[400px] rounded-full"></div>

    <div class="bg-white/80 backdrop-blur-xl w-full max-w-4xl mx-auto rounded-[2rem] shadow-2xl border border-white/50 p-8 sm:p-10 relative z-10 my-10">
        
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-gradient-to-br from-indigo-600 to-sky-600 rounded-2xl mx-auto mb-4 flex items-center justify-center shadow-lg shadow-indigo-500/30">
                <i class="fa-solid fa-handshake text-3xl text-white"></i>
            </div>
            <h1 class="text-3xl font-bold tracking-tight text-slate-900 mb-2">Join as a Partner</h1>
            <p class="text-slate-500">Fill out your complete profile to become a SchoolOS partner.</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 text-red-600 p-4 rounded-xl text-sm font-medium mb-6 border border-red-100 flex items-center">
                <i class="fa-solid fa-circle-exclamation mr-2"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="bg-emerald-50 text-emerald-600 p-6 rounded-xl text-center border border-emerald-100">
                <i class="fa-solid fa-circle-check text-4xl mb-2"></i>
                <h3 class="text-lg font-bold">Registration Successful!</h3>
                <p class="text-sm mt-1">Redirecting to login portal...</p>
            </div>
        <?php else: ?>
            <form action="" method="POST" enctype="multipart/form-data" class="space-y-8">
                
                <!-- 1. Basic Information -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-slate-50 border-b border-gray-100 px-6 py-4">
                        <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-address-card text-indigo-500 mr-2"></i> Basic Information</h3>
                    </div>
                    <div class="p-6">
                        <div class="mb-6">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Profile Photo</label>
                            <div class="flex items-center space-x-4">
                                <div class="w-20 h-20 rounded-full bg-gray-100 flex items-center justify-center border-2 border-dashed border-gray-300 text-gray-400 overflow-hidden" id="photoPreview">
                                    <i class="fa-solid fa-image text-2xl"></i>
                                </div>
                                <div>
                                    <input type="file" name="profile_photo" accept="image/*" class="text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                    <p class="text-xs text-gray-400 mt-1">Recommended 500x500px, max 2MB (JPG/PNG)</p>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">First Name *</label>
                            <input type="text" name="first_name" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Last Name *</label>
                            <input type="text" name="last_name" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div class="col-span-1 sm:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Company / Agency Name</label>
                            <input type="text" name="company_name" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Gender</label>
                            <select name="gender" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all bg-white">
                                <option value="">Select Gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Date of Birth</label>
                            <input type="date" name="dob" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all text-gray-700">
                        </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Contact Details -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-slate-50 border-b border-gray-100 px-6 py-4">
                        <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-address-book text-emerald-500 mr-2"></i> Contact Details</h3>
                    </div>
                    <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Email Address *</label>
                            <input type="email" name="email" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Login Password *</label>
                            <input type="password" name="password" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Mobile Number *</label>
                            <input type="text" name="mobile" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Alternative Mobile</label>
                            <input type="text" name="alt_mobile" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div class="col-span-1 sm:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Website URL</label>
                            <input type="url" name="website" placeholder="https://" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                    </div>
                </div>

                <!-- 3. Location & Address -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-slate-50 border-b border-gray-100 px-6 py-4">
                        <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-map-location-dot text-amber-500 mr-2"></i> Location & Address</h3>
                    </div>
                    <div class="p-6">
                        <div class="mb-4">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Full Address Line</label>
                            <textarea name="address" rows="2" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all resize-none"></textarea>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                            <div class="col-span-1 sm:col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">City *</label>
                                <input type="text" name="city" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div class="col-span-1 sm:col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">State *</label>
                                <input type="text" name="state" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div class="col-span-1 sm:col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Country</label>
                                <input type="text" name="country" value="India" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div class="col-span-1 sm:col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Pincode</label>
                                <input type="text" name="pin_code" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. Business & KYC -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-slate-50 border-b border-gray-100 px-6 py-4">
                        <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-briefcase text-blue-500 mr-2"></i> Business & KYC</h3>
                    </div>
                    <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Business Type</label>
                            <select name="business_type" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all bg-white">
                                <option value="Freelancer">Freelancer</option>
                                <option value="Agency">Agency</option>
                                <option value="Consultant">Consultant</option>
                                <option value="Education Advisor">Education Advisor</option>
                                <option value="IT Company">IT Company</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Aadhaar Number</label>
                            <input type="text" name="aadhaar" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all uppercase tracking-widest">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">PAN Number</label>
                            <input type="text" name="pan" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all uppercase tracking-widest">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">GST Number</label>
                            <input type="text" name="gst" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all uppercase tracking-widest">
                        </div>
                    </div>
                </div>

                <!-- 5. Bank Details -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-slate-50 border-b border-gray-100 px-6 py-4">
                        <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-building-columns text-rose-500 mr-2"></i> Bank & Payment Details</h3>
                    </div>
                    <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div class="col-span-1 sm:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Account Holder Name</label>
                            <input type="text" name="account_holder_name" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Bank Name</label>
                            <input type="text" name="bank_name" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Branch Name</label>
                            <input type="text" name="branch" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Account Number</label>
                            <input type="text" name="account_number" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all tracking-widest font-mono">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">IFSC Code</label>
                            <input type="text" name="ifsc" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all uppercase tracking-widest">
                        </div>
                        <div class="col-span-1 sm:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">UPI ID (For fast payouts)</label>
                            <input type="text" name="upi" placeholder="e.g. mobile@upi" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                    </div>
                </div>

                <div class="pt-4">
                    <button type="submit" class="w-full bg-gradient-to-r from-indigo-600 to-sky-600 text-white font-bold py-3.5 px-4 rounded-xl hover:from-indigo-700 hover:to-sky-700 focus:ring-4 focus:ring-indigo-500/20 transition-all shadow-lg shadow-indigo-500/30 text-lg">
                        Submit Partner Registration
                    </button>
                </div>
            </form>

            <p class="text-center text-sm text-slate-500 mt-6 font-medium">
                Already a partner? <a href="/schoolos/partner/login.php" class="text-indigo-600 font-bold hover:underline">Sign in</a>
            </p>
        <?php endif; ?>
    </div>

    <script>
        // Profile Photo Preview
        const photoInput = document.querySelector('input[name="profile_photo"]');
        const photoPreview = document.getElementById('photoPreview');

        if (photoInput && photoPreview) {
            photoInput.addEventListener('change', function(e) {
                if (e.target.files && e.target.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        photoPreview.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover rounded-full">`;
                        photoPreview.classList.remove('border-dashed');
                        photoPreview.classList.add('border-solid', 'border-indigo-500');
                    }
                    reader.readAsDataURL(e.target.files[0]);
                }
            });
        }
    </script>
</body>
</html>
