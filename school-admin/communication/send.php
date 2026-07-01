<?php
$page = 'communication';
$pageTitle = 'Send Message - Schoolos';
$topbarTitle = 'Send Message';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$method = $_GET['method'] ?? 'email'; // email or whatsapp
$to = $_GET['to'] ?? 'students'; // students or teachers

$is_email = ($method === 'email');
$is_students = ($to === 'students');

$method_label = $is_email ? 'Email' : 'WhatsApp';
$to_label = $is_students ? 'Students' : 'Teachers';
$method_icon = $is_email ? 'fa-solid fa-envelope' : 'fa-brands fa-whatsapp';
$method_color = $is_email ? 'indigo' : 'green';

// Fetch persons list for personal selection
$persons = [];
if ($conn) {
    try {
        if ($is_students) {
            $stmt = $conn->prepare("SELECT s.id, s.first_name, s.last_name, s.email, s.mobile as phone, c.class_name 
                                    FROM students s LEFT JOIN classes c ON s.class_id = c.id 
                                    WHERE s.school_id = :sid ORDER BY s.first_name");
        } else {
            $stmt = $conn->prepare("SELECT id, first_name, last_name, email, mobile as phone FROM teachers WHERE school_id = :sid AND status = 'active' ORDER BY first_name");
        }
        $stmt->execute([':sid' => $school_id]);
        $persons = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto fade-up">

        <div class="mb-7">
            <a href="notices.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Notices</a>
            <div class="flex items-center gap-3 mt-1">
                <div class="w-10 h-10 rounded-xl bg-<?php echo $method_color; ?>-100 text-<?php echo $method_color; ?>-500 flex items-center justify-center">
                    <i class="<?php echo $method_icon; ?> text-lg"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Send <?php echo $method_label; ?> to <?php echo $to_label; ?></h1>
                    <p class="text-sm text-gray-500">Choose to send personally or to all <?php echo strtolower($to_label); ?>.</p>
                </div>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-check text-emerald-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></span>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-rose-50 border border-rose-100 text-rose-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-exclamation text-rose-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
            </div>
        <?php endif; ?>

        <!-- Mode Selection: Personal vs All -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 bg-gray-50/50">
                <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-users-gear text-gray-500 mr-2"></i> Compose Message</h3>
            </div>

            <form action="send-process.php" method="POST" class="p-8">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="method" value="<?php echo htmlspecialchars($method); ?>">
                <input type="hidden" name="to" value="<?php echo htmlspecialchars($to); ?>">

                <!-- Send Mode -->
                <div class="mb-8">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-3">Send To</label>
                    <div class="flex gap-4">
                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="send_mode" value="all" class="peer hidden" checked>
                            <div class="peer-checked:border-<?php echo $method_color; ?>-500 peer-checked:bg-<?php echo $method_color; ?>-50 border-2 border-gray-200 rounded-xl p-4 text-center transition-all hover:border-gray-300">
                                <i class="fa-solid fa-users text-2xl mb-2 text-gray-400 peer-checked:text-<?php echo $method_color; ?>-500"></i>
                                <p class="font-bold text-gray-900 text-sm">All <?php echo $to_label; ?></p>
                                <p class="text-xs text-gray-500 mt-1">Send to everyone (<?php echo count($persons); ?> persons)</p>
                            </div>
                        </label>
                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="send_mode" value="personal" class="peer hidden">
                            <div class="peer-checked:border-<?php echo $method_color; ?>-500 peer-checked:bg-<?php echo $method_color; ?>-50 border-2 border-gray-200 rounded-xl p-4 text-center transition-all hover:border-gray-300">
                                <i class="fa-solid fa-user text-2xl mb-2 text-gray-400 peer-checked:text-<?php echo $method_color; ?>-500"></i>
                                <p class="font-bold text-gray-900 text-sm">Personal</p>
                                <p class="text-xs text-gray-500 mt-1">Select specific person(s)</p>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Person Selector (shown only for personal mode) -->
                <div id="personalSelector" class="mb-8 hidden">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">Select <?php echo $to_label; ?></label>
                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 max-h-60 overflow-y-auto space-y-2">
                        <?php if (empty($persons)): ?>
                            <p class="text-sm text-gray-400 text-center py-3">No <?php echo strtolower($to_label); ?> found.</p>
                        <?php else: ?>
                            <?php foreach ($persons as $p): ?>
                            <label class="flex items-center gap-3 p-2 rounded-lg hover:bg-white transition-colors cursor-pointer">
                                <input type="checkbox" name="person_ids[]" value="<?php echo $p['id']; ?>" class="w-4 h-4 text-<?php echo $method_color; ?>-600 border-gray-300 rounded focus:ring-<?php echo $method_color; ?>-500">
                                <div class="flex-1">
                                    <span class="font-semibold text-gray-900 text-sm"><?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name']); ?></span>
                                    <?php if ($is_students && isset($p['class_name'])): ?>
                                        <span class="text-xs text-gray-400 ml-2"><?php echo htmlspecialchars($p['class_name']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <span class="text-xs text-gray-400 font-mono">
                                    <?php 
                                    if ($is_email) echo htmlspecialchars($p['email'] ?? 'No email');
                                    else echo htmlspecialchars($p['phone'] ?? 'No phone');
                                    ?>
                                </span>
                            </label>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Subject (Email only) -->
                <?php if ($is_email): ?>
                <div class="mb-6">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">Subject <span class="text-rose-500">*</span></label>
                    <input type="text" name="subject" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors" placeholder="Enter email subject...">
                </div>
                <?php endif; ?>

                <!-- Message -->
                <div class="mb-8">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">Message <span class="text-rose-500">*</span></label>
                    <textarea name="message" rows="6" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors resize-none" placeholder="Type your message here..."></textarea>
                </div>

                <!-- Submit -->
                <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
                    <a href="notices.php" class="px-6 py-2.5 border border-gray-200 text-gray-600 font-semibold text-sm rounded-xl hover:bg-gray-50 transition-colors">Cancel</a>
                    <button type="submit" class="bg-<?php echo $method_color; ?>-600 text-white px-8 py-2.5 rounded-xl text-sm font-semibold hover:bg-<?php echo $method_color; ?>-700 transition-colors shadow-sm shadow-<?php echo $method_color; ?>-600/20 flex items-center">
                        <i class="<?php echo $method_icon; ?> mr-2"></i> Send <?php echo $method_label; ?>
                    </button>
                </div>
            </form>
        </div>

    </div>
</main>

<script>
// Toggle personal selector visibility
const radios = document.querySelectorAll('input[name="send_mode"]');
const personalSelector = document.getElementById('personalSelector');

radios.forEach(radio => {
    radio.addEventListener('change', function() {
        if (this.value === 'personal') {
            personalSelector.classList.remove('hidden');
        } else {
            personalSelector.classList.add('hidden');
        }
    });
});

// Style the checked radio cards
document.querySelectorAll('input[name="send_mode"]').forEach(radio => {
    radio.addEventListener('change', function() {
        document.querySelectorAll('input[name="send_mode"]').forEach(r => {
            const card = r.closest('label').querySelector('div');
            const icon = card.querySelector('i');
            if (r.checked) {
                card.classList.add('border-<?php echo $method_color; ?>-500', 'bg-<?php echo $method_color; ?>-50');
                card.classList.remove('border-gray-200');
                icon.classList.add('text-<?php echo $method_color; ?>-500');
                icon.classList.remove('text-gray-400');
            } else {
                card.classList.remove('border-<?php echo $method_color; ?>-500', 'bg-<?php echo $method_color; ?>-50');
                card.classList.add('border-gray-200');
                icon.classList.remove('text-<?php echo $method_color; ?>-500');
                icon.classList.add('text-gray-400');
            }
        });
    });
});

// Trigger initial state
document.querySelector('input[name="send_mode"]:checked').dispatchEvent(new Event('change'));
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
