<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['withdrawal_id'])) {
    header("Location: withdrawals.php");
    exit;
}

$withdrawal_id = intval($_POST['withdrawal_id'] ?? 0);

try {
    $stmt = $conn->prepare("SELECT w.*, p.company_name, u.name, u.email, u.mobile FROM partner_withdrawals w JOIN partners p ON w.partner_id = p.id JOIN users u ON p.user_id = u.id WHERE w.id = ? AND w.status IN ('Pending', 'Processing')");
    $stmt->execute([$withdrawal_id]);
    $withdrawal = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$withdrawal) {
        $_SESSION['error'] = "Invalid withdrawal request or already processed.";
        header("Location: withdrawals.php");
        exit;
    }

    // Fetch Global Razorpay Keys
    $stmtKeys = $conn->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('razorpay_key', 'razorpay_secret', 'razorpay_status')");
    $settings = [];
    while ($row = $stmtKeys->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    if (($settings['razorpay_status'] ?? 'inactive') !== 'active' || empty($settings['razorpay_key']) || empty($settings['razorpay_secret'])) {
        $_SESSION['error'] = "Razorpay is not configured or is inactive in System Settings.";
        header("Location: withdrawals.php");
        exit;
    }

    $amount_in_paise = round($withdrawal['amount'] * 100);
    $receipt_id = "WD-" . time() . "-" . $withdrawal_id;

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
    curl_setopt($ch, CURLOPT_USERPWD, trim($settings['razorpay_key']) . ':' . trim($settings['razorpay_secret']));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    if (curl_errno($ch)) {
        $_SESSION['error'] = "cURL Error: " . curl_error($ch);
        header("Location: withdrawals.php");
        exit;
    }
    curl_close($ch);

    $order_info = json_decode($response, true);
    if (isset($order_info['error'])) {
        $_SESSION['error'] = "Razorpay Error: " . $order_info['error']['description'];
        header("Location: withdrawals.php");
        exit;
    }

    $razorpay_order_id = $order_info['id'];

    $_SESSION['pending_withdrawal_payment'] = [
        'withdrawal_id' => $withdrawal_id,
        'amount' => $withdrawal['amount'],
        'razorpay_order_id' => $razorpay_order_id
    ];

} catch (Exception $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    header("Location: withdrawals.php");
    exit;
}

$pageTitle = 'Processing Withdrawal - SchoolOS';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen bg-slate-50 flex flex-col items-center justify-center p-4">
    <div class="bg-white p-8 rounded-2xl shadow-xl max-w-md w-full text-center">
        <div class="w-20 h-20 bg-emerald-50 rounded-full flex items-center justify-center mx-auto mb-6">
            <i class="fa-brands fa-cc-amazon-pay text-4xl text-emerald-600"></i>
        </div>
        
        <h2 class="text-2xl font-bold text-slate-800 mb-2">Secure Withdrawal Payout</h2>
        <p class="text-slate-500 mb-6">Paying <strong>₹<?php echo number_format($withdrawal['amount'], 2); ?></strong> to <?php echo htmlspecialchars($withdrawal['company_name'] ?: $withdrawal['name']); ?>.</p>
        
        <div class="flex items-center justify-center space-x-2 mb-8">
            <div class="w-2 h-2 bg-emerald-600 rounded-full animate-bounce" style="animation-delay: 0ms"></div>
            <div class="w-2 h-2 bg-emerald-600 rounded-full animate-bounce" style="animation-delay: 150ms"></div>
            <div class="w-2 h-2 bg-emerald-600 rounded-full animate-bounce" style="animation-delay: 300ms"></div>
        </div>
        
        <p class="text-sm text-slate-400">Please do not refresh this page.</p>

        <form action="verify_withdrawal_payment.php" method="POST" name="razorpayform" id="razorpayform">
            <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id">
            <input type="hidden" name="razorpay_signature"  id="razorpay_signature">
        </form>
    </div>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
    var options = {
        "key": "<?php echo trim($settings['razorpay_key']); ?>",
        "amount": "<?php echo $amount_in_paise; ?>",
        "currency": "INR",
        "name": "SchoolOS Admin",
        "description": "Payout for Withdrawal #<?php echo $withdrawal_id; ?>",
        "image": "https://razorpay.com/build/browser/static/razorpay-logo.5cdb58df.svg",
        "order_id": "<?php echo $razorpay_order_id; ?>",
        "handler": function (response){
            document.getElementById('razorpay_payment_id').value = response.razorpay_payment_id;
            document.getElementById('razorpay_signature').value = response.razorpay_signature;
            document.getElementById('razorpayform').submit();
        },
        "prefill": {
            "name": "<?php echo addslashes($withdrawal['name']); ?>",
            "email": "<?php echo addslashes($withdrawal['email']); ?>",
            "contact": "<?php echo addslashes($withdrawal['mobile']); ?>"
        },
        "theme": {
            "color": "#10b981" 
        },
        "modal": {
            "ondismiss": function(){
                window.location.href = 'withdrawals.php';
            }
        }
    };
    var rzp1 = new Razorpay(options);
    window.onload = function() {
        rzp1.open();
    };
</script>

</body>
</html>
