<?php
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/schoolos/';
$_GET['start'] = 'super-admin';
ob_start();
require 'manifest.php';
$output = ob_get_clean();
file_put_contents('manifest_output.json', $output);
echo "Done";
