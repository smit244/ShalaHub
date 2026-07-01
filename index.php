<?php
header("Location: /schoolos/student/login.php");
exit;
?>
<!DOCTYPE html>
<html lang="en" class="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SchoolOS - Welcome</title>
    <!-- PWA Setup -->
    <link rel="manifest" href="/schoolos/manifest.php?v=1.1">
    <meta name="theme-color" content="#2563eb">
    <link rel="stylesheet" href="/schoolos/assets/css/pwa-mobile.css">
    <script src="/schoolos/assets/js/pwa-app.js" defer></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        primary: {
                            50: '#eff6ff', 100: '#dbeafe', 200: '#bfdbfe', 300: '#93c5fd', 400: '#60a5fa', 500: '#3b82f6', 600: '#2563eb', 700: '#1d4ed8', 800: '#1e40af', 900: '#1e3a8a', 950: '#172554',
                        }
                    }
                }
            }
        }
    </script>
    
    <link rel="stylesheet" href="/schoolos/assets/css/saas-theme.css?v=1.2">
    <script src="/schoolos/assets/js/saas-ui.js" defer></script>
    
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8fafc; }
        .glass-card {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.05), 0 0 0 1px rgba(0,0,0,0.02);
        }
        .role-btn {
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            background: #ffffff;
            border: 1px solid #e2e8f0;
        }
        .role-btn:hover {
            transform: translateY(-4px) scale(1.01);
            box-shadow: 0 15px 30px -5px rgba(37, 99, 235, 0.15);
            border-color: rgba(37, 99, 235, 0.3);
        }
        .gradient-text {
            background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .blob {
            position: absolute;
            z-index: -1;
            filter: blur(60px);
            opacity: 0.4;
            animation: float 10s infinite ease-in-out alternate;
        }
        @keyframes float {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(20px, -20px) scale(1.1); }
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center relative overflow-hidden text-slate-900">
    <!-- Premium Background Blobs -->
    <div class="blob bg-blue-300 w-[500px] h-[500px] rounded-full top-[-10%] left-[-10%]"></div>
    <div class="blob bg-cyan-200 w-[400px] h-[400px] rounded-full bottom-[-10%] right-[-10%]" style="animation-delay: -5s;"></div>

    <div class="glass-card w-full max-w-2xl mx-4 p-10 sm:p-14 rounded-[2rem] relative z-10 animate-slide-up">
        
        <div class="text-center mb-10">
            <div class="w-20 h-20 bg-gradient-to-br from-primary-600 to-primary-500 rounded-[1.25rem] mx-auto mb-6 flex items-center justify-center shadow-lg shadow-primary-500/30">
                <i data-lucide="graduation-cap" class="w-10 h-10 text-white"></i>
            </div>
            <h1 class="text-4xl font-bold tracking-tight mb-3">Welcome to <span class="gradient-text">SchoolOS</span></h1>
            <p class="text-slate-500 text-lg">Select your portal to continue</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <a href="/schoolos/school-admin/login.php" class="role-btn flex items-center p-5 rounded-2xl group text-left relative overflow-hidden">
                <div class="w-14 h-14 rounded-[1rem] bg-slate-50 border border-slate-100 flex items-center justify-center text-primary-600 group-hover:bg-primary-600 group-hover:border-primary-500 group-hover:text-white transition-all duration-300 mr-4 shadow-sm group-hover:shadow-md">
                    <i data-lucide="building-2" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-base group-hover:text-primary-600 transition-colors">School Admin</h3>
                    <p class="text-xs text-slate-500 mt-1">Manage your institution</p>
                </div>
            </a>

            <a href="/schoolos/teacher/login.php" class="role-btn flex items-center p-5 rounded-2xl group text-left relative overflow-hidden">
                <div class="w-14 h-14 rounded-[1rem] bg-slate-50 border border-slate-100 flex items-center justify-center text-cyan-600 group-hover:bg-cyan-600 group-hover:border-cyan-500 group-hover:text-white transition-all duration-300 mr-4 shadow-sm group-hover:shadow-md">
                    <i data-lucide="book-open" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-base group-hover:text-cyan-600 transition-colors">Teacher</h3>
                    <p class="text-xs text-slate-500 mt-1">Access classes & marks</p>
                </div>
            </a>

            <a href="/schoolos/student/login.php" class="role-btn flex items-center p-5 rounded-2xl group text-left relative overflow-hidden">
                <div class="w-14 h-14 rounded-[1rem] bg-slate-50 border border-slate-100 flex items-center justify-center text-green-600 group-hover:bg-green-600 group-hover:border-green-500 group-hover:text-white transition-all duration-300 mr-4 shadow-sm group-hover:shadow-md">
                    <i data-lucide="users" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-base group-hover:text-green-600 transition-colors">Student / Parent</h3>
                    <p class="text-xs text-slate-500 mt-1">View academic progress</p>
                </div>
            </a>

            <a href="/schoolos/office-executive/login.php" class="role-btn flex items-center p-5 rounded-2xl group text-left relative overflow-hidden">
                <div class="w-14 h-14 rounded-[1rem] bg-slate-50 border border-slate-100 flex items-center justify-center text-amber-500 group-hover:bg-amber-500 group-hover:border-amber-400 group-hover:text-white transition-all duration-300 mr-4 shadow-sm group-hover:shadow-md">
                    <i data-lucide="calculator" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-base group-hover:text-amber-500 transition-colors">Office Executive</h3>
                    <p class="text-xs text-slate-500 mt-1">Finance & administration</p>
                </div>
            </a>
        </div>

        <div class="mt-10 pt-6 border-t border-slate-200/60 text-center">
            <a href="/schoolos/Super admin/login.php" class="inline-flex items-center text-sm text-slate-400 hover:text-primary-600 transition-colors font-semibold group">
                <i data-lucide="shield" class="w-4 h-4 mr-2 group-hover:scale-110 transition-transform"></i> Super Admin Portal
            </a>
        </div>
    </div>
</body>
</html>