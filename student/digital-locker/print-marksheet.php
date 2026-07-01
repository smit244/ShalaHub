<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$student_id = $_GET['student_id'] ?? 0;
$exam_id = $_GET['exam_id'] ?? 0;

// Verify if the logged-in student matches
if ($_SESSION['student_profile_id'] != $student_id && !isset($_SESSION['school_admin_id']) && !isset($_SESSION['teacher_id']) && !isset($_SESSION['office_executive_id'])) {
    die("Unauthorized access.");
}

$db = new Database();
$conn = $db->getConnection();

$documentData = null;
try {
    $stmt = $conn->prepare("
        SELECT s.first_name, s.last_name, s.admission_no, s.class_id, s.doc_passport, s.roll_no, c.class_name, sec.section_name, e.exam_name, e.start_date, sch.id as school_id, sch.school_name, sch.logo, sch.address, sch.email, sch.phone
        FROM students s
        JOIN classes c ON s.class_id = c.id
        JOIN sections sec ON s.section_id = sec.id
        JOIN exams e ON e.id = :eid
        JOIN schools sch ON s.school_id = sch.id
        WHERE s.id = :sid
    ");
    $stmt->execute([':sid' => $student_id, ':eid' => $exam_id]);
    $documentData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Fetch marks
    $stmt = $conn->prepare("
        SELECT sub.subject_name, m.marks_obtained 
        FROM marks m 
        JOIN subjects sub ON m.subject_id = sub.id 
        WHERE m.student_id = :sid AND m.exam_id = :eid
    ");
    $stmt->execute([':sid' => $student_id, ':eid' => $exam_id]);
    $documentData['marks'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

if (!$documentData) {
    die("Document not found.");
}

$verifyString = "marksheet-$student_id-$exam_id";
$verifyHash = hash_hmac('sha256', $verifyString, APP_SECRET);
$verifyUrl = "http://" . $_SERVER['HTTP_HOST'] . "/schoolos/verify.php?type=marksheet&student_id=" . $student_id . "&exam_id=" . $exam_id . "&hash=" . $verifyHash;
$qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=" . urlencode($verifyUrl);

// Custom Template Logic
try {
    $stmt = $conn->prepare("SELECT html_content, css_content FROM school_template_settings WHERE school_id = ? AND template_id = 'report_card'");
    $stmt->execute([$documentData['school_id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row['html_content'])) {
        $custom_html = $row['html_content'];
        $custom_css = $row['css_content'];
        
        // Fetch detailed marks for custom template
        $marks_q = $conn->prepare("
            SELECT sub.subject_name, es.max_marks, es.passing_marks, m.marks_obtained 
            FROM exam_subjects es 
            JOIN subjects sub ON es.subject_id = sub.id 
            LEFT JOIN marks m ON m.subject_id = es.subject_id AND m.exam_id = es.exam_id AND m.student_id = :sid 
            WHERE es.exam_id = :eid AND es.class_id = :cid
        ");
        $marks_q->execute([
            ':sid' => $student_id,
            ':eid' => $exam_id,
            ':cid' => $documentData['class_id']
        ]);
        $detailed_marks = $marks_q->fetchAll(PDO::FETCH_ASSOC);
        
        $overall_stats = ['total_max' => 0, 'total_obtained' => 0, 'is_pass' => true, 'percentage' => 0];
        
        $marks_html = '<div class="overflow-x-auto">
<table style="width: 100%; text-align: center; border-collapse: collapse; border: 2px solid #333; margin-bottom: 20px;">
                <thead style="background: #f3f4f6;">
                    <tr>
                        <th style="padding: 12px; border: 1px solid #333; text-align: left; text-transform: uppercase; font-size: 14px; font-weight: bold; color: #374151;">Subject</th>
                        <th style="padding: 12px; border: 1px solid #333; text-transform: uppercase; font-size: 14px; font-weight: bold; color: #374151;">Max Marks</th>
                        <th style="padding: 12px; border: 1px solid #333; text-transform: uppercase; font-size: 14px; font-weight: bold; color: #374151;">Passing Marks</th>
                        <th style="padding: 12px; border: 1px solid #333; text-transform: uppercase; font-size: 14px; font-weight: bold; color: #374151;">Marks Obtained</th>
                        <th style="padding: 12px; border: 1px solid #333; text-transform: uppercase; font-size: 14px; font-weight: bold; color: #374151;">Remarks</th>
                    </tr>
                </thead>
                <tbody>';
                
        if (count($detailed_marks) > 0) {
            foreach ($detailed_marks as $m) {
                $overall_stats['total_max'] += $m['max_marks'];
                $obt_val = $m['marks_obtained'] !== null ? floatval($m['marks_obtained']) : 0;
                $overall_stats['total_obtained'] += $obt_val;
                if ($obt_val < $m['passing_marks']) {
                    $overall_stats['is_pass'] = false;
                }
                
                $obt_display = $m['marks_obtained'] !== null ? floatval($m['marks_obtained']) : 'N/A';
                $remark = ($obt_display !== 'N/A' && $obt_display >= $m['passing_marks']) ? '<span style="color: #16a34a; font-weight: bold;">Pass</span>' : '<span style="color: #dc2626; font-weight: bold;">Fail</span>';
                if ($obt_display === 'N/A') $remark = '<span style="color: #9ca3af;">-</span>';
                
                $marks_html .= '<tr>
                    <td style="padding: 12px; border: 1px solid #333; text-align: left; font-weight: bold; color: #1f2937;">' . htmlspecialchars($m['subject_name']) . '</td>
                    <td style="padding: 12px; border: 1px solid #333; color: #374151;">' . htmlspecialchars($m['max_marks']) . '</td>
                    <td style="padding: 12px; border: 1px solid #333; color: #374151;">' . htmlspecialchars($m['passing_marks']) . '</td>
                    <td style="padding: 12px; border: 1px solid #333; font-weight: bold; color: #111827;">' . htmlspecialchars($obt_display) . '</td>
                    <td style="padding: 12px; border: 1px solid #333;">' . $remark . '</td>
                </tr>';
            }
            if ($overall_stats['total_max'] > 0) {
                $overall_stats['percentage'] = round(($overall_stats['total_obtained'] / $overall_stats['total_max']) * 100, 2);
            }
            $marks_html .= '<tr style="background: #f9fafb;">
                <td style="padding: 12px; border: 1px solid #333; text-align: right; font-weight: 900; text-transform: uppercase; color: #374151;">Grand Total:</td>
                <td style="padding: 12px; border: 1px solid #333; font-weight: 900; color: #111827;">' . $overall_stats['total_max'] . '</td>
                <td style="padding: 12px; border: 1px solid #333; color: #9ca3af;">-</td>
                <td style="padding: 12px; border: 1px solid #333; font-weight: 900; color: #111827;">' . $overall_stats['total_obtained'] . '</td>
                <td style="padding: 12px; border: 1px solid #333; color: #9ca3af;">-</td>
            </tr>';
        } else {
            $marks_html .= '<tr><td colspan="5" style="padding: 24px; color: #6b7280;">No subjects configured for this exam.</td></tr>';
        }
        $marks_html .= '</tbody></table></div>';

        $fallbackName = urlencode(trim(($documentData['first_name'] ?? '') . ' ' . ($documentData['last_name'] ?? '')));
        $photoPath = !empty($documentData['doc_passport']) ? "/schoolos/" . htmlspecialchars($documentData['doc_passport']) : "https://ui-avatars.com/api/?name={$fallbackName}&background=0D8ABC&color=fff&size=150";
        $photoHtml = '<img src="' . $photoPath . '" alt="Student Photo" style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px; border: 1px solid #e5e7eb;">';
        $qrCodeHtml = '<img src="' . htmlspecialchars($qrCodeUrl, ENT_QUOTES, 'UTF-8') . '" alt="Verify QR Code" style="width: 100px; height: 100px; mix-blend-mode: multiply;">';

        $schoolLogoPath = !empty($documentData['logo']) ? "/schoolos/uploads/school_" . $documentData['school_id'] . "/logos/" . htmlspecialchars($documentData['logo']) : "";
        $schoolLogoHtml = $schoolLogoPath ? '<img src="' . $schoolLogoPath . '" alt="School Logo" style="max-height: 100px; width: auto; object-fit: contain;">' : '';

        $replacements = [
            '[school_name]' => htmlspecialchars($documentData['school_name'] ?? ''),
            '[school_address]' => htmlspecialchars($documentData['address'] ?? ''),
            '[school_phone]' => htmlspecialchars($documentData['phone'] ?? ''),
            '[school_email]' => htmlspecialchars($documentData['email'] ?? ''),
            '[school_logo]' => $schoolLogoHtml,
            '[student_name]' => htmlspecialchars(($documentData['first_name'] ?? '') . ' ' . ($documentData['last_name'] ?? '')),
            '[class]' => htmlspecialchars($documentData['class_name'] ?? ''),
            '[roll_no]' => htmlspecialchars($documentData['roll_no'] ?: '-'),
            '[exam_name]' => htmlspecialchars($documentData['exam_name']),
            '[marks_table]' => $marks_html,
            '[total_max]' => $overall_stats['total_max'],
            '[total_obtained]' => $overall_stats['total_obtained'],
            '[percentage]' => $overall_stats['percentage'] . '%',
            '[result]' => $overall_stats['is_pass'] ? 'PASS' : 'FAIL',
            '[date]' => date('d M, Y'),
            '[student_photo]' => $photoHtml,
            '[qr_code]' => $qrCodeHtml
        ];

        $custom_html = str_replace(array_keys($replacements), array_values($replacements), $custom_html);
        
        // Clean up custom HTML & CSS to prevent it from breaking our page layout
        $custom_html = preg_replace('/<body[^>]*>/i', '', $custom_html);
        $custom_html = str_ireplace('</body>', '', $custom_html);
        $custom_css = preg_replace('/(^|\}|;)\s*body\s*\{/i', '$1 .custom-template-wrapper {', $custom_css);
        
        // Output Custom Template inside a sleek Panel
        echo "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'><title>Marksheet</title>";
        echo '<script src="https://cdn.tailwindcss.com"></script>';
        if (!empty($custom_css)) { echo "<style>$custom_css</style>"; }
        echo "<style>@media print { .no-print { display: none !important; } body { background-color: white !important; } .custom-template-wrapper { min-height: auto !important; padding: 0 !important; } }</style>";
        echo "</head><body class='bg-gray-100 py-8 font-sans text-gray-900'>";
        
        // Top Action Bar
        echo "<div class='max-w-[800px] mx-auto mb-6 no-print flex justify-end gap-3'>";
        echo "<button onclick='window.close()' class='px-5 py-2.5 bg-white text-gray-700 border border-gray-300 rounded-xl shadow-sm hover:bg-gray-50 transition-colors font-semibold text-sm'>Close</button>";
        echo "<button onclick='window.print()' class='px-5 py-2.5 bg-[#0a2540] text-white rounded-xl shadow-md hover:bg-[#0a2540]/90 transition-colors font-semibold text-sm flex items-center'><svg class='w-4 h-4 mr-2' fill='none' stroke='currentColor' viewBox='0 0 24 24'><path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z'></path></svg> Print Marksheet</button>";
        echo "</div>";

        // Document Container
        echo "<div class='max-w-[800px] mx-auto bg-white shadow-xl rounded-2xl overflow-hidden print:shadow-none print:rounded-none relative print:border-none print:w-full'>";
        echo "<div class='custom-template-wrapper' style='width: 100%; height: 100%; box-sizing: border-box;'>";
        echo $custom_html;
        echo "</div>";
        echo "</div>";
        
        echo "</body></html>";
        exit;
    }
} catch (PDOException $e) {}

// Fallback to default template below
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marksheet - <?php echo htmlspecialchars($documentData['exam_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .print-container { padding: 0 !important; margin: 0 !important; border: none !important; box-shadow: none !important; }
        }
    </style>
</head>
<body class="bg-gray-100 py-8">

    <div class="max-w-4xl mx-auto mb-6 no-print flex justify-end gap-3">
        <button onclick="window.close()" class="px-5 py-2.5 bg-white text-gray-700 border border-gray-300 rounded-xl shadow-sm hover:bg-gray-50 transition-colors font-semibold text-sm">Close</button>
        <button onclick="window.print()" class="px-5 py-2.5 bg-[#0a2540] text-white rounded-xl shadow-md hover:bg-[#0a2540]/90 transition-colors font-semibold text-sm flex items-center"><svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg> Print Marksheet</button>
    </div>

    <div class="max-w-4xl mx-auto bg-white shadow-xl rounded-xl p-10 print-container relative border border-gray-200">
        
        <!-- Header -->
        <div class="flex items-center justify-between border-b-2 border-[#0a2540] pb-6 mb-8">
            <div class="w-24 h-24 flex-shrink-0">
                <?php if (!empty($documentData['logo'])): ?>
                    <img src="../../uploads/school_<?php echo $documentData['school_id']; ?>/logos/<?php echo htmlspecialchars($documentData['logo']); ?>" alt="Logo" class="w-full h-full object-contain">
                <?php endif; ?>
            </div>
            <div class="text-center flex-1 px-4">
                <h1 class="text-3xl font-bold text-[#0a2540] uppercase tracking-wider mb-1"><?php echo htmlspecialchars($documentData['school_name']); ?></h1>
                <p class="text-gray-600 text-sm"><?php echo htmlspecialchars($documentData['address'] ?? ''); ?></p>
                <p class="text-gray-600 text-sm">Email: <?php echo htmlspecialchars($documentData['email'] ?? '-'); ?> | Phone: <?php echo htmlspecialchars($documentData['phone'] ?? '-'); ?></p>
            </div>
            <div class="w-24 flex-shrink-0 text-right">
                <img src="<?php echo $qrCodeUrl; ?>" alt="Verify QR" class="w-20 h-20 ml-auto border p-1 bg-white">
                <p class="text-[8px] text-gray-500 mt-1 uppercase tracking-wide">Scan to Verify</p>
            </div>
        </div>

        <div class="text-center mb-8">
            <h2 class="text-xl font-bold bg-[#f1f5f9] text-[#0a2540] inline-block px-6 py-2 rounded-full uppercase tracking-widest border border-slate-200">Official Report Card</h2>
            <p class="text-sm font-semibold text-gray-600 mt-2 uppercase"><?php echo htmlspecialchars($documentData['exam_name']); ?> - <?php echo date('F Y', strtotime($documentData['start_date'])); ?></p>
        </div>

        <!-- Student Details -->
        <div class="grid grid-cols-2 gap-4 mb-8 text-sm">
            <div class="flex border-b border-gray-100 pb-2">
                <span class="w-32 font-bold text-gray-700">Student Name:</span>
                <span class="font-semibold text-gray-900 uppercase"><?php echo htmlspecialchars($documentData['first_name'] . ' ' . $documentData['last_name']); ?></span>
            </div>
            <div class="flex border-b border-gray-100 pb-2">
                <span class="w-32 font-bold text-gray-700">Admission No:</span>
                <span class="font-medium text-gray-900"><?php echo htmlspecialchars($documentData['admission_no']); ?></span>
            </div>
            <div class="flex border-b border-gray-100 pb-2">
                <span class="w-32 font-bold text-gray-700">Class:</span>
                <span class="font-medium text-gray-900">Class <?php echo htmlspecialchars($documentData['class_name']); ?></span>
            </div>
            <div class="flex border-b border-gray-100 pb-2">
                <span class="w-32 font-bold text-gray-700">Section:</span>
                <span class="font-medium text-gray-900"><?php echo htmlspecialchars($documentData['section_name']); ?></span>
            </div>
        </div>

        <!-- Marks Table -->
        <div class="overflow-x-auto">
<table class="w-full text-left border-collapse border border-gray-300 mb-8">
            <thead>
                <tr class="bg-gray-100 border-b border-gray-300">
                    <th class="py-3 px-4 font-bold text-gray-800 border-r border-gray-300">Subject Name</th>
                    <th class="py-3 px-4 font-bold text-gray-800 text-center w-40">Marks Obtained</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $total = 0;
                foreach($documentData['marks'] as $m): 
                    $total += $m['marks_obtained'];
                ?>
                <tr class="border-b border-gray-200">
                    <td class="py-3 px-4 font-medium text-gray-700 border-r border-gray-300"><?php echo htmlspecialchars($m['subject_name']); ?></td>
                    <td class="py-3 px-4 text-center font-bold text-gray-900"><?php echo number_format((float)$m['marks_obtained'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="bg-gray-50 border-t-2 border-gray-400">
                <tr>
                    <td class="py-3 px-4 font-black text-gray-900 text-right uppercase tracking-widest border-r border-gray-300">Total Marks</td>
                    <td class="py-3 px-4 text-center font-black text-[#0a2540] text-lg"><?php echo number_format((float)$total, 2); ?></td>
                </tr>
            </tfoot>
        </table>
</div>

        <!-- Footer -->
        <div class="flex justify-between items-end mt-16 pt-8">
            <div class="text-center">
                <div class="w-48 border-t border-gray-400 pt-2 text-sm font-bold text-gray-600">Class Teacher Signature</div>
            </div>
            <div class="text-center">
                <div class="w-48 border-t border-gray-400 pt-2 text-sm font-bold text-gray-600">Principal Signature</div>
            </div>
        </div>

    </div>
</body>
</html>

