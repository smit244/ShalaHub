<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['partner_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();
$partner_id = $_SESSION['partner_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = "Security validation failed. Please try again.";
        header("Location: ../wallet.php");
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'request_withdrawal') {
        $amount = floatval($_POST['amount'] ?? 0);
        $payment_method = $_POST['payment_method'] ?? '';
        $payment_details = trim($_POST['payment_details'] ?? '');

        // Fetch settings
        $stmtSettings = $conn->query("SELECT minimum_payout FROM partner_commission_settings LIMIT 1");
        $settings = $stmtSettings->fetch(PDO::FETCH_ASSOC);
        $minimum_payout = $settings['minimum_payout'] ?? 1000;

        // Fetch current available balance
        $stmtBal = $conn->prepare("SELECT wallet_balance FROM partners WHERE id = ?");
        $stmtBal->execute([$partner_id]);
        $available_balance = (float)$stmtBal->fetchColumn();

        if ($amount < $minimum_payout) {
            $_SESSION['error'] = "Minimum withdrawal amount is ₹" . number_format($minimum_payout);
            header("Location: ../wallet.php");
            exit;
        }

        if ($amount > $available_balance) {
            $_SESSION['error'] = "Insufficient wallet balance.";
            header("Location: ../wallet.php");
            exit;
        }

        try {
            $conn->beginTransaction();

            // 1. Insert withdrawal request
            $stmtReq = $conn->prepare("
                INSERT INTO partner_withdrawals (partner_id, amount, payment_method, payment_details, status, created_at)
                VALUES (?, ?, ?, ?, 'Pending', NOW())
            ");
            $stmtReq->execute([$partner_id, $amount, $payment_method, $payment_details]);
            $withdrawal_id = $conn->lastInsertId();

            // 2. Debit the wallet immediately (Escrow/Pending state)
            require_once __DIR__ . '/../services/WalletService.php';
            $walletService = new WalletService($conn);
            $walletService->logTransaction(
                $partner_id,
                'Debit',
                'Withdrawal',
                $amount,
                "Withdrawal Request ($payment_method)",
                $withdrawal_id
            );

            // 3. Save payment details to profile for future use if requested
            if (isset($_POST['save_details'])) {
                if ($payment_method === 'UPI') {
                    $stmtUpdate = $conn->prepare("UPDATE partners SET upi_id = ? WHERE id = ?");
                    $stmtUpdate->execute([$payment_details, $partner_id]);
                } else if ($payment_method === 'Bank Transfer') {
                    $stmtUpdate = $conn->prepare("UPDATE partners SET bank_details = ? WHERE id = ?");
                    $stmtUpdate->execute([$payment_details, $partner_id]);
                }
            }

            $conn->commit();
            
            // Send Email Notification
            require_once __DIR__ . '/../services/PartnerEmailService.php';
            $emailService = new PartnerEmailService($conn);
            $emailService->sendWithdrawalRequestedEmail($partner_id, $amount);
            
            $_SESSION['success'] = "Withdrawal request of ₹" . number_format($amount) . " submitted successfully.";

        } catch (Exception $e) {
            $conn->rollBack();
            $_SESSION['error'] = "Failed to submit request: " . $e->getMessage();
        }
        
        header("Location: ../wallet.php");
        exit;
    }
}
