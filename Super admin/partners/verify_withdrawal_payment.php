<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: withdrawals.php");
    exit;
}

if (!isset($_SESSION['pending_withdrawal_payment'])) {
    $_SESSION['error'] = "No pending withdrawal payment found.";
    header("Location: withdrawals.php");
    exit;
}

$pending = $_SESSION['pending_withdrawal_payment'];
$razorpay_payment_id = $_POST['razorpay_payment_id'] ?? '';
$razorpay_signature  = $_POST['razorpay_signature'] ?? '';
$razorpay_order_id   = $pending['razorpay_order_id'];

$database = new Database();
$conn = $database->getConnection();

// Fetch secret
$stmtKeys = $conn->query("SELECT setting_value FROM system_settings WHERE setting_key = 'razorpay_secret'");
$secret = $stmtKeys->fetchColumn();

$expectedSignature = hash_hmac('sha256', $razorpay_order_id . '|' . $razorpay_payment_id, trim($secret));

if ($expectedSignature === $razorpay_signature) {
    try {
        $conn->beginTransaction();

        $stmt = $conn->prepare("UPDATE partner_withdrawals SET status = 'Paid', transaction_id = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$razorpay_payment_id, $pending['withdrawal_id']]);
        
        // Fetch partner_id for email
        $stmtGet = $conn->prepare("SELECT partner_id FROM partner_withdrawals WHERE id = ?");
        $stmtGet->execute([$pending['withdrawal_id']]);
        $w_partner_id = $stmtGet->fetchColumn();

        $conn->commit();
        
        // Send Email Notification
        if ($w_partner_id) {
            require_once __DIR__ . '/../../partner/services/PartnerEmailService.php';
            $emailService = new PartnerEmailService($conn);
            $emailService->sendWithdrawalProcessedEmail($w_partner_id, $pending['amount'], 'Paid', $razorpay_payment_id);
        }
        
        unset($_SESSION['pending_withdrawal_payment']);
        $_SESSION['success'] = "Withdrawal Payout of ₹" . number_format($pending['amount'], 2) . " successful (Txn: $razorpay_payment_id)";

    } catch (Exception $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Payment verified but database update failed: " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = "Payment verification failed. Signature mismatch.";
}

header("Location: withdrawals.php");
exit;
