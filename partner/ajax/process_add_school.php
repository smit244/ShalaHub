<?php
session_start();
require_once __DIR__ . '/../../Super admin/config/database.php';
$database = new Database();
$pdo = $database->getConnection();

header('Content-Type: application/json');

if (!isset($_SESSION['partner_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized request.']);
    exit;
}

$partner_id = $_SESSION['partner_id'];

$school_name = trim($_POST['school_name'] ?? '');
$school_code = trim($_POST['school_code'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');
$plan_id = $_POST['plan_id'] ?? '';
$estimated_students = (int)($_POST['estimated_students'] ?? 100);

if (empty($school_name) || empty($email) || empty($plan_id)) {
    echo json_encode(['success' => false, 'error' => 'Please fill all required fields.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Check if school_code or email already exists
    $stmt = $pdo->prepare("SELECT id FROM schools WHERE school_code = ? OR email = ?");
    $stmt->execute([$school_code, $email]);
    if ($stmt->rowCount() > 0) {
        throw new Exception("A school with this code or email already exists.");
    }

    // 2. Fetch Plan details
    $stmt = $pdo->prepare("SELECT plan_name, billing_type, yearly_price, per_student_price, monthly_price, max_students, max_teachers FROM plans WHERE id = ?");
    $stmt->execute([$plan_id]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$plan) {
        throw new Exception("Invalid plan selected.");
    }

    $amount = 0;
    $student_capacity = $plan['max_students'] ?? 0;
    
    if ($plan['billing_type'] === 'student') {
        $amount = $plan['per_student_price'] * $estimated_students;
        $student_capacity = $estimated_students;
    } else if ($plan['yearly_price'] > 0) {
        $amount = $plan['yearly_price'];
    } else {
        $amount = $plan['monthly_price'];
    }

    // 3. Insert School
    $stmt = $pdo->prepare("
        INSERT INTO schools (partner_id, school_name, school_code, email, phone, address, status, institution_type) 
        VALUES (?, ?, ?, ?, ?, ?, 'inactive', 'school')
    ");
    $stmt->execute([$partner_id, $school_name, $school_code, $email, $phone, $address]);
    $school_id = $pdo->lastInsertId();

    // 4. Insert Subscription (inactive pending payment)
    $stmt = $pdo->prepare("
        INSERT INTO subscriptions (school_id, plan_name, student_capacity, extra_teachers, amount, status)
        VALUES (?, ?, ?, ?, ?, 'expired')
    ");
    $stmt->execute([
        $school_id, 
        $plan['plan_name'], 
        $student_capacity, 
        $plan['max_teachers'] ?? 0, 
        $amount
    ]);

    // 5. Calculate and Insert Commission
    // Fetch partner commission settings
    $stmt = $pdo->prepare("
        SELECT p.id, l.commission_percent, cs.default_tds_percent 
        FROM partners p 
        LEFT JOIN partner_levels l ON p.level_id = l.id 
        CROSS JOIN partner_commission_settings cs
        WHERE p.id = ? LIMIT 1
    ");
    $stmt->execute([$partner_id]);
    $partnerData = $stmt->fetch(PDO::FETCH_ASSOC);

    $commissionPercent = (float)($partnerData['commission_percent'] ?? 0);
    $tdsPercent = (float)($partnerData['default_tds_percent'] ?? 0);

    if ($amount > 0 && $commissionPercent > 0) {
        $gross_commission = ($amount * $commissionPercent) / 100;
        $tax_amount = ($gross_commission * $tdsPercent) / 100;
        $net_amount = $gross_commission - $tax_amount;

        $stmt = $pdo->prepare("
            INSERT INTO partner_commissions (partner_id, school_id, commission_type, amount, commission_percent, tax_amount, net_amount, status, description)
            VALUES (?, ?, 'Subscription', ?, ?, ?, ?, 'Pending', ?)
        ");
        $stmt->execute([
            $partner_id,
            $school_id,
            $gross_commission,
            $commissionPercent,
            $tax_amount,
            $net_amount,
            "Commission for new school onboarding: {$school_name} ({$plan['plan_name']})"
        ]);
    }

    $pdo->commit();

    // 7. Send Email with Payment Link & Credentials
    try {
        require_once __DIR__ . '/../../Super admin/config/smtp.php';
        $payment_link = "http://" . $_SERVER['HTTP_HOST'] . "/schoolos/checkout.php?school_id=" . $school_id;
        $login_url = "http://" . $_SERVER['HTTP_HOST'] . "/schoolos/login.php";

        $subject = "Welcome to SchoolOS - Action Required: Complete Your Registration";
        $message = "
        <div style='font-family: Arial, sans-serif; padding: 20px; max-width: 600px; margin: 0 auto; border: 1px solid #e5e7eb; border-radius: 8px;'>
            <h2 style='color: #2563eb;'>Welcome to SchoolOS!</h2>
            <p>Dear <strong>{$school_name}</strong>,</p>
            <p>Your school has been successfully registered on our platform by our partner.</p>

            <div style='background-color: #eff6ff; border: 1px solid #bfdbfe; padding: 15px; border-radius: 6px; margin: 20px 0; text-align: center;'>
                <h3 style='margin-top: 0; color: #1e40af;'>Complete Your Payment</h3>
                <p style='margin-bottom: 15px; color: #475569;'>To activate your account and start using SchoolOS, please complete your subscription payment.</p>
                <a href='{$payment_link}' style='background-color: #2563eb; color: #ffffff; text-decoration: none; padding: 10px 20px; border-radius: 5px; font-weight: bold; display: inline-block;'>Pay Now</a>
            </div>
            
            <p style='color: #64748b; font-size: 14px; margin-top: 30px;'>If you have any questions, please contact your partner or our support team.</p>
        </div>";

        sendEmail($email, $subject, $message);
    } catch (Exception $mailEx) {
        // Log mail error but don't fail the registration
        error_log("Failed to send welcome email to $email: " . $mailEx->getMessage());
    }

    echo json_encode(['success' => true, 'message' => 'School registered! An email with the payment link has been sent to ' . htmlspecialchars($email) . '.']);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
