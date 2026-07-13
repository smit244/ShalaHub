<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/Super admin/config/database.php';
require_once __DIR__ . '/PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer-master/src/SMTP.php';
require_once __DIR__ . '/includes/EmailTemplate.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $_SESSION['error'] = "Please enter your email address.";
    } else {
        $database = new Database();
        $conn = $database->getConnection();
        
        try {
            $stmt = $conn->prepare("SELECT id, name FROM users WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Generate a secure token
                $token = bin2hex(random_bytes(32));
                $token_hash = hash('sha256', $token);
                $expiry = date('Y-m-d H:i:s', time() + 3600); // 1 hour from now
                
                // Store token in database
                $updateStmt = $conn->prepare("UPDATE users SET reset_token_hash = :hash, reset_token_expires_at = :expiry WHERE id = :id");
                $updateStmt->execute([
                    ':hash' => $token_hash,
                    ':expiry' => $expiry,
                    ':id' => $user['id']
                ]);
                
                // Send email
                $mail = new PHPMailer(true);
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

                $mail->setFrom(SMTP_FROM_EMAIL, 'SchoolOS Support');
                $mail->addAddress($email, $user['name']);

                $mail->isHTML(true);
                $mail->Subject = 'Password Reset Request';
                
                // Construct reset URL
                $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
                $domainName = $_SERVER['HTTP_HOST'];
                $resetLink = $protocol . $domainName . dirname($_SERVER['PHP_SELF']) . '/reset-password.php?token=' . $token;
                
                $contentHtml = "<p>Hello " . htmlspecialchars($user['name']) . ",</p>";
                $contentHtml .= "<p>We received a request to reset your password. Please click the button below to set a new password. This link will expire in 1 hour.</p>";
                $contentHtml .= "<div style='text-align: center; margin: 30px 0;'>";
                $contentHtml .= "<a href='" . htmlspecialchars($resetLink) . "' style='background-color: #2563eb; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;'>Reset Password</a>";
                $contentHtml .= "</div>";
                $contentHtml .= "<p style='font-size: 13px; color: #6b7280;'>If the button doesn't work, copy and paste this link into your browser:<br>";
                $contentHtml .= "<a href='" . htmlspecialchars($resetLink) . "' style='color: #2563eb;'>" . htmlspecialchars($resetLink) . "</a></p>";
                $contentHtml .= "<p>If you did not request a password reset, please ignore this email.</p>";
                
                $mail->Body = EmailTemplate::getTemplate($user['name'], $contentHtml);
                
                $mail->send();
if (!function_exists('createNotificationFromEmail')) {
    $smtp_path = $_SERVER['DOCUMENT_ROOT'] . '/schoolos/Super admin/config/smtp.php';
    if (file_exists($smtp_path)) require_once $smtp_path;
}
if (function_exists('createNotificationFromEmail')) {
    $recipients = array_keys($mail->getAllRecipientAddresses());
    foreach ($recipients as $rec_email) {
        createNotificationFromEmail($rec_email, $mail->Subject, $mail->Body);
    }
}
            }
            
            // Always show the same success message to prevent email enumeration
            $_SESSION['success'] = "If an account matches that email address, a password reset link has been sent.";
            
        } catch (PDOException $e) {
            $_SESSION['error'] = "A system error occurred. Please try again later.";
        } catch (Exception $e) {
            $_SESSION['error'] = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
        }
    }
    
    header("Location: forgot-password.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - SchoolOS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .fade-up { animation: fadeUp 0.5s ease-out forwards; opacity: 0; transform: translateY(20px); }
        @keyframes fadeUp { to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen">
    <div class="w-full max-w-md p-8 bg-white rounded-2xl shadow-xl border border-gray-100 fade-up relative overflow-hidden">
        
        <!-- Decorative Header -->
        <div class="absolute top-0 left-0 right-0 h-2 bg-gradient-to-r from-blue-500 via-indigo-500 to-purple-500"></div>
        
        <div class="text-center mb-8 mt-2">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-blue-50 text-blue-600 mb-4 shadow-sm border border-blue-100">
                <i class="fa-solid fa-key text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Forgot Password</h1>
            <p class="text-sm text-gray-500 mt-2 font-medium">Enter your email address and we'll send you a link to reset your password.</p>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-100 flex items-start gap-3">
                <i class="fa-solid fa-circle-exclamation text-red-500 mt-0.5"></i>
                <div class="text-sm text-red-700 font-medium"><?php echo htmlspecialchars($_SESSION['error']); ?></div>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-100 flex items-start gap-3">
                <i class="fa-solid fa-circle-check text-green-500 mt-0.5"></i>
                <div class="text-sm text-green-700 font-medium"><?php echo htmlspecialchars($_SESSION['success']); ?></div>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php else: ?>

            <form action="" method="POST" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Email Address</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-regular fa-envelope text-gray-400"></i>
                        </div>
                        <input type="email" name="email" required placeholder="you@example.com" class="w-full pl-11 pr-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 bg-gray-50 focus:bg-white transition-all text-sm font-medium text-gray-800 placeholder-gray-400">
                    </div>
                </div>

                <button type="submit" class="w-full py-3 px-4 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl font-bold shadow-md shadow-blue-500/20 transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                    <i class="fa-solid fa-paper-plane text-blue-100"></i> Send Reset Link
                </button>
            </form>
        <?php endif; ?>

        <div class="mt-8 pt-6 border-t border-gray-100 text-center">
            <a href="javascript:history.back()" class="text-sm font-bold text-gray-500 hover:text-gray-800 transition-colors inline-flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Back to Login
            </a>
        </div>
    </div>
</body>
</html>
