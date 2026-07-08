<?php
$files = [
    'd:\xammp\htdocs\SchoolOS\school-admin\login.php' => 'school',
    'd:\xammp\htdocs\SchoolOS\office-executive\login.php' => 'school',
    'd:\xammp\htdocs\SchoolOS\teacher\login.php' => 'school',
    'd:\xammp\htdocs\SchoolOS\student\login.php' => 'school',
    'd:\xammp\htdocs\SchoolOS\Super admin\login.php' => 'schoolos',
    'd:\xammp\htdocs\SchoolOS\partner\login.php' => 'schoolos'
];

foreach ($files as $file => $splash_type) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        
        // Remove existing splash screen include if present
        $content = preg_replace('/<\?php\s+\$splash_type[^>]+splash_screen\.php\';\s+\?>/i', '', $content);
        
        $injection = "<?php \$splash_type = '$splash_type'; require_once \$_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/splash_screen.php'; ?>\n";
        
        // Find body tag
        if (preg_match('/<body[^>]*>/i', $content, $matches, PREG_OFFSET_CAPTURE)) {
            $insert_pos = $matches[0][1] + strlen($matches[0][0]);
            $content = substr_replace($content, "\n    " . $injection, $insert_pos, 0);
            file_put_contents($file, $content);
            echo "Updated: $file\n";
        } else {
            echo "Body tag not found in: $file\n";
        }
    } else {
        echo "File not found: $file\n";
    }
}
