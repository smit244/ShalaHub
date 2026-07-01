<?php
session_start();
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$schoolId = $_SESSION['school_id'] ?? 0;
$studentId = $_GET['student_id'] ?? 0;
$templateId = $_GET['template_id'] ?? 0;

if (!$schoolId || !$studentId || !$templateId) {
    die("Invalid request.");
}

$database = new Database();
$conn = $database->getConnection();

// Fetch Template
$template = [];
try {
    $stmt = $conn->prepare("SELECT background_image, content, template_name FROM document_templates WHERE id = ? AND school_id = ? AND is_active = 1");
    $stmt->execute([$templateId, $schoolId]);
    $template = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching template: " . $e->getMessage());
}

if (!$template) {
    die("Template not found or inactive.");
}

// Fetch Student & School Details
$student = [];
$school = [];
try {
    // School Details
    $stmt = $conn->prepare("SELECT school_name, address as school_address, phone as school_phone, logo as school_logo FROM schools WHERE id = ?");
    $stmt->execute([$schoolId]);
    $school = $stmt->fetch(PDO::FETCH_ASSOC);

    // Student Details
    $stmt = $conn->prepare("
        SELECT s.*, c.class_name, sec.section_name 
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id
        LEFT JOIN sections sec ON s.section_id = sec.id
        WHERE s.id = ? AND s.school_id = ?
    ");
    $stmt->execute([$studentId, $schoolId]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching data: " . $e->getMessage());
}

if (!$student) {
    die("Student not found.");
}

// Compile Template Data
$bgImageUrl = $template['background_image'] ? "/schoolos/uploads/school_' . $school_id . '/templates/" . $template['background_image'] : "";
$elementsJson = $template['content'];
$elements = json_decode($elementsJson, true);

if (!is_array($elements)) {
    $elements = [];
}

// Generate Verification QR Code
$verifyString = "document-" . $templateId . "-" . $studentId;
$verifyHash = hash_hmac('sha256', $verifyString, APP_SECRET);
$verifyUrl = "http://" . $_SERVER['HTTP_HOST'] . "/schoolos/verify.php?type=document&template_id=" . $templateId . "&student_id=" . $studentId . "&hash=" . $verifyHash;
$qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($verifyUrl);
$qrCodeImg = "<img src='" . htmlspecialchars($qrCodeUrl, ENT_QUOTES, 'UTF-8') . "' alt='Verify QR Code' style='width: 5em; height: 5em; mix-blend-mode: multiply;'>";

$photoPath = !empty($student['doc_passport']) ? "/schoolos/" . htmlspecialchars($student['doc_passport']) : "/schoolos/assets/images/default-avatar.png";
$photoImg = "<img src='" . $photoPath . "' alt='Student Photo' style='width: 5em; height: 5em; object-fit: cover; border-radius: 4px;'>";

// Placeholders Map
$placeholders = [
    '{{SCHOOL_NAME}}' => htmlspecialchars($school['school_name'] ?? ''),
    '{{SCHOOL_ADDRESS}}' => htmlspecialchars($school['school_address'] ?? ''),
    '{{SCHOOL_PHONE}}' => htmlspecialchars($school['school_phone'] ?? ''),
    '{{STUDENT_NAME}}' => htmlspecialchars(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')),
    '{{ROLL_NO}}' => htmlspecialchars($student['roll_no'] ?? ''),
    '{{ADMISSION_NO}}' => htmlspecialchars($student['admission_no'] ?? ''),
    '{{CLASS_NAME}}' => htmlspecialchars($student['class_name'] ?? ''),
    '{{SECTION_NAME}}' => htmlspecialchars($student['section_name'] ?? ''),
    '{{FATHER_NAME}}' => htmlspecialchars($student['parent_name'] ?? ''),
    '{{DOB}}' => htmlspecialchars(date('d M Y', strtotime($student['dob'] ?? 'now'))),
    '{{CURRENT_DATE}}' => date('d M Y'),
    '{{ACADEMIC_YEAR}}' => date('Y') . '-' . (date('Y') + 1),
    '{{VERIFY_QR}}' => $qrCodeImg,
    '{{STUDENT_PHOTO}}' => $photoImg,
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($template['template_name']); ?> - <?php echo $placeholders['{{STUDENT_NAME}}']; ?></title>
    <!-- Add basic styles for printing -->
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #525659; /* PDF viewer gray */
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .document-container {
            background-color: #ffffff;
            position: relative;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            /* Standard A4 aspect ratio approx */
            width: 800px; /* Base width */
            min-height: 600px;
            background-size: contain;
            background-repeat: no-repeat;
            background-position: center top;
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        <?php if ($bgImageUrl): ?>
        .document-container {
            background-image: url('<?php echo $bgImageUrl; ?>');
        }
        <?php endif; ?>

        .rendered-element {
            position: absolute;
            white-space: nowrap;
            /* Text properties applied inline */
        }

        .controls {
            width: 800px;
            display: flex;
            justify-content: flex-end;
            margin-bottom: 10px;
        }

        .print-btn {
            background-color: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            cursor: pointer;
            border-radius: 4px;
            font-size: 16px;
            display: flex;
            align-items: center;
        }

        .print-btn:hover {
            background-color: #45a049;
        }

        @media print {
            body {
                background-color: #ffffff;
                padding: 0;
                display: block;
                margin: 0;
            }
            .controls {
                display: none;
            }
            .document-container {
                box-shadow: none;
                margin: 0;
                /* Adjust to exact page sizes if needed, or let browser scale */
                width: 100% !important;
                height: 100vh !important;
                page-break-after: always;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>
    <div class="controls">
        <button class="print-btn" onclick="window.print()">
            <svg style="width: 16px; height: 16px; margin-right: 8px;" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
            Print Document
        </button>
    </div>
    
    <div class="document-container" id="doc-container">
        <?php foreach ($elements as $el): 
            $text = $el['text'];
            // Replace placeholders
            $text = str_replace(array_keys($placeholders), array_values($placeholders), $text);
            
            $left = htmlspecialchars($el['left']);
            $top = htmlspecialchars($el['top']);
            $fontSize = htmlspecialchars($el['fontSize']);
            $color = htmlspecialchars($el['color'] ?? '#000000');
            $fontWeight = htmlspecialchars($el['fontWeight'] ?? 'normal');
            
            $style = "left: {$left}; top: {$top}; font-size: {$fontSize}; color: {$color}; font-weight: {$fontWeight};";
        ?>
            <div class="rendered-element" style="<?php echo $style; ?>">
                <?php echo $text; ?>
            </div>
        <?php endforeach; ?>
    </div>
    
    <script>
        // Adjust container height to match image aspect ratio if possible
        window.addEventListener('load', function() {
            <?php if ($bgImageUrl): ?>
            var img = new Image();
            img.onload = function() {
                var container = document.getElementById('doc-container');
                var containerWidth = container.offsetWidth;
                var ratio = this.height / this.width;
                container.style.height = (containerWidth * ratio) + 'px';
            };
            img.src = '<?php echo $bgImageUrl; ?>';
            <?php endif; ?>
        });
    </script>
</body>
</html>
