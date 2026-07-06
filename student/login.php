<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/auth_helper.php';

if (check_auto_login('student')) {
    header("Location: dashboard.php");
    exit;
}

if (isset($_SESSION['student_id'])) {
    header("Location: dashboard.php");
    exit;
}

$school_email = !empty($_SESSION['school_email']) ? $_SESSION['school_email'] : 'Not Provided';
$school_phone = !empty($_SESSION['school_phone']) ? $_SESSION['school_phone'] : 'Not Provided';
$theme_color = $_SESSION['theme_color'] ?? '#4f46e5';
$school_id = $_SESSION['school_id'] ?? 0;

// Fetch active banner
$active_banner = null;
if ($school_id) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/Super admin/config/database.php';
    try {
        $db = new Database();
        $conn = $db->getConnection();
        if ($conn) {
            $stmt = $conn->prepare("SELECT image_path FROM school_banners WHERE school_id = ? AND is_active = 1 LIMIT 1");
            $stmt->execute([$school_id]);
            $active_banner = $stmt->fetchColumn();
        }
    } catch (Exception $e) {}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - <?php echo htmlspecialchars($_SESSION['school_name'] ?? 'SchoolOS'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --theme-color: <?php echo $theme_color; ?>;
        }
        body { 
            font-family: 'Inter', sans-serif; 
            background: #f8fafc;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 255, 255, 0.6);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.05), 0 0 0 1px rgba(0,0,0,0.02);
        }
        .dynamic-bg {
            background-color: var(--theme-color);
        }
        .dynamic-btn {
            background-color: var(--theme-color);
            transition: all 0.3s ease;
        }
        .dynamic-btn:hover {
            filter: brightness(0.9);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px color-mix(in srgb, var(--theme-color) 40%, transparent);
        }
        .dynamic-text {
            color: var(--theme-color);
        }
        .dynamic-input:focus {
            border-color: var(--theme-color) !important;
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--theme-color) 15%, transparent);
            outline: none;
        }
        .floating-orb {
            position: fixed;
            border-radius: 50%;
            opacity: 0.1;
            z-index: 0;
        }
        @keyframes float {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(50px, -50px) scale(1.1); }
            66% { transform: translate(-30px, 30px) scale(0.9); }
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen relative overflow-hidden bg-slate-50">

    <!-- Decorative Orbs -->
    <div class="floating-orb" style="top: -10%; left: -10%; width: 50vw; height: 50vw; background-color: var(--theme-color);"></div>
    <div class="floating-orb" style="bottom: -10%; right: -10%; width: 40vw; height: 40vw; background-color: var(--theme-color); animation-delay: -5s;"></div>

    <div class="glass-card p-8 rounded-3xl w-full max-w-md relative z-10 mx-4">
        <div class="text-center mb-8">
            <?php 
                $logo_path = "";
                if (!empty($_SESSION['school_logo']) && !empty($school_id)) {
                    $physical_path = __DIR__ . "/../uploads/school_{$school_id}/logos/" . $_SESSION['school_logo'];
                    if (file_exists($physical_path)) {
                        $logo_path = "../uploads/school_{$school_id}/logos/" . htmlspecialchars($_SESSION['school_logo']) . "?v=" . time();
                    }
                }
            ?>
            <?php if (!empty($logo_path)): ?>
                <div class="w-24 h-24 mx-auto mb-4 bg-white rounded-2xl shadow-lg p-2 flex items-center justify-center border border-gray-100">
                    <img src="<?php echo $logo_path; ?>" alt="School Logo" class="max-w-full max-h-full object-contain">
                </div>
            <?php else: ?>
                <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 dynamic-bg text-white shadow-lg" style="box-shadow: 0 10px 25px -5px color-mix(in srgb, var(--theme-color) 40%, transparent);">
                    <i class="fa-solid fa-user-graduate text-3xl"></i>
                </div>
            <?php endif; ?>
            <h1 class="text-2xl font-bold text-gray-900"><?php echo !empty($_SESSION['school_name']) ? htmlspecialchars($_SESSION['school_name']) . ' - ' : ''; ?>Student Portal</h1>
            <p class="text-gray-500 mt-1">Sign in to view your classes and grades</p>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded text-sm">
                <?php 
                    echo $_SESSION['error']; 
                    unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <form action="controllers/AuthController.php" method="POST" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="login">
            
            <div class="mb-5">
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa-regular fa-envelope text-gray-400"></i>
                    </div>
                    <input type="email" id="email" name="email" class="dynamic-input pl-10 w-full px-4 py-2.5 border border-gray-200 rounded-xl transition-all" placeholder="student@example.com" required autocomplete="off">
                </div>
            </div>

            <div class="mb-6">
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa-solid fa-lock text-gray-400"></i>
                    </div>
                    <input type="password" id="password" name="password" class="dynamic-input pl-10 w-full px-4 py-2.5 border border-gray-200 rounded-xl transition-all" placeholder="••••••••" required autocomplete="new-password">
                </div>
            </div>
            <div class="mb-6 flex items-center justify-between">
                <div class="flex items-center">
                    <input type="checkbox" id="remember" name="remember" class="w-4 h-4 text-indigo-600 bg-gray-100 border-gray-300 rounded" style="accent-color: var(--theme-color);">
                    <label for="remember" class="ml-2 text-sm font-medium text-gray-700">Remember me</label>
                </div>
            </div>

            <button type="submit" class="dynamic-btn w-full text-white font-semibold py-2.5 rounded-xl shadow-lg">
                <i class="fa-solid fa-right-to-bracket mr-2"></i>Sign In
            </button>
        </form>

        <div class="mt-6 text-center text-sm text-gray-500">
            Forgot your Admission Number? <a href="#" onclick="openContactModal(); return false;" class="dynamic-text hover:underline font-medium">Contact School</a><br>
            <a href="../forgot-password.php" class="dynamic-text hover:underline font-medium mt-2 inline-block">Forgot Password?</a>
        </div>
        
        <!-- Theme Accent Line -->
        <div class="absolute bottom-0 left-0 right-0 h-1.5 rounded-b-3xl dynamic-bg opacity-80"></div>
    </div>

    <!-- Contact Modal -->
    <div id="contactModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center backdrop-blur-sm transition-opacity duration-300 opacity-0">
        <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-sm w-full transform scale-95 transition-transform duration-300 mx-4">
            <div class="text-center">
                <div class="w-16 h-16 rounded-2xl bg-red-50 flex items-center justify-center mx-auto mb-4 border border-red-100">
                    <i class="fa-solid fa-headset text-2xl text-[#e11d48]"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Need Help?</h3>
                <p class="text-gray-500 text-sm mb-6">If you forgot your admission number or need support, please contact the school administration.</p>
                
                <div class="space-y-3 text-left">
                    <div class="flex items-center p-3.5 bg-gray-50 rounded-xl border border-gray-100">
                        <div class="w-8 flex justify-center"><i class="fa-solid fa-envelope text-gray-400"></i></div>
                        <span class="text-sm font-semibold text-gray-700 break-all"><?php echo htmlspecialchars($school_email); ?></span>
                    </div>
                    <div class="flex items-center p-3.5 bg-gray-50 rounded-xl border border-gray-100">
                        <div class="w-8 flex justify-center"><i class="fa-solid fa-phone text-gray-400"></i></div>
                        <span class="text-sm font-semibold text-gray-700"><?php echo htmlspecialchars($school_phone); ?></span>
                    </div>
                </div>
                
                <button onclick="closeContactModal()" class="mt-8 w-full bg-gray-100 hover:bg-gray-200 text-gray-800 font-semibold py-2.5 rounded-xl transition-colors">
                    Close
                </button>
            </div>
        </div>
    </div>

    <script>
        const modal = document.getElementById('contactModal');
        const modalContent = modal.querySelector('div.bg-white');

        function openContactModal() {
            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                modalContent.classList.remove('scale-95');
            }, 10);
        }

        function closeContactModal() {
            modal.classList.add('opacity-0');
            modalContent.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 300);
        }
    </script>

    <?php if ($active_banner): ?>
    <!-- Banner Modal -->
    <div id="bannerModal" class="fixed inset-0 bg-black/70 z-[100] hidden flex items-center justify-center backdrop-blur-sm transition-opacity duration-300 opacity-0">
        <div class="relative bg-white rounded-2xl shadow-2xl max-w-2xl w-full transform scale-95 transition-transform duration-300 mx-4 overflow-hidden">
            <button onclick="closeBannerModal()" class="absolute top-3 right-3 w-8 h-8 bg-black/50 hover:bg-black/80 text-white rounded-full flex items-center justify-center transition-colors z-10">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <div class="aspect-video w-full bg-gray-100 flex items-center justify-center">
                <img src="../uploads/school_<?php echo $school_id; ?>/banners/<?php echo htmlspecialchars($active_banner); ?>" alt="Welcome Banner" class="w-full h-full object-cover">
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Check if banner was already shown in this session
            if (!sessionStorage.getItem('banner_shown')) {
                const bModal = document.getElementById('bannerModal');
                const bModalContent = bModal.querySelector('div.bg-white');
                
                bModal.classList.remove('hidden');
                setTimeout(() => {
                    bModal.classList.remove('opacity-0');
                    bModalContent.classList.remove('scale-95');
                }, 50);
                
                sessionStorage.setItem('banner_shown', 'true');
            }
        });

        function closeBannerModal() {
            const bModal = document.getElementById('bannerModal');
            const bModalContent = bModal.querySelector('div.bg-white');
            bModal.classList.add('opacity-0');
            bModalContent.classList.add('scale-95');
            setTimeout(() => {
                bModal.classList.add('hidden');
            }, 300);
        }
    </script>
    <?php endif; ?>
</body>
</html>
