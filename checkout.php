<?php
require_once __DIR__ . '/Super admin/config/database.php';

if (!isset($_GET['school_id'])) {
    die("Invalid request");
}
$school_id = (int)$_GET['school_id'];

$database = new Database();
$pdo = $database->getConnection();

// Fetch subscription details
$stmt = $pdo->prepare("SELECT s.*, sch.school_name, sch.email, sch.phone FROM subscriptions s JOIN schools sch ON s.school_id = sch.id WHERE s.school_id = ? AND s.status = 'expired' ORDER BY s.id DESC LIMIT 1");
$stmt->execute([$school_id]);
$subscription = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$subscription) {
    die("No pending subscription found or payment already completed.");
}

$amount = $subscription['amount'];
$amount_in_paise = $amount * 100;

// Fetch Razorpay credentials
$stmt = $pdo->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('razorpay_key', 'razorpay_secret', 'razorpay_status')");
$stmt->execute();
$settings = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

if (($settings['razorpay_status'] ?? '') !== 'active' || empty($settings['razorpay_key'])) {
    die("Payment gateway is currently unavailable.");
}

$razorpay_key = trim($settings['razorpay_key']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Payment - SchoolOS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 flex items-center justify-center min-h-screen p-4">
    <div class="bg-white p-8 rounded-2xl shadow-xl max-w-md w-full border border-slate-100">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
            </div>
            <h2 class="text-2xl font-bold text-slate-800">Complete Payment</h2>
            <p class="text-slate-500 mt-2 text-sm">SchoolOS Subscription for <br><span class="font-semibold text-slate-700"><?php echo htmlspecialchars($subscription['school_name']); ?></span></p>
        </div>
        
        <div class="bg-slate-50 rounded-xl p-5 mb-8 border border-slate-100">
            <div class="flex justify-between items-center mb-3">
                <span class="text-slate-500 text-sm font-medium">Plan</span>
                <span class="font-semibold text-slate-800"><?php echo htmlspecialchars($subscription['plan_name']); ?></span>
            </div>
            <div class="flex justify-between items-center pt-3 border-t border-slate-200">
                <span class="text-slate-600 font-medium">Total Amount</span>
                <span class="font-bold text-blue-600 text-xl">₹<?php echo number_format($amount, 2); ?></span>
            </div>
        </div>

        <button id="rzp-button1" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 px-4 rounded-xl transition-all shadow-lg hover:shadow-blue-600/30 active:scale-[0.98] flex justify-center items-center">
            Pay ₹<?php echo number_format($amount, 2); ?> Now
        </button>
        
        <p class="text-center text-xs text-slate-400 mt-4 flex items-center justify-center gap-1">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
            Secured by Razorpay
        </p>
    </div>

    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
    var options = {
        "key": "<?php echo $razorpay_key; ?>", 
        "amount": "<?php echo $amount_in_paise; ?>",
        "currency": "INR",
        "name": "SchoolOS",
        "description": "Subscription for <?php echo addslashes($subscription['plan_name']); ?>",
        "image": "https://cdn-icons-png.flaticon.com/512/3135/3135810.png",
        "handler": function (response){
            window.location.href = "verify_payment.php?payment_id=" + response.razorpay_payment_id + "&school_id=<?php echo $school_id; ?>";
        },
        "prefill": {
            "name": "<?php echo addslashes($subscription['school_name']); ?>",
            "email": "<?php echo addslashes($subscription['email']); ?>",
            "contact": "<?php echo addslashes($subscription['phone']); ?>"
        },
        "theme": {
            "color": "#2563eb"
        }
    };
    var rzp1 = new Razorpay(options);
    document.getElementById('rzp-button1').onclick = function(e){
        rzp1.open();
        e.preventDefault();
    }
    </script>
</body>
</html>
