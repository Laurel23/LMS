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

$selected_books = $_POST['selected_books'] ?? null;

if (($book_id === null && $selected_books === null) || ($action === null && $selected_books === null)) {
if (isset($_POST['redirect_to']) && $_POST['redirect_to'] === 'cart') {
    header("Location: my_cart.php");
} else {
    header("Location: books.php");
}
exit();
}

// Use $db from connection.php
if ($selected_books !== null && is_array($selected_books)) {
    $results = [];
    foreach ($selected_books as $book_id) {
        $check_stmt = $db->prepare("SELECT id FROM cart WHERE student_email = ? AND book_id = ?");
        $check_stmt->bind_param("si", $student, $book_id);
        $check_stmt->execute();
        $check_stmt->store_result();
        if ($check_stmt->num_rows === 0) {
            $stmt = $db->prepare("INSERT INTO cart (student_email, book_id) VALUES (?, ?)");
            if ($stmt === false) {
                die('Prepare failed: ' . htmlspecialchars($db->error));
            }
            $stmt->bind_param("si", $student, $book_id);
            if (!$stmt->execute()) {
                die('Execute failed: ' . htmlspecialchars($stmt->error));
            }
            $stmt->close();
            $results[$book_id] = 'added';
        } else {
            $results[$book_id] = 'duplicate';
        }
        $check_stmt->close();
    }
    header('Content-Type: application/json');
    echo json_encode($results);
    exit();
} elseif ($action === 'add') {
    $check_stmt = $db->prepare("SELECT id FROM cart WHERE student_email = ? AND book_id = ?");
    $check_stmt->bind_param("si", $student, $book_id);
    $check_stmt->execute();
    $check_stmt->store_result();
    if ($check_stmt->num_rows === 0) {
        $stmt = $db->prepare("INSERT INTO cart (student_email, book_id) VALUES (?, ?)");
        if ($stmt === false) {
            die('Prepare failed: ' . htmlspecialchars($db->error));
        }
        $stmt->bind_param("si", $student, $book_id);
        if (!$stmt->execute()) {
            die('Execute failed: ' . htmlspecialchars($stmt->error));
        }
        $stmt->close();
    }
    $check_stmt->close();
} elseif ($action === 'remove') {
    $stmt = $db->prepare("DELETE FROM cart WHERE student_email = ? AND book_id = ?");
    if ($stmt === false) {
        die('Prepare failed: ' . htmlspecialchars($db->error));
    }
    $stmt->bind_param("si", $student, $book_id);
    if (!$stmt->execute()) {
        die('Execute failed: ' . htmlspecialchars($stmt->error));
    }
    $stmt->close();
}

if (isset($_POST['redirect_to']) && $_POST['redirect_to'] === 'cart') {
    header("Location: my_cart.php");
} else {
    header("Location: books.php");
}
exit();
?>
