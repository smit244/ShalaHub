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
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'update_settings') {
        $auto_approve = isset($_POST['auto_approve']) ? 1 : 0;
        $default_tds_percent = floatval($_POST['default_tds_percent'] ?? 0);
        $minimum_payout = floatval($_POST['minimum_payout'] ?? 0);
        
        // Razorpay settings
        $razorpay_status = $_POST['razorpay_status'] ?? 'inactive';
        $razorpay_key = trim($_POST['razorpay_key'] ?? '');
        $razorpay_secret = trim($_POST['razorpay_secret'] ?? '');

        try {
            $conn->beginTransaction();
            
            $stmt = $conn->prepare("UPDATE partner_commission_settings SET auto_approve = ?, default_tds_percent = ?, minimum_payout = ?");
            $stmt->execute([$auto_approve, $default_tds_percent, $minimum_payout]);
            
            // Update Razorpay Settings
            $stmtUpdateSys = $conn->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?");
            $stmtUpdateSys->execute([$razorpay_status, 'razorpay_status']);
            
            if ($razorpay_key !== '') {
                $stmtUpdateSys->execute([$razorpay_key, 'razorpay_key']);
            }
            if ($razorpay_secret !== '' && $razorpay_secret !== '***********************') {
                $stmtUpdateSys->execute([$razorpay_secret, 'razorpay_secret']);
            }
            
            $conn->commit();
            $_SESSION['success'] = "Finance settings updated successfully.";
        } catch (PDOException $e) {
            $conn->rollBack();
            $_SESSION['error'] = "Failed to update settings.";
        }
        header("Location: settings.php");
        exit;
    }
    
    if ($action === 'update_status') {
        $commission_id = intval($_POST['commission_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        
        $validStatuses = ['Approved', 'Rejected', 'Paid', 'Hold', 'Reversed'];
        if (!in_array($status, $validStatuses)) {
            $_SESSION['error'] = "Invalid status.";
            header("Location: commissions.php");
            exit;
        }

        try {
            $conn->beginTransaction();
            
            // Get current commission
            $stmt = $conn->prepare("SELECT * FROM partner_commissions WHERE id = ?");
            $stmt->execute([$commission_id]);
            $comm = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$comm) throw new Exception("Commission not found.");

            $updateFields = ["status = ?"];
            $params = [$status];

            // If approving for the first time, credit wallet
            if ($status === 'Approved' && $comm['status'] !== 'Approved' && $comm['status'] !== 'Paid') {
                require_once __DIR__ . '/../../partner/services/WalletService.php';
                $walletService = new WalletService($conn);
                $walletService->logTransaction(
                    $comm['partner_id'],
                    'Credit',
                    'Commission',
                    $comm['net_amount'],
                    "Commission Approved: " . $comm['description'],
                    $comm['id']
                );
                
                $updateFields[] = "approved_by = ?";
                $params[] = $admin_id;
            }

            // If Rejecting or Reversing after being Approved, deduct from wallet
            if (($status === 'Rejected' || $status === 'Reversed') && ($comm['status'] === 'Approved' || $comm['status'] === 'Paid')) {
                require_once __DIR__ . '/../../partner/services/WalletService.php';
                $walletService = new WalletService($conn);
                $walletService->logTransaction(
                    $comm['partner_id'],
                    'Debit',
                    'Refund Reversal',
                    $comm['net_amount'],
                    "Commission $status: " . $comm['description'],
                    $comm['id']
                );
            }

            // If Paid
            if ($status === 'Paid') {
                $updateFields[] = "paid_at = NOW()";

                if ($comm['status'] === 'Approved') {
                    require_once __DIR__ . '/../../partner/services/WalletService.php';
                    $walletService = new WalletService($conn);
                    $walletService->logTransaction(
                        $comm['partner_id'],
                        'Debit',
                        'Direct Payout',
                        $comm['net_amount'],
                        "Direct Commission Payout: " . $comm['description'],
                        $comm['id']
                    );
                }
            }

            $updateFields[] = "updated_at = NOW()";
            $params[] = $commission_id;

            $sql = "UPDATE partner_commissions SET " . implode(", ", $updateFields) . " WHERE id = ?";
            $stmtUpdate = $conn->prepare($sql);
            $stmtUpdate->execute($params);

            $conn->commit();
            
            // Send Email Notification if Approved
            if ($status === 'Approved' && $comm['status'] !== 'Approved' && $comm['status'] !== 'Paid') {
                require_once __DIR__ . '/../../partner/services/PartnerEmailService.php';
                $emailService = new PartnerEmailService($conn);
                $emailService->sendCommissionApprovedEmail($comm['partner_id'], $comm['net_amount'], $comm['description']);
            }
            
            $_SESSION['success'] = "Commission status updated to $status.";

        } catch (Exception $e) {
            $conn->rollBack();
            $_SESSION['error'] = "Failed to update status: " . $e->getMessage();
        }
        header("Location: commissions.php");
        exit;
    }

}
