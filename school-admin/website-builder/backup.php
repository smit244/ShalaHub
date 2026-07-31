<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
if (!isset($_SESSION['school_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
// $conn is already initialized via security.php / saas_middleware.php

$pageTitle = 'Backup & Restore - Website Builder';
$page = 'website-builder';
$topbarTitle = 'Backup & Restore';
$breadcrumbs = [
    ['name' => 'Website', 'url' => 'index.php'],
    ['name' => 'Backup', 'url' => '']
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

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                
                <!-- Export Section -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-[var(--border-color)] overflow-hidden">
                    <div class="px-6 py-4 border-b border-[var(--border-color)] bg-slate-50 dark:bg-slate-900/50">
                        <h4 class="font-bold text-[var(--text-main)]"><i class="fa-solid fa-download text-blue-500 mr-2"></i> Export Backup</h4>
                    </div>
                    <div class="p-6">
                        <p class="text-[var(--text-muted)] text-sm mb-6">Download a complete backup of your website including all pages, designs, and settings. Keep this file safe so you can restore your website if needed.</p>
                        <a href="api/export_website.php" class="inline-flex items-center bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-xl shadow-md transition-colors">
                            <i class="fa-solid fa-file-export mr-2"></i> Download Backup JSON
                        </a>
                    </div>
                </div>

                <!-- Import Section -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-[var(--border-color)] overflow-hidden">
                    <div class="px-6 py-4 border-b border-[var(--border-color)] bg-slate-50 dark:bg-slate-900/50">
                        <h4 class="font-bold text-[var(--text-main)]"><i class="fa-solid fa-upload text-green-500 mr-2"></i> Restore Backup</h4>
                    </div>
                    <form action="api/import_website.php" method="POST" enctype="multipart/form-data" class="p-6">
                        <p class="text-[var(--text-muted)] text-sm mb-4">Upload a previously downloaded `.json` backup file. <strong class="text-red-500">Warning:</strong> This will overwrite your current website configuration entirely.</p>
                        
                        <div class="mb-4">
                            <input type="file" name="backup_file" accept=".json" required class="block w-full text-sm text-[var(--text-muted)] file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100 dark:file:bg-slate-700 dark:file:text-slate-300">
                        </div>

                        <button type="submit" onclick="return confirm('Are you absolutely sure you want to restore this backup? ALL CURRENT WEBSITE DATA WILL BE LOST.');" class="inline-flex items-center bg-red-600 hover:bg-red-700 text-white font-semibold py-2 px-6 rounded-xl shadow-md transition-colors">
                            <i class="fa-solid fa-file-import mr-2"></i> Restore Website
                        </button>
                    </form>
                </div>

            </div>
        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
