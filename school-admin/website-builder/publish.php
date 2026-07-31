<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
if (!isset($_SESSION['school_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
// $conn is already initialized via security.php / saas_middleware.php

$stmt = $conn->prepare("SELECT id, status FROM school_websites WHERE school_id = :school_id");
$stmt->execute([':school_id' => $school_id]);
$website = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$website) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $status = $_POST['status'] ?? 'draft';
    if (in_array($status, ['published', 'draft', 'maintenance'])) {
        $upd = $conn->prepare("UPDATE school_websites SET status = :st WHERE id = :id");
        if($upd->execute([':st' => $status, ':id' => $website['id']])) {
            $_SESSION['success'] = "Website status updated successfully!";
            $website['status'] = $status;
        } else {
            $_SESSION['error'] = "Failed to update status.";
        }
    }
    header("Location: publish.php");
    exit;
}

$pageTitle = 'Publish Settings - Website Builder';
$page = 'website-builder';
$topbarTitle = 'Publish Settings';
$breadcrumbs = [
    ['name' => 'Website', 'url' => 'index.php'],
    ['name' => 'Publish', 'url' => '']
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

            <div class="max-w-2xl bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-[var(--border-color)] overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--border-color)] bg-slate-50 dark:bg-slate-900/50">
                    <h4 class="font-bold text-[var(--text-main)]">Website Status</h4>
                </div>
                <form method="POST" action="publish.php" class="p-6">
                    <p class="text-[var(--text-muted)] text-sm mb-6">Control whether your website is visible to the public.</p>
                    
                    <div class="space-y-4">
                        <label class="flex items-start p-4 border border-[var(--border-color)] rounded-xl cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors <?php echo $website['status']==='published'?'ring-2 ring-primary-500':''; ?>">
                            <div class="flex items-center h-5">
                                <input type="radio" name="status" value="published" class="w-4 h-4 text-primary-600 border-gray-300 focus:ring-primary-500" <?php echo $website['status']==='published'?'checked':''; ?>>
                            </div>
                            <div class="ml-3 text-sm">
                                <span class="font-medium text-[var(--text-main)] block mb-1">Published (Live)</span>
                                <span class="text-[var(--text-muted)] font-normal">Your website is visible to everyone on the internet.</span>
                            </div>
                        </label>

                        <label class="flex items-start p-4 border border-[var(--border-color)] rounded-xl cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors <?php echo $website['status']==='maintenance'?'ring-2 ring-yellow-500':''; ?>">
                            <div class="flex items-center h-5">
                                <input type="radio" name="status" value="maintenance" class="w-4 h-4 text-yellow-500 border-gray-300 focus:ring-yellow-500" <?php echo $website['status']==='maintenance'?'checked':''; ?>>
                            </div>
                            <div class="ml-3 text-sm">
                                <span class="font-medium text-[var(--text-main)] block mb-1">Maintenance Mode</span>
                                <span class="text-[var(--text-muted)] font-normal">Visitors will see a "Under Maintenance" page. Good for making large changes.</span>
                            </div>
                        </label>

                        <label class="flex items-start p-4 border border-[var(--border-color)] rounded-xl cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors <?php echo $website['status']==='draft'?'ring-2 ring-gray-500':''; ?>">
                            <div class="flex items-center h-5">
                                <input type="radio" name="status" value="draft" class="w-4 h-4 text-gray-500 border-gray-300 focus:ring-gray-500" <?php echo $website['status']==='draft'?'checked':''; ?>>
                            </div>
                            <div class="ml-3 text-sm">
                                <span class="font-medium text-[var(--text-main)] block mb-1">Draft (Offline)</span>
                                <span class="text-[var(--text-muted)] font-normal">The website is completely disabled and inaccessible.</span>
                            </div>
                        </label>
                    </div>

                    <div class="mt-6 pt-4 border-t border-[var(--border-color)] flex justify-end">
                        <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2 px-6 rounded-xl shadow-md transition-colors">
                            Update Status
                        </button>
                    </div>
                </form>
            </div>
        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
