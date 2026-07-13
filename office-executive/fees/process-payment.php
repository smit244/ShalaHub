<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

// Include PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer-master/src/SMTP.php';

// Check if user is logged in
if (!isset($_SESSION['office_executive_id']) || !isset($_SESSION['school_id'])) {
    header("Location: ../../index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_POST['student_id'] ?? 0;
    $amount = $_POST['amount'] ?? 0;
    $payment_mode = $_POST['payment_method'] ?? 'Cash';
    
    if (empty($student_id) || empty($amount) || $amount <= 0) {
        $_SESSION['error'] = "Invalid payment details.";
        header("Location: fee-collection.php");
        exit();
    }
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        if ($payment_mode === 'Online (Razorpay)' || $payment_mode === 'Razorpay UPI QR') {
            $school_id = $_SESSION['school_id'];
            
            // Fetch School's Razorpay Gateway Keys
            $razorpay_key = '';
            $razorpay_secret = '';
            $gateway_status = 'inactive';
            
            try {
                $stmt = $conn->prepare("SELECT api_key, api_secret, status FROM school_payment_gateways WHERE school_id = :sid AND gateway_name = 'razorpay'");
                $stmt->bindParam(':sid', $school_id);
                $stmt->execute();
                if($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $razorpay_key = $row['api_key'];
                    $razorpay_secret = $row['api_secret'];
                    $gateway_status = $row['status'];
                }
            } catch (PDOException $e) {
                $_SESSION['error'] = "Database Error: " . $e->getMessage();
                header("Location: fee-collection.php");
                exit;
            }
            
            if ($gateway_status !== 'active' || empty($razorpay_key) || empty($razorpay_secret)) {
                $_SESSION['error'] = "Online fee payment is currently disabled or not configured. Please check Payment Settings.";
                header("Location: fee-collection.php");
                exit;
            }
            
            // Create Razorpay Order
            $amount_in_paise = round($amount * 100);
            $receipt_id = "FEE-" . time() . "-" . $student_id;
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://api.razorpay.com/v1/orders');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
                'amount' => $amount_in_paise,
                'currency' => 'INR',
                'receipt' => $receipt_id,
                'payment_capture' => 1
            ]));
            curl_setopt($ch, CURLOPT_USERPWD, $razorpay_key . ':' . $razorpay_secret);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            
            $response = curl_exec($ch);
            if (curl_errno($ch)) {
                $_SESSION['error'] = "cURL Error: " . curl_error($ch);
                header("Location: fee-collection.php");
                exit;
            }
            curl_close($ch);
            
            $order_info = json_decode($response, true);
            if (isset($order_info['error'])) {
                $_SESSION['error'] = "Razorpay Error: " . $order_info['error']['description'];
                header("Location: fee-collection.php");
                exit;
            }
            
            $razorpay_order_id = $order_info['id'];
            
            // Save Pending Payment Attempt
            $_SESSION['pending_admin_fee_payment'] = [
                'student_id' => $student_id,
                'amount' => $amount,
                'razorpay_order_id' => $razorpay_order_id
            ];
            
            // Fetch Student Details for prefill
            $student_name = '';
            $student_email = '';
            $student_phone = '';
            try {
                $stuStmt = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) as name, email, phone FROM students WHERE id = :sid");
                $stuStmt->execute([':sid' => $student_id]);
                if ($stuRow = $stuStmt->fetch(PDO::FETCH_ASSOC)) {
                    $student_name = $stuRow['name'];
                    $student_email = $stuRow['email'];
                    $student_phone = $stuRow['phone'];
                }
            } catch (PDOException $e) {}
            
            $pageTitle = 'Processing Payment - SchoolOS';
            require_once __DIR__ . '/../includes/header.php';
            ?>
            <div class="min-h-screen bg-gray-50 flex flex-col items-center justify-center p-4">
                <div class="bg-white p-8 rounded-2xl shadow-xl max-w-md w-full text-center fade-up">
                    <div class="w-20 h-20 bg-blue-50 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fa-brands fa-cc-amazon-pay text-4xl text-blue-600"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">Secure Checkout</h2>
                    <p class="text-gray-500 mb-6">Collecting <strong>₹<?php echo number_format($amount, 2); ?></strong> for student <?php echo htmlspecialchars($student_name); ?>.</p>
                    <div class="flex items-center justify-center space-x-2 mb-8">
                        <div class="w-2 h-2 bg-blue-600 rounded-full animate-bounce" style="animation-delay: 0ms"></div>
                        <div class="w-2 h-2 bg-blue-600 rounded-full animate-bounce" style="animation-delay: 150ms"></div>
                        <div class="w-2 h-2 bg-blue-600 rounded-full animate-bounce" style="animation-delay: 300ms"></div>
                    </div>
                    <p class="text-sm text-gray-400">Please do not refresh this page.</p>
                    <form action="verify_fee_payment.php" method="POST" name="razorpayform" id="razorpayform">
                        <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id">
                        <input type="hidden" name="razorpay_signature"  id="razorpay_signature">
                    </form>
                </div>
            </div>
            <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
            <script>
                var options = {
                    "key": "<?php echo $razorpay_key; ?>",
                    "amount": "<?php echo $amount_in_paise; ?>",
                    "currency": "INR",
                    "name": "<?php echo addslashes($_SESSION['school_name'] ?? 'School Fees'); ?>",
                    "description": "Fee Collection",
                    "image": "https://razorpay.com/build/browser/static/razorpay-logo.5cdb58df.svg",
                    "order_id": "<?php echo $razorpay_order_id; ?>",
                    "handler": function (response){
                        document.getElementById('razorpay_payment_id').value = response.razorpay_payment_id;
                        document.getElementById('razorpay_signature').value = response.razorpay_signature;
                        document.getElementById('razorpayform').submit();
                    },
                    "prefill": {
                        "name": "<?php echo addslashes($student_name); ?>",
                        "email": "<?php echo addslashes($student_email); ?>",
                        "contact": "<?php echo addslashes($student_phone); ?>"
                    },
                    "theme": {
                        "color": "#2563eb"
                    },
                    "modal": {
                        "ondismiss": function(){
                            window.location.href = 'fee-collection.php';
                        }
                    }
                    <?php if ($payment_mode === 'Razorpay UPI QR'): ?>
                    ,
                    "config": {
                        "display": {
                            "blocks": {
                                "upi": {
                                    "name": "Pay via UPI",
                                    "instruments": [
                                        { "method": "upi" }
                                    ]
                                }
                            },
                            "sequence": ["block.upi"],
                            "preferences": {
                                "show_default_blocks": false
                            }
                        }
                    }
                    <?php endif; ?>
                };
                var rzp1 = new Razorpay(options);
                window.onload = function() {
                    rzp1.open();
                };
            </script>
            </body>
            </html>
            <?php
            exit();
        }

        try {
            $receipt_no = 'REC-' . strtoupper(uniqid());
            $payment_date = date('Y-m-d');
            
            // Validate that amount doesn't exceed due amount
            // Calculate Total Fee
            $fee_stmt = $conn->prepare("SELECT SUM(amount) FROM fee_structure WHERE school_id = :sid AND (class_id = :cid OR class_id = 0 OR class_id IS NULL) AND status = 'active'");
            
            // Get student class and school
            $stu_stmt = $conn->prepare("SELECT school_id, class_id FROM students WHERE id = :stid");
            $stu_stmt->execute([':stid' => $student_id]);
            $stu_data = $stu_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$stu_data) {
                $_SESSION['error'] = "Student not found.";
                header("Location: fee-collection.php");
                exit();
            }
            
            $fee_stmt->execute([':sid' => $stu_data['school_id'], ':cid' => $stu_data['class_id']]);
            $total_fee = $fee_stmt->fetchColumn() ?: 0;
            
            // Calculate Paid
            $paid_stmt = $conn->prepare("SELECT SUM(amount) FROM fee_payments WHERE student_id = :stid");
            $paid_stmt->execute([':stid' => $student_id]);
            $paid_amount = $paid_stmt->fetchColumn() ?: 0;
            
            $due_amount = max(0, $total_fee - $paid_amount);
            
            if ($amount > $due_amount) {
                $_SESSION['error'] = "Amount exceeds the due balance (₹" . number_format($due_amount, 2) . ").";
                header("Location: fee-collection.php");
                exit();
            }

            // Prevent duplicate payments (same student, same amount, same date, same mode)
            $dup_stmt = $conn->prepare("SELECT id FROM fee_payments WHERE student_id = :stid AND amount = :amt AND payment_date = :pdate AND payment_mode = :pmode");
            $dup_stmt->execute([
                ':stid' => $student_id,
                ':amt' => $amount,
                ':pdate' => $payment_date,
                ':pmode' => $payment_mode
            ]);
            
            if ($dup_stmt->rowCount() > 0) {
                $_SESSION['error'] = "A payment of ₹" . number_format($amount, 2) . " via " . $payment_mode . " was already recorded today for this student.";
                header("Location: fee-collection.php");
                exit();
            }

            
            // Insert Payment
            $query = "INSERT INTO fee_payments (student_id, amount, payment_date, payment_mode, receipt_no) 
                      VALUES (:student_id, :amount, :payment_date, :payment_mode, :receipt_no)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':student_id', $student_id);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':payment_date', $payment_date);
            $stmt->bindParam(':payment_mode', $payment_mode);
            $stmt->bindParam(':receipt_no', $receipt_no);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Payment of ₹" . number_format($amount, 2) . " successfully processed.";
                
                // Fetch student details for email
                $student_stmt = $conn->prepare("SELECT first_name, last_name, email FROM students WHERE id = :id");
                $student_stmt->execute([':id' => $student_id]);
                $student = $student_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($student && !empty($student['email'])) {
                    $student_name = $student['first_name'] . ' ' . $student['last_name'];
                    $student_email = $student['email'];
                    
                    // HTML Email Body
                    require_once __DIR__ . '/../../includes/EmailTemplate.php';
                    
                    $contentHtml = "<div class=\"info-box\"><p>We have successfully received your fee payment.</p></div>";
                    $contentHtml .= "<p style='font-size: 15px; color: #4b5563;'>Below are your receipt details:</p>";
                    
                    $contentHtml .= "<div class='overflow-x-auto'>
<table style='width: 100%; border-collapse: collapse; margin-top: 20px;'>
                                <tr>
                                    <td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #6b7280; font-weight: bold;'>Receipt No:</td>
                                    <td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #111827; text-align: right;'>{$receipt_no}</td>
                                </tr>
                                <tr>
                                    <td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #6b7280; font-weight: bold;'>Date:</td>
                                    <td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #111827; text-align: right;'>{$payment_date}</td>
                                </tr>
                                <tr>
                                    <td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #6b7280; font-weight: bold;'>Amount Paid:</td>
                                    <td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #111827; text-align: right; font-weight: bold;'>₹" . number_format($amount, 2) . "</td>
                                </tr>
                                <tr>
                                    <td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #6b7280; font-weight: bold;'>Payment Method:</td>
                                    <td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #111827; text-align: right;'>{$payment_mode}</td>
                                </tr>
                            </table>
</div>";
                    $contentHtml .= "<p style='margin-top: 30px; font-size: 14px; color: #6b7280; text-align: center;'>Thank you for your payment.</p>";
                    
                    $email_body = EmailTemplate::getTemplate($student_name, $contentHtml);

                    // Send Email using native PHP mail()
                    $mail = new PHPMailer(true);
                    try {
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
                        $mail->addAddress($student_email, $student_name);
                        
                        $mail->isHTML(true);
                        $mail->Subject = "Fee Payment Receipt - $receipt_no";
                        $mail->Body = $email_body;
                        
                        if ($mail->send()) {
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
                            // Email sent successfully
                            // (We don't need to append anything here, it will just work silently)
                        }
                    } catch (Exception $e) {
                        // Ignore
                    }
                }
                
                // Redirect directly to the generated receipt view page
                header("Location: view-receipt.php?id=" . $receipt_no);
                exit();
                
            } else {
                $_SESSION['error'] = "Failed to process payment.";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Database connection failed.";
    }
    
    header("Location: fee-collection.php");
    exit();
} else {
    // If accessed directly
    header("Location: fee-collection.php");
    exit();
}
?>


