<?php
session_start();
if (!isset($_SESSION['student_reg_no'])) {
    $redirect_url = urlencode($_SERVER['REQUEST_URI']);
    header("Location: student_login.php?redirect=$redirect_url");
    exit();
}
?>
