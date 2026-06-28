<?php
$page = 'document-templates';
$pageTitle = 'Document Templates - Shalahub';
$topbarTitle = 'Document Templates';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$schoolId = $_SESSION['school_id'] ?? 0;

try {
    $pdo = new PDO('mysql:host=localhost;dbname=shalahub', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("SELECT template_id, template_name FROM school_template_settings WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $templates = [];
    $error = "Database Error: " . $e->getMessage();
}

$templateNames = [
    'leaving_cert' => 'Leaving Certificate',
    'report_card' => 'Report Card',
    'fee_receipt' => 'Fee Receipt',
    'id_card' => 'Student ID Card',
    'attendance' => 'Attendance Certificate',
    'conduct' => 'Conduct Certificate',
    'excellence' => 'Excellence Certificate',
    'participation' => 'Participation Certificate',
    'scholarship' => 'Scholarship Certificate',
    'study' => 'Study Certificate',
    'bonafide' => 'Bonafide Certificate',
    'character' => 'Character Certificate'
];
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Custom Document Templates</h1>
            <p class="text-sm text-gray-500 mt-1">Design and manage custom templates for results, receipts, and certificates.</p>
        </div>
        <div class="mt-4 md:mt-0 flex gap-3">
            <a href="edit-default.php" class="bg-blue-600 border border-blue-700 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-code mr-2"></i> Edit Default Templates
            </a>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?php echo htmlspecialchars($_GET['success']); ?></span>
        </div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>

    <?php if (empty($templates)): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-12 text-center">
            <div class="w-16 h-16 bg-gray-100 text-gray-400 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                <i class="fa-solid fa-file-invoice"></i>
            </div>
            <h3 class="text-lg font-bold text-gray-900 mb-1">No Templates Found</h3>
            <p class="text-gray-500 mb-6 max-w-md mx-auto">You haven't created any custom templates yet. Click the button below to customize your school's default documents like Fee Receipts and Report Cards.</p>
            <a href="edit-default.php" class="inline-flex items-center justify-center bg-blue-600 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-blue-700 transition-colors">
                <i class="fa-solid fa-code mr-2"></i> Edit Default Templates
            </a>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
<table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Template Name</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($templates as $t): 
                        $tId = $t['template_id'];
                        // Fetch custom template name if exists, else fallback to predefined names
                        $tName = $templateNames[$tId] ?? ucwords(str_replace('_', ' ', $tId));
                        // Since we added template_name column, try to fetch it
                        // We will update the SELECT query above as well to fetch template_name
                        $iconClass = 'fa-file-invoice text-indigo-500 bg-indigo-100';
                        if(strpos($tId, 'receipt') !== false) $iconClass = 'fa-file-invoice-dollar text-yellow-500 bg-yellow-100';
                        if(strpos($tId, 'cert') !== false) $iconClass = 'fa-certificate text-pink-500 bg-pink-100';
                        if($tId == 'report_card') $iconClass = 'fa-graduation-cap text-green-500 bg-green-100';
                        if($tId == 'id_card') $iconClass = 'fa-id-card text-blue-500 bg-blue-100';
                    ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10 flex items-center justify-center rounded-lg <?php echo explode(' ', $iconClass)[2]; ?>">
                                        <i class="fa-solid <?php echo explode(' ', $iconClass)[0]; ?> <?php echo explode(' ', $iconClass)[1]; ?>"></i>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($t['template_name'] ?? $tName); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800 uppercase">
                                    Custom Document
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <a href="edit-default.php?id=<?php echo urlencode($tId); ?>" class="text-indigo-600 hover:text-indigo-900 bg-indigo-50 px-3 py-1.5 rounded-md border border-indigo-100 transition-colors" title="Edit"><i class="fa-solid fa-pen mr-1"></i> Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
</div>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


