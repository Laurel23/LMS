<?php
session_start();
include 'connection.php';

if (!isset($_SESSION['student'])) {
    header("Location: student_login.php");
    exit();
}

$student = $_SESSION['student'];
$book_id = $_POST['book_id'] ?? null;
$action = $_POST['action'] ?? null;

if ($book_id === null || $action === null) {
    header("Location: books.php");
    exit();
}

if ($action === 'add') {
    $stmt = $conn->prepare("INSERT INTO cart (student_email, book_id) VALUES (?, ?)");
    $stmt->bind_param("si", $student, $book_id);
    $stmt->execute();
    $stmt->close();
} elseif ($action === 'remove') {
    $stmt = $conn->prepare("DELETE FROM cart WHERE student_email = ? AND book_id = ?");
    $stmt->bind_param("si", $student, $book_id);
    $stmt->execute();
    $stmt->close();
}

header("Location: books.php");
exit();
?>
