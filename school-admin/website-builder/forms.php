<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
if (!isset($_SESSION['school_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
// $conn is already initialized via security.php / saas_middleware.php

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM website_leads WHERE id = :id AND school_id = :school_id");
    if($stmt->execute([':id' => $id, ':school_id' => $school_id])) {
        $_SESSION['success'] = "Lead deleted successfully.";
    }
    header("Location: forms.php");
    exit;
}

if (isset($_GET['mark_read'])) {
    $id = (int)$_GET['mark_read'];
    $stmt = $conn->prepare("UPDATE website_leads SET status = 'read' WHERE id = :id AND school_id = :school_id");
    $stmt->execute([':id' => $id, ':school_id' => $school_id]);
    header("Location: forms.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM website_leads WHERE school_id = :school_id ORDER BY created_at DESC");
$stmt->execute([':school_id' => $school_id]);
$leads = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Form Submissions - Website Builder';
$page = 'website-builder';
$topbarTitle = 'Form Submissions (Leads)';
$breadcrumbs = [
    ['name' => 'Website', 'url' => 'index.php'],
    ['name' => 'Form Submissions', 'url' => '']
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

            <div class="flex justify-between items-center mb-6">
                <div>
                    <h3 class="text-2xl font-bold text-[var(--text-main)]">Form Submissions</h3>
                    <p class="text-sm text-[var(--text-muted)] mt-1">Manage inquiries and leads collected from your website's contact forms.</p>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-[var(--border-color)] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[var(--border-color)]">
                        <thead class="bg-slate-50 dark:bg-slate-900/50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-[var(--text-muted)] uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-[var(--text-muted)] uppercase tracking-wider">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-[var(--text-muted)] uppercase tracking-wider">Contact</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-[var(--text-muted)] uppercase tracking-wider">Message</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-[var(--text-muted)] uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-[var(--text-muted)] uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-slate-800 divide-y divide-[var(--border-color)]">
                            <?php if(empty($leads)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-[var(--text-muted)]">No form submissions found.</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach($leads as $lead): ?>
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/50 <?php echo $lead['status'] === 'new' ? 'bg-blue-50/30 dark:bg-blue-900/10' : ''; ?>">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-[var(--text-muted)]">
                                        <?php echo date('M d, Y h:i A', strtotime($lead['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-[var(--text-main)]"><?php echo htmlspecialchars($lead['name']); ?></div>
                                        <div class="text-xs text-[var(--text-muted)]">Via: <?php echo htmlspecialchars($lead['source_page']); ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-[var(--text-main)]"><a href="mailto:<?php echo htmlspecialchars($lead['email']); ?>" class="hover:text-blue-600"><?php echo htmlspecialchars($lead['email']); ?></a></div>
                                        <div class="text-sm text-[var(--text-muted)]"><?php echo htmlspecialchars($lead['phone']); ?></div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm text-[var(--text-main)] max-w-xs truncate" title="<?php echo htmlspecialchars($lead['message']); ?>">
                                            <?php echo htmlspecialchars($lead['message']); ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if($lead['status'] === 'new'): ?>
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-200">New</span>
                                        <?php else: ?>
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">Read</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <?php if($lead['status'] === 'new'): ?>
                                            <a href="forms.php?mark_read=<?php echo $lead['id']; ?>" class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-300 mr-3" title="Mark as Read"><i class="fa-solid fa-check"></i></a>
                                        <?php endif; ?>
                                        <a href="forms.php?delete=<?php echo $lead['id']; ?>" onclick="return confirm('Are you sure you want to delete this lead?');" class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300" title="Delete"><i class="fa-solid fa-trash"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
