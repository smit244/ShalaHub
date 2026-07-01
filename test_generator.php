<?php
require 'Super admin/config/database.php';
require 'school-admin/timetable/TimetableGenerator.php';

$db = new Database();
$conn = $db->getConnection();
$school_id = 1;

$generator = new TimetableGenerator($conn, $school_id);
if ($generator->generate()) {
    echo "Success!\n";
} else {
    echo "Errors:\n";
    print_r($generator->getErrors());
}
