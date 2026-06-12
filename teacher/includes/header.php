<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
}
if (!isset($_SESSION['teacher_id'])) {
    header("Location: " . (isset($basePath) ? $basePath : '/shalahub/teacher/') . "login.php");
    exit;
}
$basePath = isset($basePath) ? $basePath : '/shalahub/teacher/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Teacher Portal - ShalaHub'; ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        navy: {
                            50:  '#f0f4ff',
                            100: '#e0e8ff',
                            200: '#c7d4fe',
                            300: '#a4b8fc',
                            400: '#818df8',
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#1e2a4a',
                            800: '#172040',
                            900: '#111833',
                            950: '#0c1029',
                        },
                        accent: {
                            red:    '#e11d48',
                            green:  '#22c55e',
                            blue:   '#3b82f6',
                            purple: '#8b5cf6',
                            orange: '#f59e0b',
                            teal:   '#14b8a6',
                        }
                    }
                }
            }
        }
    </script>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- PWA Setup -->
    <link rel="manifest" href="/shalahub/manifest.php?start=teacher">
    <meta name="theme-color" content="<?php echo $_SESSION['theme_color'] ?? '#4f46e5'; ?>">
    <link rel="stylesheet" href="/shalahub/assets/css/pwa-mobile.css">
    <script src="/shalahub/assets/js/pwa-app.js" defer></script>

    <style>
        body { font-family: 'Inter', sans-serif; background: #f4f6fb; }

        /* ── Dark Sidebar ── */
        .dark-sidebar { background: linear-gradient(180deg, #111833 0%, #0f1629 100%); }
        
        .nav-item {
            display: flex; align-items: center; padding: 9px 16px;
            border-radius: 10px; font-size: 13px; font-weight: 500;
            color: rgba(255,255,255,0.45); transition: all 0.2s ease;
        }
        .nav-item:hover { background: rgba(255,255,255,0.06); color: rgba(255,255,255,0.85); }
        .nav-item.active {
            background: rgba(99,102,241,0.15);
            color: #a5b4fc; font-weight: 600;
        }
        .nav-item.active .nav-icon { color: #818cf8; }
        .nav-item .nav-icon { width: 32px; font-size: 15px; color: rgba(255,255,255,0.25); transition: color 0.2s; }
        .nav-item:hover .nav-icon { color: rgba(255,255,255,0.6); }

        /* ── Cards ── */
        .kpi-card {
            background: #fff; border: 1px solid #eef0f6; border-radius: 14px;
            transition: all 0.3s ease;
        }
        .kpi-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px -8px rgba(0,0,0,0.08);
        }
        .panel {
            background: #fff; border: 1px solid #eef0f6; border-radius: 14px;
        }

        /* ── Scrollbar ── */
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #d5d9e6; border-radius: 10px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.08); }

        /* ── Search ── */
        .search-box {
            background: #f4f6fb; border: 1px solid #eef0f6; border-radius: 10px;
            transition: all 0.2s ease;
        }
        .search-box:focus-within {
            border-color: #818cf8; background: #fff;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.08);
        }

        /* ── Timeline ── */
        .timeline-dot {
            width: 10px; height: 10px; border-radius: 50%;
            border: 2px solid; flex-shrink: 0; margin-top: 5px;
        }
        .timeline-line {
            width: 2px; background: #eef0f6; flex-shrink: 0;
            margin-left: 4px;
        }

        /* ── Animate ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .fade-up { animation: fadeUp 0.4s ease-out both; }
        .fade-up-1 { animation-delay: 0.05s; }
        .fade-up-2 { animation-delay: 0.1s; }
        .fade-up-3 { animation-delay: 0.15s; }
        .fade-up-4 { animation-delay: 0.2s; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-gray-800">
