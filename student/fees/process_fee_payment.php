<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['student_profile_id']) && !isset($_SESSION['student_id'])) {
    header("Location: ../login.php");
    exit;
}

$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'];
$school_id = $_SESSION['school_id'];
$database = new Database();
$conn = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['pay_fee'])) {
    header("Location: pending-fees.php");
    exit;
}

$fee_structure_id = (int)$_POST['fee_structure_id'];
$amount_to_pay = (float)$_POST['amount'];
$fee_title = $_POST['fee_title'] ?? 'School Fee';

if ($amount_to_pay <= 0 || $fee_structure_id <= 0) {
    $_SESSION['error'] = "Invalid payment amount.";
    header("Location: pending-fees.php");
    exit;
}

// 1. Fetch School's Razorpay Gateway Keys
$razorpay_key = '';
$razorpay_secret = '';
$gateway_status = 'inactive';

try {
    $stmt = $conn->prepare("SELECT api_key, api_secret, status FROM school_payment_gateways WHERE school_id = :sid AND gateway_name = 'razorpay'");
    $stmt->bindParam(':sid', $school_id);
    $stmt->execute();
    if($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $razorpay_key = $row['api_key'];
        $razorpay_secret = $row['api_secret'];
        $gateway_status = $row['status'];
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Database Error: " . $e->getMessage();
    header("Location: pending-fees.php");
    exit;
}

if ($gateway_status !== 'active' || empty($razorpay_key) || empty($razorpay_secret)) {
    $_SESSION['error'] = "Online fee payment is currently disabled by your school. Please contact administration.";
    header("Location: pending-fees.php");
    exit;
}

// 2. Fetch Student details for Razorpay prefill
$student_name = '';
$student_email = '';
$student_phone = '';
try {
    $stmt = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) as name, email, phone FROM students WHERE id = :sid");
    $stmt->execute([':sid' => $student_id]);
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $student_name = $row['name'];
        $student_email = $row['email'];
        $student_phone = $row['phone'];
    }
} catch (PDOException $e) {}

// 3. Create Razorpay Order
$amount_in_paise = round($amount_to_pay * 100);
$receipt_id = "FEE-" . time() . "-" . $student_id;

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://api.razorpay.com/v1/orders');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'amount' => $amount_in_paise,
    'currency' => 'INR',
    'receipt' => $receipt_id,
    'payment_capture' => 1
]));
curl_setopt($ch, CURLOPT_USERPWD, $razorpay_key . ':' . $razorpay_secret);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Fix for local XAMPP

$response = curl_exec($ch);
if (curl_errno($ch)) {
    $_SESSION['error'] = "cURL Error: " . curl_error($ch);
    header("Location: pending-fees.php");
    exit;
}
curl_close($ch);

$order_info = json_decode($response, true);
if (isset($order_info['error'])) {
    $_SESSION['error'] = "Razorpay Error: " . $order_info['error']['description'];
    header("Location: pending-fees.php");
    exit;
}

$razorpay_order_id = $order_info['id'];

// 4. Save Pending Payment Attempt to database
// Note: We need a temporary table or we can just pass order_id back in verify step.
// For security, we'll store it in session.
$_SESSION['pending_fee_payment'] = [
    'fee_structure_id' => $fee_structure_id,
    'amount' => $amount_to_pay,
    'fee_title' => $fee_title,
    'razorpay_order_id' => $razorpay_order_id
];

$pageTitle = 'Processing Payment - ShalaHub';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen bg-gray-50 flex flex-col items-center justify-center p-4">
    <div class="bg-white p-8 rounded-2xl shadow-xl max-w-md w-full text-center fade-up">
        <div class="w-20 h-20 bg-blue-50 rounded-full flex items-center justify-center mx-auto mb-6">
            <i class="fa-brands fa-cc-amazon-pay text-4xl text-blue-600"></i>
        </div>
        
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Secure Checkout</h2>
        <p class="text-gray-500 mb-6">You are paying <strong>₹<?php echo number_format($amount_to_pay, 2); ?></strong> for <?php echo htmlspecialchars($fee_title); ?>.</p>
        
        <div class="flex items-center justify-center space-x-2 mb-8">
            <div class="w-2 h-2 bg-blue-600 rounded-full animate-bounce" style="animation-delay: 0ms"></div>
            <div class="w-2 h-2 bg-blue-600 rounded-full animate-bounce" style="animation-delay: 150ms"></div>
            <div class="w-2 h-2 bg-blue-600 rounded-full animate-bounce" style="animation-delay: 300ms"></div>
        </div>
        
        <p class="text-sm text-gray-400">Please do not refresh this page.</p>

        <!-- Razorpay Checkout Form -->
        <form action="verify_fee_payment.php" method="POST" name="razorpayform" id="razorpayform">
            <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id">
            <input type="hidden" name="razorpay_signature"  id="razorpay_signature">
        </form>
    </div>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
    var options = {
        "key": "<?php echo $razorpay_key; ?>",
        "amount": "<?php echo $amount_in_paise; ?>",
        "currency": "INR",
        "name": "<?php echo addslashes($_SESSION['school_name'] ?? 'School Fees'); ?>",
        "description": "<?php echo addslashes($fee_title); ?>",
        "image": "https://razorpay.com/build/browser/static/razorpay-logo.5cdb58df.svg", // Replace with school logo if available
        "order_id": "<?php echo $razorpay_order_id; ?>",
        "handler": function (response){
            document.getElementById('razorpay_payment_id').value = response.razorpay_payment_id;
            document.getElementById('razorpay_signature').value = response.razorpay_signature;
            document.getElementById('razorpayform').submit();
        },
        "prefill": {
            "name": "<?php echo addslashes($student_name); ?>",
            "email": "<?php echo addslashes($student_email); ?>",
            "contact": "<?php echo addslashes($student_phone); ?>"
        },
        "theme": {
            "color": "#2563eb" // Blue-600 to match theme
        },
        "modal": {
            "ondismiss": function(){
                window.location.href = 'pending-fees.php';
            }
        }
    };
    var rzp1 = new Razorpay(options);
    
    // Auto open checkout
    window.onload = function() {
        rzp1.open();
    };
</script>

</body>
</html>
