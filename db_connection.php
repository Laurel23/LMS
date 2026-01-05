<?php
// db_connection.php - MySQLi database connection setup

$host = 'localhost';
$username = 'root';
$password = 'Afretef@2030#';
$dbname = 'library_db';

$db = new mysqli($host, $username, $password, $dbname);

if ($db->connect_error) {
    die("Connection failed: " . $db->connect_error);
}
?>
