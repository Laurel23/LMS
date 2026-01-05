<?php
session_start(); // Start the session

include 'connection.php';

if (isset($_SESSION['student_reg_no'])) {
    $registration_no = $_SESSION['student_reg_no'];
    // Delete active session record
    $stmt = $db->prepare("DELETE FROM active_sessions WHERE user_id = (SELECT id FROM users WHERE registration_no = ?) AND user_type = 'student'");
    $stmt->bind_param("s", $registration_no);
    $stmt->execute();
    $stmt->close();
}

session_unset();  // Unset all session variables
session_destroy(); // Destroy the session
header("Location: student_login.php"); // Redirect to login page
exit();
?>
