<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$ticket_id = $_GET['id'] ?? 0;
$database = new Database();
$conn = $database->getConnection();
$ticket = null;

try {
    $query = "SELECT st.*, sch.school_name, sch.email as school_email, sch.phone as school_phone
              FROM support_tickets st 
              LEFT JOIN schools sch ON st.school_id = sch.id 
              WHERE st.id = :id LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $ticket_id);
    $stmt->execute();
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Fetch replies
    $replies = [];
    $r_query = "SELECT * FROM ticket_replies WHERE ticket_id = :id ORDER BY created_at ASC";
    $r_stmt = $conn->prepare($r_query);
    $r_stmt->bindParam(':id', $ticket_id);
    $r_stmt->execute();
    $replies = $r_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!$ticket) {
        $_SESSION['error'] = "Ticket not found.";
        header("Location: index.php");
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching ticket details.";
    header("Location: index.php");
    exit;
}

$pageTitle = 'View Ticket - SchoolOS';
$page = 'support';
$topbarTitle = 'Ticket Details';
$backUrl = 'index.php';
$breadcrumbs = [
    ['name' => 'Support', 'url' => 'index.php'],
    ['name' => 'Ticket #' . str_pad($ticket['id'], 4, '0', STR_PAD_LEFT), 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
            <?php if(isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                </div>
            <?php endif; ?>
            <?php if(isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
                </div>
            <?php endif; ?>

            <div class="max-w-5xl mx-auto grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Ticket Content -->
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                        <div class="flex justify-between items-start mb-4">
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($ticket['subject']); ?></h3>
                            <?php if ($ticket['status'] == 'open'): ?>
                                <span class="px-3 py-1 rounded-full text-sm font-semibold bg-red-100 text-red-800 border border-red-200">OPEN</span>
                            <?php elseif ($ticket['status'] == 'pending'): ?>
                                <span class="px-3 py-1 rounded-full text-sm font-semibold bg-yellow-100 text-yellow-800 border border-yellow-200">PENDING</span>
                            <?php else: ?>
                                <span class="px-3 py-1 rounded-full text-sm font-semibold bg-green-100 text-green-800 border border-green-200">CLOSED</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="prose max-w-none text-gray-600 mb-6 bg-gray-50 p-4 rounded-lg border border-gray-100 whitespace-pre-wrap"><?php echo htmlspecialchars($ticket['description']); ?></div>

                        <!-- Replies Section -->
                        <div class="mt-8">
                            <h4 class="text-lg font-bold text-gray-800 mb-4 border-b pb-2">Conversation History</h4>
                            
                            <div class="space-y-4 mb-6 max-h-96 overflow-y-auto pr-2">
                                <?php if(empty($replies)): ?>
                                    <p class="text-gray-500 text-sm text-center py-4 bg-gray-50 rounded-lg border border-dashed border-gray-200">No replies yet. Start the conversation!</p>
                                <?php else: ?>
                                    <?php foreach($replies as $reply): ?>
                                        <?php if($reply['sender_type'] === 'admin'): ?>
                                            <!-- Admin Reply -->
                                            <div class="flex flex-col items-end">
                                                <div class="bg-indigo-600 text-white p-3 rounded-2xl rounded-tr-none max-w-[85%] shadow-sm">
                                                    <p class="text-sm whitespace-pre-wrap"><?php echo htmlspecialchars($reply['message']); ?></p>
                                                </div>
                                                <span class="text-[10px] text-gray-400 mt-1 font-medium"><i class="fa-solid fa-user-shield mr-1"></i>You (Admin) • <?php echo date('d M Y, h:i A', strtotime($reply['created_at'])); ?></span>
                                            </div>
                                        <?php else: ?>
                                            <!-- School Reply -->
                                            <div class="flex flex-col items-start">
                                                <div class="bg-gray-100 text-gray-800 p-3 rounded-2xl rounded-tl-none max-w-[85%] shadow-sm border border-gray-200">
                                                    <p class="text-sm whitespace-pre-wrap"><?php echo htmlspecialchars($reply['message']); ?></p>
                                                </div>
                                                <span class="text-[10px] text-gray-400 mt-1 font-medium"><i class="fa-solid fa-school mr-1"></i>School • <?php echo date('d M Y, h:i A', strtotime($reply['created_at'])); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <!-- Reply Form -->
                            <?php if($ticket['status'] != 'closed'): ?>
                                <form action="reply.php" method="POST" class="bg-gray-50 p-4 rounded-xl border border-gray-200">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                                    <textarea name="message" rows="3" required placeholder="Type your reply here..." class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none mb-3 text-sm"></textarea>
                                    <div class="flex justify-end">
                                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-6 rounded-lg shadow-sm transition-colors flex items-center text-sm">
                                            <i class="fa-solid fa-paper-plane mr-2"></i> Send Reply
                                        </button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="bg-red-50 text-red-600 p-4 rounded-xl text-center text-sm font-medium border border-red-100">
                                    <i class="fa-solid fa-lock mr-2"></i> This ticket is closed. You cannot reply to it anymore.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Ticket Sidebar/Actions -->
                <div class="space-y-6">
                    <!-- School Info -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                        <h4 class="text-sm font-bold text-gray-400 uppercase tracking-wider mb-4">School Details</h4>
                        <div class="flex items-center mb-4">
                            <div class="h-10 w-10 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-lg mr-3">
                                <?php echo strtoupper(substr($ticket['school_name'] ?? 'U', 0, 1)); ?>
                            </div>
                            <div>
                                <p class="font-bold text-gray-800"><?php echo htmlspecialchars($ticket['school_name'] ?? 'Unknown School'); ?></p>
                            </div>
                        </div>
                        <div class="space-y-2 text-sm text-gray-600">
                            <p><i class="fa-regular fa-envelope w-5"></i> <?php echo htmlspecialchars($ticket['school_email'] ?? 'N/A'); ?></p>
                            <p><i class="fa-solid fa-phone w-5"></i> <?php echo htmlspecialchars($ticket['school_phone'] ?? 'N/A'); ?></p>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                        <h4 class="text-sm font-bold text-gray-400 uppercase tracking-wider mb-4">Update Status</h4>
                        <form action="update_status.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <input type="hidden" name="id" value="<?php echo $ticket['id']; ?>">
                            <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white mb-4">
                                <option value="open" <?php echo ($ticket['status'] == 'open') ? 'selected' : ''; ?>>Open</option>
                                <option value="pending" <?php echo ($ticket['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                <option value="closed" <?php echo ($ticket['status'] == 'closed') ? 'selected' : ''; ?>>Closed (Resolved)</option>
                            </select>
                            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg shadow transition-colors">
                                Save Status
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
