<?php
$page = 'my-attendance';
$pageTitle = 'My Attendance - Shalahub';
$topbarTitle = 'My Attendance';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;
$user_id = $_SESSION['user_id'] ?? 0;

$selected_month = $_GET['month'] ?? date('m');
$selected_year = $_GET['year'] ?? date('Y');

// Fetch Attendance
$attendance = [];
$stats = ['present' => 0, 'absent' => 0, 'half_day' => 0, 'leave' => 0];

if ($conn) {
    try {
        $query = "SELECT attendance_date, status, remarks 
                  FROM employee_attendance 
                  WHERE user_id = :uid AND school_id = :sid AND MONTH(attendance_date) = :month AND YEAR(attendance_date) = :year
                  ORDER BY attendance_date ASC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':uid', $user_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->bindParam(':month', $selected_month);
        $stmt->bindParam(':year', $selected_year);
        $stmt->execute();
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $attendance[$row['attendance_date']] = $row;
            $stats[$row['status']]++;
        }
    } catch (PDOException $e) {
        $error = "Error fetching attendance.";
    }
}

$months = [
    '01' => 'January', '02' => 'February', '03' => 'March', '04' => 'April',
    '05' => 'May', '06' => 'June', '07' => 'July', '08' => 'August',
    '09' => 'September', '10' => 'October', '11' => 'November', '12' => 'December'
];

$days_in_month = cal_days_in_month(CAL_GREGORIAN, $selected_month, $selected_year);
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">My Attendance</h1>
            <p class="text-sm text-gray-500 mt-1">View your attendance records and statistics.</p>
        </div>
    </div>

    <!-- Filter & Stats -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
        <div class="md:col-span-2 bg-white p-4 rounded-xl shadow-sm border border-gray-100 flex items-center justify-between">
            <form method="GET" class="flex gap-3 items-center w-full">
                <select name="month" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white text-gray-700" onchange="this.form.submit()">
                    <?php foreach($months as $k => $v): ?>
                        <option value="<?php echo $k; ?>" <?php echo $selected_month == $k ? 'selected' : ''; ?>><?php echo $v; ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="year" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white text-gray-700" onchange="this.form.submit()">
                    <?php for($y=date('Y')-2; $y<=date('Y'); $y++): ?>
                        <option value="<?php echo $y; ?>" <?php echo $selected_year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                    <?php endfor; ?>
                </select>
            </form>
        </div>
        
        <div class="bg-green-50 p-4 rounded-xl border border-green-100 flex flex-col justify-center items-center">
            <span class="text-2xl font-bold text-green-700"><?php echo $stats['present']; ?></span>
            <span class="text-xs text-green-600 uppercase font-semibold">Present</span>
        </div>
        <div class="bg-red-50 p-4 rounded-xl border border-red-100 flex flex-col justify-center items-center">
            <span class="text-2xl font-bold text-red-700"><?php echo $stats['absent']; ?></span>
            <span class="text-xs text-red-600 uppercase font-semibold">Absent</span>
        </div>
        <div class="bg-blue-50 p-4 rounded-xl border border-blue-100 flex flex-col justify-center items-center">
            <span class="text-2xl font-bold text-blue-700"><?php echo $stats['leave']; ?></span>
            <span class="text-xs text-blue-600 uppercase font-semibold">Leave</span>
        </div>
    </div>

    <!-- Calendar View -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-bold text-gray-800 mb-4"><?php echo $months[$selected_month] . ' ' . $selected_year; ?></h3>
        
        <div class="grid grid-cols-7 gap-2 text-center mb-2">
            <div class="font-bold text-xs text-gray-500 uppercase">Mon</div>
            <div class="font-bold text-xs text-gray-500 uppercase">Tue</div>
            <div class="font-bold text-xs text-gray-500 uppercase">Wed</div>
            <div class="font-bold text-xs text-gray-500 uppercase">Thu</div>
            <div class="font-bold text-xs text-gray-500 uppercase">Fri</div>
            <div class="font-bold text-xs text-gray-500 uppercase">Sat</div>
            <div class="font-bold text-xs text-gray-500 uppercase">Sun</div>
        </div>
        
        <div class="grid grid-cols-7 gap-2 text-center">
            <?php
            $first_day = date('N', strtotime("$selected_year-$selected_month-01"));
            // Empty days
            for ($i = 1; $i < $first_day; $i++) {
                echo '<div class="p-4 border border-transparent"></div>';
            }
            
            // Days of month
            for ($d = 1; $d <= $days_in_month; $d++) {
                $current_date = sprintf("%04d-%02d-%02d", $selected_year, $selected_month, $d);
                $status = $attendance[$current_date]['status'] ?? '';
                
                $bgClass = 'bg-gray-50 border border-gray-100 text-gray-500';
                $statusLabel = '';
                
                if ($status === 'present') {
                    $bgClass = 'bg-green-100 border border-green-200 text-green-800 font-bold';
                    $statusLabel = 'P';
                } elseif ($status === 'absent') {
                    $bgClass = 'bg-red-100 border border-red-200 text-red-800 font-bold';
                    $statusLabel = 'A';
                } elseif ($status === 'half_day') {
                    $bgClass = 'bg-yellow-100 border border-yellow-200 text-yellow-800 font-bold';
                    $statusLabel = 'HD';
                } elseif ($status === 'leave') {
                    $bgClass = 'bg-blue-100 border border-blue-200 text-blue-800 font-bold';
                    $statusLabel = 'L';
                } elseif (strtotime($current_date) > time()) {
                    $bgClass = 'bg-gray-50 border border-transparent text-gray-300';
                }
                
                echo '<div class="p-3 rounded-lg flex flex-col items-center justify-center h-16 ' . $bgClass . '">';
                echo '<span>' . $d . '</span>';
                if ($statusLabel) {
                    echo '<span class="text-[10px]">' . $statusLabel . '</span>';
                }
                echo '</div>';
            }
            ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
