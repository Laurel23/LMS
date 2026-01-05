<?php
session_start();
include 'connection.php';

if (!isset($_SESSION['student_reg_no'])) {
    header("Location: student_login.php");
    exit();
}

$student = $_SESSION['student_reg_no'];
$book_id = $_POST['book_id'] ?? null;
$action = $_POST['action'] ?? null;

if ($book_id === null || $action === null) {
    header("Location: books.php");
    exit();
}

if ($action === 'book') {
    // Check if already booked
    $check_stmt = $db->prepare("SELECT id FROM bookings WHERE student_email = ? AND book_id = ? AND status = 'new'");
    $check_stmt->bind_param("si", $student, $book_id);
    $check_stmt->execute();
    $check_stmt->store_result();
    if ($check_stmt->num_rows === 0) {
        $stmt = $db->prepare("INSERT INTO bookings (student_email, book_id, status) VALUES (?, ?, 'new')");
        if ($stmt === false) {
            die('Prepare failed: ' . htmlspecialchars($db->error));
        }
        $stmt->bind_param("si", $student, $book_id);
        if (!$stmt->execute()) {
            die('Execute failed: ' . htmlspecialchars($stmt->error));
        }
        $stmt->close();

        // Also add to cart if not already there
        $cart_check_stmt = $db->prepare("SELECT id FROM cart WHERE student_email = ? AND book_id = ?");
        $cart_check_stmt->bind_param("si", $student, $book_id);
        $cart_check_stmt->execute();
        $cart_check_stmt->store_result();
        if ($cart_check_stmt->num_rows === 0) {
            $cart_insert_stmt = $db->prepare("INSERT INTO cart (student_email, book_id) VALUES (?, ?)");
            if ($cart_insert_stmt === false) {
                die('Prepare failed: ' . htmlspecialchars($db->error));
            }
            $cart_insert_stmt->bind_param("si", $student, $book_id);
            if (!$cart_insert_stmt->execute()) {
                die('Execute failed: ' . htmlspecialchars($cart_insert_stmt->error));
            }
            $cart_insert_stmt->close();
        }
        $cart_check_stmt->close();
    }
    $check_stmt->close();
} elseif ($action === 'unbook') {
    $stmt = $db->prepare("DELETE FROM bookings WHERE student_email = ? AND book_id = ? AND status = 'booked'");
    if ($stmt === false) {
        die('Prepare failed: ' . htmlspecialchars($db->error));
    }
    $stmt->bind_param("si", $student, $book_id);
    if (!$stmt->execute()) {
        die('Execute failed: ' . htmlspecialchars($stmt->error));
    }
    $stmt->close();
}

header("Location: books.php");
exit();
?>
