<?php
session_start();
if (!isset($_SESSION['school_id']) || !isset($_SESSION['user_id'])) {
    echo "Unauthorized access.";
    exit;
}

require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'];
$student_id = $_GET['id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

// Fetch School Details
$stmt = $conn->prepare("SELECT * FROM schools WHERE id = :sid");
$stmt->execute([':sid' => $school_id]);
$school = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$school) {
    echo "School not found.";
    exit;
}

// Fetch Student Details
$stmt = $conn->prepare("
    SELECT s.*, c.class_name, sec.section_name 
    FROM students s 
    LEFT JOIN classes c ON s.class_id = c.id 
    LEFT JOIN sections sec ON s.section_id = sec.id 
    WHERE s.id = :id AND s.school_id = :sid
");
$stmt->execute([':id' => $student_id, ':sid' => $school_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    echo "Student not found.";
    exit;
}

$logoUrl = !empty($school['logo']) ? '../../Super admin/' . htmlspecialchars($school['logo']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admission Form - <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body { font-size: 12pt; color: #000; background: #fff; }
            .no-print { display: none !important; }
            .print-container { width: 100%; max-width: 100%; margin: 0; padding: 0; box-shadow: none; border: none; }
            table { border-collapse: collapse; width: 100%; }
            th, td { border: 1px solid #ddd; padding: 8px; }
        }
        body { background: #f3f4f6; color: #333; font-family: Arial, sans-serif; }
        .print-container { max-width: 800px; margin: 40px auto; background: #fff; padding: 40px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border: 1px solid #e5e7eb; }
        .school-header { text-align: center; border-bottom: 2px solid #1f2937; padding-bottom: 20px; margin-bottom: 30px; }
        .school-logo { max-height: 80px; margin-bottom: 10px; }
        .school-name { font-size: 24px; font-weight: bold; color: #111827; text-transform: uppercase; margin: 0; }
        .school-address { font-size: 14px; color: #4b5563; margin-top: 5px; }
        .form-title { text-align: center; font-size: 20px; font-weight: bold; margin-bottom: 30px; text-decoration: underline; text-transform: uppercase; letter-spacing: 1px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th { text-align: left; background: #f9fafb; font-weight: 600; width: 35%; color: #374151; }
        th, td { padding: 12px 15px; border: 1px solid #e5e7eb; }
        .photo-box { width: 120px; height: 150px; border: 1px solid #d1d5db; float: right; margin-left: 20px; margin-bottom: 20px; display: flex; align-items: center; justify-content: center; background: #f9fafb; color: #9ca3af; font-size: 12px; text-align: center; }
        .photo-img { width: 100%; height: 100%; object-fit: cover; }
        .signature-section { margin-top: 60px; display: flex; justify-content: space-between; }
        .sig-box { text-align: center; width: 200px; }
        .sig-line { border-bottom: 1px solid #000; margin-bottom: 10px; height: 40px; }
    </style>
</head>
<body>

    <div class="no-print text-center py-6 bg-gray-800 text-white sticky top-0 z-50 shadow-md">
        <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-500 text-white font-bold py-2 px-6 rounded shadow inline-flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
            Print Form
        </button>
        <button onclick="window.close()" class="ml-4 bg-gray-600 hover:bg-gray-500 text-white font-bold py-2 px-6 rounded shadow">Close</button>
    </div>

    <div class="print-container">
        
        <div class="school-header">
            <?php if ($logoUrl): ?>
                <img src="<?php echo $logoUrl; ?>" alt="School Logo" class="school-logo mx-auto">
            <?php endif; ?>
            <h1 class="school-name"><?php echo htmlspecialchars($school['school_name']); ?></h1>
            <p class="school-address">
                <?php echo htmlspecialchars($school['address']); ?><br>
                Phone: <?php echo htmlspecialchars($school['phone']); ?> | Email: <?php echo htmlspecialchars($school['email']); ?>
            </p>
        </div>

        <h2 class="form-title">Student Admission Form</h2>

        <?php if (!empty($student['doc_passport'])): ?>
            <div class="photo-box">
                <img src="../../<?php echo htmlspecialchars($student['doc_passport']); ?>" alt="Student Photo" class="photo-img">
            </div>
        <?php else: ?>
            <div class="photo-box">Passport Size<br>Photo Here</div>
        <?php endif; ?>

        <div style="clear: both;"></div>

        <table>
            <tbody>
                <tr>
                    <th colspan="2" style="background: #e5e7eb; text-transform: uppercase; font-size: 14px; text-align: center;">Academic Details</th>
                </tr>
                <tr>
                    <th>Admission Number</th>
                    <td><?php echo htmlspecialchars($student['admission_no']); ?></td>
                </tr>
                <tr>
                    <th>Class / Standard</th>
                    <td><?php echo htmlspecialchars($student['class_name'] ?? '-'); ?></td>
                </tr>
                <tr>
                    <th>Section / Division</th>
                    <td><?php echo htmlspecialchars($student['section_name'] ?? '-'); ?></td>
                </tr>
                <tr>
                    <th>Roll Number</th>
                    <td><?php echo htmlspecialchars($student['roll_no'] ?: '-'); ?></td>
                </tr>

                <tr>
                    <th colspan="2" style="background: #e5e7eb; text-transform: uppercase; font-size: 14px; text-align: center;">Personal Details</th>
                </tr>
                <tr>
                    <th>Student Full Name</th>
                    <td style="font-weight: bold;"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                </tr>
                <tr>
                    <th>Gender</th>
                    <td><?php echo htmlspecialchars($student['gender']); ?></td>
                </tr>
                <tr>
                    <th>Date of Birth</th>
                    <td><?php echo date('d M Y', strtotime($student['dob'])); ?></td>
                </tr>
                <tr>
                    <th>Blood Group</th>
                    <td><?php echo htmlspecialchars($student['blood_group'] ?: '-'); ?></td>
                </tr>
                <tr>
                    <th>Student Mobile Number</th>
                    <td><?php echo htmlspecialchars($student['mobile'] ?: '-'); ?></td>
                </tr>
                <tr>
                    <th>Student Email</th>
                    <td><?php echo htmlspecialchars($student['email'] ?: '-'); ?></td>
                </tr>

                <tr>
                    <th colspan="2" style="background: #e5e7eb; text-transform: uppercase; font-size: 14px; text-align: center;">Parent / Guardian Details</th>
                </tr>
                <tr>
                    <th>Father / Guardian Name</th>
                    <td><?php echo htmlspecialchars($student['parent_name'] ?: '-'); ?></td>
                </tr>
                <tr>
                    <th>Father Mobile Number</th>
                    <td><?php echo htmlspecialchars($student['parent_mobile'] ?: '-'); ?></td>
                </tr>
                <tr>
                    <th>Mother Mobile Number</th>
                    <td><?php echo htmlspecialchars($student['mother_mobile'] ?: '-'); ?></td>
                </tr>
                <tr>
                    <th>Residential Address</th>
                    <td><?php echo nl2br(htmlspecialchars($student['address'] ?: '-')); ?></td>
                </tr>

                <tr>
                    <th colspan="2" style="background: #e5e7eb; text-transform: uppercase; font-size: 14px; text-align: center;">Transport Details</th>
                </tr>
                <tr>
                    <th>Transport Required?</th>
                    <td><?php echo $student['transport_opted'] ? 'Yes' : 'No'; ?></td>
                </tr>
                <?php if ($student['transport_opted']): ?>
                <tr>
                    <th>Pickup/Drop Route</th>
                    <td><?php echo nl2br(htmlspecialchars($student['transport_address'])); ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="signature-section">
            <div class="sig-box">
                <div class="sig-line"></div>
                <p>Parent/Guardian Signature</p>
            </div>
            <div class="sig-box">
                <div class="sig-line"></div>
                <p>Principal Signature</p>
            </div>
        </div>

    </div>

</body>
</html>
