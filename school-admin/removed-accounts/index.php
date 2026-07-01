<?php
$page = 'removed-accounts';
$pageTitle = 'Removed Accounts Directory - Schoolos';
$topbarTitle = 'Removed Accounts Directory';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$removed_list = [];
if ($conn) {
    try {
        $query = "SELECT * FROM removed_accounts WHERE school_id = :sid ORDER BY removed_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $removed_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error fetching removed accounts: " . $e->getMessage();
    }
}

// Handle permanent deletion if requested
if (isset($_GET['action']) && $_GET['action'] === 'delete_perm' && isset($_GET['id'])) {
    $remove_id = $_GET['id'];
    if ($conn) {
        try {
            $stmtDel = $conn->prepare("DELETE FROM removed_accounts WHERE id = :id AND school_id = :sid");
            $stmtDel->execute([':id' => $remove_id, ':sid' => $school_id]);
            $_SESSION['success'] = "Account record permanently deleted from archives.";
            echo "<script>window.location.href='index.php';</script>";
            exit;
        } catch (PDOException $e) {
            $_SESSION['error'] = "Failed to delete archived record.";
        }
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-trash-can text-red-500"></i> Removed Accounts
            </h1>
            <p class="text-sm text-gray-500 mt-1">Directory of removed students, teachers, and staff members (Office Executives).</p>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-lg shadow-sm">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg shadow-sm">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Filter & Search Bar -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex flex-col md:flex-row gap-4 items-center justify-between">
        <div class="relative w-full md:w-96">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
            </div>
            <input type="text" id="searchInput" class="pl-10 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 transition-colors text-sm" placeholder="Search by name, email, phone...">
        </div>
        
        <!-- Role Filters -->
        <div class="flex gap-1 bg-gray-100 p-1 rounded-lg">
            <button onclick="filterRole('all')" id="btn-all" class="role-filter-btn px-4 py-1.5 rounded-md text-xs font-semibold bg-white text-gray-800 shadow-sm transition-all">All</button>
            <button onclick="filterRole('student')" id="btn-student" class="role-filter-btn px-4 py-1.5 rounded-md text-xs font-semibold text-gray-600 hover:text-gray-900 transition-all">Students</button>
            <button onclick="filterRole('teacher')" id="btn-teacher" class="role-filter-btn px-4 py-1.5 rounded-md text-xs font-semibold text-gray-600 hover:text-gray-900 transition-all">Teachers</button>
            <button onclick="filterRole('office_executive')" id="btn-office_executive" class="role-filter-btn px-4 py-1.5 rounded-md text-xs font-semibold text-gray-600 hover:text-gray-900 transition-all">Staff</button>
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="removedTable">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                        <th class="p-4">Account Details</th>
                        <th class="p-4">Role</th>
                        <th class="p-4">Contact</th>
                        <th class="p-4">Date Removed</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($removed_list)): ?>
                        <tr>
                            <td colspan="5" class="p-8 text-center text-gray-500">
                                <i class="fa-solid fa-trash-can text-4xl mb-3 text-gray-300"></i>
                                <p class="text-sm font-medium">No removed accounts found in the archives.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($removed_list as $row): ?>
                            <tr class="hover:bg-gray-50 transition-colors removed-row" data-role="<?php echo htmlspecialchars($row['role']); ?>">
                                <td class="p-4">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 rounded-full bg-red-50 text-red-600 flex items-center justify-center mr-3 font-bold text-sm border border-red-100">
                                            <?php echo strtoupper(substr($row['name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <p class="font-medium text-gray-900"><?php echo htmlspecialchars($row['name']); ?></p>
                                            <span class="text-[10px] bg-gray-100 text-gray-600 px-2 py-0.5 rounded font-mono uppercase tracking-wide">ID: <?php echo htmlspecialchars($row['original_id']); ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4">
                                    <?php 
                                    if ($row['role'] === 'student') {
                                        echo '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800"><i class="fa-solid fa-graduation-cap mr-1"></i> Student</span>';
                                    } elseif ($row['role'] === 'teacher') {
                                        echo '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800"><i class="fa-solid fa-chalkboard-user mr-1"></i> Teacher</span>';
                                    } else {
                                        echo '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-100 text-purple-800"><i class="fa-solid fa-user-tie mr-1"></i> Staff</span>';
                                    }
                                    ?>
                                </td>
                                <td class="p-4">
                                    <p class="text-sm text-gray-600"><i class="fa-regular fa-envelope text-gray-400 mr-1 w-4"></i> <?php echo htmlspecialchars($row['email']); ?></p>
                                    <p class="text-sm text-gray-500 mt-1"><i class="fa-solid fa-phone text-gray-400 mr-1 w-4"></i> <?php echo htmlspecialchars($row['phone'] ?: 'N/A'); ?></p>
                                </td>
                                <td class="p-4 text-sm text-gray-600 font-medium">
                                    <?php echo date('M d, Y h:i A', strtotime($row['removed_at'])); ?>
                                </td>
                                <td class="p-4 text-right">
                                    <div class="flex justify-end space-x-2">
                                        <button onclick="viewData(<?php echo htmlspecialchars(json_encode($row)); ?>)" class="text-indigo-600 hover:text-indigo-900 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-lg text-xs font-bold transition-colors flex items-center gap-1" title="View Historical Details">
                                            <i class="fa-solid fa-eye"></i> View Data
                                        </button>
                                        <button onclick="confirmDelete(<?php echo $row['id']; ?>)" class="text-red-500 hover:text-red-700 bg-red-50 hover:bg-red-100 p-1.5 rounded-lg transition-colors" title="Delete Permanently">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- Historical Details Modal -->
<div id="detailsModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center backdrop-blur-sm transition-opacity duration-300 opacity-0">
    <div class="bg-white rounded-2xl shadow-2xl p-6 max-w-2xl w-full transform scale-95 transition-transform duration-300 mx-4 max-h-[85vh] flex flex-col">
        <div class="flex justify-between items-center border-b pb-4 mb-4">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-database text-indigo-600 text-lg"></i>
                <h3 class="text-xl font-bold text-gray-900" id="modalTitle">Archived Data Profile</h3>
            </div>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark text-xl"></i></button>
        </div>
        
        <div class="overflow-y-auto flex-1 space-y-4 text-sm" id="modalBody">
            <!-- Dynamic data will be generated here -->
        </div>

        <div class="border-t pt-4 mt-4 flex justify-end">
            <button onclick="closeModal()" class="bg-gray-150 hover:bg-gray-200 text-gray-800 font-semibold py-2 px-5 rounded-xl transition-colors">Close</button>
        </div>
    </div>
</div>

<script>
// Filter by Role
let currentFilterRole = 'all';

function filterRole(role) {
    currentFilterRole = role;
    
    // Update active button styling
    document.querySelectorAll('.role-filter-btn').forEach(btn => {
        btn.classList.remove('bg-white', 'text-gray-800', 'shadow-sm');
        btn.classList.add('text-gray-600', 'hover:text-gray-900');
    });
    
    const activeBtn = document.getElementById('btn-' + role);
    activeBtn.classList.add('bg-white', 'text-gray-800', 'shadow-sm');
    activeBtn.classList.remove('text-gray-600', 'hover:text-gray-900');
    
    applyFilters();
}

// Client-side search and role filter combined
document.getElementById('searchInput').addEventListener('keyup', applyFilters);

function applyFilters() {
    let filterSearch = document.getElementById('searchInput').value.toLowerCase();
    let rows = document.querySelectorAll('#removedTable tbody tr.removed-row');
    
    rows.forEach(row => {
        let role = row.getAttribute('data-role');
        let text = row.textContent.toLowerCase();
        
        let matchRole = (currentFilterRole === 'all' || role === currentFilterRole);
        let matchSearch = text.includes(filterSearch);
        
        if (matchRole && matchSearch) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Modal handling
const modal = document.getElementById('detailsModal');
const modalContent = modal.querySelector('div.bg-white');

function viewData(rowData) {
    const title = document.getElementById('modalTitle');
    const body = document.getElementById('modalBody');
    
    title.textContent = rowData.name + " (" + rowData.role.toUpperCase().replace('_', ' ') + ") - Archived Profile";
    
    let detailsJson = {};
    try {
        detailsJson = JSON.parse(rowData.details);
    } catch(e) {
        detailsJson = rowData.details;
    }
    
    let html = `
        <div class="grid grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl border">
            <div>
                <p class="text-xs text-gray-500 font-bold uppercase">Archive Record ID</p>
                <p class="font-semibold text-gray-800">${rowData.id}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 font-bold uppercase">Original Table ID</p>
                <p class="font-semibold text-gray-800">${rowData.original_id}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 font-bold uppercase">Registered Email</p>
                <p class="font-semibold text-gray-800">${rowData.email}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 font-bold uppercase">Mobile Number</p>
                <p class="font-semibold text-gray-800">${rowData.phone || 'N/A'}</p>
            </div>
            <div class="col-span-2">
                <p class="text-xs text-gray-500 font-bold uppercase">Removal Timestamp</p>
                <p class="font-semibold text-gray-800">${rowData.removed_at}</p>
            </div>
        </div>
        
        <div>
            <h4 class="font-bold text-gray-700 mb-2 border-b pb-1"><i class="fa-solid fa-code text-xs mr-1 text-gray-400"></i> Full Serialized Metadata</h4>
            <div class="bg-gray-900 text-gray-100 p-4 rounded-xl font-mono text-xs overflow-x-auto max-h-64 select-all whitespace-pre-wrap">${JSON.stringify(detailsJson, null, 2)}</div>
        </div>
    `;
    
    body.innerHTML = html;
    
    modal.classList.remove('hidden');
    setTimeout(() => {
        modal.classList.remove('opacity-0');
        modalContent.classList.remove('scale-95');
    }, 10);
}

function closeModal() {
    modal.classList.add('opacity-0');
    modalContent.classList.add('scale-95');
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

function confirmDelete(id) {
    if (confirm('Are you sure you want to PERMANENTLY delete this archived record? This action is irreversible.')) {
        window.location.href = 'index.php?action=delete_perm&id=' + id;
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
