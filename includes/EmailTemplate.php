<?php

class EmailTemplate {
    
    /**
     * Generate standard SchoolOS HTML Email Template
     * 
     * @param string $recipientName Name of the recipient
     * @param string $contentHtml   The main content/body of the email (HTML)
     * @return string               Full HTML string
     */
    public static function getTemplate($recipientName, $contentHtml) {
        $year = date('Y');
        
        // Fetch session data
        $schoolName = isset($_SESSION['school_name']) && !empty($_SESSION['school_name']) ? $_SESSION['school_name'] : 'SchoolOS';
        $themeColor = isset($_SESSION['theme_color']) && !empty($_SESSION['theme_color']) ? $_SESSION['theme_color'] : '#4f46e5';
        $schoolLogo = isset($_SESSION['school_logo']) && !empty($_SESSION['school_logo']) ? $_SESSION['school_logo'] : '';

        // Construct base URL for absolute paths (necessary for email images)
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
        $domainName = $_SERVER['HTTP_HOST'];
        $baseUrl = $protocol . $domainName;
        
        // Default logo if none provided
        if (!empty($schoolLogo)) {
            $logo_school_id = isset($_SESSION['school_id']) ? $_SESSION['school_id'] : 1;
            $logoUrl = $baseUrl . '/schoolos/uploads/school_' . $logo_school_id . '/logos/' . $schoolLogo;
        } else {
            $logoUrl = $baseUrl . '/schoolos/uploads/logos/logo_2_1780591996.png'; // Fallback SchoolOS logo
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email from {$schoolName}</title>
    <style>
        /* Base Resets */
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }
        body { margin: 0 !important; padding: 0 !important; width: 100% !important; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; background-color: #f4f7f6; color: #333333; }

        /* Structural Styles */
        .wrapper { width: 100%; table-layout: fixed; background-color: #f4f7f6; padding-bottom: 60px; padding-top: 40px; }
        .main-container { max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05); }
        
        /* Header section */
        .header { background-color: #ffffff; padding: 30px; text-align: center; border-bottom: 3px solid {$themeColor}; }
        .header img { max-width: 180px; max-height: 80px; }
        .school-title { font-size: 22px; font-weight: 700; color: #1f2937; margin-top: 15px; margin-bottom: 0; letter-spacing: -0.5px; }

        /* Body Section */
        .body-content { padding: 40px 35px; background-color: #ffffff; }
        .greeting { font-size: 20px; font-weight: 600; color: #111827; margin-bottom: 25px; margin-top: 0; }
        .inner-content { font-size: 16px; line-height: 1.6; color: #4b5563; }
        .inner-content p { margin-bottom: 20px; }
        
        /* Styled Elements */
        .btn-primary { display: inline-block; padding: 14px 28px; background-color: {$themeColor}; color: #ffffff !important; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 16px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: background-color 0.3s; }
        .alert-box { background-color: #fff1f2; border-left: 4px solid #e11d48; padding: 16px 20px; margin: 25px 0; border-radius: 4px 8px 8px 4px; }
        .alert-box p { margin: 0; color: #be123c; font-weight: 600; font-size: 15px; }
        .info-box { background-color: #eff6ff; border-left: 4px solid #3b82f6; padding: 16px 20px; margin: 25px 0; border-radius: 4px 8px 8px 4px; }
        .info-box p { margin: 0; color: #1e40af; font-weight: 600; font-size: 15px; }

        /* Footer Section */
        .footer { background-color: #f9fafb; padding: 30px; text-align: center; border-top: 1px solid #e5e7eb; }
        .footer p { font-size: 13px; color: #6b7280; line-height: 1.5; margin: 5px 0; }
        .footer-logo { max-width: 100px; opacity: 0.6; margin-top: 15px; filter: grayscale(100%); }
        .social-links { margin-top: 15px; }
        .social-links a { color: {$themeColor}; text-decoration: none; margin: 0 10px; font-weight: 600; font-size: 13px; }

        @media screen and (max-width: 600px) {
            .main-container { width: 100% !important; border-radius: 0 !important; }
            .body-content { padding: 30px 20px !important; }
        }
    </style>
</head>
<body>
    <center class="wrapper">
        <table class="main-container" width="100%" cellspacing="0" cellpadding="0" border="0">
            <!-- Header -->
            <tr>
                <td class="header">
                    <img src="{$logoUrl}" alt="{$schoolName} Logo">
                    <h2 class="school-title">{$schoolName}</h2>
                </td>
            </tr>
            
            <!-- Body -->
            <tr>
                <td class="body-content">
                    <h1 class="greeting">Hello {$recipientName},</h1>
                    
                    <div class="inner-content">
                        {$contentHtml}
                    </div>
                    
                    <div class="inner-content" style="margin-top: 40px;">
                        <p style="margin-bottom: 5px;">Best regards,</p>
                        <p style="font-weight: 700; color: {$themeColor}; margin-top: 0; font-size: 18px;">{$schoolName} Team</p>
                    </div>
                </td>
            </tr>

            <!-- Footer -->
            <tr>
                <td class="footer">
                    <p>&copy; {$year} {$schoolName}. All rights reserved.</p>
                    <p>This is an automated message. Please do not reply directly to this email. If you require assistance, please contact the school administration.</p>
                    <div class="social-links">
                        <a href="{$baseUrl}/schoolos/">School Portal</a> &bull; 
                        <a href="#">Support</a>
                    </div>
                    <img src="{$baseUrl}/schoolos/uploads/logos/logo_2_1780591996.png" alt="Powered by Mandaliya Technologies" class="footer-logo">
                    <p style="font-size: 11px; margin-top: 8px;">Powered by Mandaliya Technologies</p>
                </td>
            </tr>
        </table>
    </center>
</body>
</html>
HTML;
    }
}

