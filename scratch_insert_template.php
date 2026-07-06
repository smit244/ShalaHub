<?php
require_once __DIR__ . '/Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$html_content = <<<HTML
<!-- Abstract Layered Background Shapes -->
<div class="tl-wave-2"></div><div class="tl-wave-1"></div><div class="tl-wave-3"></div>
<div class="br-wave-2"></div><div class="br-wave-1"></div><div class="br-wave-3"></div>
<div class="tr-circle-1"></div><div class="tr-circle-2"></div>
<div class="bl-circle-1"></div><div class="bl-circle-2"></div>
<div class="dots-pattern dots-tl"></div>
<div class="dots-pattern dots-br"></div>

<!-- Borders -->
<div class="border-inner"></div>

<!-- Corner Ornaments SVG -->
<div class="corner-filigree cf-tl">
    <svg viewBox="0 0 100 100"><path d="M0,0 L100,0 C100,55 55,100 0,100 Z M10,10 L80,10 C80,48 48,80 10,80 Z"/></svg>
</div>
<div class="corner-filigree cf-tr">
    <svg viewBox="0 0 100 100"><path d="M0,0 L100,0 C100,55 55,100 0,100 Z M10,10 L80,10 C80,48 48,80 10,80 Z"/></svg>
</div>
<div class="corner-filigree cf-bl">
    <svg viewBox="0 0 100 100"><path d="M0,0 L100,0 C100,55 55,100 0,100 Z M10,10 L80,10 C80,48 48,80 10,80 Z"/></svg>
</div>
<div class="corner-filigree cf-br">
    <svg viewBox="0 0 100 100"><path d="M0,0 L100,0 C100,55 55,100 0,100 Z M10,10 L80,10 C80,48 48,80 10,80 Z"/></svg>
</div>

<!-- Header Logos placed outside cert-content so they can be positioned absolutely -->
<div class="header-logos">
    <img src="/schoolos/assets/images/schoolos_logo_new.png" alt="SchoolOS" class="logo-left">
    <img src="/schoolos/assets/images/m_logo_new.png" alt="Partner Logo" class="logo-right">
</div>

<div class="cert-content">

    <!-- Title -->
    <div class="cert-header">
        <div class="cert-title">CERTIFICATE</div>
        <div class="cert-subtitle">OF PARTNERSHIP</div>
    </div>

    <!-- Presented To -->
    <div class="presented-to">This certificate is presented to</div>

    <!-- Partner Name -->
    <div class="partner-name">
        {{partner_name}}
    </div>

    <!-- Golden Divider -->
    <div class="golden-divider"></div>

    <!-- Description -->
    <div class="cert-description">
        SchoolOS proudly welcomes <span class="highlight-text">{{partner_name}}</span> into its official Partner Network.<br>
        This certificate acknowledges their exceptional commitment to delivering<br>
        innovative digital solutions to educational institutions through <span class="highlight-text">SchoolOS</span>.
    </div>

    <!-- Footer -->
    <div class="cert-footer">
        <!-- Left: QR Code & Meta -->
        <div class="footer-left">
            <div class="qr-box">
                <img src="{{qr_code_url}}" alt="Verify QR">
            </div>
            <div class="cert-meta">
                <div class="meta-label">Cert. No: {{certificate_number}}</div>
                <div class="meta-label">Date: {{date}}</div>
            </div>
        </div>

        <!-- Center: Elegant Metallic Seal -->
        <div class="footer-center">
            <div class="badge-ribbons">
                <div class="ribbon" style="background: linear-gradient(135deg, {{level_color}} 0%, #a37d4d 100%);"></div>
                <div class="ribbon" style="transform: scaleX(-1); background: linear-gradient(135deg, {{level_color}} 0%, #a37d4d 100%);"></div>
            </div>
            <div class="gold-seal">
                <div class="badge-inner">
                    <i class="fa-solid fa-crown level-icon"></i>
                    <div class="level-text">{{level_name}}</div>
                </div>
            </div>
        </div>

        <!-- Right: Signature -->
        <div class="footer-right">
            <div class="signature">Smit Mandaliya</div>
            <div class="signature-line"></div>
            <div class="signature-title">Founder & CEO Of SchoolOS</div>
        </div>
    </div>

</div>
HTML;

$css_content = <<<CSS
        :root {
            --gold: #cfa861;
            --gold-light: #ebd8a0;
            --gold-dark: #8c6a2e;
            --brown: #8b6d4b;
            --brown-dark: #634b32;
            --mint: #86c4ad;
            --mint-light: #a8d9c7;
            --bg-color: #fdfaf3; /* warm cream */
            --text-dark: #3e3324;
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
            background-color: var(--bg-color);
            position: relative;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.3);
            flex-shrink: 0;
            overflow: hidden;
            box-sizing: border-box;
            background-image: 
                radial-gradient(circle at 100% 100%, rgba(207, 168, 97, 0.05) 0%, transparent 40%),
                radial-gradient(circle at 0% 0%, rgba(134, 196, 173, 0.05) 0%, transparent 40%);
        }

        /* Abstract Wavy Corners (Pure CSS via Clip-Path & Borders) */
        
        /* Top Left Brown Waves */
        .tl-wave-1 {
            position: absolute; top: -50px; left: -50px; width: 350px; height: 350px;
            background: var(--brown-dark); border-radius: 40% 60% 70% 30% / 40% 50% 60% 50%;
            z-index: 1; opacity: 0.9;
        }
        .tl-wave-2 {
            position: absolute; top: -60px; left: -80px; width: 400px; height: 400px;
            background: var(--gold); border-radius: 50% 50% 30% 70% / 50% 40% 60% 50%;
            z-index: 0; opacity: 0.8;
        }
        .tl-wave-3 {
            position: absolute; top: -20px; left: -20px; width: 250px; height: 250px;
            background: #b59265; border-radius: 40% 60% 70% 30% / 40% 50% 60% 50%;
            z-index: 2; opacity: 1; box-shadow: 5px 5px 15px rgba(0,0,0,0.1);
        }

        /* Bottom Right Brown Waves */
        .br-wave-1 {
            position: absolute; bottom: -50px; right: -50px; width: 350px; height: 350px;
            background: var(--brown-dark); border-radius: 60% 40% 30% 70% / 50% 60% 40% 50%;
            z-index: 1; opacity: 0.9;
        }
        .br-wave-2 {
            position: absolute; bottom: -60px; right: -80px; width: 400px; height: 400px;
            background: var(--gold); border-radius: 30% 70% 50% 50% / 60% 40% 60% 50%;
            z-index: 0; opacity: 0.8;
        }
        .br-wave-3 {
            position: absolute; bottom: -20px; right: -20px; width: 250px; height: 250px;
            background: #b59265; border-radius: 60% 40% 30% 70% / 50% 60% 40% 50%;
            z-index: 2; opacity: 1; box-shadow: -5px -5px 15px rgba(0,0,0,0.1);
        }

        /* Top Right Mint Circles */
        .tr-circle-1 {
            position: absolute; top: -100px; right: -100px; width: 400px; height: 400px;
            background: var(--mint); border-radius: 50%; z-index: 1;
            box-shadow: inset 0 0 0 10px var(--gold-light), inset 0 0 0 20px var(--mint), inset 0 0 0 25px var(--gold);
        }
        .tr-circle-2 {
            position: absolute; top: -50px; right: -50px; width: 250px; height: 250px;
            background: var(--mint-light); border-radius: 50%; z-index: 2;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        
        /* Bottom Left Mint Circles */
        .bl-circle-1 {
            position: absolute; bottom: -100px; left: -100px; width: 400px; height: 400px;
            background: var(--mint); border-radius: 50%; z-index: 1;
            box-shadow: inset 0 0 0 10px var(--gold-light), inset 0 0 0 20px var(--mint), inset 0 0 0 25px var(--gold);
        }
        .bl-circle-2 {
            position: absolute; bottom: -50px; left: -50px; width: 250px; height: 250px;
            background: var(--mint-light); border-radius: 50%; z-index: 2;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }

        /* Dot Pattern Overlays */
        .dots-pattern {
            position: absolute; width: 200px; height: 200px;
            background-image: radial-gradient(var(--gold) 1.5px, transparent 1.5px);
            background-size: 15px 15px; z-index: 3; opacity: 0.4;
        }
        .dots-tl { top: 0; left: 0; clip-path: circle(50% at 0 0); }
        .dots-br { bottom: 0; right: 0; clip-path: circle(50% at 100% 100%); }

        /* Inner Golden Border */
        .border-inner {
            position: absolute;
            top: 25mm; left: 25mm; right: 25mm; bottom: 25mm;
            border: 2px solid var(--gold);
            z-index: 10;
            pointer-events: none;
            box-shadow: 0 0 0 6px rgba(207, 168, 97, 0.1);
        }

        /* Corner Filigree SVG */
        .corner-filigree {
            position: absolute;
            width: 40px; height: 40px;
            z-index: 11;
        }
        .cf-tl { top: 25mm; left: 25mm; }
        .cf-tr { top: 25mm; right: 25mm; transform: scaleX(-1); }
        .cf-bl { bottom: 25mm; left: 25mm; transform: scaleY(-1); }
        .cf-br { bottom: 25mm; right: 25mm; transform: scale(-1, -1); }
        
        .corner-filigree svg { width: 100%; height: 100%; fill: var(--gold); }

        .cert-content {
            position: relative;
            z-index: 20;
            display: flex;
            flex-direction: column;
            align-items: center;
            height: 100%;
            padding: 35mm 30mm 20mm 30mm;
            box-sizing: border-box;
        }

        .header-logos {
            position: absolute;
            top: 15mm; left: 15mm; right: 15mm;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            z-index: 25;
            padding: 0 20mm;
        }

        .logo-left, .logo-right {
            width: 140px;
            height: 70px;
            object-fit: contain;
            mix-blend-mode: multiply; /* Removes white bg */
        }

        .cert-header {
            text-align: center;
            margin-bottom: 10px;
        }

        .cert-title {
            font-family: 'Cinzel', serif;
            font-size: 55px;
            font-weight: 800;
            color: var(--text-dark);
            letter-spacing: 6px;
            line-height: 1;
            margin-bottom: 5px;
            text-shadow: 1px 1px 0 rgba(255,255,255,1);
        }

        .cert-subtitle {
            font-family: 'Montserrat', sans-serif;
            font-size: 18px;
            color: var(--text-dark);
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .presented-to {
            font-family: 'Montserrat', sans-serif;
            font-size: 11px;
            font-weight: 600;
            color: var(--text-dark);
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-top: 25px;
            margin-bottom: 5px;
        }

        .partner-name {
            font-family: 'Alex Brush', 'Great Vibes', cursive;
            font-size: 70px;
            color: var(--text-dark);
            line-height: 1.2;
            margin-bottom: 0px;
            text-align: center;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.05);
        }

        .golden-divider {
            width: 500px;
            height: 1px;
            background: var(--gold-dark);
            margin-bottom: 25px;
        }

        .cert-description {
            font-family: 'Montserrat', sans-serif;
            font-size: 13px;
            color: #5c5446;
            text-align: center;
            max-width: 85%;
            line-height: 1.7;
            margin-bottom: auto;
        }

        .highlight-text {
            font-weight: 600;
            color: var(--text-dark);
        }

        .cert-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            width: 100%;
            margin-top: 15px;
        }

        /* Left side footer (QR Code + Number) */
        .footer-left {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 200px;
        }

        .qr-box {
            text-align: center;
            padding: 2px;
        }

        .qr-box img {
            width: 70px;
            height: 70px;
            display: block;
            mix-blend-mode: multiply;
        }

        .cert-meta {
            text-align: center;
            margin-top: 5px;
        }

        .meta-label {
            font-size: 8px;
            text-transform: uppercase;
            color: var(--brown);
            letter-spacing: 1px;
            font-weight: 600;
        }

        .meta-value {
            font-family: monospace;
            font-size: 10px;
            color: var(--text-dark);
            font-weight: 600;
        }

        /* Center footer (Gold Metallic Seal) */
        .footer-center {
            text-align: center;
            position: relative;
            transform: translateY(15px);
        }

        .gold-seal {
            width: 110px;
            height: 110px;
            background: radial-gradient(ellipse farthest-corner at right bottom, #FEDB37 0%, #FDB931 8%, #9f7928 30%, #8A6E2F 40%, transparent 80%),
                        radial-gradient(ellipse farthest-corner at left top, #FFFFFF 0%, #FFFFAC 8%, #D1B464 25%, #5d4a1f 62.5%, #5d4a1f 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            position: relative;
            z-index: 2;
        }
        
        /* Jagged edges for seal */
        .gold-seal::before {
            content: '';
            position: absolute;
            top: -5px; left: -5px; right: -5px; bottom: -5px;
            background: inherit;
            border-radius: 50%;
            z-index: -1;
            box-shadow: 0 0 5px rgba(0,0,0,0.2);
            /* Creating jagged edge using repeating conic gradient mask */
            -webkit-mask: repeating-conic-gradient(from 0deg, #000 0deg 5deg, transparent 5deg 10deg);
            mask: repeating-conic-gradient(from 0deg, #000 0deg 5deg, transparent 5deg 10deg);
        }
        
        .badge-inner {
            width: 80px;
            height: 80px;
            border: 2px dashed rgba(255,255,255,0.7);
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: rgba(0,0,0,0.1);
        }

        .level-icon {
            font-size: 26px;
            color: white;
            margin-bottom: 2px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }

        .level-text {
            font-family: 'Cinzel', serif;
            font-size: 11px;
            font-weight: 800;
            color: white;
            letter-spacing: 1px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }

        .badge-ribbons {
            position: absolute;
            bottom: -35px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 5px;
            z-index: 1;
        }
        
        .ribbon {
            width: 30px;
            height: 55px;
            background: linear-gradient(135deg, #d4af37 0%, #a37d4d 100%);
            clip-path: polygon(0 0, 100% 0, 100% 100%, 50% 85%, 0 100%);
            box-shadow: inset 0 0 10px rgba(0,0,0,0.3);
        }

        /* Right side footer (Signature) */
        .footer-right {
            text-align: center;
            width: 200px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .signature {
            font-family: 'Great Vibes', cursive;
            font-size: 42px; /* Smaller as requested */
            color: var(--text-dark);
            line-height: 0.7;
            margin-bottom: 5px;
            white-space: nowrap; /* Forces one line */
        }

        .signature-line {
            width: 160px;
            height: 1px;
            background-color: var(--text-dark);
            margin: 0 auto 5px auto;
        }

        .signature-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 9px;
            font-weight: 600;
            color: var(--text-dark);
            text-transform: uppercase;
            letter-spacing: 1px;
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
CSS;

$stmt = $conn->prepare("INSERT INTO partner_certificate_templates (name, html_content, css_content, is_active) VALUES (?, ?, ?, 1)");
$stmt->execute(['Premium Default Template', $html_content, $css_content]);

echo "Inserted template.\n";
?>
