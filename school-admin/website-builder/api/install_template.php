<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
if (!isset($_SESSION['school_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
// $conn is already initialized via security.php / saas_middleware.php

$template_id = $_POST['template_id'] ?? '';

// 1. Get the school's website ID
$stmt = $conn->prepare("SELECT id FROM school_websites WHERE school_id = :school_id");
$stmt->execute([':school_id' => $school_id]);
$website = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$website) {
    $_SESSION['error'] = "Website not found.";
    header("Location: ../templates.php");
    exit;
}

// 2. Get the default Home Page ID
$pStmt = $conn->prepare("SELECT id FROM website_pages WHERE website_id = :wid AND is_default = 1");
$pStmt->execute([':wid' => $website['id']]);
$page = $pStmt->fetch(PDO::FETCH_ASSOC);

if (!$page) {
    $_SESSION['error'] = "Home page not found. Please create one and set it as default first.";
    header("Location: ../templates.php");
    exit;
}

$page_id = $page['id'];

// 3. Define templates HTML/CSS
$html = "";
$css = "";

if ($template_id === 'modern_school') {
    $html = '
    <div class="template-wrapper">
        <section class="hero-section" style="padding: 120px 20px; text-align: center; background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%); color: white;">
            <h1 style="font-size: 3.5rem; font-weight: 800; margin-bottom: 20px;">Excellence in Education</h1>
            <p style="font-size: 1.2rem; max-width: 600px; margin: 0 auto 30px auto; opacity: 0.9;">Empowering the next generation of leaders with world-class facilities and dedicated educators.</p>
            <a href="/admissions" style="background: white; color: var(--primary-color); padding: 15px 35px; border-radius: 30px; font-weight: bold; text-decoration: none; display: inline-block;">Enroll Now</a>
        </section>
        
        <section style="padding: 60px 5%; background: #f9fafb;">
            <div data-dynamic-erp="notices" style="padding: 40px 20px; text-align: center; border: 2px dashed #f59e0b; background: #fffbeb; border-radius: 8px;">
                <h2 style="color: #f59e0b;"><i class="fa-solid fa-bullhorn"></i> Latest Notices</h2>
            </div>
        </section>

        <section style="padding: 60px 5%;">
            <h2 style="text-align: center; font-size: 2.5rem; margin-bottom: 40px; color: #111827;">Meet Our Faculty</h2>
            <div data-dynamic-erp="teachers" style="padding: 40px 20px; text-align: center; border: 2px dashed #4f46e5; background: #eef2ff; border-radius: 8px;">
                <h2 style="color: #4f46e5;"><i class="fa-solid fa-chalkboard-user"></i> Our Teachers</h2>
            </div>
        </section>
    </div>';
    $css = '* { box-sizing: border-box; } body { margin: 0; }';
} elseif ($template_id === 'international') {
    $html = '
    <div class="template-wrapper">
        <section style="padding: 150px 20px; background-image: url(\'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80\'); background-size: cover; background-position: center; position: relative;">
            <div style="position: absolute; inset: 0; background: rgba(0,0,0,0.6);"></div>
            <div style="position: relative; z-index: 1; text-align: center; color: white; max-width: 800px; margin: 0 auto;">
                <h1 style="font-size: 4rem; font-weight: 700; margin-bottom: 20px;">Global Standards, Local Values</h1>
                <p style="font-size: 1.5rem; margin-bottom: 40px;">Join our diverse community of learners from over 50 countries.</p>
                <a href="#" style="background: var(--secondary-color); color: white; padding: 15px 40px; border-radius: 4px; font-weight: bold; text-decoration: none;">Explore Campus</a>
            </div>
        </section>
    </div>';
    $css = '';
} elseif ($template_id === 'cbse') {
    $html = '
    <div class="template-wrapper">
        <section style="background: #1e3a8a; color: white; padding: 100px 20px; text-align: center;">
            <h1 style="font-size: 3rem; margin-bottom: 20px;">Excellence in Academics</h1>
            <p style="font-size: 1.2rem; max-width: 600px; margin: 0 auto;">Dedicated to holistic development and rigorous CBSE curriculum standards.</p>
        </section>
        <section style="padding: 60px 20px;">
            <div style="display: flex; justify-content: space-around; max-width: 1000px; margin: 0 auto; text-align: center;">
                <div style="padding: 20px;"><h3 style="color:#1e3a8a;">Academics</h3><p>Comprehensive curriculum from pre-primary to senior secondary.</p></div>
                <div style="padding: 20px;"><h3 style="color:#1e3a8a;">Sports</h3><p>State-of-the-art facilities for physical development.</p></div>
                <div style="padding: 20px;"><h3 style="color:#1e3a8a;">Co-curricular</h3><p>Fostering creativity through arts, music, and debate.</p></div>
            </div>
        </section>
        <section style="padding: 40px 20px; background: #f3f4f6;">
            <div data-dynamic-erp="notices" style="text-align: center; border: 2px dashed #f59e0b; padding: 20px;"><h2 style="color: #f59e0b;">Latest Notices</h2></div>
        </section>
    </div>';
    $css = '';
} elseif ($template_id === 'preschool') {
    $html = '
    <div class="template-wrapper">
        <section style="background: #fdf4ff; padding: 100px 20px; text-align: center; border-bottom: 10px dashed #f472b6;">
            <h1 style="font-size: 3.5rem; color: #db2777; font-family: \'Comic Sans MS\', cursive, sans-serif;">Welcome to Our Preschool!</h1>
            <p style="font-size: 1.5rem; color: #9d174d; margin-bottom: 30px;">Where learning is fun and every child shines.</p>
            <a href="#" style="background: #f472b6; color: white; padding: 15px 40px; border-radius: 50px; font-weight: bold; text-decoration: none; font-size: 1.2rem; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">Join the Fun</a>
        </section>
        <section style="padding: 60px 20px; text-align: center;">
            <h2 style="color: #ea580c; margin-bottom: 40px;">Our Activities</h2>
            <div style="display: flex; justify-content: center; gap: 20px; flex-wrap: wrap;">
                <div style="background: #fef08a; padding: 30px; border-radius: 20px; width: 250px;"><h3>Art & Craft</h3></div>
                <div style="background: #bbf7d0; padding: 30px; border-radius: 20px; width: 250px;"><h3>Music & Dance</h3></div>
                <div style="background: #bfdbfe; padding: 30px; border-radius: 20px; width: 250px;"><h3>Outdoor Play</h3></div>
            </div>
        </section>
    </div>';
    $css = '';
} elseif ($template_id === 'college') {
    $html = '
    <div class="template-wrapper">
        <section style="background: #111827; color: white; padding: 150px 20px; text-align: left;">
            <div style="max-width: 1000px; margin: 0 auto;">
                <h1 style="font-size: 4rem; margin-bottom: 20px; text-transform: uppercase; letter-spacing: 2px;">Shape Your Future</h1>
                <p style="font-size: 1.2rem; max-width: 500px; margin-bottom: 40px; color: #9ca3af;">Industry-aligned programs, expert faculty, and a campus built for innovation.</p>
                <a href="#" style="background: white; color: #111827; padding: 15px 30px; font-weight: bold; text-decoration: none;">Explore Programs</a>
            </div>
        </section>
        <section style="padding: 80px 20px; background: #f3f4f6;">
            <div style="max-width: 1000px; margin: 0 auto;">
                <h2 style="font-size: 2.5rem; color: #111827; margin-bottom: 30px;">Why Choose Us?</h2>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                    <div style="background: white; padding: 30px; border-left: 4px solid #3b82f6;"><h3>Top Placements</h3><p>Our alumni work at top global companies.</p></div>
                    <div style="background: white; padding: 30px; border-left: 4px solid #10b981;"><h3>Research Focus</h3><p>State-of-the-art labs and innovation centers.</p></div>
                </div>
            </div>
        </section>
    </div>';
    $css = '';
}

if (!empty($html)) {
    // Generate minimal GrapesJS data representation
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

    // Upsert into website_blocks
    $checkStmt = $conn->prepare("SELECT id FROM website_blocks WHERE page_id = :page_id");
    $checkStmt->execute([':page_id' => $page_id]);
    
    if ($checkStmt->rowCount() > 0) {
        $update = $conn->prepare("UPDATE website_blocks SET grapesjs_data = :data, html_content = :html, css_content = :css WHERE page_id = :page_id");
        $update->execute([':data' => $grapesjs_data, ':html' => $html, ':css' => $css, ':page_id' => $page_id]);
    } else {
        $insert = $conn->prepare("INSERT INTO website_blocks (page_id, grapesjs_data, html_content, css_content) VALUES (:page_id, :data, :html, :css)");
        $insert->execute([':page_id' => $page_id, ':data' => $grapesjs_data, ':html' => $html, ':css' => $css]);
    }

    $_SESSION['success'] = "Template installed successfully on your Homepage!";
} else {
    $_SESSION['error'] = "Invalid template selection.";
}

header("Location: ../templates.php");
exit;
?>
