<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = "Security validation failed.";
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'revoke') {
            $id = intval($_POST['id'] ?? 0);
            try {
                $stmt = $conn->prepare("UPDATE partner_certificates SET status = 'Revoked', revoked_at = NOW() WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['success'] = "Certificate revoked successfully.";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Database error.";
            }
        } elseif ($action === 'restore') {
            $id = intval($_POST['id'] ?? 0);
            try {
                $stmt = $conn->prepare("UPDATE partner_certificates SET status = 'Valid', revoked_at = NULL WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['success'] = "Certificate restored successfully.";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Database error.";
            }
        } elseif ($action === 'generate_welcome') {
            $partner_id = intval($_POST['partner_id'] ?? 0);
            require_once __DIR__ . '/../../partner/services/CertificateService.php';
            $certService = new CertificateService($conn);
            $res = $certService->generateCertificate($partner_id, 'Welcome', 'Welcome Partner');
            if ($res) {
                $_SESSION['success'] = "Welcome Certificate generated successfully for partner.";
            } else {
                $_SESSION['error'] = "Certificate already exists or failed to generate.";
            }
        }
    }
    header("Location: certificates.php");
    exit;
}

$stmt = $conn->query("
    SELECT c.*, u.name as partner_name, p.company_name 
    FROM partner_certificates c
    JOIN partners p ON c.partner_id = p.id
    JOIN users u ON p.user_id = u.id
    ORDER BY c.issued_at DESC
");
$certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch partners
$search = $_GET['search'] ?? '';
$search_sql = '';
$params = [];
if ($search) {
    $search_sql = " AND (u.name LIKE ? OR p.company_name LIKE ? OR p.partner_id LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}

$stmtP = $conn->prepare("
    SELECT p.id, p.partner_id as p_code, u.name, p.company_name,
    (SELECT COUNT(*) FROM partner_certificates WHERE partner_id = p.id) as cert_count
    FROM partners p
    JOIN users u ON p.user_id = u.id
    WHERE 1=1 $search_sql
    ORDER BY u.name ASC
    LIMIT 20
");
$stmtP->execute($params);
$partners = $stmtP->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Certificate Registry - SchoolOS Super Admin';
$currentPage = 'gamification_certificates';
$basePath = '/schoolos/Super admin/';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="content-wrapper bg-slate-50 min-h-screen p-6">
    <div class="max-w-7xl mx-auto">
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-slate-800">Certificate Registry</h2>
            <p class="text-sm text-slate-500 mt-1">Audit and manage all generated partner certificates</p>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="bg-emerald-100 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Generate Certificates Section -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 mb-8 overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <h3 class="font-bold text-slate-800">Generate Welcome Certificates</h3>
                <form action="" method="GET" class="flex items-center">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search partners..." class="border border-slate-300 rounded-l px-3 py-1.5 text-sm focus:outline-none focus:border-sky-500">
                    <button type="submit" class="bg-sky-500 hover:bg-sky-600 text-white px-3 py-1.5 rounded-r text-sm"><i class="fa-solid fa-search"></i></button>
                    <?php if($search): ?>
                        <a href="certificates.php" class="ml-2 text-sm text-slate-500 hover:text-slate-700"><i class="fa-solid fa-times"></i> Clear</a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="p-4 overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="text-xs font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="p-2 border-b border-slate-100">Partner ID</th>
                            <th class="p-2 border-b border-slate-100">Name</th>
                            <th class="p-2 border-b border-slate-100">Company</th>
                            <th class="p-2 border-b border-slate-100 text-center">Certificates</th>
                            <th class="p-2 border-b border-slate-100 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        <?php if(empty($partners)): ?>
                            <tr><td colspan="5" class="p-4 text-center text-slate-500">No partners found.</td></tr>
                        <?php endif; ?>
                        <?php foreach($partners as $p): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="p-2 font-mono text-xs text-slate-600"><?php echo htmlspecialchars($p['p_code']); ?></td>
                            <td class="p-2 font-bold text-slate-800"><?php echo htmlspecialchars($p['name']); ?></td>
                            <td class="p-2 text-slate-600"><?php echo htmlspecialchars($p['company_name']); ?></td>
                            <td class="p-2 text-center font-bold text-slate-600"><?php echo $p['cert_count']; ?></td>
                            <td class="p-2 text-right">
                                <form action="" method="POST" class="inline" onsubmit="return confirm('Generate Welcome Certificate for this partner?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <input type="hidden" name="action" value="generate_welcome">
                                    <input type="hidden" name="partner_id" value="<?php echo $p['id']; ?>">
                                    <button type="submit" class="bg-indigo-500 hover:bg-indigo-600 text-white text-xs font-bold px-3 py-1.5 rounded"><i class="fa-solid fa-plus mr-1"></i> Generate Welcome</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <h3 class="font-bold text-slate-800 mb-4 text-lg">Registry</h3>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="p-4 border-b border-slate-100">Cert Number</th>
                        <th class="p-4 border-b border-slate-100">Partner</th>
                        <th class="p-4 border-b border-slate-100">Title & Type</th>
                        <th class="p-4 border-b border-slate-100">Status</th>
                        <th class="p-4 border-b border-slate-100 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <?php if(empty($certificates)): ?>
                        <tr><td colspan="5" class="p-8 text-center text-slate-500">No certificates generated yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach($certificates as $c): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="p-4">
                            <div class="font-mono text-xs font-bold text-slate-700"><?php echo htmlspecialchars($c['certificate_number']); ?></div>
                            <div class="text-[10px] text-slate-400"><?php echo date('d M Y', strtotime($c['issued_at'])); ?></div>
                        </td>
                        <td class="p-4 font-bold text-sky-600">
                            <?php echo htmlspecialchars($c['partner_name']); ?><br>
                            <span class="text-xs text-slate-500 font-normal"><?php echo htmlspecialchars($c['company_name']); ?></span>
                        </td>
                        <td class="p-4">
                            <div class="font-bold text-slate-800"><?php echo htmlspecialchars($c['title']); ?></div>
                            <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider"><?php echo htmlspecialchars($c['type']); ?></div>
                        </td>
                        <td class="p-4">
                            <?php if($c['status'] === 'Valid'): ?>
                                <span class="px-2 py-1 rounded text-xs font-bold bg-emerald-100 text-emerald-700"><i class="fa-solid fa-check mr-1"></i> Valid</span>
                            <?php else: ?>
                                <span class="px-2 py-1 rounded text-xs font-bold bg-red-100 text-red-700"><i class="fa-solid fa-ban mr-1"></i> Revoked</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-4 text-right">
                            <a href="/schoolos/verify.php?cert=<?php echo $c['certificate_number']; ?>" target="_blank" class="text-sky-500 hover:text-sky-700 mr-3 text-lg" title="View Public Page"><i class="fa-solid fa-eye"></i></a>
                            
                            <?php if($c['status'] === 'Valid'): ?>
                                <form action="" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to revoke this certificate?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <input type="hidden" name="action" value="revoke">
                                    <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
                                    <button type="submit" class="text-red-500 hover:text-red-700 text-lg" title="Revoke"><i class="fa-solid fa-ban"></i></button>
                                </form>
                            <?php else: ?>
                                <form action="" method="POST" class="inline" onsubmit="return confirm('Restore this certificate?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <input type="hidden" name="action" value="restore">
                                    <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
                                    <button type="submit" class="text-emerald-500 hover:text-emerald-700 text-lg" title="Restore"><i class="fa-solid fa-rotate-left"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
