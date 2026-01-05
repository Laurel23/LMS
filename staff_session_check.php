<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (!isset($_SESSION['staff'])) {
    $redirect_url = urlencode($_SERVER['REQUEST_URI']);
    header("Location: staff_login.php?redirect=$redirect_url");
    exit();
}
?>
