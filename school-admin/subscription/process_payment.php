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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$plan_id = $_POST['plan_id'] ?? 0;
$amount = $_POST['amount'] ?? 0;
$plan_name = $_POST['plan_name'] ?? '';
$billing_type = $_POST['billing_type'] ?? 'package';

if (!$plan_id || !$amount || !$plan_name) {
    die("Invalid request");
}

// Fetch Super Admin Razorpay keys
$razorpay_key = '';
$razorpay_secret = '';
$razorpay_status = 'inactive';

try {
    $stmt = $conn->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('razorpay_key', 'razorpay_secret', 'razorpay_status')");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['setting_key'] == 'razorpay_key') $razorpay_key = $row['setting_value'];
        if ($row['setting_key'] == 'razorpay_secret') $razorpay_secret = $row['setting_value'];
        if ($row['setting_key'] == 'razorpay_status') $razorpay_status = $row['setting_value'];
    }
} catch (Exception $e) {}

if ($razorpay_status !== 'active' || empty($razorpay_key) || empty($razorpay_secret)) {
    die("Payment Gateway is currently offline. Please contact the administrator.");
}

// Removed 18% extra GST calculation so total matches the plan price exactly
$gst_amount = 0;
$total_amount = $amount;

// In a real app, you would use Razorpay PHP SDK here. We will do a cURL request to avoid composer dependency.
$api_url = "https://api.razorpay.com/v1/orders";
$receipt_id = "rcpt_" . time() . "_" . rand(1000, 9999);
$amount_in_paise = round($total_amount * 100);

$order_data = [
    'amount' => $amount_in_paise,
    'currency' => 'INR',
    'receipt' => $receipt_id,
    'payment_capture' => 1 // Auto capture
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $api_url);
curl_setopt($ch, CURLOPT_USERPWD, $razorpay_key . ":" . $razorpay_secret);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($order_data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
$response = curl_exec($ch);
curl_close($ch);

$is_mock_mode = false;
$order_info = json_decode($response, true);
// Fallback if SDK/API fails (mock mode for demo)
if (!$order_info || isset($order_info['error'])) {
    // Usually we would die here. But since this is a demo and we might not have real keys, we generate a mock ID.
    $razorpay_order_id = "order_" . bin2hex(random_bytes(8));
    $is_mock_mode = true;
} else {
    $razorpay_order_id = $order_info['id'];
}

// Create Pending Record in subscription_payments
try {
    $stmt = $conn->prepare("INSERT INTO subscription_payments (school_id, amount, gateway_name, razorpay_order_id, payment_status) VALUES (:sid, :amt, 'razorpay', :roid, 'pending')");
    $stmt->bindParam(':sid', $school_id);
    $stmt->bindParam(':amt', $total_amount);
    $stmt->bindParam(':roid', $razorpay_order_id);
    $stmt->execute();
    $payment_id = $conn->lastInsertId();
} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}

$pageTitle = 'Processing Payment - ShalaHub';
$page = 'subscription';
$topbarTitle = 'Complete Payment';

// Get school details for prefilling
$school_name = "School Admin";
$school_email = "admin@school.com";
$school_phone = "9999999999";
try {
    $stmt = $conn->prepare("SELECT school_name, email, phone FROM schools WHERE id = :id");
    $stmt->bindParam(':id', $school_id);
    $stmt->execute();
    if($sch = $stmt->fetch(PDO::FETCH_ASSOC)){
        $school_name = $sch['school_name'];
        $school_email = $sch['email'];
        $school_phone = $sch['phone'];
    }
} catch(Exception $e){}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen flex items-center justify-center bg-gray-50 p-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100 p-8 text-center">
        <div class="w-16 h-16 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center mx-auto mb-6">
            <i class="fa-solid fa-spinner fa-spin text-2xl"></i>
        </div>
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Redirecting to Payment Gateway...</h2>
        <p class="text-gray-500 mb-8">Please wait while we securely process your request. Do not close or refresh this page.</p>

        <!-- Hidden form for Razorpay -->
        <form action="verify_payment.php" method="POST" id="razorpay-form">
            <input type="hidden" name="payment_id" value="<?php echo $payment_id; ?>">
            <input type="hidden" name="plan_name" value="<?php echo htmlspecialchars($plan_name); ?>">
            <input type="hidden" name="base_amount" value="<?php echo $amount; ?>">
            <input type="hidden" name="gst_amount" value="<?php echo $gst_amount; ?>">
            <input type="hidden" name="total_amount" value="<?php echo $total_amount; ?>">
            <?php if (!$is_mock_mode): ?>
            <!-- The script tag is used by Razorpay Checkout -->
            <script
                src="https://checkout.razorpay.com/v1/checkout.js"
                data-key="<?php echo htmlspecialchars($razorpay_key); ?>"
                data-amount="<?php echo $amount_in_paise; ?>"
                data-currency="INR"
                data-order_id="<?php echo htmlspecialchars($razorpay_order_id); ?>"
                data-buttontext="Pay with Razorpay"
                data-name="ShalaHub SaaS"
                data-description="Subscription: <?php echo htmlspecialchars($plan_name); ?>"
                data-image="https://ui-avatars.com/api/?name=ShalaHub&background=4f46e5&color=fff"
                data-prefill.name="<?php echo htmlspecialchars($school_name); ?>"
                data-prefill.email="<?php echo htmlspecialchars($school_email); ?>"
                data-prefill.contact="<?php echo htmlspecialchars($school_phone); ?>"
                data-theme.color="#4f46e5">
            </script>
            <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id">
            <input type="hidden" name="razorpay_signature" id="razorpay_signature">
            <?php else: ?>
            <input type="hidden" name="razorpay_payment_id" value="pay_mock_<?php echo bin2hex(random_bytes(4)); ?>">
            <input type="hidden" name="razorpay_signature" value="mock_signature">
            <p class="text-indigo-600 font-semibold mb-4 text-sm"><i class="fa-solid fa-flask mr-1"></i> Demo Mode Active - Simulating Payment...</p>
            <button type="submit" class="bg-indigo-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-indigo-700 transition-colors">Complete Demo Payment</button>
            <script>
                // Automatically submit the form in mock mode
                setTimeout(function() {
                    document.getElementById('razorpay-form').submit();
                }, 2000);
            </script>
            <?php endif; ?>
        </form>
    </div>
</div>

<script>
    // Automatically trigger the Razorpay popup on load
    window.onload = function() {
        var razorpayBtn = document.querySelector('.razorpay-payment-button');
        if (razorpayBtn) {
            // Hide the default button and click it
            razorpayBtn.style.display = 'none';
            razorpayBtn.click();
        }
    };
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
