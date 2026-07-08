<?php
require_once __DIR__ . '/Super admin/config/firebase.php';

$test_tokens = []; // It's best if you add your DB fcm_token manually here to test, or wait for the system

$title = "Firebase Test Notification";
$body = "This is a push notification sent via Firebase Cloud Messaging!";
$link = "https://" . $_SERVER['HTTP_HOST'] . "/schoolos/";

echo "Attempting to send push to tokens...\n";
if (!file_exists(FIREBASE_SERVICE_ACCOUNT_FILE)) {
    echo "ERROR: Service account JSON file is missing. Please create 'service-account.json' in 'Super admin/config/'.\n";
    exit;
}

if (!empty($test_tokens)) {
    $success = sendFirebasePush($test_tokens, $title, $body, $link);
    if ($success) {
        echo "Push attempt finished.\n";
    } else {
        echo "Push attempt failed.\n";
    }
} else {
    echo "No test tokens provided. Please add an FCM token to the script to test manually, or just use the system normally.\n";
}
?>
