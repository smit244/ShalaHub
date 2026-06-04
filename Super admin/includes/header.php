<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Super Admin - ShalaHub'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if(isset($extraScripts)) echo $extraScripts; ?>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .sidebar-item { transition: all 0.2s ease; position: relative; color: #4b5563; }
        .sidebar-item:hover { background-color: #f8fafc; color: #2563eb; }
        .sidebar-active { background-color: #eff6ff !important; color: #2563eb !important; font-weight: 600; }
        .sidebar-active::before { content: ''; position: absolute; left: -16px; top: 10%; height: 80%; width: 4px; background-color: #2563eb; border-radius: 0 4px 4px 0; }

        
        .card-hover { transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.4s ease; border-left: 4px solid transparent; }
        .card-hover:hover { transform: translateY(-8px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); }
        
        .card-schools:hover { border-left-color: #3b82f6; }
        .card-subs:hover { border-left-color: #10b981; }
        .card-rev:hover { border-left-color: #8b5cf6; }
        .card-tickets:hover { border-left-color: #f97316; }

        .glass-header { background: #ffffff; border-bottom: 1px solid #f1f5f9; }
        .gradient-text { background: linear-gradient(135deg, #4f46e5, #9333ea); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
            100% { transform: translateY(0px); }
        }
        .animate-float { animation: float 4s ease-in-out infinite; }
        .animate-pulse-slow { animation: pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
        
        .form-input { transition: all 0.3s ease; }
        .form-input:focus { transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.1); }
        .table-row-hover:hover { background-color: #f1f5f9; }
        
        /* Ensure specific plan card styling works */
        .plan-card:hover { transform: translateY(-5px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-gray-800">
