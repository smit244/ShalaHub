<?php
$page = 'my-classes';
$pageTitle = 'Class Communication - ShalaHub';
$topbarTitle = 'Communication Hub';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$class_id = $_GET['id'] ?? 1;
$parent_mode = isset($_GET['parent_mode']) ? $_GET['parent_mode'] : 0;

// Handle form submission (Mockup)
$success_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $target = $_POST['target'] ?? 'class';
    $message = $_POST['message'] ?? '';
    
    // Simulate sending message to DB/Email
    if (!empty($message)) {
        $success_msg = "Message successfully sent to " . ($target === 'parents' ? 'Parents' : 'Class Students') . "!";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    
    <div class="mb-6 flex items-center justify-between fade-up">
        <div>
            <a href="class-details.php?id=<?php echo $class_id; ?>" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
                <i class="fa-solid fa-arrow-left mr-2"></i> Back to Class Details
            </a>
            <h1 class="text-2xl font-bold text-gray-900">Communication Hub</h1>
            <p class="text-sm text-gray-500 mt-1">Send messages, announcements, and notices</p>
        </div>
    </div>

    <?php if ($success_msg): ?>
    <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-xl flex items-start gap-3 fade-up">
        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i>
        <div>
            <h4 class="text-sm font-bold text-emerald-800">Success</h4>
            <p class="text-xs text-emerald-600 mt-1"><?php echo htmlspecialchars($success_msg); ?></p>
        </div>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 fade-up fade-up-1">
        
        <!-- Composer Form -->
        <div class="lg:col-span-2">
            <div class="panel p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4 border-b border-gray-100 pb-3">New Message / Notice</h3>
                
                <form method="POST" action="" class="space-y-5">
                    
                    <!-- Target Selection -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Send To</label>
                        <div class="grid grid-cols-2 gap-4">
                            <label class="cursor-pointer">
                                <input type="radio" name="target" value="class" class="peer sr-only" <?php echo $parent_mode ? '' : 'checked'; ?>>
                                <div class="p-4 rounded-xl border border-gray-200 bg-white peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 hover:bg-gray-50 transition-all flex flex-col items-center justify-center text-center">
                                    <i class="fa-solid fa-users mb-2 text-xl <?php echo $parent_mode ? 'text-gray-400' : 'text-indigo-500'; ?>"></i>
                                    <span class="text-sm font-bold">Class Students</span>
                                </div>
                            </label>
                            
                            <label class="cursor-pointer">
                                <input type="radio" name="target" value="parents" class="peer sr-only" <?php echo $parent_mode ? 'checked' : ''; ?>>
                                <div class="p-4 rounded-xl border border-gray-200 bg-white peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 hover:bg-gray-50 transition-all flex flex-col items-center justify-center text-center">
                                    <i class="fa-solid fa-user-tie mb-2 text-xl <?php echo $parent_mode ? 'text-indigo-500' : 'text-gray-400'; ?>"></i>
                                    <span class="text-sm font-bold">Parents / Guardians</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Message Body -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Message Content</label>
                        <textarea name="message" rows="6" required placeholder="Type your message, announcement, or notice here..." class="w-full rounded-xl border border-gray-300 p-4 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all"></textarea>
                    </div>

                    <!-- Attachment (Mock UI) -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Attachment (Optional)</label>
                        <div class="border-2 border-dashed border-gray-300 rounded-xl p-6 flex flex-col items-center justify-center text-center hover:bg-gray-50 transition-colors cursor-pointer">
                            <i class="fa-solid fa-cloud-arrow-up text-2xl text-indigo-400 mb-2"></i>
                            <span class="text-sm font-medium text-gray-600">Click to upload or drag and drop</span>
                            <span class="text-xs text-gray-400 mt-1">PDF, DOCX, JPG (Max 5MB)</span>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-gray-100">
                        <button type="submit" class="px-6 py-2.5 bg-indigo-600 text-white font-bold rounded-lg hover:bg-indigo-700 shadow-sm transition-colors flex items-center">
                            <i class="fa-solid fa-paper-plane mr-2"></i> Send Message
                        </button>
                    </div>

                </form>
            </div>
        </div>

        <!-- Recent Announcements -->
        <div class="lg:col-span-1 space-y-6">
            <div class="panel">
                <div class="p-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
                    <h3 class="text-sm font-bold text-gray-900">Recent Announcements</h3>
                </div>
                <div class="p-5 space-y-5">
                    
                    <div class="relative pl-6 border-l-2 border-indigo-100 pb-2">
                        <div class="absolute -left-[9px] top-0 w-4 h-4 rounded-full bg-indigo-500 border-4 border-white shadow-sm"></div>
                        <p class="text-xs font-bold text-indigo-500 mb-1">Today, 10:00 AM</p>
                        <p class="text-sm font-bold text-gray-800">Midterm Exam Schedule</p>
                        <p class="text-xs text-gray-500 mt-1">The timetable for the upcoming midterm exams has been finalized and shared.</p>
                        <span class="inline-block mt-2 px-2 py-0.5 bg-gray-100 text-[10px] font-bold text-gray-500 rounded uppercase">To Students</span>
                    </div>

                    <div class="relative pl-6 border-l-2 border-indigo-100 pb-2">
                        <div class="absolute -left-[9px] top-0 w-4 h-4 rounded-full bg-emerald-500 border-4 border-white shadow-sm"></div>
                        <p class="text-xs font-bold text-emerald-500 mb-1">Yesterday, 02:30 PM</p>
                        <p class="text-sm font-bold text-gray-800">PTM Reminder</p>
                        <p class="text-xs text-gray-500 mt-1">Reminder for the Parent-Teacher Meeting scheduled for this Saturday.</p>
                        <span class="inline-block mt-2 px-2 py-0.5 bg-gray-100 text-[10px] font-bold text-gray-500 rounded uppercase">To Parents</span>
                    </div>

                    <div class="relative pl-6">
                        <div class="absolute -left-[9px] top-0 w-4 h-4 rounded-full bg-amber-500 border-4 border-white shadow-sm"></div>
                        <p class="text-xs font-bold text-amber-500 mb-1">Oct 12, 2023</p>
                        <p class="text-sm font-bold text-gray-800">Science Project Guidelines</p>
                        <p class="text-xs text-gray-500 mt-1">Please find attached the updated guidelines for the final science project.</p>
                        <span class="inline-block mt-2 px-2 py-0.5 bg-gray-100 text-[10px] font-bold text-gray-500 rounded uppercase">To Students</span>
                    </div>

                </div>
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
