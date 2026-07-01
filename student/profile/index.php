<?php
$page = 'profile';
$pageTitle = 'My Profile - SchoolOS';
$topbarTitle = 'My Profile';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$student_profile_id = $_SESSION['student_profile_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$student = null;

if ($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT s.*, c.class_name, sec.section_name 
            FROM students s
            LEFT JOIN classes c ON s.class_id = c.id
            LEFT JOIN sections sec ON s.section_id = sec.id
            WHERE s.id = :id AND s.school_id = :sid
            LIMIT 1
        ");
        $stmt->bindParam(':id', $student_profile_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Handle error silently or show a message
    }
}

if (!$student) {
    echo "<main class='flex-1 p-6 bg-[#f8fafc]'><div class='bg-red-50 text-red-800 p-4 rounded-xl border border-red-200'>Error: Profile details not found. Please log out and try again.</div></main>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$fullName = trim($student['first_name'] . ' ' . $student['last_name']);
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-[#f8fafc] p-6 lg:p-8">
    <div class="max-w-5xl mx-auto">
        
        <!-- Flash Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="mb-6 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-r-xl shadow-sm flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-emerald-500 text-lg"></i>
                    <p class="text-sm font-medium"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
                </div>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-xl shadow-sm flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-triangle-exclamation text-red-500 text-lg"></i>
                    <p class="text-sm font-medium"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Premium Profile Container -->
        <div class="bg-white rounded-3xl border border-slate-100 shadow-xl shadow-indigo-950/5 overflow-hidden">
            
            <!-- Cover Banner -->
            <div class="relative h-48 bg-gradient-to-r from-indigo-900 via-indigo-950 to-navy-950">
                <div class="absolute -top-24 -right-24 w-80 h-80 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-indigo-600/10 rounded-full blur-3xl pointer-events-none"></div>
            </div>
            
            <div class="px-6 lg:px-10 pb-10">
                <!-- Photo & Basic Info -->
                <div class="flex flex-col md:flex-row items-center md:items-end -mt-20 md:-mt-24 mb-10 gap-6">
                    <div class="relative group">
                        <div class="w-36 h-36 rounded-3xl border-4 border-white shadow-lg bg-white overflow-hidden flex items-center justify-center">
                            <?php if (!empty($student['photo']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/schoolos/uploads/school_' . $school_id . '/students/' . $student['photo'])): ?>
                                <img src="/schoolos/uploads/school_<?php echo $school_id; ?>/students/<?php echo htmlspecialchars($student['photo']); ?>" alt="Profile Picture" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-indigo-50 to-indigo-100/50 flex flex-col items-center justify-center text-indigo-400">
                                    <i class="fa-solid fa-user-graduate text-5xl"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="text-center md:text-left flex-1 pb-2">
                        <h2 class="text-2xl lg:text-3xl font-extrabold text-slate-900 tracking-tight">
                            <?php echo htmlspecialchars($fullName); ?>
                        </h2>
                        <div class="flex flex-wrap items-center justify-center md:justify-start gap-4 mt-2 text-sm text-slate-500 font-medium">
                            <span class="flex items-center gap-1.5 bg-indigo-50 text-indigo-700 px-3 py-1 rounded-full text-xs font-semibold">
                                <i class="fa-solid fa-user-graduate text-[10px]"></i> Student
                            </span>
                            <span class="flex items-center gap-1.5">
                                <i class="fa-solid fa-school text-slate-400"></i> <?php echo htmlspecialchars($_SESSION['school_name'] ?? 'School'); ?>
                            </span>
                            <span class="flex items-center gap-1.5">
                                <i class="fa-solid fa-chalkboard text-slate-400"></i> Class <?php echo htmlspecialchars($student['class_name'] . ' - ' . $student['section_name']); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-wrap justify-center gap-3">
                        <a href="change-password.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-300 flex items-center gap-2">
                            <i class="fa-solid fa-key"></i> Change Password
                        </a>
                    </div>
                </div>

                <!-- Main Grid Details -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    
                    <!-- Left: Contact Information & System Details -->
                    <div class="lg:col-span-1 space-y-6">
                        
                        <!-- Contact Info Card -->
                        <div class="border border-slate-100 rounded-2xl p-6 bg-slate-50/50">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-5 flex items-center gap-2">
                                <i class="fa-solid fa-envelope-open-text text-slate-400 text-sm"></i> Contact Information
                            </h3>
                            
                            <ul class="space-y-4">
                                <li class="flex items-start gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                                        <i class="fa-solid fa-envelope text-xs"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Email Address</p>
                                        <p class="text-slate-800 text-sm font-semibold truncate"><?php echo htmlspecialchars($student['email'] ?: 'Not Provided'); ?></p>
                                    </div>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                                        <i class="fa-solid fa-phone text-xs"></i>
                                    </div>
                                    <div>
                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Mobile Number</p>
                                        <p class="text-slate-800 text-sm font-semibold"><?php echo htmlspecialchars($student['mobile'] ?: 'Not Provided'); ?></p>
                                    </div>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                                        <i class="fa-solid fa-location-dot text-xs"></i>
                                    </div>
                                    <div>
                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Postal Address</p>
                                        <p class="text-slate-800 text-sm font-semibold leading-relaxed whitespace-pre-line"><?php echo htmlspecialchars($student['address'] ?: 'Not Provided'); ?></p>
                                    </div>
                                </li>
                            </ul>
                        </div>

                        <!-- Status & Registration Details -->
                        <div class="border border-slate-100 rounded-2xl p-6 bg-slate-50/50">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4 flex items-center gap-2">
                                <i class="fa-solid fa-circle-info text-slate-400 text-sm"></i> Registration Details
                            </h3>
                            <div class="space-y-3">
                                <div class="flex items-center justify-between text-sm py-1 border-b border-slate-100">
                                    <span class="text-slate-500 font-medium">Status</span>
                                    <?php if (strtolower($student['status']) === 'active'): ?>
                                        <span class="bg-emerald-100 text-emerald-800 px-2.5 py-0.5 rounded-full text-xs font-bold flex items-center gap-1">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                                        </span>
                                    <?php else: ?>
                                        <span class="bg-rose-100 text-rose-800 px-2.5 py-0.5 rounded-full text-xs font-bold flex items-center gap-1">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Inactive
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="flex items-center justify-between text-sm py-1 border-b border-slate-100">
                                    <span class="text-slate-500 font-medium">Admission No</span>
                                    <span class="text-slate-800 font-bold"><?php echo htmlspecialchars($student['admission_no'] ?: '-'); ?></span>
                                </div>
                                <div class="flex items-center justify-between text-sm py-1 border-b border-slate-100">
                                    <span class="text-slate-500 font-medium">Roll No</span>
                                    <span class="text-slate-800 font-bold"><?php echo htmlspecialchars($student['roll_no'] ?: '-'); ?></span>
                                </div>
                                <div class="flex items-center justify-between text-sm py-1">
                                    <span class="text-slate-500 font-medium">Portal Role</span>
                                    <span class="text-slate-800 font-bold">Student</span>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Right: Personal Information & Parents Info -->
                    <div class="lg:col-span-2 space-y-6">
                        
                        <!-- Personal Details Card -->
                        <div class="border border-slate-100 rounded-2xl p-6 bg-white">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-6 flex items-center gap-2">
                                <i class="fa-solid fa-id-card-clip text-slate-400 text-sm"></i> Personal Information
                            </h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">First Name</p>
                                    <p class="text-slate-800 text-base font-semibold mt-1"><?php echo htmlspecialchars($student['first_name']); ?></p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Last Name</p>
                                    <p class="text-slate-800 text-base font-semibold mt-1"><?php echo htmlspecialchars($student['last_name']); ?></p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Gender</p>
                                    <p class="text-slate-800 text-base font-semibold mt-1 capitalize"><?php echo htmlspecialchars($student['gender'] ?: 'Not Provided'); ?></p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Date of Birth</p>
                                    <p class="text-slate-800 text-base font-semibold mt-1">
                                        <?php echo !empty($student['dob']) ? date('d M, Y', strtotime($student['dob'])) : 'Not Provided'; ?>
                                    </p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Blood Group</p>
                                    <p class="text-slate-800 text-base font-semibold mt-1 text-rose-600 font-bold">
                                        <?php echo htmlspecialchars($student['blood_group'] ?: 'Not Provided'); ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Parents Info Card -->
                        <div class="border border-slate-100 rounded-2xl p-6 bg-white">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-6 flex items-center gap-2">
                                <i class="fa-solid fa-users text-slate-400 text-sm"></i> Parents Information
                            </h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Parent/Guardian Name</p>
                                    <p class="text-slate-800 text-base font-semibold mt-1"><?php echo htmlspecialchars($student['parent_name'] ?: 'Not Provided'); ?></p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Father's Mobile</p>
                                    <p class="text-slate-800 text-base font-semibold mt-1"><?php echo htmlspecialchars($student['parent_mobile'] ?: 'Not Provided'); ?></p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Mother's Mobile</p>
                                    <p class="text-slate-800 text-base font-semibold mt-1"><?php echo htmlspecialchars($student['mother_mobile'] ?: 'Not Provided'); ?></p>
                                </div>
                            </div>
                        </div>
                        
                    </div>
                    
                </div>
            </div>
            
        </div>
        
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
