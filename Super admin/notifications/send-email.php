<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/smtp.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: email.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$subject = $_POST['subject'] ?? '';
$message = $_POST['message'] ?? '';
$recipientType = $_POST['recipient_type'] ?? 'all';
$schoolIds = $_POST['school_ids'] ?? [];

if (empty($subject) || empty($message)) {
    $_SESSION['error_msg'] = "Subject and Message are required.";
    header("Location: email.php");
    exit;
}

$recipients = [];

try {
    if ($recipientType === 'all') {
        $stmt = $conn->query("SELECT email, school_name FROM schools WHERE status = 'active' AND email IS NOT NULL AND email != ''");
        $recipients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        if (empty($schoolIds)) {
            $_SESSION['error_msg'] = "Please select at least one school.";
            header("Location: email.php");
            exit;
        }
        
        $placeholders = str_repeat('?,', count($schoolIds) - 1) . '?';
        $stmt = $conn->prepare("SELECT email, school_name FROM schools WHERE id IN ($placeholders) AND email IS NOT NULL AND email != ''");
        $stmt->execute($schoolIds);
        $recipients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if (count($recipients) === 0) {
        $_SESSION['error_msg'] = "No valid email addresses found for the selected recipients.";
        header("Location: email.php");
        exit;
    }

    $successCount = 0;
    
    // Set content-type for HTML email
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: ShalaHub Admin <no-reply@shalahub.com>' . "\r\n";
    
    // Basic HTML wrapper for the message
    $htmlMessage = "
    <html>
    <head>
    <title>$subject</title>
    </head>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <h2>$subject</h2>
        <div style='margin-top: 20px;'>" . nl2br(htmlspecialchars($message)) . "</div>
        <hr style='margin-top: 30px; border: 0; border-top: 1px solid #eee;'>
        <p style='font-size: 12px; color: #999;'>This is an automated message from ShalaHub. Please do not reply.</p>
    </body>
    </html>
    ";

    // Loop through recipients and send
    foreach ($recipients as $r) {
        $to = $r['email'];
        
        if (sendEmail($to, $subject, $htmlMessage)) {
            $successCount++;
        }
    }

    $_SESSION['success_msg'] = "Email sent successfully to $successCount recipient(s).";
    header("Location: email.php");
    exit;

} catch (PDOException $e) {
    $_SESSION['error_msg'] = "Database error: " . $e->getMessage();
    header("Location: email.php");
    exit;
}
?>
