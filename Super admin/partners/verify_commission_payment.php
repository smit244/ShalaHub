<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['pending_commission_payment'])) {
    header("Location: commissions.php");
    exit;
}

$razorpay_payment_id = $_POST['razorpay_payment_id'] ?? '';
$razorpay_signature = $_POST['razorpay_signature'] ?? '';

$pending = $_SESSION['pending_commission_payment'];
$commission_id = $pending['commission_id'];
$razorpay_order_id = $pending['razorpay_order_id'];

$database = new Database();
$conn = $database->getConnection();

if (empty($razorpay_payment_id)) {
    $_SESSION['error'] = "Payment was cancelled or failed.";
    header("Location: commissions.php");
    exit;
}

// Verify signature
$stmtKeys = $conn->query("SELECT setting_value FROM system_settings WHERE setting_key = 'razorpay_secret'");
$row = $stmtKeys->fetch(PDO::FETCH_ASSOC);
$razorpay_secret = $row ? $row['setting_value'] : '';

$generated_signature = hash_hmac('sha256', $razorpay_order_id . "|" . $razorpay_payment_id, trim($razorpay_secret));

if (!empty($razorpay_secret) && hash_equals($generated_signature, $razorpay_signature)) {
    try {
        $conn->beginTransaction();
        
        $stmt = $conn->prepare("SELECT * FROM partner_commissions WHERE id = ?");
        $stmt->execute([$commission_id]);
        $comm = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$comm || $comm['status'] !== 'Approved') {
            throw new Exception("Invalid commission status.");
        }

        // Mark as Paid
        $stmtUpdate = $conn->prepare("UPDATE partner_commissions SET status = 'Paid', paid_at = NOW(), updated_at = NOW(), description = CONCAT(description, ' (Razorpay ID: ', ?, ')') WHERE id = ?");
        $stmtUpdate->execute([$razorpay_payment_id, $commission_id]);

        // Deduct from wallet since it's a direct payout
        require_once __DIR__ . '/../../partner/services/WalletService.php';
        $walletService = new WalletService($conn);
        $walletService->logTransaction(
            $comm['partner_id'],
            'Debit',
            'Razorpay Payout',
            $comm['net_amount'],
            "Razorpay Payout (ID: $razorpay_payment_id) for Commission",
            $comm['id']
        );

        $conn->commit();
        
        // Send Email Notification
        require_once __DIR__ . '/../../partner/services/PartnerEmailService.php';
        $emailService = new PartnerEmailService($conn);
        $emailService->sendCommissionPaidEmail($comm['partner_id'], $comm['net_amount'], $razorpay_payment_id);
        
        unset($_SESSION['pending_commission_payment']);
        $_SESSION['success'] = "Payout processed successfully via Razorpay (ID: $razorpay_payment_id).";

    } catch (Exception $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Payout success, but database update failed: " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = "Payment signature verification failed. The transaction might have been tampered with.";
}

header("Location: commissions.php");
exit;
