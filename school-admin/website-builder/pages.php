<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
if (!isset($_SESSION['school_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
// $conn is already initialized via security.php / saas_middleware.php

// Fetch website details
$stmt = $conn->prepare("SELECT id FROM school_websites WHERE school_id = :school_id");
$stmt->bindParam(':school_id', $school_id);
$stmt->execute();
$website = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$website) {
    header("Location: index.php");
    exit;
}

// Fetch pages
$pagesStmt = $conn->prepare("SELECT * FROM website_pages WHERE website_id = :website_id ORDER BY is_default DESC, created_at ASC");
$pagesStmt->bindParam(':website_id', $website['id']);
$pagesStmt->execute();
$pages = $pagesStmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Manage Pages - Website Builder';
$page = 'website-builder';
$topbarTitle = 'Manage Pages';
$breadcrumbs = [
    ['name' => 'Website', 'url' => 'index.php'],
    ['name' => 'Pages', 'url' => '']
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
                .premium-table-container {
                    background: rgba(255, 255, 255, 0.7);
                    backdrop-filter: blur(12px);
                    -webkit-backdrop-filter: blur(12px);
                    border: 1px solid rgba(255, 255, 255, 0.5);
                    box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.05);
                }
                .dark .premium-table-container {
                    background: rgba(30, 41, 59, 0.7);
                    border: 1px solid rgba(255, 255, 255, 0.05);
                    box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.2);
                }
                .btn-icon {
                    position: relative;
                    overflow: hidden;
                    transition: all 0.3s ease;
                }
                .btn-icon::before {
                    content: '';
                    position: absolute;
                    top: 50%; left: 50%; width: 0; height: 0;
                    background: currentColor;
                    opacity: 0.1;
                    border-radius: 50%;
                    transform: translate(-50%, -50%);
                    transition: width 0.3s ease, height 0.3s ease;
                }
                .btn-icon:hover::before {
                    width: 150%; height: 150%;
                }
                .btn-icon:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
                }
            </style>
            
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4 relative z-10">
                <div>
                    <h3 class="text-3xl font-extrabold text-[var(--text-main)] tracking-tight">Website Pages</h3>
                    <p class="text-[var(--text-muted)] mt-1 text-lg">Manage the pages that make up your school's website.</p>
                </div>
                <div class="flex space-x-3">
                    <form action="api/generate_default_pages.php" method="POST" onsubmit="return confirm('This will generate any missing default pages (About, Facilities, Admissions, Contact). Proceed?');">
                        <button type="submit" class="bg-indigo-600/10 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400 hover:bg-indigo-600 hover:text-white dark:hover:bg-indigo-600 font-bold py-2.5 px-5 rounded-xl transition-all shadow-sm flex items-center">
                            <i class="fa-solid fa-wand-magic-sparkles mr-2"></i> Auto-Generate
                        </button>
                    </form>
                    <a href="add-page.php" class="bg-gradient-to-r from-primary-500 to-primary-600 hover:from-primary-600 hover:to-primary-700 text-white font-bold py-2.5 px-6 rounded-xl shadow-lg shadow-primary-500/30 transition-all flex items-center transform hover:-translate-y-1">
                        <i class="fa-solid fa-plus mr-2"></i> Add New Page
                    </a>
                </div>
            </div>

            <div class="premium-table-container rounded-2xl overflow-hidden relative z-10">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/50 dark:bg-slate-900/50 border-b border-[var(--border-color)]">
                                <th class="px-6 py-5 text-[var(--text-muted)] text-xs uppercase font-extrabold tracking-wider">Page Details</th>
                                <th class="px-6 py-5 text-[var(--text-muted)] text-xs uppercase font-extrabold tracking-wider">Status</th>
                                <th class="px-6 py-5 text-[var(--text-muted)] text-xs uppercase font-extrabold tracking-wider">Last Updated</th>
                                <th class="px-6 py-5 text-[var(--text-muted)] text-xs uppercase font-extrabold tracking-wider text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--border-color)]">
                            <?php foreach ($pages as $p): ?>
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/80 transition-colors group">
                                    <td class="px-6 py-5">
                                        <div class="flex items-center">
                                            <div class="w-10 h-10 rounded-xl bg-primary-100 dark:bg-primary-900/30 text-primary-600 flex items-center justify-center mr-4">
                                                <i class="fa-solid <?php echo $p['is_default'] ? 'fa-house' : 'fa-file-lines'; ?>"></i>
                                            </div>
                                            <div>
                                                <div class="font-bold text-[var(--text-main)] text-lg flex items-center">
                                                    <?php echo htmlspecialchars($p['title']); ?>
                                                    <?php if ($p['is_default']): ?>
                                                        <span class="ml-3 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-primary-100 text-primary-800 border border-primary-200">HOME</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-sm text-[var(--text-muted)] font-medium mt-0.5">/<?php echo htmlspecialchars($p['slug']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5">
                                        <?php if ($p['status'] == 'published'): ?>
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700 border border-green-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-green-500 mr-1.5"></span> Published
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700 border border-amber-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5"></span> Draft
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-5 text-sm text-[var(--text-muted)] font-medium">
                                        <?php echo date('M d, Y', strtotime($p['updated_at'])); ?>
                                    </td>
                                    <td class="px-6 py-5 text-right">
                                        <div class="flex justify-end space-x-3 opacity-70 group-hover:opacity-100 transition-opacity">
                                            <a href="editor.php?id=<?php echo $p['id']; ?>" class="btn-icon inline-flex items-center justify-center w-9 h-9 rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400" title="Launch Builder">
                                                <i class="fa-solid fa-paintbrush"></i>
                                            </a>
                                            <a href="edit-page.php?id=<?php echo $p['id']; ?>" class="btn-icon inline-flex items-center justify-center w-9 h-9 rounded-xl bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300" title="Settings">
                                                <i class="fa-solid fa-gear"></i>
                                            </a>
                                            <?php if (!$p['is_default']): ?>
                                            <a href="delete-page.php?id=<?php echo $p['id']; ?>" onclick="return confirm('Are you sure you want to delete this page?');" class="btn-icon inline-flex items-center justify-center w-9 h-9 rounded-xl bg-red-50 text-red-600 dark:bg-red-900/30 dark:text-red-400" title="Delete">
                                                <i class="fa-solid fa-trash"></i>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
