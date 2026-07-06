<?php
session_start();
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../Super admin/config/database.php';
$database = new Database();
$pdo = $database->getConnection();

$page = 'add_school';
$pageTitle = "Onboard New School";

$partner_id = $_SESSION['partner_id'];

// Get active plans
$stmt = $pdo->prepare("SELECT id, plan_name, billing_type, yearly_price, per_student_price, monthly_price FROM plans WHERE status = 'active'");
$stmt->execute();
$plans = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get partner's current commission percentage
$stmt = $pdo->prepare("
    SELECT p.id, l.commission_percent, cs.default_tds_percent 
    FROM partners p 
    LEFT JOIN partner_levels l ON p.level_id = l.id 
    CROSS JOIN partner_commission_settings cs
    WHERE p.id = ? LIMIT 1
");
$stmt->execute([$partner_id]);
$partnerData = $stmt->fetch(PDO::FETCH_ASSOC);

$commissionPercent = $partnerData['commission_percent'] ?? 0;
$tdsPercent = $partnerData['default_tds_percent'] ?? 0;

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-4 md:p-6 lg:p-8">
            
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-slate-900">Onboard New School</h1>
                <p class="text-slate-500 text-sm">Register a school and set up their subscription.</p>
            </div>

            <div id="alertBox" class="hidden mb-4 p-4 rounded-lg text-sm font-medium"></div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Form Column -->
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6">
                        <form id="addSchoolForm">
                            <h3 class="text-lg font-bold text-slate-800 border-b pb-2 mb-4">School Details</h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1">School Name *</label>
                                    <input type="text" name="school_name" required class="form-input" placeholder="e.g. Sunrise Public School">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1">School Code (Unique) *</label>
                                    <input type="text" name="school_code" required class="form-input" placeholder="e.g. SUNRISE001">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Email Address *</label>
                                    <input type="email" name="email" required class="form-input" placeholder="admin@school.com">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Phone Number *</label>
                                    <input type="text" name="phone" required class="form-input" placeholder="+91 9876543210">
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Address</label>
                                    <textarea name="address" rows="2" class="form-input" placeholder="School full address"></textarea>
                                </div>
                            </div>

                            <h3 class="text-lg font-bold text-slate-800 border-b pb-2 mb-4">Subscription Plan</h3>
                            
                            <div class="grid grid-cols-1 gap-4 mb-6">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Select Plan *</label>
                                    <select name="plan_id" id="plan_id" required class="form-input" onchange="calculateCommission()">
                                        <option value="">-- Choose a Plan --</option>
                                        <?php foreach($plans as $plan): 
                                            if ($plan['billing_type'] === 'student') {
                                                $displayPrice = "₹" . number_format($plan['per_student_price'], 2) . "/student/year";
                                                $dataPrice = $plan['per_student_price'];
                                            } else if ($plan['yearly_price'] > 0) {
                                                $displayPrice = "₹" . number_format($plan['yearly_price'], 2) . "/year";
                                                $dataPrice = $plan['yearly_price'];
                                            } else {
                                                $displayPrice = "₹" . number_format($plan['monthly_price'], 2) . "/month";
                                                $dataPrice = $plan['monthly_price'];
                                            }
                                        ?>
                                            <option value="<?php echo $plan['id']; ?>" data-price="<?php echo $dataPrice; ?>" data-type="<?php echo $plan['billing_type']; ?>">
                                                <?php echo htmlspecialchars($plan['plan_name']); ?> - <?php echo $displayPrice; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div id="students_container" class="hidden">
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Estimated Students *</label>
                                    <input type="number" name="estimated_students" id="estimated_students" class="form-input" min="1" value="100" oninput="calculateCommission()">
                                    <p class="text-xs text-slate-500 mt-1">Used to estimate commission for Per-Student plans.</p>
                                </div>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" id="submitBtn" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium transition-colors flex items-center">
                                    <i class="fa-solid fa-paper-plane mr-2"></i> Submit Registration
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Preview Column -->
                <div class="lg:col-span-1">
                    <div class="bg-gradient-to-br from-slate-800 to-slate-900 rounded-xl shadow-lg border border-slate-700 p-6 text-white sticky top-24">
                        <h3 class="text-lg font-bold mb-4 flex items-center">
                            <i class="fa-solid fa-calculator text-blue-400 mr-2"></i> Commission Preview
                        </h3>
                        
                        <div class="space-y-4">
                            <div class="flex justify-between items-center border-b border-slate-700 pb-2">
                                <span class="text-slate-300 text-sm">Plan Price</span>
                                <span class="font-bold" id="prev_price">₹0.00</span>
                            </div>
                            
                            <div class="flex justify-between items-center border-b border-slate-700 pb-2">
                                <span class="text-slate-300 text-sm">Your Rate (<span id="prev_rate"><?php echo $commissionPercent; ?></span>%)</span>
                                <span class="font-bold text-green-400" id="prev_gross">₹0.00</span>
                            </div>

                            <div class="flex justify-between items-center border-b border-slate-700 pb-2">
                                <span class="text-slate-400 text-sm">TDS Deduction (<span id="prev_tds_rate"><?php echo $tdsPercent; ?></span>%)</span>
                                <span class="font-medium text-red-400" id="prev_tds">-₹0.00</span>
                            </div>
                            
                            <div class="flex justify-between items-center pt-2">
                                <span class="text-slate-200 font-bold">Net Earnings</span>
                                <span class="text-2xl font-bold text-blue-400" id="prev_net">₹0.00</span>
                            </div>
                        </div>

                        <div class="mt-6 bg-slate-800/50 p-4 rounded-lg border border-slate-700 text-xs text-slate-400 leading-relaxed">
                            <i class="fa-solid fa-info-circle mr-1"></i> Once submitted, the school will be placed in a <strong>Pending</strong> state. 
                            Your commission will be marked as Approved/Paid once the Super Admin confirms the school's payment.
                        </div>
                    </div>
                </div>

            </div>

        </main>
    </div>

    <script>
        const partnerCommissionPercent = <?php echo json_encode((float)$commissionPercent); ?>;
        const tdsPercent = <?php echo json_encode((float)$tdsPercent); ?>;

        function calculateCommission() {
            const select = document.getElementById('plan_id');
            const studentsContainer = document.getElementById('students_container');
            const studentsInput = document.getElementById('estimated_students');
            
            if (!select.value) {
                document.getElementById('prev_price').textContent = '₹0.00';
                document.getElementById('prev_gross').textContent = '₹0.00';
                document.getElementById('prev_tds').textContent = '-₹0.00';
                document.getElementById('prev_net').textContent = '₹0.00';
                studentsContainer.classList.add('hidden');
                return;
            }

            const option = select.options[select.selectedIndex];
            const type = option.getAttribute('data-type');
            let price = parseFloat(option.getAttribute('data-price')) || 0;
            
            if (type === 'student') {
                studentsContainer.classList.remove('hidden');
                const students = parseInt(studentsInput.value) || 0;
                price = price * students;
            } else {
                studentsContainer.classList.add('hidden');
            }

            const gross = (price * partnerCommissionPercent) / 100;
            const tds = (gross * tdsPercent) / 100;
            const net = gross - tds;

            document.getElementById('prev_price').textContent = '₹' + price.toLocaleString('en-IN', {minimumFractionDigits: 2});
            document.getElementById('prev_gross').textContent = '₹' + gross.toLocaleString('en-IN', {minimumFractionDigits: 2});
            document.getElementById('prev_tds').textContent = '-₹' + tds.toLocaleString('en-IN', {minimumFractionDigits: 2});
            document.getElementById('prev_net').textContent = '₹' + net.toLocaleString('en-IN', {minimumFractionDigits: 2});
        }

        document.getElementById('addSchoolForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('submitBtn');
            const alertBox = document.getElementById('alertBox');
            
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i> Processing...';
            alertBox.classList.add('hidden');

            const formData = new FormData(this);

            fetch('ajax/process_add_school.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-paper-plane mr-2"></i> Submit Registration';

                if (data.success) {
                    alertBox.className = 'mb-4 p-4 rounded-lg text-sm font-medium bg-green-100 text-green-700 border border-green-200';
                    alertBox.innerHTML = '<i class="fa-solid fa-check-circle mr-2"></i>' + data.message;
                    alertBox.classList.remove('hidden');
                    this.reset();
                    calculateCommission();
                } else {
                    alertBox.className = 'mb-4 p-4 rounded-lg text-sm font-medium bg-red-100 text-red-700 border border-red-200';
                    alertBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation mr-2"></i>' + data.error;
                    alertBox.classList.remove('hidden');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-paper-plane mr-2"></i> Submit Registration';
                alertBox.className = 'mb-4 p-4 rounded-lg text-sm font-medium bg-red-100 text-red-700 border border-red-200';
                alertBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation mr-2"></i> An unexpected error occurred.';
                alertBox.classList.remove('hidden');
            });
        });
    </script>
    <style>
        .form-input {
            width: 100%;
            padding: 0.5rem 0.75rem;
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            outline: none;
            transition: border-color 0.2s;
        }
        .form-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
    </style>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
