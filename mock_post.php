<?php
session_start();
$_SESSION['office_executive_id'] = 1;
$_SESSION['school_id'] = 1;
$_SESSION['school_name'] = 'Matrix Global School';

$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['save_attendance'] = 1;
$_POST['date'] = date('Y-m-d');
$_POST['class_id'] = 1;
$_POST['section_id'] = 1;
// Mark student 1 as Absent, student 3 as Present
$_POST['attendance'] = [
    1 => 'Absent',
    3 => 'Present'
];

require_once 'office-executive/attendance/student-attendance.php';
