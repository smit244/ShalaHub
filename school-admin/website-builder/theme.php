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

$theme = json_decode($website['theme_colors'], true) ?? ['primary' => '#4f46e5', 'secondary' => '#f43f5e', 'background' => '#ffffff'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $theme['primary'] = $_POST['primary'] ?? $theme['primary'];
    $theme['secondary'] = $_POST['secondary'] ?? $theme['secondary'];
    $theme['background'] = $_POST['background'] ?? $theme['background'];
    
    $json = json_encode($theme);
    $upd = $conn->prepare("UPDATE school_websites SET theme_colors = :tc WHERE id = :id");
    if($upd->execute([':tc' => $json, ':id' => $website['id']])) {
        $_SESSION['success'] = "Theme updated successfully!";
    } else {
        $_SESSION['error'] = "Failed to update theme.";
    }
    header("Location: theme.php");
    exit;
}

$pageTitle = 'Theme Settings - Website Builder';
$page = 'website-builder';
$topbarTitle = 'Theme Configuration';
$breadcrumbs = [
    ['name' => 'Website', 'url' => 'index.php'],
    ['name' => 'Theme', 'url' => '']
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

            <style>
                .theme-card {
                    background: rgba(255, 255, 255, 0.7);
                    backdrop-filter: blur(12px);
                    -webkit-backdrop-filter: blur(12px);
                    border: 1px solid rgba(255, 255, 255, 0.5);
                    box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.05);
                }
                .dark .theme-card {
                    background: rgba(30, 41, 59, 0.7);
                    border: 1px solid rgba(255, 255, 255, 0.05);
                    box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.2);
                }
                .color-picker-wrapper {
                    position: relative;
                    overflow: hidden;
                    border-radius: 12px;
                    width: 48px;
                    height: 48px;
                    border: 2px solid #e2e8f0;
                    transition: all 0.2s;
                }
                .dark .color-picker-wrapper {
                    border-color: #334155;
                }
                .color-picker-wrapper:hover {
                    transform: scale(1.05);
                    border-color: #4f46e5;
                }
                .dark .color-picker-wrapper:hover {
                    border-color: #818cf8;
                }
                .color-picker-wrapper input[type="color"] {
                    position: absolute;
                    top: -10px;
                    left: -10px;
                    width: 70px;
                    height: 70px;
                    cursor: pointer;
                    border: none;
                }
            </style>
            
            <div class="mb-8 relative z-10">
                <h2 class="text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">Theme <span class="bg-clip-text text-transparent bg-gradient-to-r from-pink-500 to-violet-500">Configuration</span></h2>
                <p class="text-slate-600 dark:text-slate-400 mt-1 text-lg">Personalize your brand by choosing primary colors and site-wide styling rules.</p>
            </div>

            <div class="max-w-2xl theme-card rounded-2xl overflow-hidden relative z-10">
                <div class="px-8 py-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/50 flex items-center">
                    <div class="w-10 h-10 rounded-xl bg-pink-100 dark:bg-pink-900/30 text-pink-600 flex items-center justify-center mr-4">
                        <i class="fa-solid fa-palette text-lg"></i>
                    </div>
                    <h4 class="font-bold text-xl text-slate-900 dark:text-white tracking-tight">Global Theme Colors</h4>
                </div>
                <form method="POST" action="theme.php" class="p-8 space-y-8">
                    <div class="space-y-6">
                        <div class="group">
                            <label class="block text-sm font-bold text-slate-900 dark:text-white mb-2 tracking-wide uppercase">Primary Color</label>
                            <div class="flex items-center space-x-4">
                                <div class="color-picker-wrapper shadow-sm">
                                    <input type="color" name="primary" value="<?php echo htmlspecialchars($theme['primary']); ?>" onchange="document.getElementById('primary-hex').value = this.value">
                                </div>
                                <input type="text" id="primary-hex" value="<?php echo htmlspecialchars($theme['primary']); ?>" class="form-input bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-sm font-mono tracking-wider focus:ring-2 focus:ring-pink-500 focus:border-pink-500 transition-all w-32 uppercase" readonly>
                                <span class="text-sm text-slate-600 dark:text-slate-400 ml-2">Used for primary buttons, highlights, and links.</span>
                            </div>
                        </div>
                        <div class="group">
                            <label class="block text-sm font-bold text-slate-900 dark:text-white mb-2 tracking-wide uppercase">Secondary Color</label>
                            <div class="flex items-center space-x-4">
                                <div class="color-picker-wrapper shadow-sm">
                                    <input type="color" name="secondary" value="<?php echo htmlspecialchars($theme['secondary']); ?>" onchange="document.getElementById('secondary-hex').value = this.value">
                                </div>
                                <input type="text" id="secondary-hex" value="<?php echo htmlspecialchars($theme['secondary']); ?>" class="form-input bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-sm font-mono tracking-wider focus:ring-2 focus:ring-violet-500 focus:border-violet-500 transition-all w-32 uppercase" readonly>
                                <span class="text-sm text-slate-600 dark:text-slate-400 ml-2">Used for secondary accents and badges.</span>
                            </div>
                        </div>
                        <div class="group">
                            <label class="block text-sm font-bold text-slate-900 dark:text-white mb-2 tracking-wide uppercase">Background Color</label>
                            <div class="flex items-center space-x-4">
                                <div class="color-picker-wrapper shadow-sm">
                                    <input type="color" name="background" value="<?php echo htmlspecialchars($theme['background']); ?>" onchange="document.getElementById('bg-hex').value = this.value">
                                </div>
                                <input type="text" id="bg-hex" value="<?php echo htmlspecialchars($theme['background']); ?>" class="form-input bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-sm font-mono tracking-wider focus:ring-2 focus:ring-slate-500 focus:border-slate-500 transition-all w-32 uppercase" readonly>
                                <span class="text-sm text-slate-600 dark:text-slate-400 ml-2">The default background color for all pages.</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-6 space-x-3 border-t border-slate-200 dark:border-slate-700">
                        <button type="submit" class="bg-gradient-to-r from-pink-500 to-violet-500 hover:from-pink-600 hover:to-violet-600 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-pink-500/30 transition-all flex items-center transform hover:-translate-y-1">
                            <i class="fa-solid fa-check mr-2"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
