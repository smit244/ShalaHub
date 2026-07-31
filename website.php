<?php
require_once __DIR__ . '/api/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$http_host = $_SERVER['HTTP_HOST'];
$host_no_port = explode(':', $http_host)[0];

$website = null;

// Find website by custom domain or subdomain
try {
    if (isset($_GET['school'])) {
        $schoolName = $_GET['school'];
        $stmt = $conn->prepare("SELECT w.*, s.school_name FROM school_websites w JOIN schools s ON w.school_id = s.id WHERE s.school_name = :sname1 OR w.subdomain = :sname2 LIMIT 1");
        $stmt->execute([':sname1' => $schoolName, ':sname2' => $schoolName]);
        $website = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $stmt = $conn->prepare("SELECT w.*, s.school_name FROM school_websites w JOIN schools s ON w.school_id = s.id WHERE w.custom_domain = :host OR w.subdomain = :sub LIMIT 1");
        // Simple extraction for subdomain, assuming format subdomain.schoolos.com
        $sub = str_replace('.schoolos.com', '', $host_no_port);
        $stmt->execute([':host' => $host_no_port, ':sub' => $sub]);
        $website = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

if (!$website) {
    die("School website not found. Please verify the URL.");
}

if ($website['status'] === 'maintenance') {
    die("This website is currently under maintenance. Please check back later.");
}

// Route mapping
$slug = $_GET['page'] ?? '';

// Find the page
if (empty($slug)) {
    $pStmt = $conn->prepare("SELECT id, title, seo_title, seo_description FROM website_pages WHERE website_id = :wid AND is_default = 1 AND status = 'published' LIMIT 1");
    $pStmt->execute([':wid' => $website['id']]);
} else {
    $pStmt = $conn->prepare("SELECT id, title, seo_title, seo_description FROM website_pages WHERE website_id = :wid AND slug = :slug AND status = 'published' LIMIT 1");
    $pStmt->execute([':wid' => $website['id'], ':slug' => $slug]);
}
$pageData = $pStmt->fetch(PDO::FETCH_ASSOC);

if (!$pageData) {
    http_response_code(404);
    die("404 - Page Not Found.");
}

// Fetch blocks
$bStmt = $conn->prepare("SELECT html_content, css_content FROM website_blocks WHERE page_id = :pid");
$bStmt->execute([':pid' => $pageData['id']]);
$blockData = $bStmt->fetch(PDO::FETCH_ASSOC);

$html = $blockData['html_content'] ?? '';
$css = $blockData['css_content'] ?? '';

// Dynamic Hydration
// 1. Teachers
if (strpos($html, 'data-dynamic-erp="teachers"') !== false) {
    $tStmt = $conn->prepare("SELECT first_name, last_name, qualifications, passport_photo FROM teachers WHERE school_id = :sid AND status = 'active'");
    $tStmt->execute([':sid' => $website['school_id']]);
    $teachers = $tStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $teachersHtml = '<div class="erp-teachers-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; padding: 20px;">';
    if(empty($teachers)) {
        $teachersHtml .= '<p style="text-align: center; width: 100%; color: #666;">No teachers listed yet.</p>';
    } else {
        foreach($teachers as $t) {
            $photo = !empty($t['passport_photo']) ? '/schoolos/uploads/teachers/' . htmlspecialchars($t['passport_photo']) : 'https://ui-avatars.com/api/?name='.urlencode($t['first_name'].' '.$t['last_name']).'&background=random';
            $teachersHtml .= '
            <div style="background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); text-align: center;">
                <img src="'.$photo.'" alt="'.htmlspecialchars($t['first_name']).'" style="width: 100%; height: 200px; object-fit: cover;">
                <div style="padding: 15px;">
                    <h3 style="margin: 0 0 5px 0; font-size: 1.2rem; color: #333;">'.htmlspecialchars($t['first_name'] . ' ' . $t['last_name']).'</h3>
                    <p style="margin: 0; color: #666; font-size: 0.9rem;">'.htmlspecialchars($t['qualifications']).'</p>
                </div>
            </div>';
        }
    }
    $teachersHtml .= '</div>';
    
    // Replace the block via regex
    $html = preg_replace('/<div[^>]*data-dynamic-erp="teachers"[^>]*>.*?<\/div>/is', $teachersHtml, $html);
}

// 2. Notices
if (strpos($html, 'data-dynamic-erp="notices"') !== false) {
    $nStmt = $conn->prepare("SELECT title, publish_date as date, description as content FROM notices WHERE school_id = :sid ORDER BY publish_date DESC LIMIT 5");
    $nStmt->execute([':sid' => $website['school_id']]);
    $notices = $nStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $noticesHtml = '<div class="erp-notices-list" style="max-width: 800px; margin: 0 auto; padding: 20px;">';
    if(empty($notices)) {
        $noticesHtml .= '<p style="text-align: center; color: #666;">No recent notices.</p>';
    } else {
        foreach($notices as $n) {
            $noticesHtml .= '
            <div style="background: #fff; border-left: 4px solid #f59e0b; padding: 15px; margin-bottom: 15px; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 0.85rem; color: #888; margin-bottom: 5px;">'.date('M d, Y', strtotime($n['date'])).'</div>
                <h4 style="margin: 0 0 10px 0; color: #333;">'.htmlspecialchars($n['title']).'</h4>
                <p style="margin: 0; color: #555; font-size: 0.95rem;">'.nl2br(htmlspecialchars($n['content'])).'</p>
            </div>';
        }
    }
    $noticesHtml .= '</div>';
    
    $html = preg_replace('/<div[^>]*data-dynamic-erp="notices"[^>]*>.*?<\/div>/is', $noticesHtml, $html);
}

// 3. Inject school_id into all forms
if (strpos($html, '<form') !== false) {
    $html = preg_replace('/(<form[^>]*>)/is', '$1<input type="hidden" name="school_id" value="'.htmlspecialchars($website['school_id']).'">', $html);
}

// Global Configs
$theme = json_decode($website['theme_colors'] ?? '{}', true) ?: ['primary' => '#4f46e5', 'secondary' => '#f43f5e', 'background' => '#ffffff'];
$header = json_decode($website['header_settings'] ?? '{}', true) ?: ['logo' => '', 'nav_links' => [['label'=>'Home', 'url'=>'/']]];
$footer = json_decode($website['footer_settings'] ?? '{}', true) ?: ['copyright' => '© ' . date('Y') . ' ' . $website['school_name']];
$seo = json_decode($website['seo_settings'] ?? '{}', true);
$analytics = json_decode($website['analytics_keys'] ?? '{}', true);

$page_title = !empty($pageData['seo_title']) ? $pageData['seo_title'] : (!empty($seo['global_title']) ? $seo['global_title'] : $website['school_name'] . ' - ' . $pageData['title']);
$page_desc = !empty($pageData['seo_description']) ? $pageData['seo_description'] : ($seo['global_description'] ?? '');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <?php if(!empty($page_desc)): ?>
    <meta name="description" content="<?php echo htmlspecialchars($page_desc); ?>">
    <?php endif; ?>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: <?php echo htmlspecialchars($theme['primary']); ?>;
            --secondary-color: <?php echo htmlspecialchars($theme['secondary']); ?>;
            --bg-color: <?php echo htmlspecialchars($theme['background']); ?>;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-color);
            color: #333;
        }
        /* Custom Header Styles */
        .site-header {
            background: #fff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 15px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .site-logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
            text-decoration: none;
            display: flex;
            align-items: center;
        }
        .site-logo img {
            max-height: 50px;
            margin-right: 15px;
        }
        .site-nav {
            display: flex;
            gap: 25px;
        }
        .site-nav a {
            text-decoration: none;
            color: #555;
            font-weight: 500;
            transition: color 0.3s;
        }
        .site-nav a:hover {
            color: var(--primary-color);
        }
        
        /* Custom Footer Styles */
        .site-footer {
            background: #1f2937;
            color: #f3f4f6;
            padding: 40px 5%;
            text-align: center;
            margin-top: 50px;
        }
        .social-links a {
            color: #9ca3af;
            margin: 0 10px;
            text-decoration: none;
            font-size: 1.2rem;
            transition: color 0.3s;
        }
        .social-links a:hover {
            color: #fff;
        }
        
        /* Builder CSS */
        <?php echo $css; ?>
    </style>
    
    <?php if(!empty($analytics['google_analytics'])): ?>
    <!-- Global site tag (gtag.js) - Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo htmlspecialchars($analytics['google_analytics']); ?>"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', '<?php echo htmlspecialchars($analytics['google_analytics']); ?>');
    </script>
    <?php endif; ?>
</head>
<body>

    <!-- Header -->
    <header class="site-header">
        <a href="/" class="site-logo">
            <?php if(!empty($header['logo'])): ?>
                <img src="<?php echo htmlspecialchars($header['logo']); ?>" alt="<?php echo htmlspecialchars($website['school_name']); ?>">
            <?php else: ?>
                <?php echo htmlspecialchars($website['school_name']); ?>
            <?php endif; ?>
        </a>
        <nav class="site-nav">
            <?php foreach($header['nav_links'] as $link): ?>
                <a href="<?php echo htmlspecialchars($link['url']); ?>"><?php echo htmlspecialchars($link['label']); ?></a>
            <?php endforeach; ?>
        </nav>
    </header>

    <!-- Main Content (from GrapesJS) -->
    <main class="site-content">
        <?php echo $html; ?>
    </main>

    <!-- Footer -->
    <footer class="site-footer">
        <div style="margin-bottom: 20px;">
            <h3 style="margin: 0 0 10px 0; color: #fff;"><?php echo htmlspecialchars($website['school_name']); ?></h3>
            <p style="color: #9ca3af; max-width: 500px; margin: 0 auto;">Empowering students to achieve excellence.</p>
        </div>
        
        <div class="social-links" style="margin-bottom: 20px;">
            <?php if(!empty($footer['facebook'])): ?>
                <a href="<?php echo htmlspecialchars($footer['facebook']); ?>" target="_blank">Facebook</a>
            <?php endif; ?>
            <?php if(!empty($footer['twitter'])): ?>
                <a href="<?php echo htmlspecialchars($footer['twitter']); ?>" target="_blank">Twitter/X</a>
            <?php endif; ?>
        </div>
        
        <div style="color: #6b7280; font-size: 0.9rem;">
            <?php echo htmlspecialchars($footer['copyright']); ?> | Powered by <a href="https://schoolos.in" style="color: var(--primary-color); text-decoration: none;">SchoolOS</a>
        </div>
    </footer>

</body>
</html>
