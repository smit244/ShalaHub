<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
if (!isset($_SESSION['school_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
// $conn is already initialized via security.php / saas_middleware.php

$stmt = $conn->prepare("SELECT id FROM school_websites WHERE school_id = :school_id");
$stmt->bindParam(':school_id', $school_id);
$stmt->execute();
$website = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$website) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $seo_title = trim($_POST['seo_title'] ?? '');
    $seo_description = trim($_POST['seo_description'] ?? '');
    $status = $_POST['status'] ?? 'draft';

    if (empty($title) || empty($slug)) {
        $_SESSION['error'] = "Title and Slug are required.";
    } else {
        // Simple slug formatter
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $slug), '-'));

        // Check if slug exists
        $checkStmt = $conn->prepare("SELECT id FROM website_pages WHERE website_id = :website_id AND slug = :slug");
        $checkStmt->execute([':website_id' => $website['id'], ':slug' => $slug]);
        if ($checkStmt->rowCount() > 0) {
            $_SESSION['error'] = "A page with this slug already exists.";
        } else {
            $insert = $conn->prepare("INSERT INTO website_pages (website_id, title, slug, seo_title, seo_description, status) VALUES (:website_id, :title, :slug, :seo_title, :seo_description, :status)");
            if($insert->execute([
                ':website_id' => $website['id'],
                ':title' => $title,
                ':slug' => $slug,
                ':seo_title' => $seo_title,
                ':seo_description' => $seo_description,
                ':status' => $status
            ])) {
                $_SESSION['success'] = "Page created successfully. You can now design it in the builder.";
                header("Location: pages.php");
                exit;
            } else {
                $_SESSION['error'] = "Something went wrong.";
            }
        }
    }
}

$pageTitle = 'Add Page - Website Builder';
$page = 'website-builder';
$topbarTitle = 'Add New Page';
$breadcrumbs = [
    ['name' => 'Website', 'url' => 'index.php'],
    ['name' => 'Pages', 'url' => 'pages.php'],
    ['name' => 'Add', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 dark:bg-slate-900 p-6">
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
            <?php if(isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                </div>
            <?php endif; ?>

            <div class="max-w-3xl bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-[var(--border-color)] overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--border-color)] bg-slate-50 dark:bg-slate-900/50">
                    <h4 class="font-bold text-[var(--text-main)]">Page Details</h4>
                </div>
                <form method="POST" action="add-page.php" class="p-6 space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-[var(--text-main)] mb-1">Page Title <span class="text-rose-500">*</span></label>
                            <input type="text" name="title" id="pageTitleInput" class="form-input w-full bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl px-4 py-2 text-sm" placeholder="e.g., About Us" required>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-[var(--text-main)] mb-1">Slug (URL path) <span class="text-rose-500">*</span></label>
                            <input type="text" name="slug" id="pageSlugInput" class="form-input w-full bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl px-4 py-2 text-sm" placeholder="e.g., about-us" required>
                        </div>
                    </div>

                    <div class="border-t border-[var(--border-color)] pt-6">
                        <h5 class="font-semibold text-[var(--text-main)] mb-4">SEO Settings</h5>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-semibold text-[var(--text-main)] mb-1">SEO Meta Title</label>
                                <input type="text" name="seo_title" class="form-input w-full bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl px-4 py-2 text-sm" placeholder="Max 60 characters">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-[var(--text-main)] mb-1">SEO Meta Description</label>
                                <textarea name="seo_description" rows="3" class="form-input w-full bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl px-4 py-2 text-sm" placeholder="Brief summary of the page for search engines..."></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-[var(--border-color)] pt-6">
                        <div class="w-full md:w-1/2">
                            <label class="block text-sm font-semibold text-[var(--text-main)] mb-1">Status</label>
                            <select name="status" class="form-select w-full bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-xl px-4 py-2 text-sm">
                                <option value="draft">Draft (Hidden)</option>
                                <option value="published">Published (Visible)</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 space-x-3">
                        <a href="pages.php" class="bg-white text-[var(--text-main)] border border-[var(--border-color)] hover:bg-slate-50 font-semibold py-2 px-6 rounded-xl transition-colors">Cancel</a>
                        <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2 px-6 rounded-xl shadow-md transition-colors">
                            Create Page
                        </button>
                    </div>
                </form>
            </div>
        </main>
        
        <script>
            document.getElementById('pageTitleInput').addEventListener('input', function(e) {
                let slug = e.target.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)+/g, '');
                document.getElementById('pageSlugInput').value = slug;
            });
        </script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
