<?php

$conn = new mysqli(
    "localhost",
    "root",
    "",
    "shalahub"
);

if($conn->connect_error){
    die("Connection Failed");
}
?>                                                                                                      