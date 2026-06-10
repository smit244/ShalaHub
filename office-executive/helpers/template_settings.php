<?php
function get_template_settings($pdo, $school_id, $template_id) {
    // Default settings
    $defaults = [
        'primary_color' => '#b91c1c', // Default red
        'secondary_color' => '#1f2937', // Default gray-800
        'font_family' => 'sans-serif',
        'show_logo' => 1,
        'show_watermark' => 1,
        'header_text' => '',
        'footer_text' => ''
    ];

    try {
        $stmt = $pdo->prepare("SELECT settings_json FROM school_template_settings WHERE school_id = ? AND template_id = ?");
        $stmt->execute([$school_id, $template_id]);
        $json = $stmt->fetchColumn();
        
        if ($json) {
            $saved = json_decode($json, true);
            if (is_array($saved)) {
                return array_merge($defaults, $saved);
            }
        }
    } catch (PDOException $e) {
        // Ignore error if table doesn't exist yet or other DB error
    }

    return $defaults;
}
?>
