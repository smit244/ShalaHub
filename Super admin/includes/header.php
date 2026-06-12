<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Super Admin - ShalaHub'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if(isset($extraScripts)) echo $extraScripts; ?>
    <!-- PWA Setup -->
    <link rel="manifest" href="/shalahub/manifest.php?start=super-admin">
    <meta name="theme-color" content="<?php echo $_SESSION['theme_color'] ?? '#4f46e5'; ?>">
    <link rel="stylesheet" href="/shalahub/assets/css/pwa-mobile.css">
    <script src="/shalahub/assets/js/pwa-app.js" defer></script>
    <style>
        body { font-family: 'Inter', sans-serif; background: #f4f6fb; }
        .dark-sidebar { background: linear-gradient(180deg, #111833 0%, #0f1629 100%); }
        .nav-item {
            display: flex; align-items: center; padding: 9px 16px;
            border-radius: 10px; font-size: 13px; font-weight: 500;
            color: rgba(255,255,255,0.45); transition: all 0.2s ease;
        }
        .nav-item:hover { background: rgba(255,255,255,0.06); color: rgba(255,255,255,0.85); }
        .nav-item.active { background: rgba(99,102,241,0.15); color: #a5b4fc; font-weight: 600; }
        .nav-item.active .nav-icon { color: #818cf8; }
        .nav-item .nav-icon { width: 32px; font-size: 15px; color: rgba(255,255,255,0.25); transition: color 0.2s; }
        .nav-item:hover .nav-icon { color: rgba(255,255,255,0.6); }
        .kpi-card { background:#fff; border:1px solid #eef0f6; border-radius:14px; transition:all 0.3s ease; }
        .kpi-card:hover { transform:translateY(-3px); box-shadow:0 8px 25px -8px rgba(0,0,0,0.08); }
        .panel { background:#fff; border:1px solid #eef0f6; border-radius:14px; }
        .card-hover { transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.4s ease; border-left: 4px solid transparent; }
        .card-hover:hover { transform: translateY(-8px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); }
        .card-schools:hover { border-left-color: #6366f1; }
        .card-subs:hover { border-left-color: #22c55e; }
        .card-rev:hover { border-left-color: #8b5cf6; }
        .card-tickets:hover { border-left-color: #f59e0b; }
        .gradient-text { background: linear-gradient(135deg, #6366f1, #8b5cf6); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .glass-header { background: #ffffff; border-bottom: 1px solid #eef0f6; }
        .search-box { background:#f4f6fb; border:1px solid #eef0f6; border-radius:10px; transition:all 0.2s; }
        .search-box:focus-within { border-color:#818cf8; background:#fff; box-shadow:0 0 0 3px rgba(99,102,241,0.08); }
        @keyframes float { 0% { transform: translateY(0px); } 50% { transform: translateY(-8px); } 100% { transform: translateY(0px); } }
        .animate-float { animation: float 4s ease-in-out infinite; }
        .form-input { transition: all 0.3s ease; }
        .form-input:focus { transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(99,102,241,0.1); }
        .table-row-hover:hover { background-color: #f8f9fb; }
        .plan-card:hover { transform: translateY(-5px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.08); }
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #d5d9e6; border-radius: 10px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.08); }
        input:focus, select:focus, textarea:focus { --tw-ring-color:#c7d4fe !important; border-color:#818cf8 !important; outline:none; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-gray-800">
