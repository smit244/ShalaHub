<?php
require_once __DIR__ . '/Super admin/config/database.php';

if (!isset($_GET['payment_id']) || !isset($_GET['school_id'])) {
    die("Invalid request");
}

$payment_id = $_GET['payment_id'];
$school_id = (int)$_GET['school_id'];

$database = new Database();
$pdo = $database->getConnection();

try {
    $pdo->beginTransaction();

    // 1. Update subscription status
    $stmt = $pdo->prepare("UPDATE subscriptions SET status = 'active', start_date = CURDATE(), end_date = DATE_ADD(CURDATE(), INTERVAL 1 YEAR), gateway_name = 'razorpay', gateway_subscription_id = ? WHERE school_id = ? AND status = 'expired' ORDER BY id DESC LIMIT 1");
    $stmt->execute([$payment_id, $school_id]);

    // 2. Update school status
    $stmt = $pdo->prepare("UPDATE schools SET status = 'active' WHERE id = ?");
    $stmt->execute([$school_id]);

    // 3. Mark Partner Commission as approved
    $stmt = $pdo->prepare("UPDATE partner_commissions SET status = 'Approved' WHERE school_id = ? AND status = 'Pending'");
    $stmt->execute([$school_id]);

    // 4. Create User and Send Credentials
    $stmt = $pdo->prepare("SELECT school_name, email, partner_id FROM schools WHERE id = ?");
    $stmt->execute([$school_id]);
    $school = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($school) {
        $school_name = $school['school_name'];
        $email = $school['email'];

        // Check if user already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND role = 'school_admin'");
        $stmt->execute([$email]);
        if ($stmt->rowCount() === 0) {
            $random_password = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);
            $hashed_password = password_hash($random_password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO users (school_id, name, email, password, role, status) 
                VALUES (?, ?, ?, ?, 'school_admin', 'active')
            ");
            $stmt->execute([
                $school_id,
                $school_name . ' Admin',
                $email,
                $hashed_password
            ]);

            // Send Email with Credentials
            try {
                require_once __DIR__ . '/Super admin/config/smtp.php';
                $login_url = "http://" . $_SERVER['HTTP_HOST'] . "/schoolos/login.php";

                $subject = "Welcome to SchoolOS - Your Login Credentials";
                $message = "
                <div style='font-family: Arial, sans-serif; padding: 20px; max-width: 600px; margin: 0 auto; border: 1px solid #e5e7eb; border-radius: 8px;'>
                    <h2 style='color: #2563eb;'>Payment Successful!</h2>
                    <p>Dear <strong>{$school_name}</strong>,</p>
                    <p>Thank you for completing your subscription payment. Your school account is now fully active.</p>
                    
                    <div style='background-color: #f8fafc; padding: 15px; border-radius: 6px; margin: 20px 0;'>
                        <h3 style='margin-top: 0; color: #334155;'>Your Login Credentials</h3>
                        <p style='margin: 5px 0;'><strong>Login URL:</strong> <a href='{$login_url}'>{$login_url}</a></p>
                        <p style='margin: 5px 0;'><strong>Username:</strong> {$email}</p>
                        <p style='margin: 5px 0;'><strong>Temporary Password:</strong> {$random_password}</p>
                        <p style='margin: 10px 0 0 0; color: #ef4444; font-size: 13px;'>* Please change your password after your first login.</p>
                    </div>
                    
                    <p style='color: #64748b; font-size: 14px; margin-top: 30px;'>Welcome to the SchoolOS family!</p>
                </div>";

                sendEmail($email, $subject, $message);
            } catch (Exception $mailEx) {
                error_log("Failed to send credentials email to $email: " . $mailEx->getMessage());
            }
        } else {
            // Activate existing user
            $stmtUpdate = $pdo->prepare("UPDATE users SET status = 'active' WHERE email = ? AND role = 'school_admin'");
            $stmtUpdate->execute([$email]);
        }
    }

    $pdo->commit();

    // 5. Evaluate Partner gamification if the school belongs to a partner
    if (!empty($school['partner_id'])) {
        try {
            require_once __DIR__ . '/partner/services/GamificationService.php';
            $gamificationService = new GamificationService($pdo);
            $gamificationService->evaluatePartner($school['partner_id'], null);
        } catch (Exception $e) {
            error_log("Failed to evaluate partner gamification in verify_payment: " . $e->getMessage());
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Payment Successful - SchoolOS</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Inter', sans-serif; }
        </style>
    </head>
    <body class="bg-slate-50 flex items-center justify-center min-h-screen p-4">
        <div class="bg-white p-8 rounded-2xl shadow-xl max-w-md w-full border border-slate-100 text-center">
            <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <svg class="w-10 h-10 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
            </div>
            
            <h2 class="text-3xl font-bold text-slate-800 mb-2">Payment Successful!</h2>
            <p class="text-slate-500 mb-8">Your subscription is now active. You can now log in to your school dashboard and start using SchoolOS.</p>
            
            <div class="bg-slate-50 rounded-xl p-4 mb-8 border border-slate-100 text-left">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-slate-500 text-sm">Payment ID</span>
                    <span class="font-mono text-xs font-semibold text-slate-800"><?php echo htmlspecialchars($payment_id); ?></span>
                </div>
            </div>

            <a href="login.php" class="inline-block w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 px-4 rounded-xl transition-all shadow-lg hover:shadow-blue-600/30 active:scale-[0.98]">
                Go to Login
            </a>
        </div>
    </body>
    </html>
    <?php

} catch(Exception $e) {
    $pdo->rollBack();
    die("Error processing payment: " . $e->getMessage());
}
?>
