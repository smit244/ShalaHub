<?php

class EmailTemplate {
    
    /**
     * Generate standard ShalaHub HTML Email Template
     * 
     * @param string $recipientName Name of the recipient
     * @param string $contentHtml   The main content/body of the email (HTML)
     * @return string               Full HTML string
     */
    public static function getTemplate($recipientName, $contentHtml) {
        $year = date('Y');
        $schoolName = isset($_SESSION['school_name']) ? $_SESSION['school_name'] : 'School Administration';
        
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 40px auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); }
        .header { background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); padding: 30px; text-align: center; }
        .header h1 { color: #ffffff; margin: 0; font-size: 24px; font-weight: 800; letter-spacing: -0.5px; }
        .content { padding: 40px 30px; color: #374151; line-height: 1.6; }
        .content h3 { color: #111827; margin-top: 0; font-size: 20px; font-weight: 700; margin-bottom: 20px;}
        .alert-box { background: #fef2f2; border-left: 4px solid #ef4444; padding: 16px 20px; margin: 24px 0; border-radius: 0 8px 8px 0; }
        .alert-box p { margin: 0; color: #991b1b; font-weight: 600; font-size: 15px; }
        .info-box { background: #eff6ff; border-left: 4px solid #3b82f6; padding: 16px 20px; margin: 24px 0; border-radius: 0 8px 8px 0; }
        .info-box p { margin: 0; color: #1e40af; font-weight: 600; font-size: 15px; }
        .footer { background: #f3f4f6; padding: 20px; text-align: center; font-size: 13px; color: #6b7280; border-top: 1px solid #e5e7eb; }
        .btn { display: inline-block; background: #4f46e5; color: #ffffff; text-decoration: none; padding: 12px 25px; border-radius: 6px; font-weight: bold; margin-top: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; margin-bottom: 20px;}
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #e5e7eb; }
        th { background-color: #f9fafb; font-weight: 600; color: #374151; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{$schoolName}</h1>
        </div>
        <div class="content">
            <h3>Hello {$recipientName},</h3>
            
            {$contentHtml}
            
            <p style="margin-top: 30px;">Best regards,<br><strong style="color: #4f46e5;">{$schoolName}</strong></p>
        </div>
        <div class="footer">
            &copy; {$year} {$schoolName} Management System. All rights reserved.<br>
            Please do not reply directly to this automated email.
        </div>
    </div>
</body>
</html>
HTML;
    }
}
