<?php
$page = 'exams';
$pageTitle = 'My Results - SchoolOS';
$topbarTitle = 'Exam Results';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$student_id = $_SESSION['student_profile_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$published_exams = [];
if ($conn) {
    try {
        // Fetch all published exams that have subjects configured for this class
        $stmt = $conn->prepare("
            SELECT DISTINCT e.id, e.exam_name, e.start_date, e.end_date 
            FROM exams e 
            JOIN exam_subjects es ON e.id = es.exam_id 
            WHERE e.school_id = :sid AND e.is_published = 1 AND es.class_id = :cid
            ORDER BY e.id DESC
        ");
        $stmt->execute([':sid' => $school_id, ':cid' => $class_id]);
        $published_exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error fetching published exams.";
    }
}

$selected_exam = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$report_card = null;
$overall_stats = [
    'total_max' => 0,
    'total_obtained' => 0,
    'percentage' => 0,
    'is_pass' => true
];

if ($conn && $selected_exam) {
    // Validate if it's a published exam
    $is_valid = false;
    foreach ($published_exams as $pe) {
        if ($pe['id'] == $selected_exam) {
            $is_valid = true;
            break;
        }
    }

    if ($is_valid) {
        // Fetch report card details
        $marks_q = $conn->prepare("
            SELECT sub.subject_name, es.max_marks, es.passing_marks, m.marks_obtained 
            FROM exam_subjects es 
            JOIN subjects sub ON es.subject_id = sub.id 
            LEFT JOIN marks m ON m.subject_id = es.subject_id AND m.exam_id = es.exam_id AND m.student_id = :sid 
            WHERE es.exam_id = :eid AND es.class_id = :cid
        ");
        $marks_q->execute([
            ':sid' => $student_id,
            ':eid' => $selected_exam,
            ':cid' => $class_id
        ]);
        
        $report_card = $marks_q->fetchAll(PDO::FETCH_ASSOC);
        
        if ($report_card) {
            foreach ($report_card as $row) {
                $overall_stats['total_max'] += $row['max_marks'];
                $obtained = $row['marks_obtained'] !== null ? floatval($row['marks_obtained']) : 0;
                $overall_stats['total_obtained'] += $obtained;
                
                if ($obtained < $row['passing_marks']) {
                    $overall_stats['is_pass'] = false;
                }
            }
            if ($overall_stats['total_max'] > 0) {
                $overall_stats['percentage'] = round(($overall_stats['total_obtained'] / $overall_stats['total_max']) * 100, 2);
            }
            
            // Calculate Grade
            $pct = $overall_stats['percentage'];
            if (!$overall_stats['is_pass']) {
                $overall_stats['grade'] = 'F';
            } elseif ($pct >= 90) {
                $overall_stats['grade'] = 'A+';
            } elseif ($pct >= 80) {
                $overall_stats['grade'] = 'A';
            } elseif ($pct >= 70) {
                $overall_stats['grade'] = 'B';
            } elseif ($pct >= 60) {
                $overall_stats['grade'] = 'C';
            } elseif ($pct >= 50) {
                $overall_stats['grade'] = 'D';
            } else {
                $overall_stats['grade'] = 'F';
            }

            // Calculate Rank
            $rank_q = $conn->prepare("
                SELECT m.student_id, SUM(m.marks_obtained) as total
                FROM marks m
                JOIN students s ON m.student_id = s.id
                WHERE m.exam_id = :eid AND s.class_id = :cid
                GROUP BY m.student_id
                ORDER BY total DESC
            ");
            $rank_q->execute([':eid' => $selected_exam, ':cid' => $class_id]);
            $peer_totals = $rank_q->fetchAll(PDO::FETCH_ASSOC);
            
            $rank = 1;
            $prev_total = null;
            $actual_rank = 1;
            $student_rank = '-';
            
            foreach ($peer_totals as $idx => $pt) {
                if ($prev_total !== null && $pt['total'] < $prev_total) {
                    $rank = $idx + 1;
                }
                if ($pt['student_id'] == $student_id) {
                    $student_rank = $rank;
                    break;
                }
                $prev_total = $pt['total'];
            }
            
            $overall_stats['rank'] = $student_rank;
        }

        // Fetch Student Info
        $st_q = $conn->prepare("SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = :id");
        $st_q->execute([':id' => $student_id]);
        $student_info = $st_q->fetch(PDO::FETCH_ASSOC);

        // Fetch School Info
        $school_name = "SchoolOS School";
        $stmt_sch = $conn->prepare("SELECT school_name, address, phone, email, logo FROM schools WHERE id = :id");
        $stmt_sch->execute([':id' => $school_id]);
        $sch = $stmt_sch->fetch(PDO::FETCH_ASSOC);
        if ($sch) {
            $school_name = $sch['school_name'];
        }

        // Fetch Exam Info
        $ex_q = $conn->prepare("SELECT exam_name FROM exams WHERE id = :id");
        $ex_q->execute([':id' => $selected_exam]);
        $exam_info = $ex_q->fetch(PDO::FETCH_ASSOC);

        // Check for Custom Template
        $custom_html = '';
        $custom_css = '';
        if ($student_info && $exam_info) {
            try {
                $stmt = $conn->prepare("SELECT html_content, css_content FROM school_template_settings WHERE school_id = ? AND template_id = 'report_card'");
                $stmt->execute([$school_id]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row && !empty($row['html_content'])) {
                    $custom_html = $row['html_content'];
                    $custom_css = $row['css_content'];
                    
                    // Build Marks Table HTML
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
                    if (count($report_card) > 0) {
                        foreach ($report_card as $m) {
                            $obt = $m['marks_obtained'] !== null ? floatval($m['marks_obtained']) : 'N/A';
                            $remark = ($obt !== 'N/A' && $obt >= $m['passing_marks']) ? '<span style="color: #16a34a; font-weight: bold;">Pass</span>' : '<span style="color: #dc2626; font-weight: bold;">Fail</span>';
                            if ($obt === 'N/A') $remark = '<span style="color: #9ca3af;">-</span>';
                            
                            $marks_html .= '<tr>
                                <td style="padding: 12px; border: 1px solid #333; text-align: left; font-weight: bold; color: #1f2937;">' . htmlspecialchars($m['subject_name']) . '</td>
                                <td style="padding: 12px; border: 1px solid #333; color: #374151;">' . htmlspecialchars($m['max_marks']) . '</td>
                                <td style="padding: 12px; border: 1px solid #333; color: #374151;">' . htmlspecialchars($m['passing_marks']) . '</td>
                                <td style="padding: 12px; border: 1px solid #333; font-weight: bold; color: #111827;">' . htmlspecialchars($obt) . '</td>
                                <td style="padding: 12px; border: 1px solid #333;">' . $remark . '</td>
                            </tr>';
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
                    $marks_html .= '</tbody></table>
        </div>';
        
                    $photoPath = !empty($student_info['doc_passport']) ? "/schoolos/" . htmlspecialchars($student_info['doc_passport']) : "/schoolos/assets/images/default-avatar.png";
                    $photoHtml = '<img src="' . $photoPath . '" alt="Student Photo" style="width: 100px; height: 100px; object-fit: cover; border-radius: 4px;">';
        
                    $verifyString = "marksheet-" . $student_id . "-" . $selected_exam;
                    $verifyHash = hash_hmac('sha256', $verifyString, APP_SECRET);
                    $verifyUrl = "http://" . $_SERVER['HTTP_HOST'] . "/schoolos/verify.php?type=marksheet&student_id=" . $student_id . "&exam_id=" . $selected_exam . "&hash=" . $verifyHash;
                    $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($verifyUrl);
                    $qrCodeHtml = '<img src="' . htmlspecialchars($qrCodeUrl, ENT_QUOTES, 'UTF-8') . '" alt="Verify QR Code" style="width: 100px; height: 100px; mix-blend-mode: multiply;">';
        
                    $schoolLogoPath = (!empty($sch) && !empty($sch['logo'])) ? "/schoolos/uploads/school_" . $school_id . "/logos/" . htmlspecialchars($sch['logo']) : "";
                    $schoolLogoHtml = $schoolLogoPath ? '<img src="' . $schoolLogoPath . '" alt="School Logo" style="max-height: 100px; width: auto; object-fit: contain;">' : '';

                    $replacements = [
                        '[school_name]' => htmlspecialchars($school_name),
                        '[school_address]' => htmlspecialchars($sch['address'] ?? ''),
                        '[school_phone]' => htmlspecialchars($sch['phone'] ?? ''),
                        '[school_email]' => htmlspecialchars($sch['email'] ?? ''),
                        '[school_logo]' => $schoolLogoHtml,
                        '[student_name]' => htmlspecialchars($student_info['first_name'] . ' ' . $student_info['last_name']),
                        '[class]' => htmlspecialchars($student_info['class_name']),
                        '[roll_no]' => htmlspecialchars($student_info['roll_no'] ?: '-'),
                        '[exam_name]' => htmlspecialchars($exam_info['exam_name']),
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
                }
            } catch (PDOException $e) {}
        }
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 fade-up">
        <a href="exam-list.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Timetable
        </a>
        <h1 class="text-2xl font-bold text-gray-900">My Exam Results</h1>
        <p class="text-sm text-gray-500 mt-1">View your report cards for published examinations.</p>
    </div>

    <!-- Filter Panel -->
    <div class="panel p-6 mb-8 border border-gray-100 shadow-sm rounded-2xl bg-white fade-up fade-up-1">
        <form method="GET" action="" class="flex flex-col sm:flex-row gap-4 items-end">
            <div class="flex-1">
                <label class="block text-sm font-bold text-gray-700 mb-2">Select Published Exam</label>
                <select name="exam_id" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" required onchange="this.form.submit()">
                    <option value="">-- Choose Exam --</option>
                    <?php foreach ($published_exams as $exam): ?>
                        <option value="<?php echo $exam['id']; ?>" <?php echo $selected_exam == $exam['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($exam['exam_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>

    <?php if ($selected_exam): ?>
        <?php if (!$report_card): ?>
            <div class="panel p-8 text-center rounded-2xl shadow-sm border border-gray-100 bg-white">
                <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                    <i class="fa-solid fa-folder-open text-2xl text-gray-400"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1">No Results Found</h3>
                <p class="text-sm text-gray-500">Your report card for this exam is currently unavailable.</p>
            </div>
        <?php else: ?>
            <div id="report-card-container" class="fade-up fade-up-2">
                <?php if (!empty($custom_html)): ?>
                    <!-- Custom Template View -->
                    <div class="print-area">
                        <?php echo $custom_html; ?>
                    </div>
                    <div class="print-hide fixed bottom-8 right-8 flex gap-3 z-50">
                        <button onclick="window.print()" class="w-14 h-14 bg-indigo-600 rounded-full shadow-lg shadow-indigo-600/30 flex items-center justify-center text-white hover:bg-indigo-700 hover:scale-105 transition-all">
                            <i class="fa-solid fa-print text-xl"></i>
                        </button>
                    </div>
                <?php else: ?>
                    <div class="panel p-12 text-center rounded-2xl shadow-sm border border-gray-100 bg-white">
                        <div class="w-16 h-16 rounded-full bg-rose-50 flex items-center justify-center mx-auto mb-4">
                            <i class="fa-solid fa-triangle-exclamation text-2xl text-rose-500"></i>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900 mb-1">Template Not Found</h3>
                        <p class="text-sm text-gray-500">The school has not designed a report card template yet. Please contact the administrator.</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php elseif (empty($published_exams)): ?>
        <div class="panel p-12 text-center rounded-2xl shadow-sm border border-gray-100 bg-white fade-up fade-up-2">
            <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                <i class="fa-solid fa-hourglass-half text-2xl text-gray-400"></i>
            </div>
            <h3 class="text-lg font-bold text-gray-900 mb-1">No Published Results</h3>
            <p class="text-sm text-gray-500">Your school has not published any exam results yet. Please check back later.</p>
        </div>
    <?php endif; ?>

</main>

<style>
    <?php if (isset($custom_css)) echo $custom_css; ?>
    @media print {
        body * {
            visibility: hidden;
        }
        #report-card-container, #report-card-container * {
            visibility: visible;
        }
        #report-card-container {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
        }
        .print-hide, .fa-print, button {
            display: none !important;
        }
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
