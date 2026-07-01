<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}

require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

// Add Event/Holiday
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_calendar_entry'])) {
    $title = trim($_POST['title']);
    $type = $_POST['type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'] ?: $start_date; // if end date is empty, same as start
    $description = trim($_POST['description']);

    if (!empty($title) && !empty($type) && !empty($start_date)) {
        $stmt = $conn->prepare("INSERT INTO academic_calendar (school_id, title, type, start_date, end_date, description) VALUES (:sid, :title, :type, :start_date, :end_date, :description)");
        $stmt->execute([
            ':sid' => $school_id,
            ':title' => $title,
            ':type' => $type,
            ':start_date' => $start_date,
            ':end_date' => $end_date,
            ':description' => $description
        ]);
        $_SESSION['success'] = "$type added to the calendar successfully!";
    } else {
        $_SESSION['error'] = "Please fill in all required fields.";
    }
    header("Location: calendar.php");
    exit;
}

// Delete Event/Holiday
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_entry'])) {
    $entry_id = $_POST['entry_id'];
    $stmt = $conn->prepare("DELETE FROM academic_calendar WHERE id = :id AND school_id = :sid");
    $stmt->execute([':id' => $entry_id, ':sid' => $school_id]);
    $_SESSION['success'] = "Entry deleted successfully.";
    header("Location: calendar.php");
    exit;
}

$page = 'academic_calendar';
$pageTitle = 'Academic Calendar - Schoolos';
$topbarTitle = 'Calendar Management';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

// Fetch Calendar Entries
$entries = [];
if ($conn) {
    $stmt = $conn->prepare("SELECT * FROM academic_calendar WHERE school_id = :sid ORDER BY start_date ASC");
    $stmt->execute([':sid' => $school_id]);
    $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto">
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Academic Calendar</h1>
                <p class="text-sm text-gray-500 mt-1">Manage school holidays, events, and important dates.</p>
            </div>
            <div class="mt-4 md:mt-0 flex gap-2">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                    <span class="w-2 h-2 bg-red-500 rounded-full mr-2"></span> Holiday
                </span>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-indigo-100 text-indigo-800">
                    <span class="w-2 h-2 bg-indigo-500 rounded-full mr-2"></span> Event
                </span>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg: grid-cols-1 md:grid-cols-3  gap-6">
            
            <!-- Left: Add New Entry Form -->
            <div class="space-y-6">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h3 class="font-semibold text-gray-800 mb-4 pb-2 border-b"><i class="fa-solid fa-calendar-plus text-blue-500 mr-2"></i> Add New Entry</h3>
                    <form method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="add_calendar_entry" value="1">
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Title *</label>
                            <input type="text" name="title" required placeholder="e.g. Diwali Vacation" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Type *</label>
                            <select name="type" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm">
                                <option value="Holiday">Holiday</option>
                                <option value="Event">Event</option>
                            </select>
                        </div>
                        <div class="grid  grid-cols-1 md:grid-cols-2  gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Start Date *</label>
                                <input type="date" name="start_date" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                                <input type="date" name="end_date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Description (Optional)</label>
                            <textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm"></textarea>
                        </div>
                        
                        <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm">
                            Save to Calendar
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right: List of Entries -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-4 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
                        <h3 class="font-semibold text-gray-800"><i class="fa-regular fa-calendar-days text-blue-500 mr-2"></i> Upcoming Calendar</h3>
                        <span class="text-sm font-medium bg-blue-100 text-blue-800 py-1 px-3 rounded-full"><?php echo count($entries); ?> Entries</span>
                    </div>
                    
                    <?php if (empty($entries)): ?>
                        <div class="p-12 text-center">
                            <i class="fa-regular fa-calendar text-5xl text-gray-300 mb-4"></i>
                            <h3 class="text-lg font-medium text-gray-900">Calendar is Empty</h3>
                            <p class="text-gray-500 mt-1">No holidays or events have been scheduled yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="divide-y divide-gray-100">
                            <?php foreach($entries as $entry): 
                                $isEvent = $entry['type'] === 'Event';
                                $colorClass = $isEvent ? 'text-indigo-600 bg-indigo-50 border-indigo-200' : 'text-red-600 bg-red-50 border-red-200';
                            ?>
                                <div class="p-4 hover:bg-gray-50 transition-colors flex justify-between items-start">
                                    <div class="flex gap-4">
                                        <div class="w-14 h-14 rounded-xl flex flex-col items-center justify-center border <?php echo $colorClass; ?>">
                                            <span class="text-xs font-bold uppercase"><?php echo date('M', strtotime($entry['start_date'])); ?></span>
                                            <span class="text-xl font-bold leading-none"><?php echo date('d', strtotime($entry['start_date'])); ?></span>
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <h4 class="font-bold text-gray-900"><?php echo htmlspecialchars($entry['title']); ?></h4>
                                                <?php if($entry['start_date'] !== $entry['end_date']): ?>
                                                    <span class="text-xs font-medium text-gray-500 bg-gray-100 px-2 py-0.5 rounded">
                                                        Until <?php echo date('M d', strtotime($entry['end_date'])); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <p class="text-xs font-medium <?php echo $isEvent ? 'text-indigo-600' : 'text-red-600'; ?> uppercase tracking-wider mt-0.5"><?php echo $entry['type']; ?></p>
                                            <?php if($entry['description']): ?>
                                                <p class="text-sm text-gray-600 mt-2"><?php echo nl2br(htmlspecialchars($entry['description'])); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div>
                                        <form method="POST" onsubmit="return confirm('Are you sure you want to delete this calendar entry?');">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                            <input type="hidden" name="delete_entry" value="1">
                                            <input type="hidden" name="entry_id" value="<?php echo $entry['id']; ?>">
                                            <button type="submit" class="text-red-400 hover:text-red-600 p-2 rounded-lg hover:bg-red-50 transition-colors" title="Delete">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

