<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
if (!isset($_SESSION['school_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
// $conn is already initialized via security.php / saas_middleware.php

// Fetch Website Config
$stmt = $conn->prepare("SELECT id, status, subdomain, custom_domain FROM school_websites WHERE school_id = :sid");
$stmt->execute([':sid' => $school_id]);
$website = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$website) {
    // Should have been created by middleware, but fallback
    $ins = $conn->prepare("INSERT INTO school_websites (school_id, subdomain, status) VALUES (:sid, :sub, 'draft')");
    $ins->execute([':sid' => $school_id, ':sub' => 'school' . $school_id]);
    $website = ['id' => $conn->lastInsertId(), 'status' => 'draft', 'subdomain' => 'school' . $school_id, 'custom_domain' => ''];
}

$website_id = $website['id'];

// Fetch Metrics
// 1. Total Pages
$pStmt = $conn->prepare("SELECT COUNT(*) FROM website_pages WHERE website_id = :wid");
$pStmt->execute([':wid' => $website_id]);
$totalPages = $pStmt->fetchColumn();

// 2. Published Pages
$pStmt = $conn->prepare("SELECT COUNT(*) FROM website_pages WHERE website_id = :wid AND status = 'published'");
$pStmt->execute([':wid' => $website_id]);
$publishedPages = $pStmt->fetchColumn();

// 3. Form Leads
$lStmt = $conn->prepare("SELECT COUNT(*) FROM website_leads WHERE school_id = :sid AND status = 'new'");
$lStmt->execute([':sid' => $school_id]);
$newLeads = $lStmt->fetchColumn();

// Get active domain for preview
$previewUrl = !empty($website['custom_domain']) ? 'https://' . $website['custom_domain'] : 'http://' . $website['subdomain'] . '.schoolos.com';
// Direct fallback via script
$localPreviewUrl = '/schoolos/website.php?school=' . urlencode($_SESSION['school_name'] ?? '');

$pageTitle = 'Website Builder Dashboard - SchoolOS';
$page = 'website-builder';
$topbarTitle = 'Website Overview';
$breadcrumbs = [
    ['name' => 'Website Dashboard', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <style>
            /* Custom Premium Styles for Website Builder Dashboard */
            .glass-card {
                background: rgba(255, 255, 255, 0.7);
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
                border: 1px solid rgba(255, 255, 255, 0.5);
                box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.05);
                transition: all 0.3s ease;
            }
            .dark .glass-card {
                background: rgba(30, 41, 59, 0.7);
                border: 1px solid rgba(255, 255, 255, 0.05);
                box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.2);
            }
            .glass-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 12px 40px 0 rgba(31, 38, 135, 0.1);
            }
            .dark .glass-card:hover {
                box-shadow: 0 12px 40px 0 rgba(0, 0, 0, 0.3);
            }
            
            .gradient-text {
                background: linear-gradient(135deg, var(--primary-color, #4f46e5) 0%, #ec4899 100%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
            }
            
            .action-card {
                position: relative;
                overflow: hidden;
            }
            .action-card::before {
                content: '';
                position: absolute;
                top: 0; left: 0; width: 100%; height: 100%;
                background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 100%);
                opacity: 0;
                transition: opacity 0.3s ease;
            }
            .action-card:hover::before {
                opacity: 1;
            }
            .icon-wrapper {
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }
            .action-card:hover .icon-wrapper {
                transform: scale(1.15) rotate(5deg);
            }
            
            .btn-glow {
                position: relative;
            }
            .btn-glow::after {
                content: '';
                position: absolute;
                top: -2px; left: -2px; right: -2px; bottom: -2px;
                background: linear-gradient(45deg, #4f46e5, #ec4899, #4f46e5);
                z-index: -1;
                border-radius: inherit;
                background-size: 200% 200%;
                animation: gradient-glow 3s ease infinite;
                opacity: 0.7;
            }
            @keyframes gradient-glow {
                0% { background-position: 0% 50%; }
                50% { background-position: 100% 50%; }
                100% { background-position: 0% 50%; }
            }
        </style>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 dark:bg-slate-900 p-6 relative">
            <!-- Decorative background elements -->
            <div class="absolute top-[-10%] left-[-10%] w-[40%] h-[40%] rounded-full bg-primary-400/10 dark:bg-primary-600/10 blur-[100px] pointer-events-none"></div>
            <div class="absolute bottom-[-10%] right-[-10%] w-[40%] h-[40%] rounded-full bg-pink-400/10 dark:bg-pink-600/10 blur-[100px] pointer-events-none"></div>

            <div class="relative z-10">
                <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
                
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-10 gap-6">
                    <div>
                        <h2 class="text-4xl font-extrabold text-slate-900 dark:text-white tracking-tight">Website <span class="gradient-text">Overview</span></h2>
                        <p class="text-slate-600 dark:text-slate-400 mt-2 text-lg">Manage your school's beautiful online presence.</p>
                    </div>
                    <div class="flex space-x-4">
                        <a href="<?php echo htmlspecialchars($localPreviewUrl); ?>" target="_blank" class="glass-card text-slate-900 dark:text-white font-semibold py-2.5 px-5 rounded-xl inline-flex items-center group">
                            <i class="fa-solid fa-external-link-alt mr-2 text-slate-400 group-hover:text-primary-500 transition-colors"></i> View Website
                        </a>
                        <a href="pages.php" class="relative bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 px-6 rounded-xl shadow-lg shadow-primary-500/30 transition-all inline-flex items-center transform hover:-translate-y-1">
                            <i class="fa-solid fa-pen-to-square mr-2"></i> Edit Pages
                        </a>
                    </div>
                </div>

                <!-- Metrics Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
                    
                    <!-- Status -->
                    <div class="glass-card rounded-2xl p-6 relative overflow-hidden group">
                        <div class="absolute right-[-10px] top-[-10px] w-24 h-24 rounded-full <?php echo $website['status']==='published'?'bg-green-500/10':'bg-yellow-500/10'; ?> blur-xl transition-transform group-hover:scale-150"></div>
                        <div class="flex items-center justify-between mb-4 relative z-10">
                            <h3 class="text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-widest">Status</h3>
                            <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm <?php echo $website['status']==='published'?'bg-green-100 text-green-600 dark:bg-green-900/40':'bg-yellow-100 text-yellow-600 dark:bg-yellow-900/40'; ?>">
                                <i class="fa-solid <?php echo $website['status']==='published'?'fa-globe':'fa-wrench'; ?> text-xl"></i>
                            </div>
                        </div>
                        <div class="text-3xl font-black text-slate-900 dark:text-white capitalize relative z-10 tracking-tight">
                            <?php echo htmlspecialchars($website['status']); ?>
                        </div>
                        <p class="text-sm text-slate-600 dark:text-slate-400 mt-2 relative z-10 font-medium"><a href="publish.php" class="text-primary-600 dark:text-primary-400 hover:text-primary-700 hover:underline flex items-center">Change Settings <i class="fa-solid fa-arrow-right ml-1 text-[10px]"></i></a></p>
                    </div>

                    <!-- Pages -->
                    <div class="glass-card rounded-2xl p-6 relative overflow-hidden group">
                        <div class="absolute right-[-10px] top-[-10px] w-24 h-24 rounded-full bg-blue-500/10 blur-xl transition-transform group-hover:scale-150"></div>
                        <div class="flex items-center justify-between mb-4 relative z-10">
                            <h3 class="text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-widest">Total Pages</h3>
                            <div class="w-12 h-12 rounded-2xl bg-blue-100 dark:bg-blue-900/40 text-blue-600 flex items-center justify-center shadow-sm">
                                <i class="fa-solid fa-file-lines text-xl"></i>
                            </div>
                        </div>
                        <div class="text-3xl font-black text-slate-900 dark:text-white relative z-10 tracking-tight">
                            <?php echo $totalPages; ?>
                        </div>
                        <div class="flex items-center mt-2 relative z-10">
                            <div class="w-2 h-2 rounded-full bg-green-500 mr-2"></div>
                            <p class="text-sm text-slate-600 dark:text-slate-400 font-medium"><?php echo $publishedPages; ?> Published</p>
                        </div>
                    </div>

                    <!-- Leads -->
                    <div class="glass-card rounded-2xl p-6 relative overflow-hidden group">
                        <div class="absolute right-[-10px] top-[-10px] w-24 h-24 rounded-full bg-purple-500/10 blur-xl transition-transform group-hover:scale-150"></div>
                        <div class="flex items-center justify-between mb-4 relative z-10">
                            <h3 class="text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-widest">New Leads</h3>
                            <div class="w-12 h-12 rounded-2xl bg-purple-100 dark:bg-purple-900/40 text-purple-600 flex items-center justify-center shadow-sm">
                                <i class="fa-solid fa-inbox text-xl"></i>
                            </div>
                        </div>
                        <div class="text-3xl font-black text-slate-900 dark:text-white relative z-10 tracking-tight">
                            <?php echo $newLeads; ?>
                        </div>
                        <p class="text-sm text-slate-600 dark:text-slate-400 mt-2 relative z-10 font-medium"><a href="forms.php" class="text-purple-600 dark:text-purple-400 hover:text-purple-700 hover:underline flex items-center">View Submissions <i class="fa-solid fa-arrow-right ml-1 text-[10px]"></i></a></p>
                    </div>

                    <!-- Domain -->
                    <div class="glass-card rounded-2xl p-6 relative overflow-hidden group">
                        <div class="absolute right-[-10px] top-[-10px] w-24 h-24 rounded-full bg-indigo-500/10 blur-xl transition-transform group-hover:scale-150"></div>
                        <div class="flex items-center justify-between mb-4 relative z-10">
                            <h3 class="text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-widest">Active Domain</h3>
                            <div class="w-12 h-12 rounded-2xl bg-indigo-100 dark:bg-indigo-900/40 text-indigo-600 flex items-center justify-center shadow-sm">
                                <i class="fa-solid fa-link text-xl"></i>
                            </div>
                        </div>
                        <div class="text-xl font-black text-slate-900 dark:text-white truncate relative z-10 tracking-tight" title="<?php echo htmlspecialchars($previewUrl); ?>">
                            <?php echo !empty($website['custom_domain']) ? htmlspecialchars($website['custom_domain']) : 'SchoolOS Subdomain'; ?>
                        </div>
                        <p class="text-sm text-slate-600 dark:text-slate-400 mt-2 relative z-10 font-medium"><a href="domain.php" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 hover:underline flex items-center">Manage Domain <i class="fa-solid fa-arrow-right ml-1 text-[10px]"></i></a></p>
                    </div>

                </div>

                <!-- Quick Actions -->
                <div class="flex items-center justify-between mb-6 mt-12">
                    <h3 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">Design & Structure</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    
                    <a href="templates.php" class="action-card glass-card rounded-2xl p-6 flex flex-col items-start cursor-pointer border-transparent hover:border-primary-500/50">
                        <div class="icon-wrapper w-14 h-14 rounded-2xl bg-gradient-to-br from-primary-400 to-primary-600 text-white flex items-center justify-center shadow-lg shadow-primary-500/30 mb-5">
                            <i class="fa-solid fa-wand-magic-sparkles text-2xl"></i>
                        </div>
                        <h4 class="text-xl font-bold text-slate-900 dark:text-white mb-2 tracking-tight">Install Template</h4>
                        <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed">Instantly transform your entire website with a stunning, professionally designed pre-built layout.</p>
                        <div class="mt-4 text-primary-600 dark:text-primary-400 text-sm font-bold flex items-center opacity-0 group-hover:opacity-100 transition-opacity">
                            Explore Templates <i class="fa-solid fa-arrow-right ml-2 text-[10px]"></i>
                        </div>
                    </a>

                    <a href="theme.php" class="action-card glass-card rounded-2xl p-6 flex flex-col items-start cursor-pointer border-transparent hover:border-pink-500/50">
                        <div class="icon-wrapper w-14 h-14 rounded-2xl bg-gradient-to-br from-pink-400 to-pink-600 text-white flex items-center justify-center shadow-lg shadow-pink-500/30 mb-5">
                            <i class="fa-solid fa-palette text-2xl"></i>
                        </div>
                        <h4 class="text-xl font-bold text-slate-900 dark:text-white mb-2 tracking-tight">Customize Theme</h4>
                        <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed">Personalize your brand by choosing primary colors, typography, and site-wide styling rules.</p>
                        <div class="mt-4 text-pink-600 dark:text-pink-400 text-sm font-bold flex items-center opacity-0 group-hover:opacity-100 transition-opacity">
                            Edit Theme <i class="fa-solid fa-arrow-right ml-2 text-[10px]"></i>
                        </div>
                    </a>

                    <a href="header-footer.php" class="action-card glass-card rounded-2xl p-6 flex flex-col items-start cursor-pointer border-transparent hover:border-orange-500/50">
                        <div class="icon-wrapper w-14 h-14 rounded-2xl bg-gradient-to-br from-orange-400 to-orange-600 text-white flex items-center justify-center shadow-lg shadow-orange-500/30 mb-5">
                            <i class="fa-solid fa-bars-staggered text-2xl"></i>
                        </div>
                        <h4 class="text-xl font-bold text-slate-900 dark:text-white mb-2 tracking-tight">Global Navigation</h4>
                        <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed">Configure your main header menu links and design your footer layout for seamless user flow.</p>
                        <div class="mt-4 text-orange-600 dark:text-orange-400 text-sm font-bold flex items-center opacity-0 group-hover:opacity-100 transition-opacity">
                            Manage Nav <i class="fa-solid fa-arrow-right ml-2 text-[10px]"></i>
                        </div>
                    </a>

                </div>
            </div>
        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
