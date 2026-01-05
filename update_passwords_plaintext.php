<?php
// update_passwords_plaintext.php
// Script to update staff_users table passwords from hashed to plain text
// WARNING: This script assumes you have the original plain text passwords available.
// You must replace the $plainTextPasswords array with actual plain text passwords for each user.

// Database connection
$host = 'localhost';
$username = 'root';
$password = 'Afretef@2030#';
$dbname = 'library_db';

$db = new mysqli($host, $username, $password, $dbname);
if ($db->connect_error) {
    die("Connection failed: " . $db->connect_error);
}

// Map of email to plain text password for staff_users table
// Replace these with actual plain text passwords for each user
$plainTextPasswords = [
    'amanijohntsuma1@gmail.com' => 'Amani@2025',
    // Add more staff users as needed
];

foreach ($plainTextPasswords as $email => $plainPassword) {
    $stmt = $db->prepare("UPDATE staff_users SET password = ? WHERE email = ?");
    if (!$stmt) {
        echo "Prepare failed for $email: " . $db->error . "\n";
        continue;
    }
    $stmt->bind_param('ss', $plainPassword, $email);
    if ($stmt->execute()) {
        echo "Password updated for staff user $email\n";
    } else {
        echo "Failed to update password for staff user $email: " . $stmt->error . "\n";
    }
    $stmt->close();
}

$db->close();
echo "Staff password update script completed.\n";
?>
