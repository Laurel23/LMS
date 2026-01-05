<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include "connection.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['registration_no']) || empty($_POST['password'])) {
        $_SESSION['error'] = "Registration number and password are required";
        header("Location: student_login.php");
        exit();
    }

    $registration_no = mysqli_real_escape_string($db, $_POST['registration_no']);
    $password = $_POST['password'];

    try {
        // Get stored password and other details from database
        $stmt = $db->prepare("SELECT password, first_name, last_name, email FROM users WHERE registration_no = ?");
        if (!$stmt) {
            throw new Exception("Database error: " . $db->error);
        }

        $stmt->bind_param("s", $registration_no);
        if (!$stmt->execute()) {
            throw new Exception("Database error: " . $stmt->error);
        }

        $stmt->bind_result($db_password_hash, $first_name, $last_name, $email);
        if (!$stmt->fetch()) {
            error_log("Login failed: No user found with registration_no: " . $registration_no);
            throw new Exception("Invalid credentials");
        }

        // DEBUG: Log verification attempt
        error_log("Login Attempt - Registration No: " . $registration_no);
        error_log("Stored Password: " . $db_password_hash);

        // Compare plain-text passwords directly (ONLY for development)
        if ($password !== $db_password_hash) {
            error_log("Login failed: Password mismatch for registration_no: " . $registration_no);
            throw new Exception("Invalid credentials (password mismatch).");
        }

        // Successful login
        session_regenerate_id(true);
        $_SESSION['student_reg_no'] = $registration_no;
        $_SESSION['student_name'] = $first_name . ' ' . $last_name;
        $_SESSION['student_email'] = $email;
        $_SESSION['last_activity'] = time();

        // Redirect
        $redirect_url = $_POST['redirect'] ?? 'student_dashboard.php';
        header("Location: " . $redirect_url);
        exit();

    } catch (Exception $e) {
        $_SESSION['error'] = "Invalid registration number or password. Please enter your registration number, not your name.";
        error_log("Login Error: " . $e->getMessage());
        header("Location: student_login.php");
        exit();
    }
} else {
    header("Location: student_login.php");
    exit();
}
?>
