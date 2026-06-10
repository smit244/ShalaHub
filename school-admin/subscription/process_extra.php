<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['school_admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subscription_id = $_POST['subscription_id'] ?? 0;
    $qty_students = (int)($_POST['qty_students'] ?? 0);
    $qty_teachers = (int)($_POST['qty_teachers'] ?? 0);
    $total_amount = (float)($_POST['total_amount'] ?? 0);
    $school_id = $_SESSION['school_id'];
    
    if (!$subscription_id || ($qty_students == 0 && $qty_teachers == 0)) {
        header("Location: buy_extra.php");
        exit;
    }

    $database = new Database();
    $conn = $database->getConnection();

    try {
        $conn->beginTransaction();

        // 1. Create Invoice for Add-ons
        $invoiceNum = 'INV-EXT-' . strtoupper(uniqid());
        $invQuery = "INSERT INTO school_invoices (school_id, subscription_id, amount, status, payment_date, due_date, invoice_number) 
                     VALUES (:sid, :subid, :amt, 'paid', CURDATE(), CURDATE(), :invnum)";
        $invStmt = $conn->prepare($invQuery);
        $invStmt->bindParam(':sid', $school_id);
        $invStmt->bindParam(':subid', $subscription_id);
        $invStmt->bindParam(':amt', $total_amount);
        $invStmt->bindParam(':invnum', $invoiceNum);
        $invStmt->execute();
        
        // 2. Update Subscription
        $subQuery = "UPDATE subscriptions SET extra_students = extra_students + :estu, extra_teachers = extra_teachers + :etea WHERE id = :id AND school_id = :sid";
        $subStmt = $conn->prepare($subQuery);
        $subStmt->bindParam(':estu', $qty_students);
        $subStmt->bindParam(':etea', $qty_teachers);
        $subStmt->bindParam(':id', $subscription_id);
        $subStmt->bindParam(':sid', $school_id);
        $subStmt->execute();

        $conn->commit();
        
        // 3. Send Email Notification
        $schoolEmail = '';
        $stmt = $conn->prepare("SELECT email, school_name FROM schools WHERE id = :id");
        $stmt->bindParam(':id', $school_id);
        $stmt->execute();
        $schoolData = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($schoolData && !empty($schoolData['email'])) {
            $to = $schoolData['email'];
            $subject = "Receipt: Extra Capacity Purchase - ShalaHub";
            $message = "Hello " . $schoolData['school_name'] . ",\n\n";
            $message .= "Thank you for purchasing extra capacity for your ShalaHub subscription.\n\n";
            $message .= "Invoice Number: $invoiceNum\n";
            $message .= "Extra Students: +$qty_students\n";
            $message .= "Extra Teachers: +$qty_teachers\n";
            $message .= "Amount Paid: Rs. " . number_format($total_amount, 2) . "\n\n";
            $message .= "Your new limits are now active.\n\n";
            $message .= "Regards,\nShalaHub Team";
            
            $headers = "From: billing@shalahub.com\r\n";
            @mail($to, $subject, $message, $headers); // @ to suppress warnings on localhost
        }

        $_SESSION['success'] = "Purchase successful! Added $qty_students students and $qty_teachers teachers to your plan.";
        header("Location: index.php");
        exit;

    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Purchase failed: " . $e->getMessage();
        header("Location: buy_extra.php");
        exit;
    }
} else {
    header("Location: buy_extra.php");
    exit;
}
?>
