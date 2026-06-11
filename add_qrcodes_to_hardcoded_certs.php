<?php
$dir = __DIR__ . '/office-executive/certificates/';
$files = ['attendance.php', 'bonafide.php', 'character.php', 'conduct.php', 'excellence.php', 'participation.php', 'scholarship.php', 'study.php'];

foreach ($files as $filename) {
    $file = $dir . $filename;
    if (!file_exists($file)) continue;

    $content = file_get_contents($file);
    
    if (strpos($content, '$qrCodeHtml') !== false) {
        echo "Skipping $filename (already has QR code)\n";
        continue;
    }
    
    $type = str_replace('.php', '', $filename);

    $phpLogic = '
// Generate QR Code
$verifyString = "' . $type . '-" . $student_id;
$verifyHash = hash_hmac("sha256", $verifyString, APP_SECRET);
$verifyUrl = "http://" . $_SERVER["HTTP_HOST"] . "/shalahub/verify.php?type=' . $type . '&student_id=" . $student_id . "&hash=" . $verifyHash;
$qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($verifyUrl);
$qrCodeHtml = \'<img src="\' . htmlspecialchars($qrCodeUrl, ENT_QUOTES, "UTF-8") . \'" alt="Verify QR Code" style="width: 80px; height: 80px; mix-blend-mode: multiply;">\';
';

    $phpEndPos = strpos($content, '?>');
    if ($phpEndPos !== false) {
        $content = substr_replace($content, $phpLogic . '?>', $phpEndPos, 2);
    }

    $bodyEndPos = strrpos($content, '</body>');
    if ($bodyEndPos !== false) {
        $htmlLogic = '
        <!-- QR Code -->
        <div class="absolute bottom-12 left-12 flex flex-col items-center">
            <?php echo $qrCodeHtml ?? ""; ?>
            <span class="text-[8px] mt-1 text-gray-500 font-sans">Scan to Verify</span>
        </div>
    </div>';
        
        $sub = substr($content, 0, $bodyEndPos);
        $lastDivPos = strrpos($sub, '</div>');
        if ($lastDivPos !== false) {
            $content = substr_replace($content, $htmlLogic, $lastDivPos, 6);
        }
    }

    file_put_contents($file, $content);
    echo "Updated $filename\n";
}
echo "Done.\n";
