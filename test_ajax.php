<?php
require_once 'D:/xammp/htdocs/SchoolOS/includes/security.php';
$_SESSION['admin_id'] = 1;
$_POST = ['draw' => 1, 'start' => 0, 'length' => 10, 'search' => ['value' => ''], 'order' => [['column' => 0, 'dir' => 'asc']]];
include 'D:/xammp/htdocs/SchoolOS/Super admin/partners/ajax_partners.php';
