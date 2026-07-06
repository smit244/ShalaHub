<?php

// Ensure SMTP mailer and EmailTemplate are available
if (!function_exists('sendEmail')) {
    $smtp_path = $_SERVER['DOCUMENT_ROOT'] . '/schoolos/Super admin/config/smtp.php';
    if (file_exists($smtp_path)) require_once $smtp_path;
}

if (!class_exists('EmailTemplate')) {
    $template_path = $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/EmailTemplate.php';
    if (file_exists($template_path)) require_once $template_path;
}

class PartnerEmailService {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    /**
     * Get Partner Email and Name
     */
    private function getPartnerDetails($partner_id) {
        $stmt = $this->conn->prepare("SELECT p.company_name, u.name, u.email FROM partners p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
        $stmt->execute([$partner_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $name = $row['company_name'] ?: $row['name'];
            return ['name' => $name, 'email' => $row['email']];
        }
        return null;
    }

    /**
     * Send email when a lead is created
     */
    public function sendLeadCreatedEmail($partner_id, $school_name) {
        $partner = $this->getPartnerDetails($partner_id);
        if (!$partner || empty($partner['email'])) return false;

        $subject = "New Lead Added: " . $school_name;
        $htmlContent = "
            <h2 style='color:#333;'>New Lead Captured! 🎉</h2>
            <p>Hi {$partner['name']},</p>
            <p>Great news! A new lead for <strong>" . htmlspecialchars($school_name) . "</strong> has been added to your pipeline.</p>
            <p>Keep up the great work! You can track this lead's progress from your Partner Dashboard.</p>
        ";
        
        $fullHtml = class_exists('EmailTemplate') ? EmailTemplate::getTemplate($partner['name'], $htmlContent) : $htmlContent;
        return function_exists('sendEmail') ? sendEmail($partner['email'], $subject, $fullHtml) : false;
    }

    /**
     * Send email when a school converts (upgrades to paid)
     */
    public function sendLeadConvertedEmail($partner_id, $school_name) {
        $partner = $this->getPartnerDetails($partner_id);
        if (!$partner || empty($partner['email'])) return false;

        $subject = "Success! " . $school_name . " has Subscribed";
        $htmlContent = "
            <h2 style='color:#10b981;'>Lead Converted! 🚀</h2>
            <p>Hi {$partner['name']},</p>
            <p>Fantastic job! Your lead <strong>" . htmlspecialchars($school_name) . "</strong> has successfully converted and subscribed to SchoolOS.</p>
            <p>Any applicable commissions and gamification points will be credited to your account shortly.</p>
        ";
        
        $fullHtml = class_exists('EmailTemplate') ? EmailTemplate::getTemplate($partner['name'], $htmlContent) : $htmlContent;
        return function_exists('sendEmail') ? sendEmail($partner['email'], $subject, $fullHtml) : false;
    }

    /**
     * Send email when commission is approved
     */
    public function sendCommissionApprovedEmail($partner_id, $amount, $school_name) {
        $partner = $this->getPartnerDetails($partner_id);
        if (!$partner || empty($partner['email'])) return false;

        $subject = "Commission Approved: ₹" . number_format($amount, 2);
        $htmlContent = "
            <h2 style='color:#4f46e5;'>Commission Approved 💸</h2>
            <p>Hi {$partner['name']},</p>
            <p>Good news! Your commission of <strong>₹" . number_format($amount, 2) . "</strong> for <strong>" . htmlspecialchars($school_name) . "</strong> has been approved.</p>
            <p>This amount has been added to your wallet balance. You can request a payout at any time.</p>
        ";
        
        $fullHtml = class_exists('EmailTemplate') ? EmailTemplate::getTemplate($partner['name'], $htmlContent) : $htmlContent;
        return function_exists('sendEmail') ? sendEmail($partner['email'], $subject, $fullHtml) : false;
    }

    /**
     * Send email when withdrawal is requested
     */
    public function sendWithdrawalRequestedEmail($partner_id, $amount) {
        $partner = $this->getPartnerDetails($partner_id);
        if (!$partner || empty($partner['email'])) return false;

        $subject = "Withdrawal Request Received";
        $htmlContent = "
            <h2 style='color:#f59e0b;'>Withdrawal Requested ⏳</h2>
            <p>Hi {$partner['name']},</p>
            <p>We have received your withdrawal request for <strong>₹" . number_format($amount, 2) . "</strong>.</p>
            <p>Our finance team will process this request shortly. You will receive another notification once the payment is processed.</p>
        ";
        
        $fullHtml = class_exists('EmailTemplate') ? EmailTemplate::getTemplate($partner['name'], $htmlContent) : $htmlContent;
        return function_exists('sendEmail') ? sendEmail($partner['email'], $subject, $fullHtml) : false;
    }

    /**
     * Send email when withdrawal is processed (Paid or Rejected)
     */
    public function sendWithdrawalProcessedEmail($partner_id, $amount, $status, $transaction_id = null) {
        $partner = $this->getPartnerDetails($partner_id);
        if (!$partner || empty($partner['email'])) return false;

        $subject = "Withdrawal " . $status;
        
        if ($status === 'Paid') {
            $htmlContent = "
                <h2 style='color:#10b981;'>Payment Sent! 💰</h2>
                <p>Hi {$partner['name']},</p>
                <p>Your withdrawal of <strong>₹" . number_format($amount, 2) . "</strong> has been processed and paid successfully.</p>
                " . ($transaction_id ? "<p><strong>Transaction ID:</strong> " . htmlspecialchars($transaction_id) . "</p>" : "") . "
            ";
        } else {
            $htmlContent = "
                <h2 style='color:#ef4444;'>Withdrawal Rejected ❌</h2>
                <p>Hi {$partner['name']},</p>
                <p>Unfortunately, your withdrawal request for <strong>₹" . number_format($amount, 2) . "</strong> has been rejected.</p>
                <p>The amount has been refunded to your wallet. Please check your bank details or contact support for assistance.</p>
            ";
        }
        
        $fullHtml = class_exists('EmailTemplate') ? EmailTemplate::getTemplate($partner['name'], $htmlContent) : $htmlContent;
        return function_exists('sendEmail') ? sendEmail($partner['email'], $subject, $fullHtml) : false;
    }

    /**
     * Send email when commission is paid via Razorpay
     */
    public function sendCommissionPaidEmail($partner_id, $amount, $transaction_id) {
        $partner = $this->getPartnerDetails($partner_id);
        if (!$partner || empty($partner['email'])) return false;

        $subject = "Commission Payout Sent! 💰";
        $htmlContent = "
            <h2 style='color:#10b981;'>Commission Paid!</h2>
            <p>Hi {$partner['name']},</p>
            <p>Your commission payout of <strong>₹" . number_format($amount, 2) . "</strong> has been processed and transferred to your account successfully.</p>
            <p><strong>Transaction ID:</strong> " . htmlspecialchars($transaction_id) . "</p>
        ";
        
        $fullHtml = class_exists('EmailTemplate') ? EmailTemplate::getTemplate($partner['name'], $htmlContent) : $htmlContent;
        return function_exists('sendEmail') ? sendEmail($partner['email'], $subject, $fullHtml) : false;
    }
}
