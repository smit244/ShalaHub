<?php
require_once __DIR__ . '/Super admin/config/database.php';
require_once __DIR__ . '/includes/branding.php'; // For Logo

$database = new Database();
$conn = $database->getConnection();

$cert_number = $_GET['cert'] ?? '';
$certificate = null;

if ($cert_number) {
    $stmt = $conn->prepare("
        SELECT c.*, p.company_name, u.name as partner_name, p.partner_id as p_code
        FROM partner_certificates c
        JOIN partners p ON c.partner_id = p.id
        JOIN users u ON p.user_id = u.id
        WHERE c.certificate_number = ?
    ");
    $stmt->execute([$cert_number]);
    $certificate = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Verification - SchoolOS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4 font-sans">

    <div class="max-w-xl w-full bg-white rounded-3xl shadow-xl overflow-hidden border border-slate-100">
        
        <!-- Header -->
        <div class="bg-slate-900 px-8 py-6 text-center">
            <h1 class="text-2xl font-black text-white tracking-tight">SchoolOS<span class="text-sky-500">.</span></h1>
            <p class="text-slate-400 text-sm mt-1 uppercase tracking-widest">Certificate Verification</p>
        </div>

        <div class="p-8">
            <?php if (!$certificate): ?>
                
                <div class="text-center py-8">
                    <div class="w-20 h-20 bg-red-100 text-red-500 rounded-full flex items-center justify-center mx-auto mb-4 text-4xl">
                        <i class="fa-solid fa-xmark"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-slate-800 mb-2">Invalid Certificate</h2>
                    <p class="text-slate-500 mb-6">The certificate number you provided does not exist in our records.</p>
                    <a href="/schoolos" class="inline-block bg-slate-900 text-white font-bold py-3 px-6 rounded-xl hover:bg-slate-800 transition">Return to Home</a>
                </div>

            <?php else: ?>

                <?php if ($certificate['status'] === 'Valid'): ?>
                    <div class="text-center mb-8">
                        <div class="w-20 h-20 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-4 text-4xl shadow-sm border-4 border-emerald-50">
                            <i class="fa-solid fa-check"></i>
                        </div>
                        <h2 class="text-3xl font-black text-slate-800 tracking-tight">Verified</h2>
                        <p class="text-emerald-600 font-bold text-sm uppercase tracking-wider mt-1">This certificate is valid</p>
                    </div>
                <?php else: ?>
                    <div class="text-center mb-8">
                        <div class="w-20 h-20 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-4 text-4xl shadow-sm border-4 border-red-50">
                            <i class="fa-solid fa-ban"></i>
                        </div>
                        <h2 class="text-3xl font-black text-slate-800 tracking-tight">Revoked</h2>
                        <p class="text-red-600 font-bold text-sm uppercase tracking-wider mt-1">This certificate has been revoked</p>
                    </div>
                <?php endif; ?>

                <div class="bg-slate-50 rounded-2xl p-6 border border-slate-100 space-y-4">
                    
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Certificate Number</p>
                        <p class="text-lg font-mono font-bold text-slate-800"><?php echo htmlspecialchars($certificate['certificate_number']); ?></p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Partner Name</p>
                            <p class="font-bold text-slate-800"><?php echo htmlspecialchars($certificate['partner_name']); ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Partner ID</p>
                            <p class="font-bold text-slate-800"><?php echo htmlspecialchars($certificate['p_code']); ?></p>
                        </div>
                    </div>

                    <div class="border-t border-slate-200 pt-4 mt-4 grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Type & Title</p>
                            <p class="font-bold text-slate-800"><?php echo htmlspecialchars($certificate['title']); ?></p>
                            <span class="inline-block mt-1 bg-sky-100 text-sky-700 text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wider"><?php echo htmlspecialchars($certificate['type']); ?></span>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Issue Date</p>
                            <p class="font-bold text-slate-800"><?php echo date('d M Y', strtotime($certificate['issued_at'])); ?></p>
                        </div>
                    </div>

                </div>

                <div class="mt-8 text-center text-xs text-slate-400 font-medium">
                    Verified securely by SchoolOS automated validation system.<br>
                    <?php echo date('Y-m-d H:i:s T'); ?>
                </div>

            <?php endif; ?>
        </div>
    </div>

</body>
</html>
