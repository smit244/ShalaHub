<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();
$admin_id = $_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = "Security validation failed. Please try again.";
        header("Location: withdrawals.php");
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'update_status') {
        $withdrawal_id = intval($_POST['withdrawal_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        $transaction_id = trim($_POST['transaction_id'] ?? '');
        $remarks = trim($_POST['remarks'] ?? '');

        $validStatuses = ['Approved', 'Processing', 'Paid', 'Rejected', 'Cancelled'];
        if (!in_array($status, $validStatuses)) {
            $_SESSION['error'] = "Invalid status.";
            header("Location: withdrawals.php");
            exit;
        }

        try {
            $conn->beginTransaction();

            // Get withdrawal
            $stmt = $conn->prepare("SELECT * FROM partner_withdrawals WHERE id = ? FOR UPDATE");
            $stmt->execute([$withdrawal_id]);
            $withdrawal = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$withdrawal) throw new Exception("Withdrawal request not found.");

            $updateFields = ["status = ?", "remarks = ?"];
            $params = [$status, $remarks];

            if ($transaction_id) {
                $updateFields[] = "transaction_id = ?";
                $params[] = $transaction_id;
            }

            // If Rejection/Cancellation, refund the wallet
            if (($status === 'Rejected' || $status === 'Cancelled') && !in_array($withdrawal['status'], ['Rejected', 'Cancelled'])) {
                require_once __DIR__ . '/../../partner/services/WalletService.php';
                $walletService = new WalletService($conn);
                $walletService->logTransaction(
                    $withdrawal['partner_id'],
                    'Credit',
                    'Refund Reversal',
                    $withdrawal['amount'],
                    "Withdrawal $status Refund",
                    $withdrawal_id
                );
            }

            $updateFields[] = "updated_at = NOW()";
            $params[] = $withdrawal_id;

            $sql = "UPDATE partner_withdrawals SET " . implode(", ", $updateFields) . " WHERE id = ?";
            $stmtUpdate = $conn->prepare($sql);
            $stmtUpdate->execute($params);

            $conn->commit();
            
            // Send Email Notification for Paid or Rejected
            if (in_array($status, ['Paid', 'Rejected']) && $status !== $withdrawal['status']) {
                require_once __DIR__ . '/../../partner/services/PartnerEmailService.php';
                $emailService = new PartnerEmailService($conn);
                $emailService->sendWithdrawalProcessedEmail($withdrawal['partner_id'], $withdrawal['amount'], $status, $transaction_id);
            }
            
            $_SESSION['success'] = "Withdrawal request updated to $status.";

        } catch (Exception $e) {
            $conn->rollBack();
            $_SESSION['error'] = "Failed to update withdrawal: " . $e->getMessage();
        }

        header("Location: withdrawals.php");
        exit;
    }
}
