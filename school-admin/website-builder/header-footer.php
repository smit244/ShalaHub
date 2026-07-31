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

$header_settings = json_decode($website['header_settings'] ?? '{}', true) ?: ['logo' => '', 'nav_links' => []];
$footer_settings = json_decode($website['footer_settings'] ?? '{}', true) ?: ['copyright' => '© ' . date('Y') . ' School Name', 'facebook' => '', 'twitter' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $header_settings['logo'] = trim($_POST['logo'] ?? '');
    
    // Save nav links manually for MVP
    $nav_links = [];
    if (!empty($_POST['nav_label']) && is_array($_POST['nav_label'])) {
        foreach ($_POST['nav_label'] as $i => $label) {
            $url = $_POST['nav_url'][$i] ?? '';
            if (!empty($label)) {
                $nav_links[] = ['label' => trim($label), 'url' => trim($url)];
            }
        }
    }
    $header_settings['nav_links'] = $nav_links;
    
    $footer_settings['copyright'] = trim($_POST['copyright'] ?? '');
    $footer_settings['facebook'] = trim($_POST['facebook'] ?? '');
    $footer_settings['twitter'] = trim($_POST['twitter'] ?? '');

    $upd = $conn->prepare("UPDATE school_websites SET header_settings = :h, footer_settings = :f WHERE id = :id");
    if($upd->execute([':h' => json_encode($header_settings), ':f' => json_encode($footer_settings), ':id' => $website['id']])) {
        $_SESSION['success'] = "Header & Footer settings saved successfully!";
    } else {
        $_SESSION['error'] = "Failed to save settings.";
    }
    header("Location: header-footer.php");
    exit;
}

$pageTitle = 'Header / Footer - Website Builder';
$page = 'website-builder';
$topbarTitle = 'Header & Footer Config';
$breadcrumbs = [
    ['name' => 'Website', 'url' => 'index.php'],
    ['name' => 'Header / Footer', 'url' => '']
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
                    <h4 class="font-bold text-[var(--text-main)]">Header & Footer Configuration</h4>
                </div>
                <form method="POST" action="header-footer.php" class="p-6 space-y-8">
                    
                    <!-- Header Section -->
                    <div>
                        <h5 class="text-lg font-semibold text-[var(--text-main)] mb-4"><i class="fa-solid fa-heading text-primary-500 mr-2"></i> Header Settings</h5>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-semibold text-[var(--text-main)] mb-1">Logo URL</label>
                                <input type="url" name="logo" value="<?php echo htmlspecialchars($header_settings['logo']); ?>" class="form-input w-full bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl px-4 py-2 text-sm" placeholder="https://example.com/logo.png">
                                <p class="text-xs text-[var(--text-muted)] mt-1">Leave blank to use the school's default ERP logo.</p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-semibold text-[var(--text-main)] mb-2">Navigation Links</label>
                                <div id="nav-links-container" class="space-y-2">
                                    <?php 
                                    if(empty($header_settings['nav_links'])) {
                                        $header_settings['nav_links'] = [['label' => 'Home', 'url' => '/']];
                                    }
                                    foreach($header_settings['nav_links'] as $link): 
                                    ?>
                                    <div class="flex items-center space-x-2 nav-row">
                                        <input type="text" name="nav_label[]" value="<?php echo htmlspecialchars($link['label']); ?>" class="form-input flex-1 bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl px-4 py-2 text-sm" placeholder="Label (e.g. About Us)">
                                        <input type="text" name="nav_url[]" value="<?php echo htmlspecialchars($link['url']); ?>" class="form-input flex-1 bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl px-4 py-2 text-sm" placeholder="URL (e.g. /about-us)">
                                        <button type="button" class="text-red-500 hover:text-red-700 p-2" onclick="this.parentElement.remove()"><i class="fa-solid fa-times"></i></button>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" id="add-nav-btn" class="mt-3 text-sm font-medium text-primary-600 hover:text-primary-700">
                                    <i class="fa-solid fa-plus mr-1"></i> Add Link
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Section -->
                    <div class="border-t border-[var(--border-color)] pt-8">
                        <h5 class="text-lg font-semibold text-[var(--text-main)] mb-4"><i class="fa-solid fa-shoe-prints text-primary-500 mr-2"></i> Footer Settings</h5>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-semibold text-[var(--text-main)] mb-1">Copyright Text</label>
                                <input type="text" name="copyright" value="<?php echo htmlspecialchars($footer_settings['copyright']); ?>" class="form-input w-full bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl px-4 py-2 text-sm" placeholder="© 2026 Your School Name">
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-[var(--text-main)] mb-1">Facebook URL</label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <i class="fa-brands fa-facebook text-blue-600"></i>
                                        </div>
                                        <input type="url" name="facebook" value="<?php echo htmlspecialchars($footer_settings['facebook']); ?>" class="form-input w-full bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl pl-10 px-4 py-2 text-sm" placeholder="https://facebook.com/yourschool">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-[var(--text-main)] mb-1">Twitter/X URL</label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <i class="fa-brands fa-x-twitter text-slate-800 dark:text-slate-200"></i>
                                        </div>
                                        <input type="url" name="twitter" value="<?php echo htmlspecialchars($footer_settings['twitter']); ?>" class="form-input w-full bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl pl-10 px-4 py-2 text-sm" placeholder="https://twitter.com/yourschool">
                                    </div>
                                </div>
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

        <script>
            document.getElementById('add-nav-btn').addEventListener('click', function() {
                const container = document.getElementById('nav-links-container');
                const row = document.createElement('div');
                row.className = 'flex items-center space-x-2 nav-row mt-2';
                row.innerHTML = `
                    <input type="text" name="nav_label[]" class="form-input flex-1 bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl px-4 py-2 text-sm" placeholder="Label (e.g. About Us)">
                    <input type="text" name="nav_url[]" class="form-input flex-1 bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl px-4 py-2 text-sm" placeholder="URL (e.g. /about-us)">
                    <button type="button" class="text-red-500 hover:text-red-700 p-2" onclick="this.parentElement.remove()"><i class="fa-solid fa-times"></i></button>
                `;
                container.appendChild(row);
            });
        </script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
