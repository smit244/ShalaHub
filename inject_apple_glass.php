<?php
$injection = "\n    <!-- Apple Glassmorphism Premium UI Override -->\n    <link rel=\"stylesheet\" href=\"/schoolos/assets/css/apple-glass-theme.css\">\n    <script src=\"/schoolos/assets/js/apple-glass-ui.js\" defer></script>\n";

$panels = ['school-admin', 'office-executive', 'teacher', 'student', 'Super admin', 'partner'];
$files_to_check = ['d:\xammp\htdocs\SchoolOS\index.php'];

foreach ($panels as $panel) {
    $files_to_check[] = "d:\\xammp\\htdocs\\SchoolOS\\$panel\\login.php";
    $files_to_check[] = "d:\\xammp\\htdocs\\SchoolOS\\$panel\\includes\\header.php";
}

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        
        // Don't inject twice
        if (strpos($content, 'apple-glass-theme.css') !== false) {
            echo "Already injected: $file\n";
            continue;
        }
        
        // Find </head> and insert right before it
        if (preg_match('/<\/head>/i', $content, $matches, PREG_OFFSET_CAPTURE)) {
            $insert_pos = $matches[0][1];
            $content = substr_replace($content, $injection, $insert_pos, 0);
            file_put_contents($file, $content);
            echo "Successfully updated: $file\n";
        } else {
            echo "Head tag not found in: $file\n";
        }
    } else {
        echo "File not found: $file\n";
    }
}
