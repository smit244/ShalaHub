<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $razorpay_key = $_POST['razorpay_key'] ?? '';
    $razorpay_secret = $_POST['razorpay_secret'] ?? '';
    $razorpay_status = $_POST['razorpay_status'] ?? 'inactive';

    $settings = [
        'razorpay_key' => $razorpay_key,
        'razorpay_secret' => $razorpay_secret,
        'razorpay_status' => $razorpay_status
    ];

    try {
        foreach ($settings as $key => $value) {
            $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (:k, :v) ON DUPLICATE KEY UPDATE setting_value = :v2");
            $stmt->bindParam(':k', $key);
            $stmt->bindParam(':v', $value);
            $stmt->bindParam(':v2', $value);
            $stmt->execute();
        }
        $_SESSION['success'] = "Payment settings updated successfully.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating settings: " . $e->getMessage();
    }
    
    header("Location: payment.php");
    exit;
}

// Fetch current settings
$currentSettings = [
    'razorpay_key' => '',
    'razorpay_secret' => '',
    'razorpay_status' => 'inactive'
];

try {
    $stmt = $conn->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('razorpay_key', 'razorpay_secret', 'razorpay_status')");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $currentSettings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {}

$pageTitle = 'Payment Gateway Settings - ShalaHub';
$page = 'settings';
$topbarTitle = 'Payment Settings';
$breadcrumbs = [
    ['name' => 'Settings', 'url' => 'index.php'],
    ['name' => 'Payment Gateway', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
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
                    <div class="bg-indigo-600 px-6 py-4 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><i class="fa-brands fa-cc-amazon-pay mr-2"></i>Razorpay Integration</h3>
                            <p class="text-indigo-100 text-sm mt-1">Configure Razorpay credentials to accept online subscription payments.</p>
                        </div>
                        <img src="https://razorpay.com/build/browser/static/razorpay-logo.5cdb58df.svg" alt="Razorpay" class="h-8 opacity-90 invert">
                    </div>
                    
                    <form action="payment.php" method="POST" class="p-6">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        
                        <div class="space-y-6">
                            
                            <!-- Status Toggle -->
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg border border-gray-200">
                                <div>
                                    <h4 class="font-bold text-gray-800">Enable Razorpay</h4>
                                    <p class="text-sm text-gray-500">Allow schools to pay via Razorpay checkout</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="razorpay_status" value="active" class="sr-only peer" <?php echo ($currentSettings['razorpay_status'] == 'active') ? 'checked' : ''; ?>>
                                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                                </label>
                            </div>

                            <!-- API Key -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Razorpay Key ID <span class="text-red-500">*</span></label>
                                <input type="text" name="razorpay_key" value="<?php echo htmlspecialchars($currentSettings['razorpay_key']); ?>" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="rzp_test_...">
                                <p class="text-xs text-gray-500 mt-1">Find this in your Razorpay Dashboard under Settings > API Keys.</p>
                            </div>

                            <!-- API Secret -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Razorpay Key Secret <span class="text-red-500">*</span></label>
                                <input type="password" name="razorpay_secret" value="<?php echo htmlspecialchars($currentSettings['razorpay_secret']); ?>" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="••••••••••••••••">
                            </div>

                        </div>

                        <div class="mt-8 flex justify-end space-x-4 border-t border-gray-100 pt-6">
                            <button type="submit" class="px-6 py-2 bg-indigo-600 text-white font-semibold rounded-lg hover:bg-indigo-700 shadow-md transition-colors flex items-center">
                                <i class="fa-solid fa-floppy-disk mr-2"></i> Save Configuration
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
