<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['school_admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
$database = new Database();
$conn = $database->getConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $razorpay_key = $_POST['razorpay_key'] ?? '';
    $razorpay_secret = $_POST['razorpay_secret'] ?? '';
    $razorpay_status = $_POST['razorpay_status'] ?? 'inactive';

    try {
        $stmt = $conn->prepare("INSERT INTO school_payment_gateways (school_id, gateway_name, api_key, api_secret, status) 
                                VALUES (:sid, 'razorpay', :key, :secret, :status) 
                                ON DUPLICATE KEY UPDATE api_key = :key2, api_secret = :secret2, status = :status2");
        
        $stmt->bindParam(':sid', $school_id);
        $stmt->bindParam(':key', $razorpay_key);
        $stmt->bindParam(':secret', $razorpay_secret);
        $stmt->bindParam(':status', $razorpay_status);
        $stmt->bindParam(':key2', $razorpay_key);
        $stmt->bindParam(':secret2', $razorpay_secret);
        $stmt->bindParam(':status2', $razorpay_status);
        $stmt->execute();

        $_SESSION['success'] = "Fee Collection Payment Gateway settings updated successfully.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating settings: " . $e->getMessage();
    }
    
    header("Location: payment.php");
    exit;
}

// Fetch current settings
$currentSettings = [
    'api_key' => '',
    'api_secret' => '',
    'status' => 'inactive'
];

try {
    $stmt = $conn->prepare("SELECT api_key, api_secret, status FROM school_payment_gateways WHERE school_id = :sid AND gateway_name = 'razorpay'");
    $stmt->bindParam(':sid', $school_id);
    $stmt->execute();
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $currentSettings = $row;
    }
} catch (PDOException $e) {}

$pageTitle = 'Fee Collection Gateway - SchoolOS';
$page = 'settings';
$topbarTitle = 'Payment Settings';
$breadcrumbs = [
    ['name' => 'Settings', 'url' => 'school-settings.php'],
    ['name' => 'Fee Collection Gateway', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">

            
            <?php if(isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                </div>
            <?php endif; ?>

            <div class="max-w-4xl mx-auto">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-8">
                    <div class="bg-blue-600 px-6 py-4 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><i class="fa-brands fa-cc-amazon-pay mr-2"></i>Razorpay Integration for Fee Collection</h3>
                            <p class="text-blue-100 text-sm mt-1">Configure your school's Razorpay credentials to collect fees from parents directly into your bank account.</p>
                        </div>
                        <img src="https://razorpay.com/build/browser/static/razorpay-logo.5cdb58df.svg" alt="Razorpay" class="h-8 opacity-90 invert">
                    </div>
                    
                    <form action="payment.php" method="POST" class="p-6">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        
                        <div class="space-y-6">
                            
                            <!-- Status Toggle -->
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg border border-gray-200">
                                <div>
                                    <h4 class="font-bold text-gray-800">Enable Razorpay Collections</h4>
                                    <p class="text-sm text-gray-500">Allow parents/students to pay their fees online via the Student Portal.</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="razorpay_status" value="active" class="sr-only peer" <?php echo ($currentSettings['status'] == 'active') ? 'checked' : ''; ?>>
                                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>
                            </div>

                            <!-- API Key -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Your Razorpay Key ID <span class="text-red-500">*</span></label>
                                <input type="text" name="razorpay_key" value="<?php echo htmlspecialchars($currentSettings['api_key']); ?>" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none" placeholder="rzp_test_...">
                                <p class="text-xs text-gray-500 mt-1">Find this in your Razorpay Dashboard under Settings > API Keys.</p>
                            </div>

                            <!-- API Secret -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Your Razorpay Key Secret <span class="text-red-500">*</span></label>
                                <input type="password" name="razorpay_secret" value="<?php echo htmlspecialchars($currentSettings['api_secret']); ?>" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none" placeholder="••••••••••••••••">
                            </div>

                        </div>

                        <div class="mt-8 flex justify-end space-x-4 border-t border-gray-100 pt-6">
                            <button type="submit" class="px-6 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 shadow-md transition-colors flex items-center">
                                <i class="fa-solid fa-floppy-disk mr-2"></i> Save Gateway Configuration
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
