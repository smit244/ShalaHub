<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$student_id = $_GET['student_id'] ?? 0;

if (!$school_id || !$student_id) {
    die("Invalid Request. Student ID is missing.");
}

$database = new Database();
$conn = $database->getConnection();

$student = null;
$school = null;
if ($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT s.*, c.class_name 
            FROM students s 
            LEFT JOIN classes c ON s.class_id = c.id 
            WHERE s.id = :id AND s.school_id = :sid
        ");
        $stmt->bindParam(':id', $student_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        $schoolStmt = $conn->prepare("SELECT * FROM schools WHERE id = :sid");
        $schoolStmt->bindParam(':sid', $school_id);
        $schoolStmt->execute();
        $school = $schoolStmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

if (!$student || !$school) {
    die("Student or School not found.");
}

// Fetch Custom Template from DB
$html = '';
$css = '';
try {
    $stmt = $conn->prepare("SELECT html_content, css_content FROM school_template_settings WHERE school_id = ? AND template_id = 'leaving_cert'");
    $stmt->execute([$school_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row['html_content'])) {
        $html = $row['html_content'];
        $css = $row['css_content'];
    } else {
        die("<div style='padding:40px;text-align:center;font-family:sans-serif;'><h2>Template Not Found</h2><p>Please go to the Template Builder and save a design for the Leaving Certificate first.</p></div>");
    }
} catch (PDOException $e) {
    die("Error fetching template: " . $e->getMessage());
}

// Replace Shortcodes

$photoPath = !empty($student['doc_passport']) ? "/shalahub/" . htmlspecialchars($student['doc_passport']) : "/shalahub/assets/images/default-avatar.png";
$photoHtml = '<img src="' . $photoPath . '" alt="Student Photo" style="width: 100px; height: 100px; object-fit: cover; border-radius: 4px;">';
$replacements = [
    '[school_name]' => htmlspecialchars($school['school_name']),
    '[school_address]' => htmlspecialchars($school['address']),
    '[student_name]' => htmlspecialchars($student['first_name'] . ' ' . $student['last_name']),
    '[admission_no]' => htmlspecialchars($student['admission_no'] ?? ''),
    '[dob]' => date('d M, Y', strtotime($student['dob'] ?: date('Y-m-d'))),
    '[class]' => htmlspecialchars($student['class_name'] ?? ''),
    '[roll_no]' => htmlspecialchars($student['roll_no'] ?? ''),
    '[conduct]' => 'Good',
    '[date]' => date('d M, Y')
];

$html = str_replace(array_keys($replacements), array_values($replacements), $html);
// Fetch Custom Template from DB
$html = '';
$css = '';
try {
    $stmt = $conn->prepare("SELECT html_content, css_content FROM school_template_settings WHERE school_id = ? AND template_id = 'leaving_cert'");
    $stmt->execute([$school_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row['html_content'])) {
        $html = $row['html_content'];
        $css = $row['css_content'];
    } else {
        die("<div style='padding:40px;text-align:center;font-family:sans-serif;'><h2>Template Not Found</h2><p>Please go to the Template Builder and save a design for the Leaving Certificate first.</p></div>");
    }
} catch (PDOException $e) {
    die("Error fetching template: " . $e->getMessage());
}

// Generate QR Code and Photo HTML
$verifyString = "certificate-" . $student_id;
$verifyHash = hash_hmac('sha256', $verifyString, APP_SECRET);
$verifyUrl = "http://" . $_SERVER['HTTP_HOST'] . "/shalahub/verify.php?type=certificate&cert_id=" . $student_id . "&hash=" . $verifyHash;
$qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($verifyUrl);
$qrCodeHtml = '<img src="' . htmlspecialchars($qrCodeUrl, ENT_QUOTES, 'UTF-8') . '" alt="Verify QR Code" style="width: 100px; height: 100px; mix-blend-mode: multiply;">';

$photoPath = !empty($student['doc_passport']) ? "/shalahub/" . htmlspecialchars($student['doc_passport']) : "/shalahub/assets/images/default-avatar.png";
$photoHtml = '<img src="' . $photoPath . '" alt="Student Photo" style="width: 100px; height: 100px; object-fit: cover; border-radius: 4px;">';

// Replace Shortcodes
$replacements = [
    '[school_name]' => htmlspecialchars($school['school_name'] ?? ''),
    '[school_address]' => htmlspecialchars($school['address'] ?? ''),
    '[school_phone]' => htmlspecialchars($school['phone'] ?? ''),
    '[school_email]' => htmlspecialchars($school['email'] ?? ''),
    '[student_name]' => htmlspecialchars(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')),
    '[father_name]' => htmlspecialchars($student['parent_name'] ?? ''),
    '[admission_no]' => htmlspecialchars($student['admission_no'] ?? ''),
    '[dob]' => date('d M, Y', strtotime($student['dob'] ?: date('Y-m-d'))),
    '[class]' => htmlspecialchars($student['class_name'] ?? ''),
    '[roll_no]' => htmlspecialchars($student['roll_no'] ?? ''),
    '[conduct]' => 'Good',
    '[attendance_percentage]' => '95%',
    '[achievement]' => 'Outstanding Performance',
    '[event_name]' => 'Annual Sports Meet',
    '[date]' => date('d M, Y'),
    '[qr_code]' => $qrCodeHtml,
    '[student_photo]' => $photoHtml
];

$html = str_replace(array_keys($replacements), array_values($replacements), $html);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaving Certificate - <?php echo htmlspecialchars(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
        }
        /* Custom Template CSS */
        <?php echo $css; ?>
    </style>
</head>
<body class="bg-gray-100 py-8">
    <div class="max-w-[210mm] mx-auto mb-4 no-print flex justify-end gap-3">
        <button onclick="window.close()" class="px-4 py-2 bg-gray-500 text-white rounded shadow">Close</button>
        <button onclick="window.print()" class="px-4 py-2 bg-indigo-600 text-white rounded shadow">Print Certificate</button>
        <?php if (!defined('STUDENT_VIEW')): ?>
        <form action="send_certificate.php" method="POST" class="inline">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($_GET['request_id'] ?? ''); ?>">
            <input type="hidden" name="student_id" value="<?php echo htmlspecialchars($student_id); ?>">
            <input type="hidden" name="certificate_type" value="Leaving">
            <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded shadow hover:bg-emerald-700">Send to Student Portal</button>
        </form>
        <?php endif; ?>
    </div>

    <!-- Render Custom HTML -->
    <?php echo $html; ?>
</body>
</html>