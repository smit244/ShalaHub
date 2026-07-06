<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['partner_id'])) {
    header("Location: ../login.php");
    exit;
}

$lead_id = $_GET['id'] ?? 0;
$partner_id = $_SESSION['partner_id'];

$database = new Database();
$conn = $database->getConnection();

$stmt = $conn->prepare("SELECT * FROM partner_leads WHERE id = ? AND partner_id = ? AND deleted_at IS NULL");
$stmt->execute([$lead_id, $partner_id]);
$lead = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lead) {
    $_SESSION['error'] = "Lead not found.";
    header("Location: index.php");
    exit;
}

$pageTitle = 'Edit Lead - Partner Portal';
$page = 'leads';
$topbarTitle = 'Edit Lead';
$breadcrumbs = [
    ['name' => 'Dashboard', 'url' => '../dashboard.php'],
    ['name' => 'Leads', 'url' => 'index.php'],
    ['name' => htmlspecialchars($lead['school_name']), 'url' => 'view.php?id='.$lead_id],
    ['name' => 'Edit', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6">
    <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

    <div class="max-w-5xl mx-auto">
        <form action="../controllers/LeadController.php" method="POST" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="lead_id" value="<?php echo $lead['id']; ?>">

            <!-- Section 1: Basic Information -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="bg-slate-50 border-b border-slate-100 px-6 py-4 flex items-center">
                    <div class="w-8 h-8 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center font-bold mr-3"><i class="fa-solid fa-pen"></i></div>
                    <h3 class="text-lg font-bold text-slate-800">Edit Basic Information</h3>
                </div>
                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-slate-700 mb-1">School Name <span class="text-red-500">*</span></label>
                        <input type="text" name="school_name" value="<?php echo htmlspecialchars($lead['school_name']); ?>" required class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-sky-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Principal Name</label>
                        <input type="text" name="principal_name" value="<?php echo htmlspecialchars($lead['principal_name']); ?>" class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-sky-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Contact Person (If different)</label>
                        <input type="text" name="contact_person" value="<?php echo htmlspecialchars($lead['contact_person']); ?>" class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-sky-500 outline-none">
                    </div>
                </div>
            </div>

            <!-- More Sections Can Be Added Here -->

            <div class="flex justify-end gap-4">
                <a href="view.php?id=<?php echo $lead['id']; ?>" class="px-6 py-2 border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 font-semibold transition-colors">Cancel</a>
                <button type="submit" class="px-6 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-lg shadow-md font-semibold transition-colors">
                    Update Lead
                </button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
