<?php
$school_id = 1;
$_SESSION['school_logo'] = 'logo_1_1782568902.jpg';
$logo_path = "/schoolos/uploads/school_{$school_id}/logos/" . $_SESSION['school_logo'];

echo "HTML IMG SRC: " . $logo_path . "\n";
$physical_path = __DIR__ . '/uploads/school_' . $school_id . '/logos/' . $_SESSION['school_logo'];
echo "Physical Path: " . $physical_path . "\n";
echo "File Exists? " . (file_exists($physical_path) ? "Yes" : "No") . "\n";
