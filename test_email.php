<?php
require_once __DIR__ . '/Super admin/config/smtp.php';

echo "Testing email sending...\n";
$result = sendEmail('ssm07.tdec@gmail.com', 'Test Email', 'This is a test email.');
if ($result) {
    echo "Email sent successfully.\n";
} else {
    echo "Email failed to send.\n";
}
