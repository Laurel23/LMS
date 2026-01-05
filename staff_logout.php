<?php
session_start();

include 'connection.php';

if (isset($_SESSION['staff'])) {
    $email = $_SESSION['staff'];
    // Delete active session record
    $stmt = $db->prepare("DELETE FROM active_sessions WHERE user_id = (SELECT id FROM staff_users WHERE email = ?) AND user_type = 'staff'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->close();
}

session_unset();
session_destroy();
header("Location: staff_login.php");
exit();
?>
