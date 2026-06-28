<?php
$page = 'students';
$pageTitle = 'My Students - ShalaHub';
$topbarTitle = 'Students Directory';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;

$students = [];
if ($conn && $teacher_id) {
    try {
        $stmt = $conn->prepare("
            SELECT DISTINCT s.id, s.roll_no, CONCAT(s.first_name, ' ', s.last_name) as name, s.gender, s.dob, s.email, s.mobile as phone,
                   s.photo as avatar, s.parent_name, s.parent_mobile as parent_phone, '' as parent_email, s.address,
                   c.class_name
            FROM students s
            JOIN classes c ON s.class_id = c.id
            LEFT JOIN teacher_subjects ts ON s.class_id = ts.class_id AND ts.teacher_id = :tid
            LEFT JOIN class_teachers ct ON s.class_id = ct.class_id AND (ct.section_id = s.section_id OR ct.section_id = '' OR ct.section_id IS NULL) AND ct.teacher_id = :tid
            WHERE s.school_id = :sid AND s.status = 'active'
              AND (ts.teacher_id IS NOT NULL OR ct.teacher_id IS NOT NULL)
            ORDER BY c.class_name ASC, CAST(s.roll_no AS UNSIGNED) ASC
        ");
        $stmt->bindParam(':sid', $school_id);
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($students as &$st) {
            if (empty($st['avatar'])) {
                $st['avatar'] = 'https://ui-avatars.com/api/?name=' . urlencode($st['name']) . '&background=random';
            }
            if (empty($st['dob'])) {
                $st['dob'] = '2000-01-01'; // Fallback
            }
        }
    } catch (PDOException $e) {
        // Handle error silently or log
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50 relative">
    
    <div class="mb-6 flex items-center justify-between fade-up">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">All Students</h1>
            <p class="text-sm text-gray-500 mt-1">Directory of all students in classes you teach</p>
        </div>
        <div>
            <button onclick="window.print()" class="px-4 py-2 bg-white border border-gray-200 text-gray-700 text-sm font-medium rounded-lg shadow-sm hover:bg-gray-50 transition-colors">
                <i class="fa-solid fa-print mr-2"></i> Print List
            </button>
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

    <!-- Students Table -->
    <div class="panel overflow-hidden fade-up fade-up-1">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-100">
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider w-24">Class & Roll</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Student Profile</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider hidden md:table-cell">Contact</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider hidden lg:table-cell">Parent Details</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($students)): ?>
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                            No students found in your assigned classes.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach($students as $student): ?>
                    <tr class="hover:bg-gray-50/50 transition-colors group">
                        <td class="px-6 py-4">
                            <div class="text-sm font-bold text-gray-900"><?php echo htmlspecialchars($student['class_name']); ?></div>
                            <div class="text-xs text-gray-500 mt-1">Roll: <?php echo htmlspecialchars($student['roll_no']); ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <img src="<?php echo htmlspecialchars($student['avatar']); ?>" alt="Avatar" class="w-10 h-10 rounded-full border border-gray-200">
                                <div>
                                    <p class="text-sm font-bold text-gray-900"><?php echo htmlspecialchars($student['name']); ?></p>
                                    <p class="text-xs text-gray-500 mt-0.5"><?php echo htmlspecialchars($student['gender']); ?> &bull; DOB: <?php echo date('d M Y', strtotime($student['dob'])); ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 hidden md:table-cell">
                            <div class="text-sm text-gray-600">
                                <p><i class="fa-solid fa-envelope text-gray-400 mr-1 w-4"></i> <?php echo htmlspecialchars($student['email']); ?></p>
                                <p class="mt-1"><i class="fa-solid fa-phone text-gray-400 mr-1 w-4"></i> <?php echo htmlspecialchars($student['phone']); ?></p>
                            </div>
                        </td>
                        <td class="px-6 py-4 hidden lg:table-cell">
                            <div class="text-sm text-gray-600">
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($student['parent_name']); ?></p>
                                <p class="text-xs mt-0.5 text-gray-500"><?php echo htmlspecialchars($student['parent_phone']); ?></p>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex justify-end gap-2">
                                <button onclick="confirmResendPassword(<?php echo $student['id']; ?>)" class="px-3 py-1.5 text-xs font-medium text-green-600 bg-green-50 rounded-lg hover:bg-green-100 transition-colors" title="Resend Password">
                                    <i class="fa-solid fa-key"></i> Resend
                                </button>
                                <button onclick='openModal(<?php echo json_encode($student); ?>)' class="px-3 py-1.5 text-xs font-medium text-indigo-600 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition-colors">
                                    View Profile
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

<!-- Overlay & Modal for Profile View -->
<div id="profileModal" class="fixed inset-0 z-50 hidden">
    <!-- Backdrop -->
    <div class="absolute inset-0 bg-gray-900/40 backdrop-blur-sm transition-opacity" onclick="closeModal()"></div>
    
    <!-- Modal Dialog -->
    <div class="absolute right-0 top-0 bottom-0 w-full max-w-md bg-white shadow-2xl transform transition-transform translate-x-full duration-300 flex flex-col" id="modalDialog">
        
        <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 class="text-lg font-bold text-gray-900">Student Profile</h3>
            <button onclick="closeModal()" class="w-8 h-8 rounded-full hover:bg-gray-200 flex items-center justify-center text-gray-500 transition-colors">
                <i class="fa-solid fa-times"></i>
            </button>
        </div>

        <div class="p-6 flex-1 overflow-y-auto">
            <!-- Header Info -->
            <div class="text-center mb-8">
                <img id="m_avatar" src="" alt="Avatar" class="w-24 h-24 rounded-full border-4 border-indigo-50 shadow-sm mx-auto mb-3">
                <h2 id="m_name" class="text-xl font-bold text-gray-900">Student Name</h2>
                <p class="text-sm text-gray-500 mt-1">Roll No: <span id="m_roll" class="font-semibold text-gray-700"></span> &bull; <span id="m_class"></span></p>
            </div>

            <!-- Student Details -->
            <div class="mb-6">
                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">Personal Details</h4>
                <div class="bg-gray-50 rounded-xl p-4 space-y-3">
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Gender</span>
                        <span id="m_gender" class="text-sm font-medium text-gray-900"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Date of Birth</span>
                        <span id="m_dob" class="text-sm font-medium text-gray-900"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Email</span>
                        <span id="m_email" class="text-sm font-medium text-gray-900"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Phone</span>
                        <span id="m_phone" class="text-sm font-medium text-gray-900"></span>
                    </div>
                </div>
            </div>

            <!-- Parent Details -->
            <div>
                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">Parent / Guardian Details</h4>
                <div class="bg-indigo-50/50 rounded-xl p-4 space-y-3 border border-indigo-100/50">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-500 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fa-solid fa-user-tie text-xs"></i>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Parent Name</p>
                            <p id="m_pname" class="text-sm font-bold text-gray-900"></p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-500 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fa-solid fa-phone text-xs"></i>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Contact Number</p>
                            <p id="m_pphone" class="text-sm font-medium text-gray-900"></p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-500 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fa-solid fa-envelope text-xs"></i>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Email Address</p>
                            <p id="m_pemail" class="text-sm font-medium text-gray-900"></p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-500 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fa-solid fa-location-dot text-xs"></i>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Residential Address</p>
                            <p id="m_paddress" class="text-sm font-medium text-gray-900"></p>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
        
        <div class="p-4 border-t border-gray-100 bg-white flex gap-3">
            <button onclick="closeModal()" class="w-full py-2.5 border border-gray-200 text-gray-700 font-medium rounded-lg hover:bg-gray-50 transition-colors">Close</button>
        </div>
    </div>
</div>

<script>
    function openModal(student) {
        document.getElementById('profileModal').classList.remove('hidden');
        setTimeout(() => {
            document.getElementById('modalDialog').classList.remove('translate-x-full');
        }, 10);

        // Populate data
        document.getElementById('m_avatar').src = student.avatar;
        document.getElementById('m_name').innerText = student.name;
        document.getElementById('m_roll').innerText = student.roll_no;
        document.getElementById('m_class').innerText = student.class_name;
        document.getElementById('m_gender').innerText = student.gender;
        document.getElementById('m_dob').innerText = student.dob;
        document.getElementById('m_email').innerText = student.email;
        document.getElementById('m_phone').innerText = student.phone;

        document.getElementById('m_pname').innerText = student.parent_name;
        document.getElementById('m_pphone').innerText = student.parent_phone;
        document.getElementById('m_pemail').innerText = student.parent_email;
        document.getElementById('m_paddress').innerText = student.address;
    }

    function closeModal() {
        document.getElementById('modalDialog').classList.add('translate-x-full');
        setTimeout(() => {
            document.getElementById('profileModal').classList.add('hidden');
        }, 300); // Wait for transition
    }

    function confirmResendPassword(id) {
        if (confirm('Are you sure you want to generate a new password and email it to this student? The current password will be invalidated immediately.')) {
            window.location.href = '../helpers/resend_password.php?id=' + id;
        }
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
