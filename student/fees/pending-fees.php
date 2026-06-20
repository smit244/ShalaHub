<?php
$page = 'fees';
$pageTitle = 'Fees & Payments - Shalahub';
$topbarTitle = 'Fees & Payments';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../libs/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../../libs/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../../libs/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../../includes/EmailTemplate.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;

$success_msg = '';
$error_msg = '';

// Fetch student details for email
$student_email = '';
$student_name = '';
if ($conn && $student_id) {
    $stmt = $conn->prepare("SELECT email, CONCAT(first_name, ' ', last_name) as name FROM students WHERE id = :sid");
    $stmt->execute([':sid' => $student_id]);
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $student_email = $row['email'];
        $student_name = $row['name'];
    }
}

// Handle Payment Simulation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_fee'])) {
    $fee_structure_id = (int)$_POST['fee_structure_id'];
    $amount_to_pay = (float)$_POST['amount'];
    $fee_title = $_POST['fee_title'] ?? 'School Fee';
    
    if ($fee_structure_id > 0 && $amount_to_pay > 0 && $conn) {
        try {
            $receipt_no = 'REC-' . strtoupper(uniqid());
            $stmt = $conn->prepare("INSERT INTO fee_payments (student_id, fee_structure_id, amount, payment_date, payment_mode, receipt_no) 
                                    VALUES (:sid, :fid, :amount, CURDATE(), 'Online', :receipt)");
            $stmt->execute([
                ':sid' => $student_id,
                ':fid' => $fee_structure_id,
                ':amount' => $amount_to_pay,
                ':receipt' => $receipt_no
            ]);
            $payment_id = $conn->lastInsertId();
            
            // Automatically record in Income Transactions
            try {
                $catStmt = $conn->prepare("SELECT id FROM income_categories WHERE school_id = :sid AND name = 'Student Fees' LIMIT 1");
                $catStmt->execute([':sid' => $school_id]);
                $catRow = $catStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($catRow) {
                    $category_id = $catRow['id'];
                } else {
                    $insCatStmt = $conn->prepare("INSERT INTO income_categories (school_id, name) VALUES (:sid, 'Student Fees')");
                    $insCatStmt->execute([':sid' => $school_id]);
                    $category_id = $conn->lastInsertId();
                }

                $studentDescName = $student_name ? $student_name : "Student ID " . $student_id;
                
                $incStmt = $conn->prepare("INSERT INTO income_transactions 
                    (school_id, category_id, amount, date, title, description, reference_no, created_by) 
                    VALUES (:sid, :cat_id, :amt, CURDATE(), :title, :desc, :ref_no, :created_by)");
                
                $incStmt->execute([
                    ':sid' => $school_id,
                    ':cat_id' => $category_id,
                    ':amt' => $amount_to_pay,
                    ':title' => 'Fee Payment: ' . $fee_title,
                    ':desc' => 'Fee payment received from ' . $studentDescName,
                    ':ref_no' => $receipt_no,
                    ':created_by' => $student_id
                ]);
            } catch (PDOException $e) {
                // Silently continue if income logging fails, as main payment was successful
            }
            
            $success_msg = "Payment of ₹" . number_format($amount_to_pay, 2) . " successful! Receipt No: " . $receipt_no;
            
            // Send Email Confirmation
            if (!empty($student_email)) {
                try {
                    // Load SMTP config if not defined
                    if (!defined('SMTP_HOST')) {
                        require_once __DIR__ . '/../../Super admin/config/smtp.php';
                    }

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

                    $mail->setFrom(SMTP_FROM_EMAIL, 'ShalaHub Payments');
                    $mail->addAddress($student_email, $student_name);
                    $mail->isHTML(true);
                    $mail->Subject = 'Payment Receipt - ' . $receipt_no;
                    
                    $contentHtml = "<p>Thank you for your payment. Your transaction was successful.</p>";
                    $contentHtml .= "<div class=\"alert-box\" style=\"background:#f0fdf4; border-left:4px solid #22c55e; padding:15px; margin:20px 0;\">";
                    $contentHtml .= "<h3 style=\"margin-top:0; color:#166534;\">Receipt Details</h3>";
                    $contentHtml .= "<p style=\"margin:5px 0;\"><strong>Receipt No:</strong> {$receipt_no}</p>";
                    $contentHtml .= "<p style=\"margin:5px 0;\"><strong>Fee Title:</strong> {$fee_title}</p>";
                    $contentHtml .= "<p style=\"margin:5px 0;\"><strong>Amount Paid:</strong> ₹" . number_format($amount_to_pay, 2) . "</p>";
                    $contentHtml .= "<p style=\"margin:5px 0;\"><strong>Date:</strong> " . date('d F Y') . "</p>";
                    $contentHtml .= "<p style=\"margin:5px 0;\"><strong>Payment Mode:</strong> Online</p>";
                    $contentHtml .= "</div>";
                    $contentHtml .= "<p>You can also download this receipt from your Student Portal.</p>";
                    
                    $mail->Body = EmailTemplate::getTemplate($student_name, $contentHtml);
                    $mail->send();
                } catch (Exception $e) {
                    // Silently fail email sending if config is wrong
                }
            }
            
        } catch (PDOException $e) {
            $error_msg = "Payment failed due to an internal error.";
        }
    }
}

$pending_fees = [];
$paid_fees = [];
$total_pending = 0;
$total_paid = 0;

if ($conn && $student_id && $class_id) {
    try {
        // Fetch fee structures for this class
        $stmt = $conn->prepare("SELECT * FROM fee_structure WHERE class_id = :cid AND school_id = :sid AND status = 'active'");
        $stmt->execute([':cid' => $class_id, ':sid' => $school_id]);
        $structures = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch all payments made by this student for History
        $stmt2 = $conn->prepare("SELECT p.id, p.fee_structure_id, p.amount, p.payment_date, p.receipt_no, f.title 
                                 FROM fee_payments p 
                                 JOIN fee_structure f ON p.fee_structure_id = f.id 
                                 WHERE p.student_id = :sid 
                                 ORDER BY p.payment_date DESC, p.id DESC");
        $stmt2->execute([':sid' => $student_id]);
        $payment_history = $stmt2->fetchAll(PDO::FETCH_ASSOC);

        // Group by fee_structure_id just for calculating due amounts
        $payments_grouped = [];
        foreach ($payment_history as $ph) {
            $fid = $ph['fee_structure_id'];
            if (!isset($payments_grouped[$fid])) {
                $payments_grouped[$fid] = 0;
            }
            $payments_grouped[$fid] += (float)$ph['amount'];
            $total_paid += (float)$ph['amount'];
        }

        foreach ($structures as $fee) {
            $fid = $fee['id'];
            $required_amount = (float)$fee['amount'];
            $paid_amount = $payments_grouped[$fid] ?? 0;
            $due_amount = $required_amount - $paid_amount;

            $item = [
                'id' => $fid,
                'title' => $fee['title'],
                'description' => $fee['description'],
                'required' => $required_amount,
                'paid' => $paid_amount,
                'due' => max(0, $due_amount)
            ];

            if ($due_amount > 0) {
                $pending_fees[] = $item;
                $total_pending += $due_amount;
            }
        }
    } catch (PDOException $e) {}
}

?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 md:p-8">
    <div class="max-w-5xl mx-auto fade-up">
        
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-gray-900">Fees & Payments</h1>
            <p class="text-sm text-gray-500 mt-1">View your pending fees and payment history.</p>
        </div>

        <?php if ($success_msg): ?>
            <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-check text-emerald-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo htmlspecialchars($success_msg); ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error_msg): ?>
            <div class="bg-rose-50 border border-rose-100 text-rose-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-exclamation text-rose-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo htmlspecialchars($error_msg); ?></span>
            </div>
        <?php endif; ?>

        <!-- KPI Row -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-8">
            <div class="bg-white rounded-2xl shadow-sm border border-rose-100 p-6 flex items-center">
                <div class="w-14 h-14 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 text-2xl mr-4 flex-shrink-0">
                    <i class="fa-solid fa-indian-rupee-sign"></i>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Pending Dues</p>
                    <h3 class="text-3xl font-extrabold text-gray-900 mt-1">₹<?php echo number_format($total_pending, 2); ?></h3>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-emerald-100 p-6 flex items-center">
                <div class="w-14 h-14 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 text-2xl mr-4 flex-shrink-0">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Amount Paid</p>
                    <h3 class="text-3xl font-extrabold text-gray-900 mt-1">₹<?php echo number_format($total_paid, 2); ?></h3>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Pending Fees -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col h-full">
                <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center shrink-0">
                    <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-triangle-exclamation text-rose-500 mr-2"></i> Pending Fees to Pay</h3>
                    <span class="px-3 py-1 bg-rose-50 rounded-lg text-xs font-bold text-rose-600"><?php echo count($pending_fees); ?> Dues</span>
                </div>
                <div class="p-6 flex-1">
                    <?php if (empty($pending_fees)): ?>
                        <div class="text-center py-10">
                            <div class="w-16 h-16 bg-emerald-50 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fa-solid fa-check text-2xl text-emerald-500"></i>
                            </div>
                            <h4 class="text-lg font-bold text-gray-900">All Clear!</h4>
                            <p class="text-sm text-gray-500 mt-1">You have no pending fees at the moment.</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($pending_fees as $fee): ?>
                            <div class="p-4 border border-rose-100 rounded-xl bg-white shadow-sm hover:shadow-md transition-shadow">
                                <div class="flex justify-between items-start mb-3">
                                    <div>
                                        <h4 class="font-bold text-gray-900"><?php echo htmlspecialchars($fee['title']); ?></h4>
                                        <p class="text-xs text-gray-500 mt-0.5"><?php echo htmlspecialchars($fee['description']); ?></p>
                                    </div>
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-rose-50 text-rose-600 border border-rose-100">Pending</span>
                                </div>
                                <div class="flex justify-between items-end mt-4 pt-4 border-t border-gray-50">
                                    <div>
                                        <p class="text-[10px] uppercase font-bold text-gray-400 tracking-wider">Due Amount</p>
                                        <p class="text-xl font-bold text-gray-900">₹<?php echo number_format($fee['due'], 2); ?></p>
                                    </div>
                                    <form method="POST" action="" onsubmit="return confirm('Proceed to simulate payment of ₹<?php echo $fee['due']; ?>?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                        <input type="hidden" name="fee_structure_id" value="<?php echo $fee['id']; ?>">
                                        <input type="hidden" name="amount" value="<?php echo $fee['due']; ?>">
                                        <input type="hidden" name="fee_title" value="<?php echo htmlspecialchars($fee['title']); ?>">
                                        <button type="submit" name="pay_fee" class="bg-indigo-600 text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-indigo-700 shadow-sm transition-colors flex items-center">
                                            <i class="fa-regular fa-credit-card mr-2"></i> Pay Now
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Paid Fees History -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col h-full">
                <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center shrink-0">
                    <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-clock-rotate-left text-indigo-500 mr-2"></i> Payment History</h3>
                </div>
                <div class="overflow-y-auto flex-1 p-0">
                    <div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
                        <thead class="sticky top-0 bg-white shadow-sm z-10">
                            <tr class="border-b border-gray-100 text-[11px] uppercase tracking-wider text-gray-400 font-bold">
                                <th class="p-4 pl-6">Fee Name</th>
                                <th class="p-4 text-right pr-6">Amount Paid</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if(empty($payment_history)): ?>
                                <tr>
                                    <td colspan="2" class="p-8 text-center text-gray-400">
                                        <div class="w-12 h-12 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-3">
                                            <i class="fa-solid fa-file-invoice text-xl text-gray-300"></i>
                                        </div>
                                        <p class="text-sm">No payment history found.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($payment_history as $ph): ?>
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="p-4 pl-6">
                                        <p class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($ph['title']); ?></p>
                                        <div class="flex items-center gap-2 mt-0.5">
                                            <p class="text-[11px] text-gray-500 font-mono"><?php echo htmlspecialchars($ph['receipt_no']); ?></p>
                                            <span class="text-[10px] text-gray-300">•</span>
                                            <p class="text-[11px] text-gray-500"><?php echo date('d M Y', strtotime($ph['payment_date'])); ?></p>
                                        </div>
                                    </td>
                                    <td class="p-4 text-right pr-6">
                                        <span class="font-bold text-gray-900 block mb-1">₹<?php echo number_format($ph['amount'], 2); ?></span>
                                        <a href="receipts.php?id=<?php echo $ph['id']; ?>" target="_blank" class="text-[10px] uppercase tracking-wider font-bold text-indigo-500 hover:text-indigo-700 transition-colors">
                                            <i class="fa-solid fa-download mr-1"></i> Receipt
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
</div>
                </div>
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


