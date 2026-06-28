<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['school_admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
$database = new Database();
$conn = $database->getConnection();

// Seed Plans if empty
try {
    $stmt = $conn->query("SELECT COUNT(*) FROM plans");
    if ($stmt->fetchColumn() == 0) {
        $conn->exec("INSERT INTO plans (plan_name, monthly_price, yearly_price, max_students, max_teachers, features) VALUES 
            ('Basic', 999.00, 9990.00, 500, 50, 'Core features, Basic Reporting'),
            ('Premium', 1999.00, 19990.00, 2000, 200, 'Advanced Analytics, Custom Domain, Priority Support'),
            ('Enterprise', 4999.00, 49990.00, 5000, 500, 'Unlimited Everything, Dedicated Account Manager')
        ");
    }
} catch (PDOException $e) {}

// Fetch Plans
$plans = [];
try {
    $stmt = $conn->prepare("SELECT * FROM plans WHERE status = 'active' AND (school_id IS NULL OR school_id = :school_id) ORDER BY monthly_price ASC");
    $stmt->bindParam(':school_id', $school_id, PDO::PARAM_INT);
    $stmt->execute();
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

$pageTitle = 'Upgrade Plan - ShalaHub';
$page = 'subscription';
$topbarTitle = 'Choose Your Plan';
$breadcrumbs = [
    ['name' => 'Subscription', 'url' => 'index.php'],
    ['name' => 'Upgrade Plan', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <!-- Main Dashboard Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 md:p-8">
            <!-- Removed breadcrumbs -->
            <div class="text-center max-w-3xl mx-auto mb-12">
                <h1 class="text-3xl font-black text-gray-900 mb-4">Choose the right plan for your school</h1>
                <p class="text-gray-500 text-lg">Simple, transparent pricing. Upgrade anytime.</p>
            </div>

            <!-- Pricing Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-6xl mx-auto mb-12">
                <?php foreach ($plans as $plan): ?>
                <div class="bg-white rounded-2xl border <?php echo ($plan['plan_name'] == 'Premium') ? 'border-indigo-500 shadow-xl relative scale-105' : 'border-gray-200 shadow-sm'; ?> p-8 flex flex-col">
                    
                    <?php if ($plan['plan_name'] == 'Premium'): ?>
                        <div class="absolute top-0 inset-x-0 flex justify-center -mt-3">
                            <span class="bg-indigo-500 text-white text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider">Most Popular</span>
                        </div>
                    <?php endif; ?>

                    <h3 class="text-xl font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($plan['plan_name']); ?></h3>
                    <?php if (($plan['billing_type'] ?? 'package') == 'student'): ?>
                        <p class="text-gray-500 text-sm mb-6">Unlimited students (Billed Annually)</p>
                        
                        <div class="mb-6">
                            <span class="text-4xl font-black text-gray-900">₹<?php echo number_format($plan['per_student_price']); ?></span>
                            <span class="text-gray-500 font-medium">/student/year</span>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-500 text-sm mb-6">Up to <?php echo number_format($plan['max_students']); ?> students</p>
                        
                        <div class="mb-6">
                            <span class="text-4xl font-black text-gray-900">₹<?php echo number_format($plan['monthly_price']); ?></span>
                            <span class="text-gray-500 font-medium">/month</span>
                        </div>
                    <?php endif; ?>

                    <ul class="space-y-4 mb-8 flex-1">
                        <li class="flex items-start">
                            <i class="fa-solid fa-check text-green-500 mt-1 mr-3"></i>
                            <span class="text-gray-600 text-sm">
                                <?php echo (($plan['billing_type'] ?? 'package') == 'student') ? "Unlimited Students" : "Up to " . number_format($plan['max_students']) . " Students"; ?>
                            </span>
                        </li>
                        <li class="flex items-start">
                            <i class="fa-solid fa-check text-green-500 mt-1 mr-3"></i>
                            <span class="text-gray-600 text-sm">
                                <?php echo (($plan['billing_type'] ?? 'package') == 'student') ? "Teacher: ₹" . number_format($plan['per_teacher_price']) . "/year" : "Up to " . number_format($plan['max_teachers']) . " Teachers"; ?>
                            </span>
                        </li>
                        <?php if (($plan['billing_type'] ?? 'package') == 'package'): ?>
                        <li class="flex items-start">
                            <i class="fa-solid fa-plus text-indigo-500 mt-1 mr-3"></i>
                            <span class="text-gray-600 text-sm">Extra Student: ₹<?php echo number_format($plan['extra_student_price'] ?? 0); ?>/mo</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fa-solid fa-plus text-indigo-500 mt-1 mr-3"></i>
                            <span class="text-gray-600 text-sm">Extra Teacher: ₹<?php echo number_format($plan['extra_teacher_price'] ?? 0); ?>/mo</span>
                        </li>
                        <?php endif; ?>
                        <li class="flex items-start">
                            <i class="fa-solid fa-check text-green-500 mt-1 mr-3"></i>
                            <span class="text-gray-600 text-sm"><?php echo htmlspecialchars($plan['features']); ?></span>
                        </li>
                    </ul>

                    <form action="process_payment.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">
                        <input type="hidden" name="amount" value="<?php echo (($plan['billing_type'] ?? 'package') == 'student') ? $plan['per_student_price'] : $plan['monthly_price']; ?>">
                        <input type="hidden" name="plan_name" value="<?php echo $plan['plan_name']; ?>">
                        <input type="hidden" name="billing_type" value="<?php echo ($plan['billing_type'] ?? 'package'); ?>">
                        
                        <button type="submit" class="w-full py-3 px-4 rounded-xl font-bold transition-colors <?php echo ($plan['plan_name'] == 'Premium') ? 'bg-indigo-600 hover:bg-indigo-700 text-white' : 'bg-indigo-50 hover:bg-indigo-100 text-indigo-700'; ?>">
                            Select <?php echo htmlspecialchars($plan['plan_name']); ?>
                        </button>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>

        </main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
