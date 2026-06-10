<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['school_admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plan_id = $_POST['plan_id'] ?? 0;
    $amount = $_POST['amount'] ?? 0;
    $plan_name = $_POST['plan_name'] ?? '';
    $school_id = $_SESSION['school_id'];
    
    if (!$plan_id) {
        header("Location: upgrade.php");
        exit;
    }

    $database = new Database();
    $conn = $database->getConnection();

    try {
        $conn->beginTransaction();

        // 1. Create Invoice
        $invoiceNum = 'INV-' . strtoupper(uniqid());
        $invQuery = "INSERT INTO school_invoices (school_id, amount, status, payment_date, due_date, invoice_number) 
                     VALUES (:sid, :amt, 'paid', CURDATE(), CURDATE(), :invnum)";
        $invStmt = $conn->prepare($invQuery);
        $invStmt->bindParam(':sid', $school_id);
        $invStmt->bindParam(':amt', $amount);
        $invStmt->bindParam(':invnum', $invoiceNum);
        $invStmt->execute();
        
        $invoice_id = $conn->lastInsertId();

        // 2. Create Subscription
        // 30 days from now
        $endDate = date('Y-m-d', strtotime('+30 days'));
        
        $subQuery = "INSERT INTO subscriptions (school_id, plan_name, amount, start_date, end_date, status) 
                     VALUES (:sid, :pname, :amt, CURDATE(), :endd, 'active')";
        $subStmt = $conn->prepare($subQuery);
        $subStmt->bindParam(':sid', $school_id);
        $subStmt->bindParam(':pname', $plan_name);
        $subStmt->bindParam(':amt', $amount);
        $subStmt->bindParam(':endd', $endDate);
        $subStmt->execute();

        $sub_id = $conn->lastInsertId();

        // Update invoice with sub_id
        $updInv = $conn->prepare("UPDATE school_invoices SET subscription_id = :subid WHERE id = :invid");
        $updInv->bindParam(':subid', $sub_id);
        $updInv->bindParam(':invid', $invoice_id);
        $updInv->execute();

        // 3. Make sure school status is active and trial is extended or ignored since they have a sub
        $updSchool = $conn->prepare("UPDATE schools SET status = 'active', trial_ends_at = :endd WHERE id = :sid");
        $updSchool->bindParam(':endd', $endDate);
        $updSchool->bindParam(':sid', $school_id);
        $updSchool->execute();
        
        // Update Session
        $_SESSION['trial_ends_at'] = $endDate;

        $conn->commit();
        
        // 4. Send Email Notification
        $schoolEmail = '';
        $stmt = $conn->prepare("SELECT email, school_name FROM schools WHERE id = :id");
        $stmt->bindParam(':id', $school_id);
        $stmt->execute();
        $schoolData = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($schoolData && !empty($schoolData['email'])) {
            $to = $schoolData['email'];
            $subject = "Receipt: Subscription Purchase - ShalaHub";
            $message = "Hello " . $schoolData['school_name'] . ",\n\n";
            $message .= "Thank you for purchasing the '$plan_name' subscription plan on ShalaHub.\n\n";
            $message .= "Invoice Number: $invoiceNum\n";
            $message .= "Amount Paid: Rs. " . number_format($amount, 2) . "\n";
            $message .= "Valid Until: " . date('d M, Y', strtotime($endDate)) . "\n\n";
            $message .= "You can now enjoy the full features of your plan.\n\n";
            $message .= "Regards,\nShalaHub Team";
            
            $headers = "From: billing@shalahub.com\r\n";
            @mail($to, $subject, $message, $headers);
        }
        
        $_SESSION['success'] = "Payment successful! You are now subscribed to the $plan_name plan.";
        header("Location: index.php");
        exit;

    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Payment failed: " . $e->getMessage();
        header("Location: upgrade.php");
        exit;
    }
} else {
    header("Location: upgrade.php");
    exit;
}
?>
