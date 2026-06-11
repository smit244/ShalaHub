<?php
$dir = __DIR__ . '/office-executive/certificates/';
$files = glob($dir . '*.php');

foreach ($files as $file) {
    if (in_array(basename($file), ['generate.php', 'index.php', 'send_certificate.php', 'templates.php'])) continue;

    $content = file_get_contents($file);
    
    // Check if we already added it
    if (strpos($content, "'[qr_code]' => \$qrCodeHtml") !== false) continue;

    // Find the replacements array
    $replacementsPos = strpos($content, '$replacements = [');
    if ($replacementsPos !== false) {
        $insertion = <<<EOT
// Generate QR Code and Photo HTML
\$verifyString = "certificate-" . \$student_id;
\$verifyHash = hash_hmac('sha256', \$verifyString, APP_SECRET);
\$verifyUrl = "http://" . \$_SERVER['HTTP_HOST'] . "/shalahub/verify.php?type=certificate&cert_id=" . \$student_id . "&hash=" . \$verifyHash;
\$qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode(\$verifyUrl);
\$qrCodeHtml = '<img src="' . htmlspecialchars(\$qrCodeUrl, ENT_QUOTES, 'UTF-8') . '" alt="Verify QR Code" style="width: 100px; height: 100px; mix-blend-mode: multiply;">';

\$photoPath = !empty(\$student['doc_passport']) ? "/shalahub/" . htmlspecialchars(\$student['doc_passport']) : "/shalahub/assets/images/default-avatar.png";
\$photoHtml = '<img src="' . \$photoPath . '" alt="Student Photo" style="width: 100px; height: 100px; object-fit: cover; border-radius: 4px;">';

EOT;
        
        $content = substr_replace($content, $insertion . '$replacements = [', $replacementsPos, strlen('$replacements = ['));
        
        // Add to array
        $content = preg_replace('/(\'[a-z_]+\'\s*=>\s*[^,\]]+)\s*\];/', "$1,\n    '[qr_code]' => \$qrCodeHtml,\n    '[student_photo]' => \$photoHtml\n];", $content);
        
        file_put_contents($file, $content);
        echo "Updated " . basename($file) . "\n";
    }
}
echo "Done.\n";
