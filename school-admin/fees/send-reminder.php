<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../Super admin/config/smtp.php';

if (!isset($_SESSION['office_executive_id']) && !isset($_SESSION['school_admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$school_id = $_SESSION['school_id'] ?? 0;
$student_id = $_GET['student_id'] ?? 0;
$class_id = $_GET['class_id'] ?? 0; // For bulk reminders
$bulk = isset($_GET['bulk']) && $_GET['bulk'] == 1;

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit;
}

$studentsToRemind = [];

try {
    if ($bulk) {
        $sql = "SELECT id, first_name, last_name, email, class_id FROM students WHERE school_id = :sid AND status = 'active'";
        if ($class_id) {
            $sql .= " AND class_id = :cid";
        }
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':sid', $school_id);
        if ($class_id) {
            $stmt->bindParam(':cid', $class_id);
        }
        $stmt->execute();
        $studentsToRemind = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($student_id) {
        $stmt = $conn->prepare("SELECT id, first_name, last_name, email, class_id FROM students WHERE id = :id AND school_id = :sid AND status = 'active'");
        $stmt->execute([':id' => $student_id, ':sid' => $school_id]);
        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $studentsToRemind[] = $row;
        }
    }
    
    $sentCount = 0;
    
    foreach ($studentsToRemind as $student) {
        $s_id = $student['id'];
        $c_id = $student['class_id'];
        
        // Calculate Total Fee
        $fee_stmt = $conn->prepare("SELECT SUM(amount) FROM fee_structure WHERE school_id = :sid AND (class_id = :cid OR class_id = 0 OR class_id IS NULL) AND status = 'active'");
        $fee_stmt->execute([':sid' => $school_id, ':cid' => $c_id]);
        $total_fee = $fee_stmt->fetchColumn() ?: 0;
        
        // Calculate Paid
        $paid_stmt = $conn->prepare("SELECT SUM(amount) FROM fee_payments WHERE student_id = :stid");
        $paid_stmt->execute([':stid' => $s_id]);
        $paid_amount = $paid_stmt->fetchColumn() ?: 0;
        
        $due_amount = max(0, $total_fee - $paid_amount);
        
        if ($due_amount > 0 && !empty($student['email'])) {
            $subject = "Fee Payment Reminder - ShalaHub";
            $paymentLink = "http://" . $_SERVER['HTTP_HOST'] . "/shalahub/student/login.php"; // Pointing them to login to pay
            
            $emailBody = "
            <!DOCTYPE html>
            <html>
            <head>
                <style>
                    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; background-color: #f9fafb; margin: 0; padding: 20px; }
                    .email-container { max-width: 600px; margin: 0 auto; background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
                    .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #f3f4f6; padding-bottom: 20px; }
                    .header h1 { margin: 0; color: #ef4444; font-size: 24px; font-weight: bold; }
                    .content p { font-size: 16px; margin-bottom: 15px; }
                    .details-box { background: #fef2f2; padding: 20px; border-radius: 8px; border: 1px solid #fecaca; margin: 25px 0; text-align: center; }
                    .details-box h2 { color: #b91c1c; margin: 0 0 10px 0; font-size: 28px; }
                    .details-box p { color: #991b1b; margin: 0; font-weight: bold; }
                    .btn { display: inline-block; background-color: #ef4444; color: #ffffff !important; text-decoration: none; padding: 14px 32px; border-radius: 8px; font-weight: bold; font-size: 16px; margin-top: 20px; }
                    .btn:hover { background-color: #dc2626; }
                </style>
            </head>
            <body>
                <div class='email-container'>
                    <div class='header'>
                        <h1>Fee Reminder</h1>
                    </div>
                    <div class='content'>
                        <p>Dear <strong>{$student['first_name']} {$student['last_name']}</strong>,</p>
                        <p>This is a gentle reminder that you have pending fee payments for your current academic session.</p>
                        
                        <div class='details-box'>
                            <p>Total Pending Dues</p>
                            <h2>₹" . number_format($due_amount, 2) . "</h2>
                        </div>
                        
                        <p style='text-align: center;'>Please clear your dues as soon as possible to avoid any late fees or interruptions.</p>
                        
                        <div style='text-align: center;'>
                            <a href='{$paymentLink}' class='btn'>Login to Student Portal to Pay</a>
                        </div>
                        
                        <p style='margin-top: 30px; font-size: 14px; color: #6b7280;'>If you have already made this payment, please ignore this email or contact the administration office.</p>
                    </div>
                </div>
            </body>
            </html>
            ";
            
            if (sendEmail($student['email'], $subject, $emailBody)) {
                $sentCount++;
            }
        }
    }
    
    if ($bulk) {
        if ($sentCount > 0) {
            echo json_encode(['success' => true, 'message' => "Successfully sent $sentCount reminder(s)."]);
        } else {
            echo json_encode(['success' => false, 'message' => "No emails sent. Either no students have dues, or missing email addresses."]);
        }
    } else {
        if ($sentCount > 0) {
            echo json_encode(['success' => true, 'message' => "Reminder sent successfully!"]);
        } else {
            echo json_encode(['success' => false, 'message' => "Could not send reminder. Check if student has an email address and pending dues."]);
        }
    }
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => "Database error: " . $e->getMessage()]);
}
