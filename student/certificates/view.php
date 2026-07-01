<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}

require_once __DIR__ . '/../../Super admin/config/database.php';

$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'] ?? 0;
$request_id = $_GET['id'] ?? 0;

if (!$student_id || !$request_id) {
    die("Invalid Request.");
}

$database = new Database();
$conn = $database->getConnection();

try {
    $stmt = $conn->prepare("SELECT * FROM certificates WHERE id = :id AND student_id = :sid");
    $stmt->execute([':id' => $request_id, ':sid' => $student_id]);
    $cert = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$cert || empty($cert['file_path'])) {
        die("Certificate not found or not yet processed.");
    }
    
    // Pass the required parameters to the included template
    $_GET['student_id'] = $student_id;
    
    // We define this so the template knows it's being viewed by a student
    // and can hide admin-only buttons (like 'Send to Student Portal')
    define('STUDENT_VIEW', true);
    
    $type = strtolower($cert['certificate_type']);
    
    ob_start();
    
    if ($type == 'bonafide') {
        require __DIR__ . '/../../office-executive/certificates/bonafide.php';
    } elseif ($type == 'character') {
        require __DIR__ . '/../../office-executive/certificates/character.php';
    } elseif ($type == 'leaving') {
        require __DIR__ . '/../../office-executive/certificates/leaving.php';
    } elseif ($type == 'conduct') {
        require __DIR__ . '/../../office-executive/certificates/conduct.php';
    } elseif ($type == 'study') {
        require __DIR__ . '/../../office-executive/certificates/study.php';
    } elseif ($type == 'scholarship') {
        require __DIR__ . '/../../office-executive/certificates/scholarship.php';
    } elseif ($type == 'participation') {
        require __DIR__ . '/../../office-executive/certificates/participation.php';
    } elseif ($type == 'excellence') {
        require __DIR__ . '/../../office-executive/certificates/excellence.php';
    } elseif ($type == 'attendance') {
        require __DIR__ . '/../../office-executive/certificates/attendance.php';
    } else {
        die("Certificate format not available.");
    }
    
    $html = ob_get_clean();
    
    if (isset($_GET['download']) && $_GET['download'] == '1') {
        $pdf_filename = ucfirst($type) . "_Certificate.pdf";
        $script = '
        <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
        <script>
            window.onload = function() {
                var element = document.querySelector(".cert-container");
                var opt = {
                    margin:       0,
                    filename:     "' . $pdf_filename . '",
                    image:        { type: "jpeg", quality: 0.98 },
                    html2canvas:  { scale: 2, useCORS: true },
                    jsPDF:        { unit: "mm", format: "a4", orientation: "portrait" }
                };
                html2pdf().set(opt).from(element).save().then(function() {
                    setTimeout(function() { window.close(); }, 1500);
                });
            };
        </script>
        ';
        $html = str_replace('</body>', $script . '</body>', $html);
    }
    
    echo $html;

} catch(PDOException $e) {
    die("Database error.");
}
