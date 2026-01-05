<?php
$host = "sql211.infinityfree.com";
$db_user = "if0_38896017"; // your InfinityFree MySQL username
$db_pass = "Booker2025"; // your actual MySQL DB password
$db_name = "if0_38896017_library_db";

// Create connection
$conn = new mysqli($host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
