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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $custom_domain = trim($_POST['custom_domain'] ?? '');
    
    // Validate domain
    if (!empty($custom_domain) && !preg_match('/^(?:[-A-Za-z0-9]+\.)+[A-Za-z]{2,6}$/', $custom_domain)) {
        $_SESSION['error'] = "Invalid domain format. Please enter a valid domain (e.g. school.com).";
    } else {
        // Check uniqueness
        $check = $conn->prepare("SELECT id FROM school_websites WHERE custom_domain = :cd AND id != :id");
        $check->execute([':cd' => $custom_domain, ':id' => $website['id']]);
        if ($check->rowCount() > 0 && !empty($custom_domain)) {
            $_SESSION['error'] = "This domain is already in use by another school.";
        } else {
            $upd = $conn->prepare("UPDATE school_websites SET custom_domain = :cd WHERE id = :id");
            if($upd->execute([':cd' => empty($custom_domain) ? null : $custom_domain, ':id' => $website['id']])) {
                $_SESSION['success'] = "Domain settings saved successfully!";
            } else {
                $_SESSION['error'] = "Failed to save domain settings.";
            }
        }
    }
    header("Location: domain.php");
    exit;
}

$pageTitle = 'Domain Settings - Website Builder';
$page = 'website-builder';
$topbarTitle = 'Domain Configuration';
$breadcrumbs = [
    ['name' => 'Website', 'url' => 'index.php'],
    ['name' => 'Domain', 'url' => '']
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

            <div class="max-w-3xl bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-[var(--border-color)] overflow-hidden mb-6">
                <div class="px-6 py-4 border-b border-[var(--border-color)] bg-slate-50 dark:bg-slate-900/50">
                    <h4 class="font-bold text-[var(--text-main)]">Custom Domain</h4>
                </div>
                <form method="POST" action="domain.php" class="p-6">
                    
                    <div class="mb-6 bg-blue-50 dark:bg-blue-900/20 p-4 rounded-xl border border-blue-100 dark:border-blue-800/30">
                        <h6 class="font-semibold text-blue-800 dark:text-blue-300 mb-2"><i class="fa-solid fa-circle-info mr-1"></i> How to connect your domain</h6>
                        <ol class="list-decimal list-inside text-sm text-blue-700 dark:text-blue-400 space-y-1">
                            <li>Enter your custom domain below (e.g., <code>www.yourschool.com</code>).</li>
                            <li>Go to your domain registrar (GoDaddy, Namecheap, etc.).</li>
                            <li>Create an <strong>A Record</strong> pointing to our server IP: <code>192.168.1.100</code> (Replace with actual production IP).</li>
                            <li>Wait up to 24 hours for DNS propagation.</li>
                        </ol>
                    </div>

                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-[var(--text-main)] mb-1">Your Custom Domain</label>
                        <div class="flex items-center">
                            <span class="inline-flex items-center px-4 py-2 rounded-l-xl border border-r-0 border-[var(--border-color)] bg-slate-100 dark:bg-slate-700 text-sm text-[var(--text-muted)]">
                                https://
                            </span>
                            <input type="text" name="custom_domain" value="<?php echo htmlspecialchars($website['custom_domain'] ?? ''); ?>" class="form-input flex-1 bg-slate-50 dark:bg-slate-900 border border-[var(--border-color)] rounded-r-xl px-4 py-2 text-sm" placeholder="www.yourschool.com">
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-[var(--border-color)]">
                        <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2 px-6 rounded-xl shadow-md transition-colors">
                            Save Domain
                        </button>
                    </div>
                </form>
            </div>

            <div class="max-w-3xl bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-[var(--border-color)] overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--border-color)] bg-slate-50 dark:bg-slate-900/50">
                    <h4 class="font-bold text-[var(--text-main)]">System Subdomain (Free)</h4>
                </div>
                <div class="p-6">
                    <p class="text-sm text-[var(--text-muted)] mb-4">You can always access your website using your free SchoolOS subdomain.</p>
                    <div class="flex items-center space-x-3">
                        <input type="text" readonly value="<?php echo htmlspecialchars($website['subdomain'] ?? 'school'); ?>.schoolos.com" class="form-input flex-1 bg-slate-100 dark:bg-slate-700 border border-[var(--border-color)] rounded-xl px-4 py-2 text-sm text-slate-500">
                        <a href="http://<?php echo htmlspecialchars($website['subdomain'] ?? 'school'); ?>.schoolos.com" target="_blank" class="bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold py-2 px-4 rounded-xl transition-colors">
                            <i class="fa-solid fa-external-link-alt"></i> Visit
                        </a>
                    </div>
                </div>
            </div>
        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
