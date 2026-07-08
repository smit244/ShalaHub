<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../Super admin/config/smtp.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['office_executive_id']) || !isset($_SESSION['school_id'])) {
    header("Location: ../../index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: notices.php");
    exit();
}

$method = $_POST['method'] ?? 'email';
$to = $_POST['to'] ?? 'students';
$send_mode = $_POST['send_mode'] ?? 'all';
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');
$person_ids = $_POST['person_ids'] ?? [];

$is_email = ($method === 'email');
$is_students = ($to === 'students');

if (empty($message)) {
    $_SESSION['error'] = "Message cannot be empty.";
    header("Location: send.php?method=$method&to=$to");
    exit();
}

if ($is_email && empty($subject)) {
    $_SESSION['error'] = "Email subject is required.";
    header("Location: send.php?method=$method&to=$to");
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

if (!$conn) {
    $_SESSION['error'] = "Database connection failed.";
    header("Location: send.php?method=$method&to=$to");
    exit();
}

try {
    // Fetch recipients
    $recipients = [];
    
    if ($send_mode === 'personal' && !empty($person_ids)) {
        $placeholders = implode(',', array_fill(0, count($person_ids), '?'));
        if ($is_students) {
            $stmt = $conn->prepare("SELECT id, first_name, last_name, email, mobile as phone FROM students WHERE id IN ($placeholders) AND school_id = ?");
        } else {
            $stmt = $conn->prepare("SELECT id, first_name, last_name, email, mobile as phone FROM teachers WHERE id IN ($placeholders) AND school_id = ?");
        }
        $params = array_merge($person_ids, [$school_id]);
        $stmt->execute($params);
        $recipients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // All
        if ($is_students) {
            $stmt = $conn->prepare("SELECT id, first_name, last_name, email, mobile as phone FROM students WHERE school_id = :sid");
        } else {
            $stmt = $conn->prepare("SELECT id, first_name, last_name, email, mobile as phone FROM teachers WHERE school_id = :sid AND status = 'active'");
        }
        $stmt->execute([':sid' => $school_id]);
        $recipients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if (empty($recipients)) {
        $_SESSION['error'] = "No recipients found.";
        header("Location: send.php?method=$method&to=$to");
        exit();
    }

    $sent_count = 0;
    $failed_count = 0;

    if ($is_email) {
        // Try loading PHPMailer
        $phpmailer_available = false;
        $mailer_path = __DIR__ . '/../../PHPMailer-master/src/PHPMailer.php';
        if (file_exists($mailer_path)) {
            require_once __DIR__ . '/../../PHPMailer-master/src/Exception.php';
            require_once $mailer_path;
            require_once __DIR__ . '/../../PHPMailer-master/src/SMTP.php';
            $phpmailer_available = true;
        }
        
        require_once __DIR__ . '/../../includes/EmailTemplate.php';

        foreach ($recipients as $r) {
            if (empty($r['email'])) { $failed_count++; continue; }

            $sent = false;
            if ($phpmailer_available) {
                try {
                    $mail = new PHPMailer(true);
                    
                    // SMTP Configuration
                    $mail->isSMTP();
                    $mail->Host       = SMTP_HOST; 
                    $mail->SMTPAuth   = SMTP_AUTH;
                    $mail->Username   = SMTP_USERNAME; 
                    $mail->Password   = SMTP_PASSWORD; 
                    $mail->SMTPSecure = SMTP_SECURE;
                    $mail->Port       = SMTP_PORT;
                    $mail->CharSet    = 'UTF-8';
                    
                    // Anti-Spam Headers
                    $mail->addCustomHeader('X-Mailer', 'PHP/' . phpversion());
                    $mail->addCustomHeader('X-Auto-Response-Suppress', 'All');
                    $mail->addCustomHeader('Auto-Submitted', 'auto-generated');
                    
                    $schoolName = isset($_SESSION['school_name']) ? $_SESSION['school_name'] : 'School Administration';
                    $mail->setFrom(SMTP_FROM_EMAIL, $schoolName);
                    $mail->addAddress($r['email'], $r['first_name'] . ' ' . $r['last_name']);
                    $mail->isHTML(true);
                    $mail->Subject = $subject;
                    
                    // Pretty HTML email
                    $name = htmlspecialchars($r['first_name'] . ' ' . $r['last_name']);
                    
                    $contentHtml = "<div class=\"info-box\"><p>{$subject}</p></div>";
                    $contentHtml .= "<div style='font-size: 15px; color: #4b5563; line-height: 1.6; margin-bottom: 20px;'>" . nl2br(htmlspecialchars($message)) . "</div>";
                    
                    $mail->Body = EmailTemplate::getTemplate($name, $contentHtml);
                    $mail->AltBody = $message;
                    
                    if (@$mail->send()) {
    if (function_exists('createNotificationFromEmail')) {
        $recipients = array_keys($mail->getAllRecipientAddresses());
        foreach ($recipients as $rec_email) {
            createNotificationFromEmail($rec_email, $mail->Subject, $mail->Body);
        }
    }
    $sent = true;
}
                } catch (Exception $e) {}
            }

            // Fallback to PHP mail()
            if (!$sent) {
                $headers = "MIME-Version: 1.0\r\n";
                $headers .= "Content-type: text/html; charset=UTF-8\r\n";
                $schoolName = isset($_SESSION['school_name']) ? $_SESSION['school_name'] : 'School Administration';
                $headers .= "From: {$schoolName} <noreply@schoolos.com>\r\n";
                $sent = @mail($r['email'], $subject, nl2br(htmlspecialchars($message)), $headers);
                
                if ($sent && function_exists('createNotificationFromEmail')) {
                    createNotificationFromEmail($r['email'], $subject, nl2br(htmlspecialchars($message)));
                }
            }

            if ($sent) $sent_count++;
            else $failed_count++;
        }

        // Log
        $log_stmt = $conn->prepare("INSERT INTO email_logs (school_id, subject, message, sent_at) VALUES (:sid, :sub, :msg, NOW())");
        $log_stmt->execute([':sid' => $school_id, ':sub' => $subject, ':msg' => $message]);

    } else {
        // WhatsApp - open wa.me links
        // For WhatsApp we generate links. Since we can't automate WhatsApp API without a paid service,
        // we'll open the WhatsApp Web links for the user.
        
        $wa_links = [];
        foreach ($recipients as $r) {
            if (empty($r['phone'])) { $failed_count++; continue; }
            
            // Clean phone number
            $phone = preg_replace('/[^0-9]/', '', $r['phone']);
            if (strlen($phone) === 10) $phone = '91' . $phone; // Add India country code
            
            $encoded_msg = urlencode($message);
            $wa_links[] = [
                'name' => $r['first_name'] . ' ' . $r['last_name'],
                'phone' => $phone,
                'url' => "https://wa.me/{$phone}?text={$encoded_msg}"
            ];
            $sent_count++;
        }

        // Log
        $log_stmt = $conn->prepare("INSERT INTO whatsapp_logs (school_id, message, sent_at) VALUES (:sid, :msg, NOW())");
        $log_stmt->execute([':sid' => $school_id, ':msg' => $message]);

        if (!empty($wa_links)) {
            // Store links in session to display on the redirect page
            $_SESSION['wa_links'] = $wa_links;
            $_SESSION['success'] = "WhatsApp links generated for $sent_count recipients. Click each link below to send.";
            header("Location: whatsapp-links.php");
            exit();
        }
    }

    if ($sent_count > 0) {
        $_SESSION['success'] = "$method_label sent successfully to $sent_count recipient(s)." . ($failed_count > 0 ? " $failed_count failed." : "");
    } else {
        $_SESSION['error'] = "Failed to send to any recipients. Please check their contact info.";
    }

} catch (PDOException $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
}

$method_label = $is_email ? 'Email' : 'WhatsApp';
header("Location: send.php?method=$method&to=$to");
exit();
?>
