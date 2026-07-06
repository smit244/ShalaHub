<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Fetch Levels for Dropdown
$levels = [];
try {
    $stmt = $conn->query("SELECT id, name, commission_percent FROM partner_levels ORDER BY commission_percent ASC");
    if($stmt) $levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {}

// Auto-generate preview Partner ID
$last_partner = $conn->query("SELECT id FROM partners ORDER BY id DESC LIMIT 1")->fetchColumn();
$next_id = ($last_partner ? $last_partner : 0) + 1;
$preview_partner_id = 'SOP' . str_pad($next_id, 6, '0', STR_PAD_LEFT);

$pageTitle = 'Add Partner - SchoolOS';
$page = 'partners';
$topbarTitle = 'Add New Partner';
$breadcrumbs = [
    ['name' => 'Partners', 'url' => 'index.php'],
    ['name' => 'Add New Partner', 'url' => '']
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
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

        <div class="flex justify-between items-end mb-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Create New Partner</h2>
                <p class="text-gray-500 text-sm mt-1">Fill out the complete partner profile below.</p>
            </div>
            <div class="flex space-x-3">
                <a href="index.php" class="px-5 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">Cancel</a>
                <button type="submit" class="px-5 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 shadow-md font-semibold flex items-center transition-colors">
                    <i class="fa-solid fa-save mr-2"></i> Save Partner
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
                                    <i class="fa-solid fa-image text-2xl"></i>
                                </div>
                                <div>
                                    <input type="file" name="profile_photo" accept="image/*" class="text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                    <p class="text-xs text-gray-400 mt-1">Recommended 500x500px, max 2MB (JPG/PNG)</p>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-5">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">First Name *</label>
                                <input type="text" name="first_name" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Last Name *</label>
                                <input type="text" name="last_name" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Company / Agency Name</label>
                                <input type="text" name="company_name" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Gender</label>
                                <select name="gender" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all bg-white">
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Date of Birth</label>
                                <input type="date" name="dob" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all text-gray-700">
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
                            <input type="email" name="email" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Login Password *</label>
                            <input type="text" name="password" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Mobile Number *</label>
                            <input type="text" name="mobile" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Alternative Mobile</label>
                            <input type="text" name="alt_mobile" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Website URL</label>
                            <input type="url" name="website" placeholder="https://" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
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
                            <textarea name="address" rows="2" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all resize-none"></textarea>
                        </div>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div class="col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">City *</label>
                                <input type="text" name="city" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">State *</label>
                                <input type="text" name="state" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Country</label>
                                <input type="text" name="country" value="India" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Pincode</label>
                                <input type="text" name="pin_code" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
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
                                <option value="Freelancer">Freelancer</option>
                                <option value="Agency">Agency</option>
                                <option value="Consultant">Consultant</option>
                                <option value="Education Advisor">Education Advisor</option>
                                <option value="IT Company">IT Company</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Aadhaar Number</label>
                            <input type="text" name="aadhaar" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all uppercase tracking-widest">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">PAN Number</label>
                            <input type="text" name="pan" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all uppercase tracking-wider">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">GST Number (Optional)</label>
                            <input type="text" name="gst" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all uppercase tracking-wider">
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
                                <input type="text" name="account_holder_name" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Bank Name</label>
                                <input type="text" name="bank_name" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Account Number</label>
                                <input type="text" name="account_number" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all font-mono tracking-wider">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">IFSC Code</label>
                                <input type="text" name="ifsc" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all uppercase tracking-wider">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Branch Name</label>
                                <input type="text" name="branch" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">UPI ID</label>
                                <input type="text" name="upi" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Upload Cancelled Cheque / Passbook (Optional)</label>
                            <input type="file" name="cancelled_cheque" accept="image/*,.pdf" class="text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200 border border-gray-200 rounded-lg w-full p-1 bg-gray-50">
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
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Partner ID (Auto)</label>
                            <div class="px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg flex items-center justify-between">
                                <span class="font-mono font-bold text-slate-700 tracking-widest"><?php echo $preview_partner_id; ?></span>
                                <i class="fa-solid fa-lock text-slate-400 text-xs"></i>
                            </div>
                            <p class="text-[10px] text-gray-500 mt-1">Generated upon saving.</p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Partner Level</label>
                            <select name="level_id" class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all bg-white font-semibold text-indigo-700">
                                <?php foreach($levels as $lvl): ?>
                                    <option value="<?php echo $lvl['id']; ?>">
                                        <?php echo htmlspecialchars($lvl['name']); ?> (<?php echo number_format($lvl['commission_percent'], 0); ?>%)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="text-[11px] text-gray-500 mt-1">Controls commission rate.</p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Territory</label>
                            <input type="text" name="territory" placeholder="e.g. Gujarat West" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Account Status</label>
                            <select name="status" class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all bg-white">
                                <option value="active">🟢 Active</option>
                                <option value="pending">🟠 Pending</option>
                                <option value="inactive">⚪ Inactive</option>
                                <option value="suspended">🔴 Suspended</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Admin Notes</label>
                            <textarea name="notes" rows="4" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none transition-all resize-none text-sm" placeholder="Internal notes (not visible to partner)..."></textarea>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </form>
</main>

<script>
    // Preview selected image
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
