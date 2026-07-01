<?php
$page = 'timetable-settings';
$pageTitle = 'Rooms & Labs Configuration - Schoolos';
$topbarTitle = 'Rooms & Labs Configuration';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$message = '';
$error = '';

// Handle Add/Edit Room
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_room'])) {
    $room_id = intval($_POST['room_id'] ?? 0);
    $room_number = trim($_POST['room_number'] ?? '');
    $capacity = intval($_POST['capacity'] ?? 40);
    $is_lab = isset($_POST['is_lab']) ? 1 : 0;
    $lab_type = $is_lab ? trim($_POST['lab_type'] ?? '') : null;

    if ($room_number) {
        try {
            if ($room_id > 0) {
                $stmt = $conn->prepare("UPDATE rooms SET room_number = :rn, capacity = :cap, is_lab = :islab, lab_type = :lt WHERE id = :id AND school_id = :sid");
                $stmt->execute([':rn' => $room_number, ':cap' => $capacity, ':islab' => $is_lab, ':lt' => $lab_type, ':id' => $room_id, ':sid' => $school_id]);
                $message = "Room updated successfully.";
            } else {
                $stmt = $conn->prepare("INSERT INTO rooms (school_id, room_number, capacity, is_lab, lab_type) VALUES (:sid, :rn, :cap, :islab, :lt)");
                $stmt->execute([':sid' => $school_id, ':rn' => $room_number, ':cap' => $capacity, ':islab' => $is_lab, ':lt' => $lab_type]);
                $message = "Room added successfully.";
            }
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    } else {
        $error = "Room Number is required.";
    }
}

// Handle Delete Room
if (isset($_GET['delete'])) {
    $room_id = intval($_GET['delete']);
    try {
        $stmt = $conn->prepare("DELETE FROM rooms WHERE id = :id AND school_id = :sid");
        $stmt->execute([':id' => $room_id, ':sid' => $school_id]);
        $message = "Room deleted successfully.";
    } catch (PDOException $e) {
        $error = "Cannot delete room. It might be in use.";
    }
}

// Fetch all rooms
$rooms = [];
if ($conn) {
    $stmt = $conn->prepare("SELECT * FROM rooms WHERE school_id = :sid ORDER BY room_number ASC");
    $stmt->execute([':sid' => $school_id]);
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8">
    <div class="max-w-7xl mx-auto fade-up">
        <div class="flex items-center justify-between mb-7">
            <div>
                <a href="settings.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Timetable Settings</a>
                <h1 class="text-2xl font-bold text-gray-900">Rooms & Labs Configuration</h1>
                <p class="text-sm text-gray-500 mt-1">Manage classrooms, computer labs, science labs, etc.</p>
            </div>
            <button type="button" onclick="document.getElementById('roomModal').classList.remove('hidden')" class="bg-indigo-600 text-white px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-plus mr-2"></i> Add New Room
            </button>
        </div>

        <?php if ($message): ?>
            <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-check text-emerald-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo $message; ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-rose-50 border border-rose-100 text-rose-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-exclamation text-rose-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50/50 border-b border-gray-100 text-[11px] uppercase tracking-wider text-gray-400 font-bold">
                            <th class="px-6 py-4">Room Number</th>
                            <th class="px-6 py-4">Type</th>
                            <th class="px-6 py-4 text-center">Capacity</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php if (empty($rooms)): ?>
                            <tr><td colspan="4" class="px-6 py-8 text-center text-gray-500">No rooms found. Please add a room.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rooms as $room): ?>
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="px-6 py-4 font-semibold text-gray-800">
                                        <i class="fa-solid fa-door-open text-gray-400 mr-2 text-sm"></i>
                                        <?php echo htmlspecialchars($room['room_number']); ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($room['is_lab']): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-teal-100 text-teal-800">
                                                Lab: <?php echo htmlspecialchars($room['lab_type']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                Classroom
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-center font-medium text-gray-600">
                                        <?php echo $room['capacity']; ?> Students
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <button onclick="editRoom(<?php echo htmlspecialchars(json_encode($room)); ?>)" class="text-indigo-500 hover:text-indigo-700 p-2"><i class="fa-solid fa-pen-to-square"></i></button>
                                        <a href="rooms.php?delete=<?php echo $room['id']; ?>" onclick="return confirm('Delete this room?')" class="text-rose-500 hover:text-rose-700 p-2"><i class="fa-solid fa-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</main>

<!-- Room Modal -->
<div id="roomModal" class="fixed inset-0 bg-gray-900/50 hidden items-center justify-center z-50 backdrop-blur-sm transition-all flex">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md mx-4 overflow-hidden fade-up">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 class="font-bold text-gray-900 text-lg" id="modalTitle">Add Room/Lab</h3>
            <button type="button" onclick="document.getElementById('roomModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>
        <form method="POST" action="">
            <div class="p-6">
                <input type="hidden" name="room_id" id="form_room_id" value="0">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Room Number/Name *</label>
                    <input type="text" name="room_number" id="form_room_number" required class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Capacity</label>
                    <input type="number" name="capacity" id="form_capacity" value="40" required class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div class="mb-4">
                    <label class="flex items-center">
                        <input type="checkbox" name="is_lab" id="form_is_lab" value="1" onchange="document.getElementById('labTypeDiv').classList.toggle('hidden', !this.checked)" class="w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                        <span class="ml-2 text-sm text-gray-700 font-medium">This is a Lab</span>
                    </label>
                </div>

                <div class="mb-4 hidden" id="labTypeDiv">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Lab Type</label>
                    <input type="text" name="lab_type" id="form_lab_type" placeholder="e.g. Computer, Science" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500">
                </div>
            </div>
            
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex justify-end gap-3">
                <button type="button" onclick="document.getElementById('roomModal').classList.add('hidden')" class="px-5 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
                <button type="submit" name="save_room" class="px-5 py-2 text-sm font-medium text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition-colors shadow-sm">Save Room</button>
            </div>
        </form>
    </div>
</div>

<script>
function editRoom(room) {
    document.getElementById('modalTitle').innerText = 'Edit Room/Lab';
    document.getElementById('form_room_id').value = room.id;
    document.getElementById('form_room_number').value = room.room_number;
    document.getElementById('form_capacity').value = room.capacity;
    
    const isLabCheckbox = document.getElementById('form_is_lab');
    isLabCheckbox.checked = room.is_lab == 1;
    
    document.getElementById('labTypeDiv').classList.toggle('hidden', !isLabCheckbox.checked);
    document.getElementById('form_lab_type').value = room.lab_type || '';
    
    document.getElementById('roomModal').classList.remove('hidden');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
