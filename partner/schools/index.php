<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['partner_id'])) {
    header("Location: ../login.php");
    exit;
}

$partner_id = $_SESSION['partner_id'];
$database = new Database();
$conn = $database->getConnection();

// Fetch Partner's Schools
$schools = [];
try {
    $stmt = $conn->prepare("SELECT * FROM schools WHERE partner_id = ? ORDER BY created_at DESC");
    $stmt->execute([$partner_id]);
    $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handling error
}

$pageTitle = 'My Schools - SchoolOS Partner Portal';
$page = 'schools';
$topbarTitle = 'My Schools';
$breadcrumbs = [
    ['name' => 'Dashboard', 'url' => '../dashboard.php'],
    ['name' => 'My Schools', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6">
    <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

    <div class="flex justify-between items-center mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">My Schools</h2>
            <p class="text-sm text-gray-500 mt-1">Schools onboarded by you</p>
        </div>
        <a href="../add_school.php" class="bg-sky-600 hover:bg-sky-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow-sm flex items-center">
            <i class="fa-solid fa-plus mr-2"></i> Onboard School
        </a>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                        <th class="px-6 py-4">School Details</th>
                        <th class="px-6 py-4">Contact</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Joined Date</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (count($schools) > 0): ?>
                        <?php foreach ($schools as $school): ?>
                            <tr class="hover:bg-slate-50 transition-colors <?php echo ($school['status'] == 'inactive') ? 'opacity-70' : ''; ?>">
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <div class="h-10 w-10 rounded-lg bg-sky-100 text-sky-600 flex items-center justify-center font-bold text-lg mr-3">
                                            <?php echo strtoupper(substr($school['school_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800 text-sm"><?php echo htmlspecialchars($school['school_name']); ?></p>
                                            <p class="text-xs text-gray-500">Code: <?php echo htmlspecialchars($school['school_code']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-sm text-gray-800"><i class="fa-regular fa-envelope text-gray-400 mr-1 w-4"></i> <?php echo htmlspecialchars($school['email']); ?></p>
                                    <p class="text-xs text-gray-500 mt-1"><i class="fa-solid fa-phone text-gray-400 mr-1 w-4"></i> <?php echo htmlspecialchars($school['phone']); ?></p>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($school['status'] == 'active'): ?>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            <i class="fa-solid fa-circle text-[8px] mr-1.5"></i> Active
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800 border border-red-200">
                                            <i class="fa-solid fa-circle text-[8px] mr-1.5"></i> Inactive
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600 font-medium">
                                    <?php echo date('M d, Y', strtotime($school['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="view.php?id=<?php echo $school['id']; ?>" class="text-sky-600 hover:text-sky-800 bg-sky-50 hover:bg-sky-100 px-3 py-1.5 rounded-lg text-sm font-semibold transition-colors">
                                        View Details
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                    <i class="fa-solid fa-school text-2xl text-slate-400"></i>
                                </div>
                                <p class="text-lg font-bold text-slate-700">No schools onboarded yet</p>
                                <p class="text-sm mt-1 mb-4">You haven't added any schools to your portfolio.</p>
                                <a href="../add_school.php" class="inline-flex items-center justify-center bg-sky-600 hover:bg-sky-700 text-white px-5 py-2 rounded-xl text-sm font-bold transition-colors">
                                    Onboard Your First School
                                </a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
