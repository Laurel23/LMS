<?php
session_start();
include 'connection.php';

if (!isset($_SESSION['staff'])) {
    header("Location: staff_login.php");
    exit();
}

$book_id = $_POST['book_id'] ?? null;
$student_email = $_POST['student_email'] ?? null;

if ($book_id === null || $student_email === null) {
    header("Location: book_management.php");
    exit();
}

// Update booking status to 'issued'
$update_stmt = $db->prepare("UPDATE bookings SET status = 'issued' WHERE book_id = ? AND student_email = ? AND status = 'booked'");
$update_stmt->bind_param("is", $book_id, $student_email);
$update_stmt->execute();
$update_stmt->close();

// Insert into borrow_history
$insert_stmt = $db->prepare("INSERT INTO borrow_history (book_id, student_email, borrowed_date, status) VALUES (?, ?, NOW(), 'borrowed')");
$insert_stmt->bind_param("is", $book_id, $student_email);
$insert_stmt->execute();
$insert_stmt->close();

header("Location: book_management.php");
exit();
?>
