<?php
session_start();
$_SESSION['admin_id'] = 1;
$_SESSION['school_id'] = 1; // Assuming school ID 1
$_GET['student_id'] = 1; // Assuming student ID 1

require_once 'd:\xammp\htdocs\ShalaHub\school-admin\fees\send-reminder.php';
