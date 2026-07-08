<?php
// Root index.php - Role Selection Screen
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>SchoolOS - Select Role</title>
    
    <!-- PWA Setup -->
    <link rel="manifest" href="/schoolos/manifest.php?v=2.0">
    <meta name="theme-color" content="#F7F9FC">
    <link rel="apple-touch-icon" href="/schoolos/assets/images/schoolos-logo.png">
    
    <!-- Fonts & Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Tailwind for rapid layout -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Global Apple Glassmorphism CSS/JS -->
    <link rel="stylesheet" href="/schoolos/assets/css/apple-glass-theme.css">
    <script src="/schoolos/assets/js/apple-glass-ui.js" defer></script>
    
    <style>
        body {
            background-color: #F7F9FC;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
            padding: 24px;
        }
        .mobile-container {
            width: 100%;
            max-width: 420px;
            margin-top: 40px;
            animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .role-header {
            text-align: center;
            margin-bottom: 32px;
        }
        .role-header h1 {
            font-size: 28px;
            font-weight: 700;
            color: #1e293b;
        }
        .role-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .role-btn {
            background: #ffffff;
            border: 1px solid rgba(0,0,0,0.03);
            border-radius: 20px;
            padding: 16px;
            display: flex;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            text-decoration: none;
        }
        .role-btn:active {
            transform: scale(0.96);
            background: #f8fafc;
        }
        .role-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-right: 16px;
        }
        .icon-blue { background: #eff6ff; color: #3b82f6; }
        .icon-orange { background: #fff7ed; color: #f97316; }
        .icon-purple { background: #f3e8ff; color: #a855f7; }
        .icon-red { background: #fef2f2; color: #ef4444; }
        
        .role-text {
            flex-grow: 1;
        }
        .role-title {
            font-size: 16px;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 2px;
        }
        .role-subtitle {
            font-size: 13px;
            color: #64748b;
        }
        .role-arrow {
            color: #cbd5e1;
            font-size: 16px;
        }
    </style>
</head>
<body>

    <div class="mobile-container">
        
        <div class="role-header">
            <h1>Select Your Role</h1>
            <p class="text-slate-500 mt-2 text-sm">Choose your portal to continue</p>
        </div>

        <div class="role-list">
            
            <a href="/schoolos/Super admin/login.php" class="role-btn">
                <div class="role-icon-box icon-blue">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <div class="role-text">
                    <div class="role-title">Super Admin</div>
                    <div class="role-subtitle">System Owner</div>
                </div>
                <div class="role-arrow"><i class="fa-solid fa-chevron-right"></i></div>
            </a>

            <a href="/schoolos/school-admin/login.php" class="role-btn">
                <div class="role-icon-box icon-blue">
                    <i class="fa-solid fa-building-columns"></i>
                </div>
                <div class="role-text">
                    <div class="role-title">School Admin</div>
                    <div class="role-subtitle">Principal / Administrator</div>
                </div>
                <div class="role-arrow"><i class="fa-solid fa-chevron-right"></i></div>
            </a>

            <a href="/schoolos/teacher/login.php" class="role-btn">
                <div class="role-icon-box icon-orange">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </div>
                <div class="role-text">
                    <div class="role-title">Teacher</div>
                    <div class="role-subtitle">Manage Classes & Students</div>
                </div>
                <div class="role-arrow"><i class="fa-solid fa-chevron-right"></i></div>
            </a>

            <a href="/schoolos/office-executive/login.php" class="role-btn">
                <div class="role-icon-box icon-orange">
                    <i class="fa-solid fa-briefcase"></i>
                </div>
                <div class="role-text">
                    <div class="role-title">Office Executive</div>
                    <div class="role-subtitle">Handle Office Operations</div>
                </div>
                <div class="role-arrow"><i class="fa-solid fa-chevron-right"></i></div>
            </a>

            <a href="/schoolos/student/login.php" class="role-btn">
                <div class="role-icon-box icon-blue">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div class="role-text">
                    <div class="role-title">Student</div>
                    <div class="role-subtitle">Access Study Materials</div>
                </div>
                <div class="role-arrow"><i class="fa-solid fa-chevron-right"></i></div>
            </a>

            <a href="/schoolos/student/login.php" class="role-btn">
                <div class="role-icon-box icon-red">
                    <i class="fa-solid fa-user-group"></i>
                </div>
                <div class="role-text">
                    <div class="role-title">Parent</div>
                    <div class="role-subtitle">Track Your Child's Progress</div>
                </div>
                <div class="role-arrow"><i class="fa-solid fa-chevron-right"></i></div>
            </a>

            <a href="/schoolos/partner/login.php" class="role-btn">
                <div class="role-icon-box icon-purple">
                    <i class="fa-solid fa-handshake"></i>
                </div>
                <div class="role-text">
                    <div class="role-title">Partner</div>
                    <div class="role-subtitle">Sales & Onboarding Partner</div>
                </div>
                <div class="role-arrow"><i class="fa-solid fa-chevron-right"></i></div>
            </a>

        </div>
    </div>

</body>
</html>