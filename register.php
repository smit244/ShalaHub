<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Check if referral code exists
$partner_id = null;
$partner_name = '';
if (isset($_GET['ref']) && strpos($_GET['ref'], 'PRT-') === 0) {
    $ref_id = (int) str_replace('PRT-', '', $_GET['ref']);
    try {
        $stmt = $conn->prepare("SELECT id, company_name FROM partners WHERE id = ? AND status = 'active'");
        $stmt->execute([$ref_id]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($p) {
            $partner_id = $p['id'];
            $partner_name = $p['company_name'];
        }
    } catch (PDOException $e) {}
}

$plans = [];
$is_subscription = isset($_GET['type']) && $_GET['type'] === 'subscription';
if ($is_subscription) {
    try {
        $stmt = $conn->query("SELECT * FROM plans WHERE status = 'active'");
        $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $school_name = trim($_POST['school_name'] ?? '');
    $admin_name = trim($_POST['admin_name'] ?? '');
    $admin_email = trim($_POST['admin_email'] ?? '');
    $admin_mobile = trim($_POST['admin_mobile'] ?? '');
    $password = $_POST['password'] ?? '';
    $ref_partner_id = $_POST['partner_id'] ?? null;

    if (empty($school_name) || empty($admin_name) || empty($admin_email) || empty($password)) {
        $error = "All fields are required.";
    } else {
        try {
            $conn->beginTransaction();

            // 1. Duplicate Checks
            $stmtEmail = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmtEmail->execute([$admin_email]);
            if ($stmtEmail->fetch()) {
                throw new Exception("Email address is already registered.");
            }

            // Generate unique school code
            $school_code = 'SCH' . rand(10000, 99999);
            
            $school_status = $is_subscription ? 'inactive' : 'active';
            
            // 2. Create School
            $stmtSchool = $conn->prepare("
                INSERT INTO schools (partner_id, school_name, institution_type, school_code, email, phone, status, created_at)
                VALUES (?, ?, 'school', ?, ?, ?, ?, NOW())
            ");
            $stmtSchool->execute([
                $ref_partner_id ?: null,
                $school_name,
                $school_code,
                $admin_email,
                $admin_mobile,
                $school_status
            ]);
            $school_id = $conn->lastInsertId();

            // 3. Create Admin User
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmtUser = $conn->prepare("
                INSERT INTO users (school_id, role, name, email, mobile, password, status, created_at)
                VALUES (?, 'school_admin', ?, ?, ?, ?, ?, NOW())
            ");
            $stmtUser->execute([
                $school_id,
                $admin_name,
                $admin_email,
                $admin_mobile,
                $hashedPassword,
                $school_status
            ]);
            $user_id = $conn->lastInsertId();

            // 4. Create Subscription
            if ($is_subscription) {
                $plan_id = $_POST['plan_id'] ?? null;
                $stmtPlan = $conn->prepare("SELECT * FROM plans WHERE id = ?");
                $stmtPlan->execute([$plan_id]);
                $plan = $stmtPlan->fetch(PDO::FETCH_ASSOC);
                
                $amount = 0;
                if ($plan) {
                    $amount = $plan['yearly_price'] > 0 ? $plan['yearly_price'] : ($plan['monthly_price'] > 0 ? $plan['monthly_price'] : $plan['per_student_price']);
                }

                $stmtSub = $conn->prepare("
                    INSERT INTO subscriptions (school_id, plan_name, student_capacity, start_date, end_date, amount, status)
                    VALUES (?, ?, ?, NULL, NULL, ?, 'expired')
                ");
                $stmtSub->execute([$school_id, $plan ? $plan['plan_name'] : 'Selected Plan', 500, $amount]);
                $subscription_id = $conn->lastInsertId();
            } else {
                $stmtSub = $conn->prepare("
                    INSERT INTO subscriptions (school_id, plan_name, student_capacity, start_date, end_date, amount, status)
                    VALUES (?, 'Pro Plan (Trial)', 500, CURRENT_DATE, DATE_ADD(CURRENT_DATE, INTERVAL 14 DAY), 5000, 'active')
                ");
                $stmtSub->execute([$school_id]);
                $subscription_id = $conn->lastInsertId();
            }

            // 5. Handle Partner Referral logic if present
            if ($ref_partner_id) {
                // Fetch partner level commission rate
                $stmtLevel = $conn->prepare("
                    SELECT pl.commission_percent 
                    FROM partners p 
                    JOIN partner_levels pl ON p.level_id = pl.id 
                    WHERE p.id = ?
                ");
                $stmtLevel->execute([$ref_partner_id]);
                $level = $stmtLevel->fetch(PDO::FETCH_ASSOC);
                $commission_percent = $level['commission_percent'] ?? 10;
                
                // Fetch Settings
                $stmtSettings = $conn->query("SELECT * FROM partner_commission_settings LIMIT 1");
                $settings = $stmtSettings->fetch(PDO::FETCH_ASSOC) ?: ['auto_approve' => 0, 'default_tds_percent' => 0.00];

                $base_amount = $is_subscription ? ($amount ?? 0) : 5000; // Use actual plan amount for subscription
                $gross_amount = ($base_amount * $commission_percent) / 100;
                $tax_amount = ($gross_amount * $settings['default_tds_percent']) / 100;
                $net_amount = $gross_amount - $tax_amount;
                
                $commission_status = $is_subscription ? 'Pending' : ($settings['auto_approve'] ? 'Approved' : 'Pending');

                $stmtComm = $conn->prepare("
                    INSERT INTO partner_commissions (partner_id, school_id, subscription_id, commission_type, amount, commission_percent, tax_amount, net_amount, status, description)
                    VALUES (?, ?, ?, 'Referral', ?, ?, ?, ?, ?, ?)
                ");
                $desc = "Referral Commission for " . $school_name;
                $stmtComm->execute([
                    $ref_partner_id,
                    $school_id,
                    $subscription_id,
                    $gross_amount,
                    $commission_percent,
                    $tax_amount,
                    $net_amount,
                    $commission_status,
                    $desc
                ]);
                $commission_id = $conn->lastInsertId();

                if ($commission_status === 'Approved') {
                    require_once __DIR__ . '/partner/services/WalletService.php';
                    $walletService = new WalletService($conn);
                    $walletService->logTransaction(
                        $ref_partner_id,
                        'Credit',
                        'Commission',
                        $net_amount,
                        $desc,
                        $commission_id
                    );
                }

                // Gamification Points
                require_once __DIR__ . '/partner/services/GamificationService.php';
                $gamificationService = new GamificationService($conn);
                $gamificationService->evaluatePartner($ref_partner_id, $user_id);
                $gamificationService->awardPoints($ref_partner_id, 'Sale', 500, 'Direct Referral Conversion', $school_id);
                
                // Send Email Notifications
                require_once __DIR__ . '/partner/services/PartnerEmailService.php';
                $emailService = new PartnerEmailService($conn);
                $emailService->sendLeadConvertedEmail($ref_partner_id, $school_name);
                if ($commission_status === 'Approved') {
                    $emailService->sendCommissionApprovedEmail($ref_partner_id, $net_amount, $school_name);
                }
                
                // Create a silent lead for tracking
                $stmtLead = $conn->prepare("
                    INSERT INTO partner_leads (partner_id, school_name, principal_name, email, mobile, status, converted_school_id, created_at)
                    VALUES (?, ?, ?, ?, ?, 'Converted', ?, NOW())
                ");
                $stmtLead->execute([$ref_partner_id, $school_name, $admin_name, $admin_email, $admin_mobile, $school_id]);
            }

            $conn->commit();
            
            if ($is_subscription) {
                // Redirect immediately to checkout for subscription
                header("Location: /schoolos/checkout.php?school_id=" . $school_id);
                exit;
            } else {
                $success = "Registration successful! You can now log in to your School Admin portal.";
                // Redirect after 3s or display success
                header("refresh:3;url=/schoolos/school-admin/login.php");
            }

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
    <title>School Registration - SchoolOS</title>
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
    <div class="fixed z-0 filter blur-[80px] opacity-40 top-[-10%] left-[-10%] bg-blue-300 w-[500px] h-[500px] rounded-full"></div>
    <div class="fixed z-0 filter blur-[80px] opacity-40 bottom-[-10%] right-[-10%] bg-cyan-200 w-[400px] h-[400px] rounded-full"></div>

    <div class="bg-white/80 backdrop-blur-xl w-full max-w-xl mx-auto rounded-[2rem] shadow-2xl border border-white/50 p-8 sm:p-10 relative z-10">
        
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-gradient-to-br from-blue-600 to-indigo-600 rounded-2xl mx-auto mb-4 flex items-center justify-center shadow-lg shadow-blue-500/30">
                <i class="fa-solid fa-graduation-cap text-3xl text-white"></i>
            </div>
            <h1 class="text-3xl font-bold tracking-tight text-slate-900 mb-2">
                <?php echo (isset($_GET['type']) && $_GET['type'] == 'demo') ? 'Create your Demo Account' : 'Create your School'; ?>
            </h1>
            <p class="text-slate-500">
                <?php echo (isset($_GET['type']) && $_GET['type'] == 'demo') ? 'Start your 14-day free demo today.' : 'Start your 14-day free trial today.'; ?>
            </p>
        </div>

        <?php if ($partner_name): ?>
        <div class="bg-indigo-50 border border-indigo-100 rounded-xl p-4 mb-6 flex items-center">
            <div class="w-10 h-10 bg-indigo-100 rounded-full flex items-center justify-center text-indigo-600 mr-3">
                <i class="fa-solid fa-handshake"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-indigo-400 uppercase tracking-wider">Referred by Partner</p>
                <p class="text-sm font-bold text-indigo-900"><?php echo htmlspecialchars($partner_name); ?></p>
            </div>
        </div>
        <?php endif; ?>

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
            <form action="" method="POST" class="space-y-5">
                <?php if ($partner_id): ?>
                    <input type="hidden" name="partner_id" value="<?php echo $partner_id; ?>">
                <?php endif; ?>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">School Name</label>
                    <input type="text" name="school_name" required class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white/50 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-all" placeholder="e.g. Lincoln High School">
                </div>

                <?php if ($is_subscription): ?>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Select Pricing Plan</label>
                    <select name="plan_id" required class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white/50 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-all">
                        <option value="">-- Choose a Plan --</option>
                        <?php foreach ($plans as $plan): 
                            $price = $plan['yearly_price'] > 0 ? $plan['yearly_price'] : ($plan['monthly_price'] > 0 ? $plan['monthly_price'] : $plan['per_student_price']);
                            $billing = $plan['yearly_price'] > 0 ? '/year' : ($plan['monthly_price'] > 0 ? '/month' : '/student/year');
                        ?>
                            <option value="<?php echo $plan['id']; ?>"><?php echo htmlspecialchars($plan['plan_name']) . " (₹" . number_format($price, 2) . $billing . ")"; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Admin Name</label>
                        <input type="text" name="admin_name" required class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white/50 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-all" placeholder="John Doe">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Admin Mobile</label>
                        <input type="tel" name="admin_mobile" required class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white/50 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-all" placeholder="9876543210">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Email Address</label>
                    <input type="email" name="admin_email" required class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white/50 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-all" placeholder="admin@school.com">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Create Password</label>
                    <input type="password" name="password" required class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white/50 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-all" placeholder="••••••••">
                </div>

                <button type="submit" class="w-full bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-bold py-3.5 px-4 rounded-xl hover:from-blue-700 hover:to-indigo-700 focus:ring-4 focus:ring-blue-500/20 transition-all shadow-lg shadow-blue-500/30">
                    <?php 
                    if ($is_subscription) {
                        echo 'Proceed to Payment';
                    } else {
                        echo (isset($_GET['type']) && $_GET['type'] == 'demo') ? 'Start 14-Day Free Demo' : 'Start 14-Day Free Trial';
                    }
                    ?>
                </button>
            </form>

            <p class="text-center text-sm text-slate-500 mt-6 font-medium">
                Already have an account? <a href="/schoolos/school-admin/login.php" class="text-blue-600 font-bold hover:underline">Sign in</a>
            </p>
        <?php endif; ?>
    </div>
</body>
</html>
