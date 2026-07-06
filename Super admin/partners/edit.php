<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}
$partner_id = $_GET['id'];

$database = new Database();
$conn = $database->getConnection();

// Fetch Partner
$partner = null;
try {
    $stmt = $conn->prepare("SELECT p.*, u.name, u.email FROM partners p JOIN users u ON p.user_id = u.id WHERE p.id = :id");
    $stmt->execute([':id' => $partner_id]);
    $partner = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e) {}

if (!$partner) {
    header("Location: index.php");
    exit;
}

// Split name
$name_parts = explode(' ', $partner['name'], 2);
$first_name = $name_parts[0] ?? '';
$last_name = $name_parts[1] ?? '';

// Fetch Levels
$levels = [];
try {
    $stmt = $conn->query("SELECT id, name, commission_percent FROM partner_levels ORDER BY commission_percent ASC");
    if($stmt) $levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {}

$pageTitle = 'Edit Partner - SchoolOS';
$page = 'partners';
$topbarTitle = 'Edit Partner';
$breadcrumbs = [
    ['name' => 'Partners', 'url' => 'index.php'],
    ['name' => 'Edit ' . htmlspecialchars($partner['partner_id']), 'url' => '']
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

    <form action="controller.php" method="POST" enctype="multipart/form-data" autocomplete="off" class="max-w-6xl mx-auto space-y-6">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="partner_id" value="<?php echo $partner['id']; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

        <div class="flex justify-between items-end mb-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Edit Partner</h2>
                <p class="text-gray-500 text-sm mt-1">Updating details for <?php echo htmlspecialchars($partner['partner_id']); ?></p>
            </div>
            <div class="flex space-x-3">
                <a href="index.php" class="px-5 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">Cancel</a>
                <button type="submit" class="px-5 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 shadow-md font-semibold flex items-center transition-colors">
                    <i class="fa-solid fa-save mr-2"></i> Update Partner
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column: Main Form Sections -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- 1. Basic Information -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-slate-50 border-b border-gray-100 px-6 py-4">
                        <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-address-card text-indigo-500 mr-2"></i> Basic Information</h3>
                    </div>
                    <div class="p-6">
                        <div class="mb-6">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Profile Photo</label>
                            <div class="flex items-center space-x-4">
                                <div class="w-20 h-20 rounded-full bg-gray-100 flex items-center justify-center border-2 border-dashed border-gray-300 text-gray-400 overflow-hidden" id="photoPreview">
                                    <?php if($partner['profile_photo']): ?>
                                        <img src="/schoolos/uploads/partners/<?php echo htmlspecialchars($partner['profile_photo']); ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <i class="fa-solid fa-image text-2xl"></i>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <input type="file" name="profile_photo" accept="image/*" class="text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-5">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">First Name *</label>
                                <input type="text" name="first_name" required value="<?php echo htmlspecialchars($first_name); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Last Name *</label>
                                <input type="text" name="last_name" required value="<?php echo htmlspecialchars($last_name); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Company / Agency Name</label>
                                <input type="text" name="company_name" value="<?php echo htmlspecialchars($partner['company_name'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Gender</label>
                                <select name="gender" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all bg-white">
                                    <option value="">Select Gender</option>
                                    <option value="Male" <?php echo ($partner['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo ($partner['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                                    <option value="Other" <?php echo ($partner['gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Date of Birth</label>
                                <input type="date" name="dob" value="<?php echo htmlspecialchars($partner['dob'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all text-gray-700">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Contact Details -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-slate-50 border-b border-gray-100 px-6 py-4">
                        <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-address-book text-emerald-500 mr-2"></i> Contact Details</h3>
                    </div>
                    <div class="p-6 grid grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Email Address *</label>
                            <input type="email" name="email" required value="<?php echo htmlspecialchars($partner['email']); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Mobile Number *</label>
                            <input type="text" name="mobile" required value="<?php echo htmlspecialchars($partner['mobile']); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Alternative Mobile</label>
                            <input type="text" name="alt_mobile" value="<?php echo htmlspecialchars($partner['alt_mobile'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Website URL</label>
                            <input type="url" name="website" value="<?php echo htmlspecialchars($partner['website'] ?? ''); ?>" placeholder="https://" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                    </div>
                </div>

                <!-- 3. Address -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-slate-50 border-b border-gray-100 px-6 py-4">
                        <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-map-location-dot text-amber-500 mr-2"></i> Location & Address</h3>
                    </div>
                    <div class="p-6">
                        <div class="mb-4">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Full Address Line</label>
                            <textarea name="address" rows="2" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all resize-none"><?php echo htmlspecialchars($partner['address'] ?? ''); ?></textarea>
                        </div>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div class="col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">City *</label>
                                <input type="text" name="city" required value="<?php echo htmlspecialchars($partner['city'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">State *</label>
                                <input type="text" name="state" required value="<?php echo htmlspecialchars($partner['state'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Country</label>
                                <input type="text" name="country" value="<?php echo htmlspecialchars($partner['country'] ?? 'India'); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Pincode</label>
                                <input type="text" name="pin_code" value="<?php echo htmlspecialchars($partner['pin_code'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. Business Information -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-slate-50 border-b border-gray-100 px-6 py-4">
                        <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-briefcase text-blue-500 mr-2"></i> Business & KYC</h3>
                    </div>
                    <div class="p-6 grid grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Business Type</label>
                            <select name="business_type" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all bg-white">
                                <?php 
                                $btypes = ['Freelancer', 'Agency', 'Consultant', 'Education Advisor', 'IT Company', 'Other'];
                                foreach($btypes as $bt) {
                                    $sel = ($partner['business_type'] == $bt) ? 'selected' : '';
                                    echo "<option value=\"$bt\" $sel>$bt</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Aadhaar Number</label>
                            <input type="text" name="aadhaar" value="<?php echo htmlspecialchars($partner['aadhaar'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all uppercase tracking-widest">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">PAN Number</label>
                            <input type="text" name="pan" value="<?php echo htmlspecialchars($partner['pan'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all uppercase tracking-wider">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">GST Number</label>
                            <input type="text" name="gst" value="<?php echo htmlspecialchars($partner['gst'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all uppercase tracking-wider">
                        </div>
                    </div>
                </div>

                <!-- 5. Bank Information -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-slate-50 border-b border-gray-100 px-6 py-4">
                        <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-building-columns text-teal-500 mr-2"></i> Bank Details</h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-2 gap-5 mb-5">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Account Holder Name</label>
                                <input type="text" name="account_holder_name" value="<?php echo htmlspecialchars($partner['account_holder_name'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Bank Name</label>
                                <input type="text" name="bank_name" value="<?php echo htmlspecialchars($partner['bank_name'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Account Number</label>
                                <input type="text" name="account_number" value="<?php echo htmlspecialchars($partner['account_number'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all font-mono tracking-wider">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">IFSC Code</label>
                                <input type="text" name="ifsc" value="<?php echo htmlspecialchars($partner['ifsc'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all uppercase tracking-wider">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Branch Name</label>
                                <input type="text" name="branch" value="<?php echo htmlspecialchars($partner['branch'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">UPI ID</label>
                                <input type="text" name="upi" value="<?php echo htmlspecialchars($partner['upi'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Right Column: Settings Widget -->
            <div class="space-y-6">
                <!-- 6. Partner Settings -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden sticky top-6">
                    <div class="bg-slate-900 px-6 py-4">
                        <h3 class="text-lg font-bold text-white"><i class="fa-solid fa-gear text-slate-400 mr-2"></i> Partner Settings</h3>
                    </div>
                    <div class="p-6 space-y-5">
                        
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Partner ID</label>
                            <div class="px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-lg flex items-center justify-between cursor-not-allowed">
                                <span class="font-mono font-bold text-slate-500 tracking-widest"><?php echo htmlspecialchars($partner['partner_id']); ?></span>
                                <i class="fa-solid fa-lock text-slate-400 text-xs"></i>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Referral Code</label>
                            <div class="px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-lg flex items-center justify-between cursor-not-allowed">
                                <span class="font-mono font-bold text-slate-500 tracking-widest"><?php echo htmlspecialchars($partner['referral_code'] ?? 'N/A'); ?></span>
                                <i class="fa-solid fa-lock text-slate-400 text-xs"></i>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Partner Level</label>
                            <select name="level_id" class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all bg-white font-semibold text-indigo-700">
                                <?php foreach($levels as $lvl): ?>
                                    <?php $sel = ($partner['level_id'] == $lvl['id']) ? 'selected' : ''; ?>
                                    <option value="<?php echo $lvl['id']; ?>" <?php echo $sel; ?>>
                                        <?php echo htmlspecialchars($lvl['name']); ?> (<?php echo number_format($lvl['commission_percent'], 0); ?>%)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Territory</label>
                            <input type="text" name="territory" value="<?php echo htmlspecialchars($partner['territory'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Account Status</label>
                            <select name="status" class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all bg-white">
                                <option value="active" <?php echo ($partner['status'] == 'active') ? 'selected' : ''; ?>>🟢 Active</option>
                                <option value="pending" <?php echo ($partner['status'] == 'pending') ? 'selected' : ''; ?>>🟠 Pending</option>
                                <option value="inactive" <?php echo ($partner['status'] == 'inactive') ? 'selected' : ''; ?>>⚪ Inactive</option>
                                <option value="suspended" <?php echo ($partner['status'] == 'suspended') ? 'selected' : ''; ?>>🔴 Suspended</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Admin Notes</label>
                            <textarea name="notes" rows="4" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all resize-none text-sm"><?php echo htmlspecialchars($partner['notes'] ?? ''); ?></textarea>
                        </div>

                        <div class="pt-4 border-t border-gray-100 text-xs text-gray-500 space-y-1">
                            <p><strong>Created:</strong> <?php echo date('d M Y, h:i A', strtotime($partner['created_at'])); ?></p>
                            <p><strong>Last Updated:</strong> <?php echo date('d M Y, h:i A', strtotime($partner['updated_at'])); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</main>

<script>
    const photoInput = document.querySelector('input[name="profile_photo"]');
    const photoPreview = document.getElementById('photoPreview');

    photoInput.addEventListener('change', function(e) {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                photoPreview.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`;
            }
            reader.readAsDataURL(this.files[0]);
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
