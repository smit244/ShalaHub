<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';

if (!isset($_SESSION['school_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
// $conn is already initialized via security.php / saas_middleware.php

$stmt = $conn->prepare("SELECT * FROM school_websites WHERE school_id = :school_id");
$stmt->bindParam(':school_id', $school_id);
$stmt->execute();
$website = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$website) {
    header("Location: index.php");
    exit;
}

$seo_settings = json_decode($website['seo_settings'] ?? '{}', true) ?: ['global_title' => '', 'global_description' => ''];
$analytics_keys = json_decode($website['analytics_keys'] ?? '{}', true) ?: ['google_analytics' => '', 'facebook_pixel' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $seo_settings['global_title'] = trim($_POST['global_title'] ?? '');
    $seo_settings['global_description'] = trim($_POST['global_description'] ?? '');
    
    $analytics_keys['google_analytics'] = trim($_POST['google_analytics'] ?? '');
    $analytics_keys['facebook_pixel'] = trim($_POST['facebook_pixel'] ?? '');

    $upd = $conn->prepare("UPDATE school_websites SET seo_settings = :seo, analytics_keys = :ak WHERE id = :id");
    if($upd->execute([':seo' => json_encode($seo_settings), ':ak' => json_encode($analytics_keys), ':id' => $website['id']])) {
        $_SESSION['success'] = "SEO and Analytics settings saved successfully!";
    } else {
        $_SESSION['error'] = "Failed to save settings.";
    }
    header("Location: seo.php");
    exit;
}

$pageTitle = 'SEO & Analytics - Website Builder';
$page = 'website-builder';
$topbarTitle = 'SEO & Analytics Config';
$breadcrumbs = [
    ['name' => 'Website', 'url' => 'index.php'],
    ['name' => 'SEO', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 dark:bg-slate-900 p-6">
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
            <?php if(isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                </div>
            <?php endif; ?>

            <div class="max-w-4xl bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-[var(--border-color)] overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--border-color)] bg-slate-50 dark:bg-slate-900/50">
                    <h4 class="font-bold text-[var(--text-main)]">SEO & Analytics Configuration</h4>
                </div>
                <form method="POST" action="seo.php" class="p-6 space-y-8">
                    
                    <!-- SEO Section -->
                    <div>
                        <h5 class="text-lg font-semibold text-[var(--text-main)] mb-4"><i class="fa-brands fa-google text-blue-500 mr-2"></i> Global SEO Settings</h5>
                        <p class="text-sm text-[var(--text-muted)] mb-4">These settings will apply to your entire website unless overridden on specific pages.</p>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-semibold text-[var(--text-main)] mb-1">Site Title Format</label>
                                <input type="text" name="global_title" value="<?php echo htmlspecialchars($seo_settings['global_title']); ?>" class="form-input w-full bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl px-4 py-2 text-sm" placeholder="e.g. Your School Name | Education for All">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-semibold text-[var(--text-main)] mb-1">Global Meta Description</label>
                                <textarea name="global_description" rows="3" class="form-input w-full bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl px-4 py-2 text-sm" placeholder="Write a brief description of your school for search engines..."><?php echo htmlspecialchars($seo_settings['global_description']); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Analytics Section -->
                    <div class="border-t border-[var(--border-color)] pt-8">
                        <h5 class="text-lg font-semibold text-[var(--text-main)] mb-4"><i class="fa-solid fa-chart-line text-green-500 mr-2"></i> Tracking & Analytics</h5>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-semibold text-[var(--text-main)] mb-1">Google Analytics (G-XXXXXXX)</label>
                                <input type="text" name="google_analytics" value="<?php echo htmlspecialchars($analytics_keys['google_analytics']); ?>" class="form-input w-full bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl px-4 py-2 text-sm" placeholder="e.g. G-1234567890">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-semibold text-[var(--text-main)] mb-1">Facebook Pixel ID</label>
                                <input type="text" name="facebook_pixel" value="<?php echo htmlspecialchars($analytics_keys['facebook_pixel']); ?>" class="form-input w-full bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl px-4 py-2 text-sm" placeholder="e.g. 123456789012345">
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 space-x-3 border-t border-[var(--border-color)]">
                        <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2 px-6 rounded-xl shadow-md transition-colors">
                            Save Settings
                        </button>
                    </div>
                </form>
            </div>
        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
