<?php
$files = [
    'd:\xammp\htdocs\SchoolOS\office-executive\attendance\student-attendance.php',
    'd:\xammp\htdocs\SchoolOS\office-executive\fees\process-payment.php',
    'd:\xammp\htdocs\SchoolOS\office-executive\fees\verify_fee_payment.php',
    'd:\xammp\htdocs\SchoolOS\school-admin\fees\process-payment.php',
    'd:\xammp\htdocs\SchoolOS\school-admin\fees\verify_fee_payment.php',
    'd:\xammp\htdocs\SchoolOS\school-admin\helpers\send_exam_timetable.php',
    'd:\xammp\htdocs\SchoolOS\school-admin\helpers\send_result_email.php',
    'd:\xammp\htdocs\SchoolOS\school-admin\office-executives\create.php',
    'd:\xammp\htdocs\SchoolOS\school-admin\subscription\verify_payment.php',
    'd:\xammp\htdocs\SchoolOS\forgot-password.php'
];

$replacement = "if (!function_exists('createNotificationFromEmail')) {\n    \$smtp_path = \$_SERVER['DOCUMENT_ROOT'] . '/schoolos/Super admin/config/smtp.php';\n    if (file_exists(\$smtp_path)) require_once \$smtp_path;\n}\n";

foreach ($files as $file) {
    $content = file_get_contents($file);
    if (strpos($content, 'config/smtp.php') !== false) {
        echo "Already patched: $file\n";
        continue;
    }

    $lines = explode("\n", $content);
    $newLines = [];
    $patched = false;

    foreach ($lines as $line) {
        if (strpos($line, "if (function_exists('createNotificationFromEmail')) {") !== false) {
            $indent = substr($line, 0, strpos($line, "if"));
            $rep = str_replace("\n", "\n" . $indent, $replacement);
            $rep = rtrim($rep);
            $newLines[] = $indent . $rep;
            $newLines[] = $line;
            $patched = true;
        } else {
            $newLines[] = $line;
        }
    }

    if ($patched) {
        file_put_contents($file, implode("\n", $newLines));
        echo "Patched: $file\n";
    }
}
