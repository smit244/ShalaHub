<?php
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;

$exam_id = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : 0;

if (!$exam_id || !$student_id) {
    die("Invalid request or unauthorized access.");
}

$student_data = null;
$exam_data = null;
$timetable = [];

if ($conn) {
    try {
        // Fetch student and school details
        $stmt = $conn->prepare("SELECT s.first_name, s.last_name, s.roll_no, s.photo, c.class_name, 
                                sch.school_name, sch.address as school_address, sch.email as school_email, sch.phone as school_phone
                                FROM students s
                                LEFT JOIN classes c ON s.class_id = c.id
                                JOIN schools sch ON s.school_id = sch.id
                                WHERE s.id = :sid AND s.school_id = :schid LIMIT 1");
        $stmt->execute([':sid' => $student_id, ':schid' => $school_id]);
        $student_data = $stmt->fetch(PDO::FETCH_ASSOC);

        // Fetch exam details
        $stmt2 = $conn->prepare("SELECT * FROM exams WHERE id = :eid AND school_id = :schid LIMIT 1");
        $stmt2->execute([':eid' => $exam_id, ':schid' => $school_id]);
        $exam_data = $stmt2->fetch(PDO::FETCH_ASSOC);

        // Fetch timetable
        if ($student_data && $exam_data) {
            $stmt3 = $conn->prepare("SELECT es.*, sub.subject_name, sub.subject_code 
                                     FROM exam_subjects es
                                     JOIN subjects sub ON es.subject_id = sub.id
                                     JOIN students s ON es.class_id = s.class_id
                                     WHERE es.exam_id = :eid AND s.id = :sid
                                     ORDER BY es.exam_date ASC, es.start_time ASC");
            $stmt3->execute([':eid' => $exam_id, ':sid' => $student_id]);
            $timetable = $stmt3->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {}
}

if (!$student_data || !$exam_data) {
    die("Hall ticket not found or you don't have permission to view it.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hall Ticket - <?php echo htmlspecialchars($exam_data['exam_name']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f3f4f6; }
        @media print {
            body { background: #fff; margin: 0; padding: 0; }
            .print-hide { display: none !important; }
            .print-area { box-shadow: none !important; margin: 0 !important; max-width: 100% !important; border: 1px solid #000 !important; border-radius: 0 !important;}
        }
    </style>
</head>
<body class="py-10 flex justify-center">

    <div class="print-area w-full max-w-4xl bg-white rounded-xl shadow-xl overflow-hidden border border-gray-200">
        
        <!-- Header -->
        <div class="border-b-4 border-indigo-600 p-8 flex justify-between items-center bg-gray-50">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 bg-indigo-600 rounded-full flex items-center justify-center text-white text-3xl">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-black text-gray-900 tracking-tight uppercase"><?php echo htmlspecialchars($student_data['school_name']); ?></h1>
                    <p class="text-sm text-gray-600 mt-1"><?php echo htmlspecialchars($student_data['school_address'] ?? ''); ?></p>
                </div>
            </div>
            <div class="text-right">
                <h2 class="text-2xl font-black text-indigo-600 uppercase tracking-widest border-b-2 border-indigo-600 pb-1 inline-block">Hall Ticket</h2>
                <p class="text-sm font-bold text-gray-500 mt-2 uppercase"><?php echo htmlspecialchars($exam_data['exam_name']); ?></p>
            </div>
        </div>

        <div class="p-8">
            
            <!-- Student Details -->
            <div class="flex gap-8 mb-8 border border-gray-200 p-6 rounded-lg">
                <?php if (!empty($student_data['photo'])): ?>
                    <img src="<?php echo htmlspecialchars($student_data['photo']); ?>" alt="Photo" class="w-32 h-32 object-cover rounded border border-gray-300 shadow-sm shrink-0">
                <?php else: ?>
                    <div class="w-32 h-32 bg-gray-100 border border-gray-300 rounded shadow-sm shrink-0 flex items-center justify-center text-gray-400 flex-col">
                        <i class="fa-solid fa-user text-3xl mb-2"></i>
                        <span class="text-[10px] uppercase font-bold text-center">Affix Photo<br>Here</span>
                    </div>
                <?php endif; ?>
                
                <div class="flex-1 grid grid-cols-2 gap-x-8 gap-y-4">
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Student Name</p>
                        <p class="text-lg font-black text-gray-900"><?php echo htmlspecialchars($student_data['first_name'] . ' ' . $student_data['last_name']); ?></p>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Roll Number</p>
                        <p class="text-lg font-black text-gray-900"><?php echo htmlspecialchars($student_data['roll_no'] ?? '-'); ?></p>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Class</p>
                        <p class="text-base font-bold text-gray-700"><?php echo htmlspecialchars($student_data['class_name'] ?? '-'); ?></p>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Exam Duration</p>
                        <p class="text-base font-bold text-gray-700">
                            <?php echo date('d M', strtotime($exam_data['start_date'])); ?> to <?php echo date('d M Y', strtotime($exam_data['end_date'])); ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Timetable -->
            <div class="mb-8 border border-gray-200 rounded-lg overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-indigo-50 border-b border-indigo-100">
                        <tr>
                            <th class="p-3 pl-6 text-xs font-black text-indigo-800 uppercase tracking-wider">Date & Day</th>
                            <th class="p-3 text-xs font-black text-indigo-800 uppercase tracking-wider">Subject</th>
                            <th class="p-3 text-xs font-black text-indigo-800 uppercase tracking-wider">Timing</th>
                            <th class="p-3 text-xs font-black text-indigo-800 uppercase tracking-wider">Invigilator Sign</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if(empty($timetable)): ?>
                            <tr><td colspan="4" class="p-6 text-center text-gray-500">Timetable not generated.</td></tr>
                        <?php else: ?>
                            <?php foreach($timetable as $sub): ?>
                            <tr>
                                <td class="p-4 pl-6">
                                    <span class="font-bold text-gray-900 block"><?php echo !empty($sub['exam_date']) ? date('d M Y', strtotime($sub['exam_date'])) : 'TBA'; ?></span>
                                    <span class="text-[11px] text-gray-500 uppercase font-semibold tracking-wider"><?php echo !empty($sub['exam_date']) ? date('l', strtotime($sub['exam_date'])) : '-'; ?></span>
                                </td>
                                <td class="p-4 font-bold text-gray-900 uppercase">
                                    <?php echo htmlspecialchars($sub['subject_name']); ?>
                                </td>
                                <td class="p-4 text-sm font-semibold text-gray-700">
                                    <?php echo (!empty($sub['start_time'])) ? date('h:i A', strtotime($sub['start_time'])) . ' - ' . date('h:i A', strtotime($sub['end_time'])) : 'TBA'; ?>
                                </td>
                                <td class="p-4">
                                    <div class="border-b border-gray-300 w-24 h-6"></div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Signatures -->
            <div class="flex justify-between items-end mt-16 px-4">
                <div class="text-center w-48">
                    <div class="border-b border-gray-400 pb-2 mb-2"></div>
                    <p class="text-xs font-bold text-gray-600 uppercase tracking-wider">Student Signature</p>
                </div>
                <div class="text-center w-48">
                    <div class="border-b border-gray-400 pb-2 mb-2"></div>
                    <p class="text-xs font-bold text-gray-600 uppercase tracking-wider">Principal Signature</p>
                </div>
            </div>

            <!-- Instructions -->
            <div class="mt-12 pt-6 border-t border-dashed border-gray-300">
                <h4 class="text-xs font-black text-gray-800 uppercase tracking-wider mb-3">Important Instructions</h4>
                <ul class="list-disc list-inside text-[11px] text-gray-600 space-y-1">
                    <li>Students must carry this Hall Ticket to the examination hall every day.</li>
                    <li>Please report to the examination center at least 30 minutes before the commencement of the exam.</li>
                    <li>Electronic devices including mobile phones, smartwatches, and calculators (unless specified) are strictly prohibited.</li>
                    <li>Tampering with the details on the Hall Ticket will lead to disqualification.</li>
                </ul>
            </div>

        </div>
    </div>

    <!-- Actions -->
    <div class="print-hide fixed bottom-8 right-8 flex gap-3">
        <button onclick="window.print()" class="w-14 h-14 bg-indigo-600 rounded-full shadow-lg shadow-indigo-600/30 flex items-center justify-center text-white hover:bg-indigo-700 hover:scale-105 transition-all" title="Print Hall Ticket">
            <i class="fa-solid fa-print text-xl"></i>
        </button>
    </div>

</body>
</html>
