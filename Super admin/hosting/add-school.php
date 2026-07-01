<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/services/HostingService.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$service = new HostingService();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $result = $service->addHostingToSchool($_POST);
        if ($result['success']) {
            $success = $result['message'];
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch schools without hosting
$available_schools = $service->getSchoolsWithoutHosting();

$pageTitle = 'Add Hosting to School - SchoolOS';
$page = 'hosting_add';
$topbarTitle = 'Assign Hosting to School';
$breadcrumbs = [
    ['name' => 'Hosting', 'url' => 'index.php'],
    ['name' => 'Add Hosting', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

    <?php if ($error): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
            <p><?php echo htmlspecialchars($error); ?></p>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-800 p-4 mb-6 rounded shadow-sm">
            <p><?php echo $success; ?></p>
            <p class="text-sm mt-2"><a href="index.php" class="underline font-bold">Go to Hosting Management</a> to see status.</p>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden max-w-4xl mx-auto">
        <div class="p-6 border-b border-gray-100">
            <h3 class="text-xl font-bold text-gray-800">Assign Hosting to Existing School</h3>
            <p class="text-sm text-gray-500 mt-1">Configure automated provisioning for Free Subdomain or Custom Domain for a school that is already registered.</p>
        </div>
        
        <form action="" method="POST" class="p-6">
            <div class="mb-8">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Select School *</label>
                <?php if (count($available_schools) > 0): ?>
                    <select name="school_id" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-gray-700">
                        <option value="">-- Choose a school --</option>
                        <?php foreach ($available_schools as $school): ?>
                            <option value="<?php echo $school['id']; ?>">
                                <?php echo htmlspecialchars($school['school_name'] . ' (' . $school['school_code'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg text-gray-500">
                        All active schools already have a hosting configuration.
                    </div>
                <?php endif; ?>
            </div>

            <hr class="border-gray-100 mb-8">

            <h4 class="text-lg font-bold text-gray-800 mb-4"><i class="fa-solid fa-server mr-2 text-indigo-500"></i> Hosting Configuration</h4>
            
            <div class="mb-6">
                <label class="block text-sm font-semibold text-gray-700 mb-3">Hosting Type *</label>
                <div class="flex items-center space-x-6">
                    <label class="flex items-center cursor-pointer">
                        <input type="radio" name="hosting_type" value="free_subdomain" checked class="form-radio h-5 w-5 text-indigo-600" onchange="toggleHostingType()">
                        <span class="ml-2 text-gray-700 font-medium">Free Subdomain</span>
                    </label>
                    <label class="flex items-center cursor-pointer">
                        <input type="radio" name="hosting_type" value="custom_domain" class="form-radio h-5 w-5 text-indigo-600" onchange="toggleHostingType()">
                        <span class="ml-2 text-gray-700 font-medium">Custom Domain</span>
                    </label>
                </div>
            </div>

            <div id="subdomain_container" class="mb-6 p-4 bg-indigo-50 rounded-xl border border-indigo-100">
                <label class="block text-sm font-semibold text-indigo-900 mb-2">Subdomain Prefix *</label>
                <div class="flex items-center">
                    <input type="text" name="subdomain" id="subdomain" class="flex-1 px-4 py-2 border border-gray-300 rounded-l-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="e.g. greenfield">
                    <span class="px-4 py-2 bg-indigo-100 text-indigo-800 border border-l-0 border-indigo-200 rounded-r-lg font-medium">.schoolos.mandaliyatechnologies.in</span>
                </div>
                <p class="text-xs text-indigo-600 mt-2"><i class="fa-solid fa-circle-check mr-1"></i> SSL and DNS will be automatically provisioned instantly.</p>
            </div>

            <div id="custom_domain_container" class="mb-6 p-4 bg-orange-50 rounded-xl border border-orange-100 hidden">
                <label class="block text-sm font-semibold text-orange-900 mb-2">Custom Domain *</label>
                <div class="flex items-center">
                    <span class="px-4 py-2 bg-orange-100 text-orange-800 border border-r-0 border-orange-200 rounded-l-lg font-medium">https://</span>
                    <input type="text" name="custom_domain" id="custom_domain" class="flex-1 px-4 py-2 border border-gray-300 rounded-r-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none" placeholder="www.greenfield.com">
                </div>
                <p class="text-xs text-orange-600 mt-2"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Requires manual DNS configuration after creation.</p>
            </div>

            <div class="flex justify-end mt-8">
                <button type="submit" <?php echo (count($available_schools) == 0) ? 'disabled class="bg-gray-400 cursor-not-allowed text-white font-bold py-2.5 px-6 rounded-lg"' : 'class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 px-6 rounded-lg shadow-lg shadow-indigo-200 transition-all flex items-center"'; ?>>
                    <i class="fa-solid fa-rocket mr-2"></i> Assign Hosting & Deploy
                </button>
            </div>
        </form>
    </div>
</main>

<script>
function toggleHostingType() {
    const type = document.querySelector('input[name="hosting_type"]:checked').value;
    const subContainer = document.getElementById('subdomain_container');
    const customContainer = document.getElementById('custom_domain_container');
    const subInput = document.getElementById('subdomain');
    const customInput = document.getElementById('custom_domain');

    if (type === 'free_subdomain') {
        subContainer.classList.remove('hidden');
        customContainer.classList.add('hidden');
        subInput.required = true;
        customInput.required = false;
        customInput.value = '';
    } else {
        subContainer.classList.add('hidden');
        customContainer.classList.remove('hidden');
        subInput.required = false;
        subInput.value = '';
        customInput.required = true;
    }
}
// Init state
toggleHostingType();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
