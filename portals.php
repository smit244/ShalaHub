<?php
// Root portals.php - Modern Multi-Role Portal Hub
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>SchoolOS - Access Portals & Role Selection</title>
    <link rel="icon" type="image/png" href="/schoolos/assets/images/schoolos_logo_new.png">
    <link rel="shortcut icon" href="/schoolos/favicon.ico">
    
    <!-- PWA Setup -->
    <link rel="manifest" href="/schoolos/manifest.php?v=2.0">
    <meta name="theme-color" content="#0F172A">
    
    <!-- Fonts & Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #0B0F19;
            color: #F8FAFC;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
            position: relative;
            overflow-x: hidden;
        }
        .bg-glow-1 {
            position: absolute;
            top: -10%;
            left: -10%;
            width: 50vw;
            height: 50vw;
            background: radial-gradient(circle, rgba(37, 99, 235, 0.25) 0%, rgba(0,0,0,0) 70%);
            border-radius: 50%;
            pointer-events: none;
        }
        .bg-glow-2 {
            position: absolute;
            bottom: -10%;
            right: -10%;
            width: 50vw;
            height: 50vw;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.25) 0%, rgba(0,0,0,0) 70%);
            border-radius: 50%;
            pointer-events: none;
        }
        .glass-card {
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            border-radius: 28px;
        }
        .portal-item {
            background: rgba(30, 41, 59, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 20px;
            padding: 16px 20px;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            display: flex;
            align-items: center;
            text-decoration: none;
        }
        .portal-item:hover {
            background: rgba(30, 41, 59, 0.9);
            border-color: rgba(59, 130, 246, 0.4);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(59, 130, 246, 0.15);
        }
        .portal-item:active {
            transform: scale(0.98);
        }
        .icon-box {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-right: 16px;
            flex-shrink: 0;
        }
    </style>
</head>
<body>

    <div class="bg-glow-1"></div>
    <div class="bg-glow-2"></div>

    <div class="w-full max-w-lg glass-card p-6 sm:p-8 relative z-10 my-6">
        
        <!-- Header & Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center p-3 rounded-2xl bg-white/5 border border-white/10 mb-4 shadow-inner">
                <img src="/schoolos/assets/images/schoolos_logo_new.png" alt="SchoolOS" class="h-12 w-auto object-contain">
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">SchoolOS Portals</h1>
            <p class="text-slate-400 text-sm mt-1.5 font-medium">Select your portal to log in to your dashboard</p>
        </div>

        <!-- Portal List -->
        <div class="space-y-3.5">
            
            <!-- School Admin -->
            <a href="/schoolos/school-admin/login.php" class="portal-item group">
                <div class="icon-box bg-blue-500/15 text-blue-400 border border-blue-500/20 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-building-columns"></i>
                </div>
                <div class="flex-1">
                    <div class="font-bold text-white text-base group-hover:text-blue-400 transition-colors">School Admin Login</div>
                    <div class="text-slate-400 text-xs mt-0.5">School ID, Principal & Management Login</div>
                </div>
                <div class="text-slate-500 group-hover:text-blue-400 text-sm transition-colors ml-2">
                    <i class="fa-solid fa-chevron-right"></i>
                </div>
            </a>

            <!-- Student & Parent -->
            <a href="/schoolos/student/login.php" class="portal-item group">
                <div class="icon-box bg-indigo-500/15 text-indigo-400 border border-indigo-500/20 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div class="flex-1">
                    <div class="font-bold text-white text-base group-hover:text-indigo-400 transition-colors">Student & Parent Portal</div>
                    <div class="text-slate-400 text-xs mt-0.5">Access Homework, Results & Fees</div>
                </div>
                <div class="text-slate-500 group-hover:text-indigo-400 text-sm transition-colors ml-2">
                    <i class="fa-solid fa-chevron-right"></i>
                </div>
            </a>

            <!-- Teacher -->
            <a href="/schoolos/teacher/login.php" class="portal-item group">
                <div class="icon-box bg-amber-500/15 text-amber-400 border border-amber-500/20 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </div>
                <div class="flex-1">
                    <div class="font-bold text-white text-base group-hover:text-amber-400 transition-colors">Teacher Portal</div>
                    <div class="text-slate-400 text-xs mt-0.5">Attendance, Homework & Marks Entry</div>
                </div>
                <div class="text-slate-500 group-hover:text-amber-400 text-sm transition-colors ml-2">
                    <i class="fa-solid fa-chevron-right"></i>
                </div>
            </a>

            <!-- Office Executive -->
            <a href="/schoolos/office-executive/login.php" class="portal-item group">
                <div class="icon-box bg-emerald-500/15 text-emerald-400 border border-emerald-500/20 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-briefcase"></i>
                </div>
                <div class="flex-1">
                    <div class="font-bold text-white text-base group-hover:text-emerald-400 transition-colors">Office Executive</div>
                    <div class="text-slate-400 text-xs mt-0.5">Admissions, Fee Collections & Operations</div>
                </div>
                <div class="text-slate-500 group-hover:text-emerald-400 text-sm transition-colors ml-2">
                    <i class="fa-solid fa-chevron-right"></i>
                </div>
            </a>

            <!-- Sales Partner -->
            <a href="/schoolos/partner/login.php" class="portal-item group">
                <div class="icon-box bg-purple-500/15 text-purple-400 border border-purple-500/20 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-handshake"></i>
                </div>
                <div class="flex-1">
                    <div class="font-bold text-white text-base group-hover:text-purple-400 transition-colors">Partner Portal</div>
                    <div class="text-slate-400 text-xs mt-0.5">Sales, Referrals & Onboarding Partners</div>
                </div>
                <div class="text-slate-500 group-hover:text-purple-400 text-sm transition-colors ml-2">
                    <i class="fa-solid fa-chevron-right"></i>
                </div>
            </a>

            <!-- Super Admin -->
            <a href="/schoolos/Super admin/login.php" class="portal-item group">
                <div class="icon-box bg-rose-500/15 text-rose-400 border border-rose-500/20 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <div class="flex-1">
                    <div class="font-bold text-white text-base group-hover:text-rose-400 transition-colors">Super Admin</div>
                    <div class="text-slate-400 text-xs mt-0.5">Master Control & SaaS System Owner</div>
                </div>
                <div class="text-slate-500 group-hover:text-rose-400 text-sm transition-colors ml-2">
                    <i class="fa-solid fa-chevron-right"></i>
                </div>
            </a>

        </div>

        <!-- Footer Back Link -->
        <div class="mt-8 pt-4 border-t border-slate-800 text-center">
            <a href="/schoolos/index.php" class="inline-flex items-center space-x-2 text-xs font-semibold text-slate-400 hover:text-white transition-colors">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to Main Website</span>
            </a>
        </div>

    </div>

</body>
</html>