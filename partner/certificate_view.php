<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../Super admin/config/database.php';

if (!isset($_SESSION['partner_id'])) {
    die("Unauthorized");
}

$database = new Database();
$conn = $database->getConnection();
$partner_id = $_SESSION['partner_id'];
$cert_id = $_GET['id'] ?? 0;

$stmt = $conn->prepare("
    SELECT c.*, u.name as partner_name, p.partner_id as p_code, p.company_name, l.name as level_name
    FROM partner_certificates c
    JOIN partners p ON c.partner_id = p.id
    JOIN users u ON p.user_id = u.id
    LEFT JOIN partner_levels l ON p.level_id = l.id
    WHERE c.id = ? AND c.partner_id = ? AND c.status = 'Valid'
");
$stmt->execute([$cert_id, $partner_id]);
$certificate = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$certificate) {
    die("Certificate not found or revoked.");
}

$level_name = $certificate['level_name'] ?? 'Partner';
$level_color = '#94a3b8'; // Default Silver/Slate
$level_gradient = 'linear-gradient(135deg, #e2e8f0 0%, #94a3b8 100%)';
if (stripos($level_name, 'Gold') !== false) {
    $level_color = '#b45309';
    $level_gradient = 'linear-gradient(135deg, #fde047 0%, #d4af37 100%)';
}
if (stripos($level_name, 'Platinum') !== false) {
    $level_color = '#475569';
    $level_gradient = 'linear-gradient(135deg, #f1f5f9 0%, #cbd5e1 100%)';
}
if (stripos($level_name, 'Diamond') !== false) {
    $level_color = '#1d4ed8';
    $level_gradient = 'linear-gradient(135deg, #bfdbfe 0%, #60a5fa 100%)';
}
if (stripos($level_name, 'Premium') !== false) {
    $level_color = '#b91c1c';
    $level_gradient = 'linear-gradient(135deg, #fca5a5 0%, #ef4444 100%)';
}
if (stripos($level_name, 'Elite') !== false) {
    $level_color = '#6d28d9';
    $level_gradient = 'linear-gradient(135deg, #ddd6fe 0%, #8b5cf6 100%)';
}

// Generate Verification URL for QR Code
$scheme = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$verify_url = $scheme . "://" . $host . "/schoolos/verify.php?cert=" . $certificate['certificate_number'];
$qr_api_url = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&margin=0&data=" . urlencode($verify_url);

// Dynamic Content based on Certificate Type
$cert_type = $certificate['type'] ?? 'Welcome';
$partner_name_html = '<strong>' . htmlspecialchars($certificate['partner_name']) . '</strong>';
$cert_title = 'CERTIFICATE';
$cert_subtitle = 'OF PARTNERSHIP';
$cert_description = '';

switch ($cert_type) {
    case 'Promotion':
        $cert_subtitle = 'OF EXCELLENCE';
        $new_level = htmlspecialchars($certificate['title']); // e.g. "Silver Partner"
        $cert_description = "SchoolOS proudly recognizes $partner_name_html for their outstanding performance.<br>They have successfully advanced to the rank of <strong>$new_level</strong>,<br>demonstrating exceptional dedication to empowering education through technology.";
        break;
        
    case 'Achievement':
        $cert_subtitle = 'OF ACHIEVEMENT';
        $achievement_name = htmlspecialchars($certificate['title']);
        $cert_description = "This certificate is awarded to $partner_name_html for successfully unlocking<br>the <strong>$achievement_name</strong> milestone.<br>We commend their relentless pursuit of excellence in transforming schools globally.";
        break;
        
    case 'Welcome':
    default:
        $cert_subtitle = 'OF PARTNERSHIP';
        $cert_description = "SchoolOS proudly welcomes $partner_name_html into its official Partner Network.<br>This certificate acknowledges their exceptional commitment to delivering<br>innovative digital solutions to educational institutions through <strong>SchoolOS</strong>.";
        break;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($certificate['title']); ?> - <?php echo htmlspecialchars($certificate['certificate_number']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Premium Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Great+Vibes&family=Alex+Brush&family=Playfair+Display:ital,wght@0,400;0,600;1,500;1,600&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    
    <style>
        :root {
            --gold: #cfa861;
            --text-dark: #1e293b;
            --text-gray: #475569;
        }

        body { 
            font-family: 'Montserrat', sans-serif; 
            background-color: #cbd5e1; 
            margin: 0; 
            padding: 20px; 
            display: flex; 
            flex-direction: column; 
            align-items: center; 
        }
        
        .cert-wrapper {
            width: 297mm;
            height: 210mm;
            background-color: white;
            position: relative;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.3);
            flex-shrink: 0;
            padding: 12mm;
            box-sizing: border-box;
            overflow: hidden;
        }

        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 500px;
            opacity: 0.04;
            pointer-events: none;
            z-index: 0;
        }

        .border-outer {
            width: 100%;
            height: 100%;
            border: 3px solid var(--gold);
            padding: 6px;
            box-sizing: border-box;
            position: relative;
            z-index: 10;
        }

        .border-inner {
            width: 100%;
            height: 100%;
            border: 1px solid var(--gold);
            position: relative;
            box-sizing: border-box;
        }

        /* Tiny corner accent boxes for the inner border */
        .corner-accent {
            position: absolute;
            width: 10px; height: 10px;
            background: white;
            border: 1px solid var(--gold);
        }
        .ca-tl { top: -5px; left: -5px; }
        .ca-tr { top: -5px; right: -5px; }
        .ca-bl { bottom: -5px; left: -5px; }
        .ca-br { bottom: -5px; right: -5px; }

        .header-logos {
            position: absolute;
            top: 15mm; left: 15mm; right: 15mm;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            z-index: 20;
        }

        .logo-left { max-height: 90px; margin-top: -5px; }
        .logo-right { max-height: 110px; margin-top: -15px; }

        .cert-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            height: 100%;
            padding: 30mm 30mm 10mm 30mm;
            box-sizing: border-box;
            text-align: center;
            position: relative;
            z-index: 20;
        }

        .cert-title {
            font-family: 'Cinzel', serif;
            font-size: 58px;
            font-weight: 800;
            color: var(--text-dark);
            letter-spacing: 10px;
            margin-bottom: -5px;
        }

        .cert-subtitle {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            font-weight: 600;
            font-style: italic;
            color: var(--gold);
            letter-spacing: 2px;
            margin-bottom: 25px;
        }

        .presented-to {
            font-family: 'Montserrat', sans-serif;
            font-size: 11px;
            font-weight: 600;
            color: var(--text-gray);
            letter-spacing: 5px;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        .partner-name {
            font-family: 'Great Vibes', cursive;
            font-size: 78px;
            color: var(--text-dark);
            line-height: 1;
            margin-bottom: 10px;
        }

        .separator {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 150px;
            margin: 0 auto 20px auto;
        }
        .sep-line {
            height: 1px;
            flex-grow: 1;
            background: #cbd5e1;
        }
        .sep-icon {
            color: var(--gold);
            font-size: 10px;
            margin: 0 12px;
        }

        .cert-description {
            font-family: 'Montserrat', sans-serif;
            font-size: 14px;
            line-height: 2;
            color: var(--text-gray);
            max-width: 80%;
            margin-bottom: auto; /* Push footer down */
        }
        .cert-description strong {
            color: var(--text-dark);
            font-weight: 700;
        }

        .cert-footer {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding: 0 10mm;
            box-sizing: border-box;
            padding-bottom: 2mm;
        }

        /* Left: QR Code & Meta */
        .footer-left {
            display: flex;
            align-items: center;
            gap: 15px;
            width: 250px;
        }
        .qr-code {
            width: 80px;
            height: 80px;
            border: 1px solid #e2e8f0;
            padding: 4px;
            background: white;
        }
        .meta-info {
            display: flex;
            flex-direction: column;
            text-align: left;
        }
        .meta-group { margin-bottom: 8px; }
        .meta-label {
            font-family: 'Montserrat', sans-serif;
            font-size: 9px;
            font-weight: 600;
            color: #94a3b8;
            letter-spacing: 1px;
            margin-bottom: 2px;
        }
        .meta-value {
            font-family: 'Montserrat', sans-serif;
            font-size: 10px;
            font-weight: 700;
            color: var(--text-dark);
        }

        /* Center: Medal Ribbon Seal */
        .footer-center {
            width: 150px;
            display: flex;
            justify-content: center;
            position: relative;
        }
        .seal-container {
            position: relative;
            width: 80px;
            height: 100px; /* accommodate ribbons */
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .seal-circle {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            position: relative;
            z-index: 2;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            border: 2px solid white;
        }
        .seal-inner {
            width: 68px;
            height: 68px;
            border-radius: 50%;
            border: 1px dashed rgba(255,255,255,0.7);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .seal-text {
            color: white;
            font-family: 'Cinzel', serif;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            margin-top: 2px;
            text-transform: uppercase;
        }
        .seal-ribbon {
            position: absolute;
            top: 55px;
            width: 22px;
            height: 45px;
            z-index: 1;
        }
        .ribbon-left { left: 14px; }
        .ribbon-right { right: 14px; }
        .seal-ribbon::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            border-left: 11px solid transparent;
            border-right: 11px solid transparent;
            border-bottom: 11px solid white; /* same as wrapper background */
        }

        /* Right: Signature */
        .footer-right {
            width: 250px;
            text-align: center;
        }
        .signature {
            font-family: 'Alex Brush', cursive;
            font-size: 38px;
            color: var(--text-dark);
            line-height: 0.7;
            margin-bottom: 8px;
            transform: rotate(-2deg);
            white-space: nowrap;
        }
        .signature-line {
            width: 150px;
            height: 1px;
            background: var(--text-dark);
            margin: 0 auto 5px auto;
        }
        .sig-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 1px;
            color: var(--text-gray);
        }

        .print-btn {
            position: fixed; top: 20px; right: 20px; z-index: 100;
            background: #0ea5e9; color: white; border: none; padding: 12px 24px;
            border-radius: 8px; font-weight: bold; cursor: pointer;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); font-family: 'Inter', sans-serif;
            transition: all 0.2s;
        }
        .print-btn:hover { background: #0284c7; transform: translateY(-1px); }
        
        @media print {
            body { padding: 0; background: white; display: block; }
            .cert-wrapper { box-shadow: none; width: 100%; height: 100vh; page-break-after: avoid; }
            .print-btn { display: none; }
            @page { size: A4 landscape; margin: 0; }
        }
    </style>
</head>
<body>

    <button onclick="downloadPDF()" class="print-btn"><i class="fa-solid fa-download mr-2"></i> Download PDF</button>

    <div class="cert-wrapper" id="certificate">
        
        <img src="/schoolos/assets/images/schoolos_logo_new.png" class="watermark" alt="">

        <div class="border-outer">
            <div class="border-inner">
                
                <!-- Corner Accents -->
                <div class="corner-accent ca-tl"></div>
                <div class="corner-accent ca-tr"></div>
                <div class="corner-accent ca-bl"></div>
                <div class="corner-accent ca-br"></div>
                
                <!-- Header Logos -->
                <div class="header-logos">
                    <img src="/schoolos/assets/images/schoolos_logo_new.png" alt="SchoolOS" class="logo-left">
                    <img src="/schoolos/assets/images/m_logo_new.png" alt="Partner Logo" class="logo-right">
                </div>

                <div class="cert-content">

                    <!-- Title -->
                    <div class="cert-title"><?php echo $cert_title; ?></div>
                    <div class="cert-subtitle"><?php echo $cert_subtitle; ?></div>

                    <!-- Presented To -->
                    <div class="presented-to">THIS CERTIFICATE IS PROUDLY PRESENTED TO</div>

                    <!-- Partner Name -->
                    <div class="partner-name">
                        <?php echo htmlspecialchars($certificate['partner_name']); ?>
                    </div>
                    
                    <div class="separator">
                        <div class="sep-line"></div>
                        <i class="fa-solid fa-star sep-icon"></i>
                        <div class="sep-line"></div>
                    </div>

                    <!-- Description -->
                    <div class="cert-description">
                        <?php echo $cert_description; ?>
                    </div>

                    <!-- Footer -->
                    <div class="cert-footer">
                        <!-- Left: QR Code & Meta -->
                        <div class="footer-left">
                            <img src="<?php echo $qr_api_url; ?>" alt="Verify QR" class="qr-code">
                            <div class="meta-info">
                                <div class="meta-group">
                                    <div class="meta-label">CERTIFICATE NO.</div>
                                    <div class="meta-value"><?php echo htmlspecialchars($certificate['certificate_number']); ?></div>
                                </div>
                                <div class="meta-group">
                                    <div class="meta-label">DATE ISSUED</div>
                                    <div class="meta-value"><?php echo date('F j, Y', strtotime($certificate['issued_at'])); ?></div>
                                </div>
                            </div>
                        </div>

                        <!-- Center: Ribbon Seal -->
                        <div class="footer-center">
                            <div class="seal-container">
                                <div class="seal-ribbon ribbon-left" style="background-color: <?php echo $level_color; ?>;"></div>
                                <div class="seal-ribbon ribbon-right" style="background-color: <?php echo $level_color; ?>;"></div>
                                
                                <div class="seal-circle" style="background-color: <?php echo $level_color; ?>;">
                                    <div class="seal-inner">
                                        <i class="fa-solid fa-star text-white text-lg"></i>
                                        <div class="seal-text"><?php echo htmlspecialchars($level_name); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Signature -->
                        <div class="footer-right">
                            <div class="signature">Smit Mandaliya</div>
                            <div class="signature-line"></div>
                            <div class="sig-title">FOUNDER & CEO OF SCHOOLOS</div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
    </div>

    <script>
        function downloadPDF() {
            const element = document.getElementById('certificate');
            const btn = document.querySelector('.print-btn');
            
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i> Generating PDF...';
            btn.disabled = true;

            const opt = {
                margin:       0,
                filename:     '<?php echo $certificate['certificate_number']; ?>.pdf',
                image:        { type: 'png', quality: 1 },
                html2canvas:  { scale: 4, useCORS: true, logging: false },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'landscape', compress: true }
            };

            html2pdf().set(opt).from(element).save().then(() => {
                btn.innerHTML = '<i class="fa-solid fa-download mr-2"></i> Download PDF';
                btn.disabled = false;
            });
        }
    </script>
</body>
</html>
