<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$schools = [];
try {
    $stmt = $conn->query("SELECT id, school_name, email FROM schools WHERE status = 'active' ORDER BY school_name ASC");
    if($stmt) $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

$pageTitle = 'Email Notifications - ShalaHub';
$page = 'notifications'; 
$topbarTitle = 'Send Notifications';
$breadcrumbs = [
    ['name' => 'Notifications', 'url' => ''],
    ['name' => 'Email', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 md:p-8">
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <div>
                    <h3 class="text-2xl font-bold text-gray-900">Email Notifications</h3>
                    <p class="text-sm text-gray-500 mt-1">Send bulk emails to registered schools</p>
                </div>
                <div class="mt-4 md:mt-0 flex space-x-3">
                    <a href="sms.php" class="bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow-sm">
                        <i class="fa-solid fa-comment-sms text-blue-600 mr-2"></i> SMS
                    </a>
                    <a href="whatsapp.php" class="bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow-sm">
                        <i class="fa-brands fa-whatsapp text-green-500 mr-2"></i> WhatsApp
                    </a>
                </div>
            </div>

            <?php if (isset($_SESSION['success_msg'])): ?>
                <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-r-lg shadow-sm">
                    <div class="flex items-center">
                        <i class="fa-solid fa-circle-check text-green-500 mr-3 text-lg"></i>
                        <p class="text-green-700 text-sm font-medium"><?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_msg'])): ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-r-lg shadow-sm">
                    <div class="flex items-center">
                        <i class="fa-solid fa-circle-exclamation text-red-500 mr-3 text-lg"></i>
                        <p class="text-red-700 text-sm font-medium"><?php echo $_SESSION['error_msg']; unset($_SESSION['error_msg']); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <form action="send-email.php" method="POST" class="p-6 md:p-8">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                        <div class="lg:col-span-2 space-y-6">
                            
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Subject Line</label>
                                <input type="text" name="subject" required class="w-full bg-gray-50 border border-gray-200 text-gray-800 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-3" placeholder="Important Update from ShalaHub">
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Message Body</label>
                                <textarea name="message" rows="10" required class="w-full bg-gray-50 border border-gray-200 text-gray-800 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-3" placeholder="Dear Principal,\n\nWrite your message here..."></textarea>
                                <p class="text-xs text-gray-400 mt-2">You can use basic HTML tags for formatting (e.g. &lt;b&gt;, &lt;br&gt;).</p>
                            </div>
                            
                            <div class="pt-4 border-t border-gray-100">
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-lg shadow-sm transition-colors flex items-center justify-center">
                                    <i class="fa-solid fa-paper-plane mr-2"></i> Send Email
                                </button>
                            </div>

                        </div>

                        <!-- Sidebar for Recipients -->
                        <div class="lg:col-span-1 bg-gray-50 rounded-xl p-5 border border-gray-200">
                            <h4 class="text-sm font-bold text-gray-800 mb-4 flex items-center">
                                <i class="fa-solid fa-users mr-2 text-blue-600"></i> Select Recipients
                            </h4>
                            
                            <div class="mb-4">
                                <label class="flex items-center p-3 bg-white border border-gray-200 rounded-lg cursor-pointer hover:bg-blue-50 transition-colors">
                                    <input type="radio" name="recipient_type" value="all" checked class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 focus:ring-blue-500" onclick="document.getElementById('specific-schools').classList.add('hidden')">
                                    <span class="ml-3 text-sm font-medium text-gray-700">All Active Schools</span>
                                </label>
                            </div>
                            
                            <div class="mb-4">
                                <label class="flex items-center p-3 bg-white border border-gray-200 rounded-lg cursor-pointer hover:bg-blue-50 transition-colors">
                                    <input type="radio" name="recipient_type" value="specific" class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 focus:ring-blue-500" onclick="document.getElementById('specific-schools').classList.remove('hidden')">
                                    <span class="ml-3 text-sm font-medium text-gray-700">Specific Schools</span>
                                </label>
                            </div>

                            <div id="specific-schools" class="hidden mt-4 max-h-64 overflow-y-auto bg-white border border-gray-200 rounded-lg p-2 space-y-1">
                                <?php foreach($schools as $school): ?>
                                <label class="flex items-center p-2 hover:bg-gray-50 rounded cursor-pointer">
                                    <input type="checkbox" name="school_ids[]" value="<?php echo $school['id']; ?>" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                                    <span class="ml-2 text-xs font-medium text-gray-700"><?php echo htmlspecialchars($school['school_name']); ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                </form>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
