<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
if (!isset($_SESSION['school_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
// Database already initialized via middleware

// 1. Get the school's website ID
$stmt = $conn->prepare("SELECT id FROM school_websites WHERE school_id = :school_id");
$stmt->execute([':school_id' => $school_id]);
$website = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$website) {
    $_SESSION['error'] = "Website not found.";
    header("Location: ../pages.php");
    exit;
}

$wid = $website['id'];

// Default pages to generate
$default_pages = [
    ['title' => 'About Us', 'slug' => 'about'],
    ['title' => 'Principal Message', 'slug' => 'principal-message'],
    ['title' => 'Facilities', 'slug' => 'facilities'],
    ['title' => 'Admissions', 'slug' => 'admissions'],
    ['title' => 'Contact Us', 'slug' => 'contact']
];

$added_count = 0;

$checkStmt = $conn->prepare("SELECT id FROM website_pages WHERE website_id = :wid AND slug = :slug");
$insPage = $conn->prepare("INSERT INTO website_pages (website_id, title, slug, seo_title, seo_description, status, is_default) VALUES (:wid, :t, :sl, :st, :sd, 'published', 0)");
$insBlock = $conn->prepare("INSERT INTO website_blocks (page_id, html_content, css_content, grapesjs_data) VALUES (:pid, :h, :c, :g)");

foreach ($default_pages as $dp) {
    // Check if slug already exists
    $checkStmt->execute([':wid' => $wid, ':slug' => $dp['slug']]);
    if ($checkStmt->rowCount() == 0) {
        
        $seoTitle = $dp['title'];
        $seoDesc = "Learn more about our " . $dp['title'];
        
        // Insert Page
        $insPage->execute([
            ':wid' => $wid,
            ':t' => $dp['title'],
            ':sl' => $dp['slug'],
            ':st' => $seoTitle,
            ':sd' => $seoDesc
        ]);
        
        $pid = $conn->lastInsertId();
        
        // Setup initial basic HTML structure based on page
        $html = '<div style="padding: 100px 20px; text-align: center;"><h1 style="color:var(--primary-color);">'.$dp['title'].'</h1><p>Welcome to the '.$dp['title'].' page.</p></div>';
        
        if ($dp['slug'] === 'contact') {
            $html .= '<section style="padding: 60px 20px; max-width: 600px; margin: 0 auto;"><h2 style="text-align: center; margin-bottom: 30px;">Contact Us</h2><form action="/schoolos/website_api/submit_form.php" method="POST" style="display: flex; flex-direction: column; gap: 15px;" onsubmit="event.preventDefault(); fetch(this.action, {method: \'POST\', body: new FormData(this)}).then(r=>r.json()).then(res => { alert(res.message); if(res.status===\'success\') this.reset(); });"><input type="hidden" name="school_id" value="'.$school_id.'"><input type="text" name="name" placeholder="Your Name" required style="padding: 10px; border: 1px solid #ddd; border-radius: 4px;"><input type="email" name="email" placeholder="Your Email" required style="padding: 10px; border: 1px solid #ddd; border-radius: 4px;"><input type="text" name="phone" placeholder="Phone Number" style="padding: 10px; border: 1px solid #ddd; border-radius: 4px;"><textarea name="message" rows="4" placeholder="Your Message" required style="padding: 10px; border: 1px solid #ddd; border-radius: 4px;"></textarea><button type="submit" style="padding: 12px; background: var(--primary-color, #4f46e5); color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">Send Message</button></form></section>';
        }

        $grapesjs_data = json_encode([
            'assets' => [],
            'styles' => [],
            'pages' => [
                [
                    'frames' => [
                        [
                            'component' => $html
                        ]
                    ]
                ]
            ]
        ]);
        
        // Insert empty/placeholder block
        $insBlock->execute([
            ':pid' => $pid,
            ':h' => $html,
            ':c' => '',
            ':g' => $grapesjs_data
        ]);
        
        $added_count++;
    }
}

if ($added_count > 0) {
    $_SESSION['success'] = "Successfully generated $added_count default pages!";
} else {
    $_SESSION['success'] = "All default pages already exist.";
}

header("Location: ../pages.php");
exit;
?>
