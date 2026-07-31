<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
if (!isset($_SESSION['school_id'])) {
    header("Location: ../login.php");
    exit;
}

$pageTitle = 'Website Templates - Website Builder';
$page = 'website-builder';
$topbarTitle = 'Install Templates';
$breadcrumbs = [
    ['name' => 'Website', 'url' => 'index.php'],
    ['name' => 'Templates', 'url' => '']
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

            <div class="mb-6">
                <h3 class="text-2xl font-bold text-[var(--text-main)]">Ready Templates</h3>
                <p class="text-sm text-[var(--text-muted)] mt-1">Choose a stunning design for your school and install it with one click. Warning: Installing a template will replace your current Homepage design.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                
                <!-- Template 1 -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-[var(--border-color)] overflow-hidden group">
                    <div class="h-48 bg-gradient-to-br from-indigo-500 to-purple-600 relative overflow-hidden">
                        <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity bg-black/50 backdrop-blur-sm">
                            <form action="api/install_template.php" method="POST">
                                <input type="hidden" name="template_id" value="modern_school">
                                <button type="submit" onclick="return confirm('This will overwrite your existing Homepage design. Proceed?');" class="bg-white text-indigo-600 font-bold py-2 px-6 rounded-full shadow-lg transform hover:scale-105 transition-transform">
                                    <i class="fa-solid fa-download mr-2"></i> Install
                                </button>
                            </form>
                        </div>
                        <!-- Preview Image Mockup -->
                        <div class="absolute top-4 left-4 right-4 bottom-0 bg-white rounded-t-lg shadow-2xl p-2">
                            <div class="w-full h-2 bg-slate-200 rounded mb-2 w-1/4"></div>
                            <div class="w-full h-16 bg-indigo-100 rounded mb-2 flex items-center justify-center text-indigo-300 text-xs font-bold">HERO</div>
                            <div class="grid grid-cols-3 gap-2">
                                <div class="h-10 bg-slate-100 rounded"></div>
                                <div class="h-10 bg-slate-100 rounded"></div>
                                <div class="h-10 bg-slate-100 rounded"></div>
                            </div>
                        </div>
                    </div>
                    <div class="p-5 border-t border-[var(--border-color)]">
                        <h4 class="font-bold text-[var(--text-main)] text-lg mb-1">Modern School</h4>
                        <p class="text-sm text-[var(--text-muted)]">Clean, spacious design perfect for K-12 schools. Includes dynamic Teachers and Notices blocks.</p>
                    </div>
                </div>

                <!-- Template 2 -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-[var(--border-color)] overflow-hidden group">
                    <div class="h-48 bg-gradient-to-br from-emerald-500 to-teal-600 relative overflow-hidden">
                        <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity bg-black/50 backdrop-blur-sm">
                            <form action="api/install_template.php" method="POST">
                                <input type="hidden" name="template_id" value="international">
                                <button type="submit" onclick="return confirm('This will overwrite your existing Homepage design. Proceed?');" class="bg-white text-emerald-600 font-bold py-2 px-6 rounded-full shadow-lg transform hover:scale-105 transition-transform">
                                    <i class="fa-solid fa-download mr-2"></i> Install
                                </button>
                            </form>
                        </div>
                        <div class="absolute top-4 left-4 right-4 bottom-0 bg-white rounded-t-lg shadow-2xl p-2">
                            <div class="w-full h-8 bg-emerald-100 rounded mb-2"></div>
                            <div class="w-full h-20 bg-slate-100 rounded mb-2"></div>
                            <div class="w-full h-4 bg-slate-200 rounded w-1/2 mx-auto"></div>
                        </div>
                    </div>
                    <div class="p-5 border-t border-[var(--border-color)]">
                        <h4 class="font-bold text-[var(--text-main)] text-lg mb-1">International Campus</h4>
                        <p class="text-sm text-[var(--text-muted)]">A premium, image-heavy layout suited for universities and international academies.</p>
                    </div>
                </div>

            </div>
            
                <!-- Template 3 -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-[var(--border-color)] overflow-hidden group mt-6">
                    <div class="h-48 bg-gradient-to-br from-blue-500 to-indigo-700 relative overflow-hidden">
                        <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity bg-black/50 backdrop-blur-sm">
                            <form action="api/install_template.php" method="POST">
                                <input type="hidden" name="template_id" value="cbse">
                                <button type="submit" onclick="return confirm('This will overwrite your existing Homepage design. Proceed?');" class="bg-white text-blue-600 font-bold py-2 px-6 rounded-full shadow-lg transform hover:scale-105 transition-transform">
                                    <i class="fa-solid fa-download mr-2"></i> Install
                                </button>
                            </form>
                        </div>
                        <div class="absolute top-4 left-4 right-4 bottom-0 bg-white rounded-t-lg shadow-2xl p-2">
                            <div class="w-full h-12 bg-blue-100 rounded mb-2"></div>
                            <div class="grid grid-cols-2 gap-2">
                                <div class="h-16 bg-slate-100 rounded"></div>
                                <div class="h-16 bg-slate-100 rounded"></div>
                            </div>
                        </div>
                    </div>
                    <div class="p-5 border-t border-[var(--border-color)]">
                        <h4 class="font-bold text-[var(--text-main)] text-lg mb-1">CBSE Academy</h4>
                        <p class="text-sm text-[var(--text-muted)]">A formal and structured layout designed specifically for CBSE and state board schools.</p>
                    </div>
                </div>

                <!-- Template 4 -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-[var(--border-color)] overflow-hidden group mt-6">
                    <div class="h-48 bg-gradient-to-br from-pink-400 to-orange-400 relative overflow-hidden">
                        <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity bg-black/50 backdrop-blur-sm">
                            <form action="api/install_template.php" method="POST">
                                <input type="hidden" name="template_id" value="preschool">
                                <button type="submit" onclick="return confirm('This will overwrite your existing Homepage design. Proceed?');" class="bg-white text-pink-500 font-bold py-2 px-6 rounded-full shadow-lg transform hover:scale-105 transition-transform">
                                    <i class="fa-solid fa-download mr-2"></i> Install
                                </button>
                            </form>
                        </div>
                        <div class="absolute top-4 left-4 right-4 bottom-0 bg-white rounded-t-lg shadow-2xl p-2 flex flex-col items-center justify-center">
                            <div class="w-16 h-16 bg-pink-100 rounded-full mb-2"></div>
                            <div class="w-3/4 h-4 bg-orange-100 rounded"></div>
                        </div>
                    </div>
                    <div class="p-5 border-t border-[var(--border-color)]">
                        <h4 class="font-bold text-[var(--text-main)] text-lg mb-1">Joyful Preschool</h4>
                        <p class="text-sm text-[var(--text-muted)]">Bright colors, playful shapes, and a friendly design perfect for kindergartens.</p>
                    </div>
                </div>

                <!-- Template 5 -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-[var(--border-color)] overflow-hidden group mt-6">
                    <div class="h-48 bg-gradient-to-br from-gray-700 to-black relative overflow-hidden">
                        <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity bg-black/50 backdrop-blur-sm">
                            <form action="api/install_template.php" method="POST">
                                <input type="hidden" name="template_id" value="college">
                                <button type="submit" onclick="return confirm('This will overwrite your existing Homepage design. Proceed?');" class="bg-white text-gray-800 font-bold py-2 px-6 rounded-full shadow-lg transform hover:scale-105 transition-transform">
                                    <i class="fa-solid fa-download mr-2"></i> Install
                                </button>
                            </form>
                        </div>
                        <div class="absolute top-4 left-4 right-4 bottom-0 bg-gray-100 rounded-t-lg shadow-2xl p-2 border border-gray-300">
                            <div class="w-full h-8 bg-gray-300 rounded mb-2"></div>
                            <div class="w-full h-16 bg-gray-200 rounded"></div>
                        </div>
                    </div>
                    <div class="p-5 border-t border-[var(--border-color)]">
                        <h4 class="font-bold text-[var(--text-main)] text-lg mb-1">University Prep</h4>
                        <p class="text-sm text-[var(--text-muted)]">A highly professional, corporate-style layout for colleges and coaching institutes.</p>
                    </div>
                </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
