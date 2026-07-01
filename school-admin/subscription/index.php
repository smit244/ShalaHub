<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

// Check if school admin is logged in
if (!isset($_SESSION['school_admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
$database = new Database();
$conn = $database->getConnection();

// 1. Fetch Trial and Theme info
$school = null;
try {
    $stmt = $conn->prepare("SELECT * FROM schools WHERE id = :id LIMIT 1");
    $stmt->bindParam(':id', $school_id);
    $stmt->execute();
    $school = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// 2. Fetch Active Subscription
$subscription = null;
try {
    $stmt = $conn->prepare("SELECT * FROM subscriptions WHERE school_id = :id AND status = 'active' AND end_date >= CURDATE() ORDER BY id DESC LIMIT 1");
    $stmt->bindParam(':id', $school_id);
    $stmt->execute();
    $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// 3. Fetch Usage Stats
$totalStudents = 0;
$totalTeachers = 0;
try {
    $stuStmt = $conn->prepare("SELECT COUNT(*) as cnt FROM students WHERE school_id = :id");
    $stuStmt->bindParam(':id', $school_id);
    $stuStmt->execute();
    $totalStudents = $stuStmt->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0;

    $tchStmt = $conn->prepare("SELECT COUNT(*) as cnt FROM teachers WHERE school_id = :id");
    $tchStmt->bindParam(':id', $school_id);
    $tchStmt->execute();
    $totalTeachers = $tchStmt->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0;
} catch (PDOException $e) {}

// 4. Fetch Invoices
$invoices = [];
try {
    $stmt = $conn->prepare("SELECT * FROM school_invoices WHERE school_id = :id ORDER BY created_at DESC");
    $stmt->bindParam(':id', $school_id);
    $stmt->execute();
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Determine limits based on plan or trial defaults
$maxStudents = 500; // Trial default
$maxTeachers = 50;  // Trial default
$planName = 'Free Trial';
$extraStudents = 0;
$extraTeachers = 0;

if ($subscription) {
    $planName = $subscription['plan_name'];
    $extraStudents = $subscription['extra_students'] ?? 0;
    $extraTeachers = $subscription['extra_teachers'] ?? 0;
    
    // Fetch plan details from plans table
    try {
        $pStmt = $conn->prepare("SELECT max_students, max_teachers FROM plans WHERE plan_name = :pname LIMIT 1");
        $pStmt->bindParam(':pname', $planName);
        $pStmt->execute();
        $planData = $pStmt->fetch(PDO::FETCH_ASSOC);
        if ($planData) {
            $maxStudents = $planData['max_students'];
            $maxTeachers = $planData['max_teachers'];
        }
    } catch (PDOException $e) {}
}

$totalMaxStudents = $maxStudents + $extraStudents;
$totalMaxTeachers = $maxTeachers + $extraTeachers;

$stuPercent = min(100, ($totalStudents / max(1, $totalMaxStudents)) * 100);
$tchPercent = min(100, ($totalTeachers / max(1, $totalMaxTeachers)) * 100);

$pageTitle = 'Subscription & Billing - SchoolOS';
$page = 'subscription';
$topbarTitle = 'Subscription Details';
$breadcrumbs = [
    ['name' => 'Subscription', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <!-- Main Dashboard Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 md:p-8">
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="bg-emerald-50 border border-emerald-200 p-5 mb-8 rounded-xl shadow-sm flex flex-col sm:flex-row justify-between items-center fade-up">
                    <div class="flex items-center mb-4 sm:mb-0">
                        <div class="w-10 h-10 bg-emerald-100 rounded-full flex items-center justify-center mr-4 flex-shrink-0">
                            <i class="fa-solid fa-check text-emerald-600 text-lg"></i>
                        </div>
                        <div>
                            <h3 class="text-emerald-800 font-bold text-lg">Payment Successful!</h3>
                            <p class="text-emerald-600 text-sm"><?php echo $_SESSION['success']; ?></p>
                        </div>
                    </div>
                    <a href="../dashboard.php" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-6 rounded-lg text-sm transition-colors shadow-sm flex items-center whitespace-nowrap">
                        <i class="fa-solid fa-arrow-left mr-2"></i> Subscription is done, Back to Portal
                    </a>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-rose-50 border border-rose-200 p-4 mb-8 rounded-xl shadow-sm flex items-center fade-up">
                    <div class="w-8 h-8 bg-rose-100 rounded-full flex items-center justify-center mr-3 flex-shrink-0">
                        <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                    </div>
                    <p class="text-rose-700 text-sm font-medium"><?php echo $_SESSION['error']; ?></p>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- Header Section -->
            <div class="flex justify-between items-start mb-8">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 mb-1">Billing & Subscription</h1>
                    <p class="text-sm text-gray-500">Manage your school's plan, usage limits, and invoices.</p>
                </div>
            </div>

            <!-- Top Row: Plan Details & Usage -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                
                <!-- Plan Card -->
                <div class="lg:col-span-1 bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col relative overflow-hidden">
                    <div class="absolute top-0 right-0 p-6 opacity-5">
                        <i class="fa-solid fa-crown text-8xl"></i>
                    </div>
                    
                    <h3 class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-2">Current Plan</h3>
                    <h2 class="text-3xl font-black text-indigo-600 mb-4"><?php echo htmlspecialchars($planName); ?></h2>
                    
                    <?php if ($subscription): ?>
                        <div class="space-y-3 mb-6">
                            <div class="flex justify-between border-b border-gray-50 pb-2">
                                <span class="text-gray-500 text-sm">Status</span>
                                <span class="font-bold text-green-600 text-sm bg-green-50 px-2 py-0.5 rounded">Active</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-50 pb-2">
                                <span class="text-gray-500 text-sm">Valid Until</span>
                                <span class="font-bold text-gray-900 text-sm"><?php echo date('d M, Y', strtotime($subscription['end_date'])); ?></span>
                            </div>
                            <div class="flex justify-between border-b border-gray-50 pb-2">
                                <span class="text-gray-500 text-sm">Amount</span>
                                <span class="font-bold text-gray-900 text-sm">₹<?php echo number_format($subscription['amount'], 2); ?></span>
                            </div>
                        </div>
                        <div class="mt-auto">
                            <a href="upgrade.php" class="block w-full text-center bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 rounded-lg transition-colors">
                                Upgrade Plan
                            </a>
                        </div>
                    <?php else: ?>
                        <?php 
                            $trialEnd = strtotime($school['trial_ends_at'] ?? 'now');
                            $isExpired = $trialEnd < time();
                        ?>
                        <div class="space-y-3 mb-6">
                            <div class="flex justify-between border-b border-gray-50 pb-2">
                                <span class="text-gray-500 text-sm">Status</span>
                                <?php if ($isExpired): ?>
                                    <span class="font-bold text-rose-600 text-sm bg-rose-50 px-2 py-0.5 rounded">Expired</span>
                                <?php else: ?>
                                    <span class="font-bold text-orange-600 text-sm bg-orange-50 px-2 py-0.5 rounded">Trial Active</span>
                                <?php endif; ?>
                            </div>
                            <div class="flex justify-between border-b border-gray-50 pb-2">
                                <span class="text-gray-500 text-sm">Trial Ends</span>
                                <span class="font-bold text-gray-900 text-sm"><?php echo date('d M, Y', $trialEnd); ?></span>
                            </div>
                        </div>
                        <div class="mt-auto">
                            <?php if ($isExpired): ?>
                                <a href="upgrade.php" class="block w-full text-center bg-rose-600 hover:bg-rose-700 text-white font-bold py-2.5 rounded-lg transition-colors shadow-lg shadow-rose-200">
                                    Subscribe Now to Restore Access
                                </a>
                            <?php else: ?>
                                <a href="upgrade.php" class="block w-full text-center bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 rounded-lg transition-colors">
                                    Subscribe Now
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Usage Analytics -->
                <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-gray-100 shadow-sm relative">
                    <div class="flex justify-between items-start mb-6">
                        <h3 class="text-base font-bold text-gray-800"><i class="fa-solid fa-chart-pie mr-2 text-blue-500"></i>Usage vs Plan Limits</h3>
                        <?php if ($subscription): ?>
                            <a href="buy_extra.php" class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold py-1.5 px-3 rounded text-sm transition-colors border border-indigo-200 shadow-sm flex items-center">
                                <i class="fa-solid fa-plus mr-1"></i> Buy Extra Capacity
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <div class="space-y-8">
                        <!-- Students Progress -->
                        <div>
                            <div class="flex justify-between items-end mb-2">
                                <div>
                                    <p class="text-sm font-bold text-gray-700">Student Capacity</p>
                                </div>
                                <div class="text-right">
                                    <span class="text-lg font-black text-gray-900"><?php echo number_format($totalStudents); ?></span>
                                    <span class="text-sm text-gray-400"> / <?php echo number_format($totalMaxStudents); ?></span>
                                    <?php if ($extraStudents > 0): ?>
                                        <div class="text-xs text-indigo-500 font-medium">Includes +<?php echo $extraStudents; ?> purchased</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-3 overflow-hidden">
                                <div class="bg-blue-500 h-3 rounded-full" style="width: <?php echo $stuPercent; ?>%"></div>
                            </div>
                            <?php if ($stuPercent > 90): ?>
                                <p class="text-xs text-orange-500 mt-2"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Approaching plan limits.</p>
                            <?php endif; ?>
                        </div>

                        <!-- Teachers Progress -->
                        <div>
                            <div class="flex justify-between items-end mb-2">
                                <div>
                                    <p class="text-sm font-bold text-gray-700">Teacher Capacity</p>
                                </div>
                                <div class="text-right">
                                    <span class="text-lg font-black text-gray-900"><?php echo number_format($totalTeachers); ?></span>
                                    <span class="text-sm text-gray-400"> / <?php echo number_format($totalMaxTeachers); ?></span>
                                    <?php if ($extraTeachers > 0): ?>
                                        <div class="text-xs text-indigo-500 font-medium">Includes +<?php echo $extraTeachers; ?> purchased</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-3 overflow-hidden">
                                <div class="bg-purple-500 h-3 rounded-full" style="width: <?php echo $tchPercent; ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Invoices Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-100">
                    <h3 class="text-base font-bold text-gray-800"><i class="fa-solid fa-file-invoice-dollar mr-2 text-green-500"></i>Billing History & Invoices</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100">
                                <th class="py-3 px-6 text-xs font-bold text-gray-500 uppercase tracking-wider">Invoice #</th>
                                <th class="py-3 px-6 text-xs font-bold text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="py-3 px-6 text-xs font-bold text-gray-500 uppercase tracking-wider">Amount</th>
                                <th class="py-3 px-6 text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="py-3 px-6 text-xs font-bold text-gray-500 uppercase tracking-wider text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php if (count($invoices) > 0): ?>
                                <?php foreach ($invoices as $inv): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="py-4 px-6 text-sm font-medium text-gray-900"><?php echo htmlspecialchars($inv['invoice_number'] ?? 'INV-'.$inv['id']); ?></td>
                                        <td class="py-4 px-6 text-sm text-gray-500"><?php echo date('d M Y', strtotime($inv['created_at'])); ?></td>
                                        <td class="py-4 px-6 text-sm font-bold text-gray-900">₹<?php echo number_format($inv['amount'], 2); ?></td>
                                        <td class="py-4 px-6">
                                            <?php if ($inv['status'] == 'paid'): ?>
                                                <span class="px-2.5 py-1 bg-green-50 text-green-700 text-xs font-bold rounded-md">Paid</span>
                                            <?php elseif ($inv['status'] == 'unpaid'): ?>
                                                <span class="px-2.5 py-1 bg-yellow-50 text-yellow-700 text-xs font-bold rounded-md">Unpaid</span>
                                            <?php else: ?>
                                                <span class="px-2.5 py-1 bg-gray-50 text-gray-700 text-xs font-bold rounded-md capitalize"><?php echo htmlspecialchars($inv['status']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-4 px-6 text-right">
                                            <?php if ($inv['status'] == 'unpaid'): ?>
                                                <button class="text-indigo-600 hover:text-indigo-800 text-sm font-bold mr-3 border border-indigo-200 px-3 py-1 rounded hover:bg-indigo-50">Pay Now</button>
                                            <?php endif; ?>
                                            <button class="text-gray-400 hover:text-gray-600" title="Download PDF"><i class="fa-solid fa-download"></i></button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-gray-500">
                                        <i class="fa-solid fa-receipt text-4xl mb-3 text-gray-300"></i>
                                        <p>No billing history found.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
