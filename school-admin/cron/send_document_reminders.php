<?php
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../Super admin/config/smtp.php';

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    die("Database connection failed.\n");
}

$today = date('Y-m-d');
echo "Running Document Reminders for: {$today}\n";

try {
    $stmt = $conn->query("
        SELECT id, school_id, first_name, last_name, email, parent_mobile, 
               doc_passport_delayed, doc_passport_date, doc_passport,
               doc_aadhar_delayed, doc_aadhar_date, doc_aadhar,
               doc_lc_delayed, doc_lc_date, doc_lc,
               doc_birth_delayed, doc_birth_date, doc_birth
        FROM students 
        WHERE status = 'active'
    ");
    
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $reminders_sent = 0;

    foreach ($students as $student) {
        $pending_docs = [];
        
        // Check Passport
        if ($student['doc_passport_delayed'] == 1 && empty($student['doc_passport']) && $student['doc_passport_date'] === $today) {
            $pending_docs[] = 'Passport Size Photo';
        }
        // Check Aadhar
        if ($student['doc_aadhar_delayed'] == 1 && empty($student['doc_aadhar']) && $student['doc_aadhar_date'] === $today) {
            $pending_docs[] = 'Aadhar Card';
        }
        // Check LC
        if ($student['doc_lc_delayed'] == 1 && empty($student['doc_lc']) && $student['doc_lc_date'] === $today) {
            $pending_docs[] = 'Leaving Certificate (LC)';
        }
        // Check Birth Cert
        if ($student['doc_birth_delayed'] == 1 && empty($student['doc_birth']) && $student['doc_birth_date'] === $today) {
            $pending_docs[] = 'Birth Certificate';
        }
        
        if (!empty($pending_docs)) {
            $student_name = $student['first_name'] . ' ' . $student['last_name'];
            $docs_list = implode(', ', $pending_docs);
            
            $subject = "Reminder: Pending Documents Submission";
            $message = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #e5e7eb; padding: 20px;'>
                <h2 style='color: #dc2626;'>Document Submission Reminder</h2>
                <p>Dear Parent/Guardian of <strong>{$student_name}</strong>,</p>
                <p>This is an automated reminder that the following mandatory documents are due for submission today ({$today}):</p>
                <ul>
                    <li><strong>{$docs_list}</strong></li>
                </ul>
                <p>Please submit these documents to the school office as soon as possible.</p>
                <p>Thank you,<br>ShalaHub ERP</p>
            </div>";
            
            // Send Email
            if (!empty($student['email'])) {
                if (sendEmail($student['email'], $subject, $message)) {
                    echo "Email sent to {$student['email']} for {$student_name}.\n";
                    $reminders_sent++;
                }
            }
            
            // For WhatsApp, we log it since automated WhatsApp API is not present.
            // In a real automated setup, an API call to Twilio or similar would be placed here.
            $phone = preg_replace('/[^0-9]/', '', $student['parent_mobile']);
            if (!empty($phone)) {
                if (strlen($phone) === 10) $phone = '91' . $phone;
                $wa_msg = "Reminder: Dear Parent of {$student_name}, please submit the following pending documents today: {$docs_list}. Thank you.";
                
                // Logging WhatsApp reminder attempt
                $log_stmt = $conn->prepare("INSERT INTO whatsapp_logs (school_id, message, sent_at) VALUES (:sid, :msg, NOW())");
                $log_stmt->execute([':sid' => $student['school_id'], ':msg' => "[Automated Reminder -> {$phone}] " . $wa_msg]);
                echo "WhatsApp reminder logged for {$phone}.\n";
            }
        }
    }
    
    echo "Done. Total reminders sent: {$reminders_sent}\n";

} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage() . "\n";
}
