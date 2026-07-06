<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/auth_helper.php';

if (!isset($_SESSION['partner_id'])) {
    header("Location: ../login.php");
    exit;
}

$lead_id = $_GET['id'] ?? 0;
$partner_id = $_SESSION['partner_id'];

$database = new Database();
$conn = $database->getConnection();

// Fetch Lead
$stmt = $conn->prepare("SELECT * FROM partner_leads WHERE id = ? AND partner_id = ? AND deleted_at IS NULL");
$stmt->execute([$lead_id, $partner_id]);
$lead = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lead) {
    $_SESSION['error'] = "Lead not found.";
    header("Location: index.php");
    exit;
}

// Fetch Timeline
$stmtTimeline = $conn->prepare("
    SELECT t.*, u.name as user_name 
    FROM partner_lead_timeline t
    JOIN users u ON t.created_by = u.id
    WHERE t.lead_id = ?
    ORDER BY t.created_at DESC
");
$stmtTimeline->execute([$lead_id]);
$timeline = $stmtTimeline->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = $lead['school_name'] . ' - Lead Profile';
$page = 'leads';
$topbarTitle = 'Lead Profile';
$breadcrumbs = [
    ['name' => 'Dashboard', 'url' => '../dashboard.php'],
    ['name' => 'Leads', 'url' => 'index.php'],
    ['name' => $lead['school_name'], 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

// Helper for status colors
function getStatusColor($status) {
    if (in_array($status, ['Won'])) return 'bg-emerald-100 text-emerald-800 border-emerald-200';
    if (in_array($status, ['Lost', 'Inactive'])) return 'bg-red-100 text-red-800 border-red-200';
    if (in_array($status, ['New'])) return 'bg-blue-100 text-blue-800 border-blue-200';
    if (in_array($status, ['Contacted', 'Interested'])) return 'bg-purple-100 text-purple-800 border-purple-200';
    return 'bg-amber-100 text-amber-800 border-amber-200';
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6">
    <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>

    <div class="max-w-6xl mx-auto">
        <?php if(isset($_SESSION['success'])): ?>
            <div class="bg-emerald-100 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded shadow-sm flex justify-between items-center">
                <p><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
            </div>
        <?php endif; ?>

        <!-- Profile Header -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 mb-6 flex flex-col md:flex-row justify-between items-start md:items-center">
            <div class="flex items-center gap-4 mb-4 md:mb-0">
                <div class="w-16 h-16 rounded-xl bg-gradient-to-br from-sky-500 to-indigo-600 flex items-center justify-center text-white text-2xl font-bold shadow-md">
                    <?php echo substr($lead['school_name'], 0, 1); ?>
                </div>
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-800"><?php echo htmlspecialchars($lead['school_name']); ?></h1>
                    <p class="text-slate-500 font-medium mt-1"><i class="fa-solid fa-location-dot mr-1 text-sky-500"></i> <?php echo htmlspecialchars($lead['city']); ?> <?php echo !empty($lead['state']) ? ', ' . htmlspecialchars($lead['state']) : ''; ?></p>
                </div>
            </div>
            
            <div class="flex flex-col items-end gap-3">
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider border <?php echo getStatusColor($lead['status']); ?>">
                    <?php echo $lead['status']; ?>
                </span>
                <div class="flex gap-2">
                    <?php if(!in_array($lead['status'], ['Converted', 'Lost', 'Inactive'])): ?>
                    <button type="button" onclick="document.getElementById('convertLeadModal').classList.remove('hidden')" class="bg-gradient-to-r from-emerald-500 to-teal-600 text-white hover:from-emerald-600 hover:to-teal-700 px-3 py-1.5 rounded-lg text-sm font-semibold transition-colors shadow-sm">
                        <i class="fa-solid fa-trophy mr-1"></i> Convert
                    </button>
                    <?php endif; ?>
                    <button type="button" onclick="document.getElementById('changeStatusModal').classList.remove('hidden')" class="bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 px-3 py-1.5 rounded-lg text-sm font-semibold transition-colors">
                        <i class="fa-solid fa-arrows-rotate mr-1"></i> Change Status
                    </button>
                    <a href="edit.php?id=<?php echo $lead['id']; ?>" class="bg-sky-50 hover:bg-sky-100 border border-sky-100 text-sky-700 px-3 py-1.5 rounded-lg text-sm font-semibold transition-colors">
                        <i class="fa-solid fa-pen mr-1"></i> Edit
                    </a>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Left Col: Details -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Basic Info -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                    <h3 class="text-lg font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Contact Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-y-4 gap-x-6">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase">Principal/Contact</p>
                            <p class="text-slate-800 font-medium"><?php echo htmlspecialchars($lead['principal_name'] ?: ($lead['contact_person'] ?: 'N/A')); ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase">Mobile Number</p>
                            <p class="text-slate-800 font-medium">
                                <?php echo htmlspecialchars($lead['mobile']); ?>
                                <a href="tel:<?php echo htmlspecialchars($lead['mobile']); ?>" class="ml-2 text-sky-500 hover:text-sky-600"><i class="fa-solid fa-phone"></i></a>
                            </p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase">Email Address</p>
                            <p class="text-slate-800 font-medium"><?php echo htmlspecialchars($lead['email'] ?: 'N/A'); ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase">Priority</p>
                            <p class="text-slate-800 font-medium"><?php echo htmlspecialchars($lead['priority']); ?></p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-xs font-bold text-slate-400 uppercase">Full Address</p>
                            <p class="text-slate-800 font-medium"><?php echo nl2br(htmlspecialchars($lead['address'] ?: 'N/A')); ?></p>
                        </div>
                    </div>
                </div>

                <!-- School Details -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                    <h3 class="text-lg font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">School & ERP Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-y-4 gap-x-6">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase">School Type</p>
                            <p class="text-slate-800 font-medium"><?php echo htmlspecialchars($lead['school_type'] ?: 'N/A'); ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase">Student Strength</p>
                            <p class="text-slate-800 font-medium"><?php echo htmlspecialchars($lead['student_strength'] ?: 'N/A'); ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase">Current ERP</p>
                            <p class="text-slate-800 font-medium"><?php echo htmlspecialchars($lead['current_erp'] ?: 'None/Manual'); ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase">Source</p>
                            <p class="text-slate-800 font-medium"><?php echo htmlspecialchars($lead['source']); ?></p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-xs font-bold text-slate-400 uppercase">Interested Modules</p>
                            <p class="text-slate-800 font-medium"><?php echo htmlspecialchars($lead['interested_modules'] ?: 'N/A'); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Col: Timeline -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 h-full">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-lg font-bold text-slate-800">Activity Timeline</h3>
                        <div class="flex gap-2">
                            <button type="button" onclick="document.getElementById('scheduleDemoModal').classList.remove('hidden')" class="bg-emerald-50 text-emerald-600 hover:bg-emerald-100 px-3 py-1.5 rounded-lg text-sm font-semibold transition-colors shadow-sm">
                                <i class="fa-solid fa-desktop mr-1"></i> Demo
                            </button>
                            <button type="button" onclick="document.getElementById('scheduleFollowUpModal').classList.remove('hidden')" class="bg-blue-50 text-blue-600 hover:bg-blue-100 px-3 py-1.5 rounded-lg text-sm font-semibold transition-colors shadow-sm">
                                <i class="fa-solid fa-calendar-plus mr-1"></i> Follow-up
                            </button>
                            <button type="button" onclick="document.getElementById('addActivityModal').classList.remove('hidden')" class="w-8 h-8 rounded-full bg-sky-100 text-sky-600 hover:bg-sky-200 flex justify-center items-center transition-colors shadow-sm ml-2">
                                <i class="fa-solid fa-plus"></i>
                            </button>
                        </div>
                    </div>

                    <div class="relative border-l-2 border-slate-200 ml-3 space-y-6">
                        <?php foreach($timeline as $t): 
                            $icon = 'fa-comment';
                            $bg = 'bg-slate-500';
                            switch($t['activity_type']) {
                                case 'Call': $icon = 'fa-phone'; $bg = 'bg-blue-500'; break;
                                case 'Meeting': $icon = 'fa-handshake'; $bg = 'bg-purple-500'; break;
                                case 'WhatsApp': $icon = 'fa-whatsapp'; $bg = 'bg-green-500'; break;
                                case 'Email': $icon = 'fa-envelope'; $bg = 'bg-red-500'; break;
                                case 'Created': $icon = 'fa-star'; $bg = 'bg-amber-500'; break;
                                case 'Status Changed': $icon = 'fa-arrows-rotate'; $bg = 'bg-indigo-500'; break;
                            }
                        ?>
                        <div class="relative pl-6">
                            <div class="absolute -left-3.5 top-0 w-7 h-7 rounded-full <?php echo $bg; ?> text-white flex items-center justify-center border-4 border-white shadow-sm">
                                <i class="fa-solid <?php echo $icon; ?> text-[10px]"></i>
                            </div>
                            <div>
                                <p class="text-sm font-bold text-slate-800"><?php echo $t['activity_type']; ?></p>
                                <p class="text-xs text-slate-500 mt-0.5 mb-1.5"><i class="fa-regular fa-clock mr-1"></i><?php echo date('d M Y, h:i A', strtotime($t['created_at'])); ?> by <?php echo htmlspecialchars($t['user_name']); ?></p>
                                <div class="bg-slate-50 rounded-lg p-3 text-sm text-slate-700 border border-slate-100">
                                    <?php echo nl2br(htmlspecialchars($t['description'])); ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
</main>

<!-- Add Activity Modal -->
<div id="addActivityModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-slate-800">Log Activity</h3>
            <button type="button" onclick="document.getElementById('addActivityModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form action="../controllers/LeadController.php" method="POST" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="add_timeline">
            <input type="hidden" name="lead_id" value="<?php echo $lead['id']; ?>">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-slate-700 mb-1">Activity Type</label>
                <select name="activity_type" required class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-sky-500 outline-none">
                    <option value="Call">Call</option>
                    <option value="Meeting">Meeting</option>
                    <option value="WhatsApp">WhatsApp</option>
                    <option value="Email">Email</option>
                    <option value="Visit">Visit</option>
                    <option value="Demo">Demo Scheduled/Completed</option>
                    <option value="Proposal">Proposal Sent</option>
                    <option value="Note">General Note</option>
                </select>
            </div>
            <div class="mb-6">
                <label class="block text-sm font-medium text-slate-700 mb-1">Description / Notes</label>
                <textarea name="description" required rows="4" class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-sky-500 outline-none" placeholder="What happened?"></textarea>
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="document.getElementById('addActivityModal').classList.add('hidden')" class="px-4 py-2 text-slate-600 font-semibold hover:bg-slate-50 rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-sky-600 text-white font-semibold rounded-lg hover:bg-sky-700 transition-colors">Save Activity</button>
            </div>
        </form>
    </div>
</div>

<!-- Change Status Modal -->
<div id="changeStatusModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-slate-800">Change Lead Status</h3>
            <button type="button" onclick="document.getElementById('changeStatusModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form action="../controllers/LeadController.php" method="POST" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="lead_id" value="<?php echo $lead['id']; ?>">
            
            <div class="mb-6">
                <label class="block text-sm font-medium text-slate-700 mb-1">New Status</label>
                <select name="status" required class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-sky-500 outline-none">
                    <?php 
                    $statuses = ['New', 'Contacted', 'Interested', 'Demo Scheduled', 'Demo Completed', 'Proposal Sent', 'Negotiation', 'Waiting', 'Won', 'Lost', 'Inactive'];
                    foreach($statuses as $s) {
                        $selected = ($lead['status'] === $s) ? 'selected' : '';
                        echo "<option value=\"$s\" $selected>$s</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="document.getElementById('changeStatusModal').classList.add('hidden')" class="px-4 py-2 text-slate-600 font-semibold hover:bg-slate-50 rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-sky-600 text-white font-semibold rounded-lg hover:bg-sky-700 transition-colors">Update Status</button>
            </div>
        </form>
    </div>
</div>

<!-- Schedule Demo Modal -->
<div id="scheduleDemoModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-emerald-50">
            <h3 class="text-lg font-bold text-emerald-800"><i class="fa-solid fa-desktop mr-2 text-emerald-500"></i> Schedule Demo</h3>
            <button type="button" onclick="document.getElementById('scheduleDemoModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form action="../controllers/LeadController.php" method="POST" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="schedule_demo">
            <input type="hidden" name="lead_id" value="<?php echo $lead['id']; ?>">
            
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Date</label>
                    <input type="date" name="scheduled_date" required min="<?php echo date('Y-m-d'); ?>" class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Time</label>
                    <input type="time" name="scheduled_time" required class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-slate-700 mb-1">Meeting Link (Google Meet/Zoom)</label>
                <input type="url" name="meeting_link" class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none" placeholder="https://meet.google.com/...">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-slate-700 mb-1">Presenter Name (Optional)</label>
                <input type="text" name="presenter_name" class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none" placeholder="Who will present?">
            </div>
            <div class="mb-6">
                <label class="block text-sm font-medium text-slate-700 mb-1">Agenda / Modules to cover</label>
                <textarea name="agenda" rows="2" class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none" placeholder="Key talking points..."></textarea>
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="document.getElementById('scheduleDemoModal').classList.add('hidden')" class="px-4 py-2 text-slate-600 font-semibold hover:bg-slate-50 rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-emerald-600 text-white font-semibold rounded-lg hover:bg-emerald-700 transition-colors">Schedule Demo</button>
            </div>
        </form>
    </div>
</div>

<!-- Schedule Follow-up Modal -->
<div id="scheduleFollowUpModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-blue-50">
            <h3 class="text-lg font-bold text-blue-800"><i class="fa-solid fa-calendar-plus mr-2 text-blue-500"></i> Schedule Follow-up</h3>
            <button type="button" onclick="document.getElementById('scheduleFollowUpModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form action="../controllers/LeadController.php" method="POST" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="schedule_followup">
            <input type="hidden" name="lead_id" value="<?php echo $lead['id']; ?>">
            
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Type</label>
                    <select name="follow_up_type" required class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="Phone Call">Phone Call</option>
                        <option value="WhatsApp">WhatsApp</option>
                        <option value="Email">Email</option>
                        <option value="Offline Visit">Offline Visit</option>
                        <option value="Proposal Discussion">Proposal Discussion</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Priority</label>
                    <select name="priority" required class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="Medium">Medium</option>
                        <option value="High">High</option>
                        <option value="Urgent">Urgent</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Date</label>
                    <input type="date" name="scheduled_date" required min="<?php echo date('Y-m-d'); ?>" class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Time</label>
                    <input type="time" name="scheduled_time" required class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
            </div>
            <div class="mb-6">
                <label class="block text-sm font-medium text-slate-700 mb-1">Notes / Goal</label>
                <textarea name="notes" rows="2" class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" placeholder="What do you want to achieve?"></textarea>
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="document.getElementById('scheduleFollowUpModal').classList.add('hidden')" class="px-4 py-2 text-slate-600 font-semibold hover:bg-slate-50 rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors">Schedule</button>
            </div>
        </form>
    </div>
</div>
<!-- Convert to Customer Modal -->
<div id="convertLeadModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[100] flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl overflow-hidden my-8">
        <div class="px-8 py-6 border-b border-slate-100 flex justify-between items-center bg-gradient-to-r from-emerald-600 to-teal-700 text-white">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center">
                    <i class="fa-solid fa-trophy text-xl text-amber-300"></i>
                </div>
                <div>
                    <h3 class="text-xl font-bold">Convert to Customer</h3>
                    <p class="text-emerald-100 text-sm font-medium opacity-90">Create school account and start subscription</p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('convertLeadModal').classList.add('hidden')" class="text-emerald-200 hover:text-white transition-colors"><i class="fa-solid fa-xmark text-2xl"></i></button>
        </div>
        
        <form action="../controllers/LeadController.php" method="POST" class="p-8" id="convertForm">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="convert_lead">
            <input type="hidden" name="lead_id" value="<?php echo $lead['id']; ?>">
            
            <div class="space-y-6">
                <!-- Step 1: School Info Confirmation -->
                <div class="bg-slate-50 p-5 rounded-2xl border border-slate-200">
                    <h4 class="text-sm font-bold text-slate-800 uppercase tracking-wide mb-4 flex items-center"><i class="fa-solid fa-school text-sky-500 w-5"></i> 1. School Information</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">School Name</label>
                            <input type="text" name="school_name" value="<?php echo htmlspecialchars($lead['school_name']); ?>" required class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none bg-white font-medium text-slate-700">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">School Code (Unique)</label>
                            <input type="text" name="school_code" value="<?php echo htmlspecialchars($lead['school_code'] ?? 'SCH-'.time()); ?>" required class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none bg-white font-medium text-slate-700">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Admin Email (Unique)</label>
                            <input type="email" name="admin_email" value="<?php echo htmlspecialchars($lead['email']); ?>" required class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none bg-white font-medium text-slate-700">
                            <p class="text-[10px] text-slate-400 mt-1">Will be used for School Admin login.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Admin Mobile</label>
                            <input type="text" name="admin_mobile" value="<?php echo htmlspecialchars($lead['mobile']); ?>" required class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none bg-white font-medium text-slate-700">
                        </div>
                    </div>
                </div>

                <!-- Step 2: Subscription Details -->
                <div class="bg-sky-50 p-5 rounded-2xl border border-sky-100">
                    <h4 class="text-sm font-bold text-slate-800 uppercase tracking-wide mb-4 flex items-center"><i class="fa-solid fa-file-invoice text-sky-500 w-5"></i> 2. Subscription Details</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Plan</label>
                            <select name="plan_name" required class="w-full px-4 py-2 border border-sky-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none bg-white font-medium text-slate-700">
                                <option value="Basic Plan">Basic Plan</option>
                                <option value="Pro Plan" selected>Pro Plan</option>
                                <option value="Enterprise Plan">Enterprise Plan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Subscription Amount (₹)</label>
                            <input type="number" step="0.01" name="amount" required class="w-full px-4 py-2 border border-sky-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none bg-white font-medium text-slate-700" placeholder="e.g. 50000">
                            <p class="text-[10px] text-sky-600 font-medium mt-1">Your commission will be calculated based on this amount.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Start Date</label>
                            <input type="date" name="start_date" value="<?php echo date('Y-m-d'); ?>" required class="w-full px-4 py-2 border border-sky-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none bg-white font-medium text-slate-700">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">End Date</label>
                            <input type="date" name="end_date" value="<?php echo date('Y-m-d', strtotime('+1 year')); ?>" required class="w-full px-4 py-2 border border-sky-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none bg-white font-medium text-slate-700">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Student Capacity</label>
                            <input type="number" name="student_capacity" value="1000" required class="w-full px-4 py-2 border border-sky-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none bg-white font-medium text-slate-700">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Payment Method Used</label>
                            <select name="gateway_name" required class="w-full px-4 py-2 border border-sky-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none bg-white font-medium text-slate-700">
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Cash">Cash</option>
                                <option value="Online">Online / Card / UPI</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-8 flex justify-end gap-3 pt-6 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('convertLeadModal').classList.add('hidden')" class="px-6 py-2.5 text-slate-600 font-bold hover:bg-slate-50 rounded-xl transition-colors">Cancel</button>
                <button type="submit" class="px-8 py-2.5 bg-gradient-to-r from-emerald-500 to-teal-600 text-white font-bold rounded-xl hover:from-emerald-600 hover:to-teal-700 transition-all shadow-lg shadow-emerald-200 hover:shadow-xl hover:-translate-y-0.5 flex items-center">
                    <i class="fa-solid fa-rocket mr-2"></i> Convert & Start Subscription
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
