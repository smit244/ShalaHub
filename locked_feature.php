<?php
session_start();

$pageTitle = 'Feature Locked - ShalaHub';
$themeColor = $_SESSION['theme_color'] ?? '#4f46e5';

$feature = $_GET['feature'] ?? 'Premium Feature';

$isSchoolAdmin = isset($_SESSION['school_admin_id']);
$isLoggedIn = isset($_SESSION['user_id']) || isset($_SESSION['student_id']) || isset($_SESSION['teacher_id']) || isset($_SESSION['office_id']) || $isSchoolAdmin;

// Map internal feature keys to human readable names
$featureNames = [
    'student_management' => 'Student Management',
    'hr_payroll' => 'HR & Payroll',
    'exams' => 'Exams & Results',
    'fees' => 'Fees & Payments',
    'digital_locker' => 'Digital Locker & Documents',
    'homework' => 'Assessments & Homework',
    'study_materials' => 'Study Materials & Syllabus',
    'attendance' => 'Advanced Attendance'
];

$featureName = $featureNames[$feature] ?? 'Premium Module';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: <?php echo htmlspecialchars($themeColor); ?>;
        }
        .bg-gradient-premium {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        }
    </style>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen p-4">
    <div class="max-w-lg w-full bg-white rounded-3xl shadow-xl overflow-hidden border border-gray-100 relative">
        
        <!-- Header Banner -->
        <div class="h-32 bg-gradient-premium relative flex items-center justify-center">
            <!-- Decorative Elements -->
            <div class="absolute inset-0 overflow-hidden">
                <div class="absolute -top-10 -right-10 w-40 h-40 rounded-full bg-white opacity-5"></div>
                <div class="absolute top-10 -left-10 w-24 h-24 rounded-full bg-white opacity-5"></div>
            </div>
            
            <div class="w-20 h-20 bg-yellow-400 rounded-full flex items-center justify-center shadow-lg absolute -bottom-10 border-4 border-white z-10">
                <i class="fa-solid fa-lock text-3xl text-gray-900"></i>
            </div>
        </div>

        <div class="pt-16 pb-8 px-8 text-center relative z-20">
            <h1 class="text-2xl font-extrabold text-gray-900 mb-2">Feature Locked</h1>
            
            <p class="text-gray-500 mb-2 leading-relaxed">
                The <strong><?php echo htmlspecialchars($featureName); ?></strong> module is not included in your school's current active plan.
            </p>

            <?php if ($isSchoolAdmin): ?>
                <p class="text-sm text-gray-400 mb-8">
                    Unlock powerful tools and take your institution to the next level by upgrading your subscription.
                </p>
            <?php else: ?>
                <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 mb-8 text-left">
                    <div class="flex items-start">
                        <i class="fa-solid fa-circle-info text-blue-500 mt-1 mr-3"></i>
                        <div>
                            <h3 class="text-sm font-bold text-blue-900">Contact Administrator</h3>
                            <p class="text-xs text-blue-700 mt-1">Please reach out to your School Administrator to upgrade the school's plan and unlock this module.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="flex flex-col space-y-3">
                <?php if ($isSchoolAdmin): ?>
                    <a href="/shalahub/school-admin/subscription/index.php" class="w-full py-3.5 px-4 bg-[var(--primary-color)] hover:opacity-90 text-white font-bold rounded-xl transition-all shadow-md flex items-center justify-center group relative overflow-hidden">
                        <div class="absolute inset-0 w-full h-full bg-white opacity-0 group-hover:opacity-10 transition-opacity"></div>
                        <i class="fa-solid fa-crown mr-2 text-yellow-300"></i> Upgrade Plan
                    </a>
                    <button onclick="history.back()" class="w-full py-3 px-4 border border-gray-300 text-gray-700 font-bold rounded-xl hover:bg-gray-50 transition-all">
                        Go Back
                    </button>
                <?php else: ?>
                    <button onclick="history.back()" class="w-full py-3.5 px-4 bg-[var(--primary-color)] hover:opacity-90 text-white font-bold rounded-xl transition-all shadow-md flex items-center justify-center">
                        <i class="fa-solid fa-arrow-left mr-2"></i> Go Back
                    </button>
                    <?php if ($isLoggedIn): ?>
                        <a href="/shalahub/index.php" class="w-full py-3 px-4 border border-gray-300 text-gray-700 font-bold rounded-xl hover:bg-gray-50 transition-all">
                            Return to Dashboard
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        
    </div>
</body>
</html>
