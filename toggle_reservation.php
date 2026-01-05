<?php
session_start();
include "connection.php";

// Check if the student is logged in
if (!isset($_SESSION['student_reg_no'])) {
    echo "Unauthorized";
    exit();
}

$student_reg_no = $_SESSION['student_reg_no'];

// Fetch student email and name from registration number
$stmt_email = $db->prepare("SELECT email, CONCAT(first_name, ' ', last_name) as full_name FROM students WHERE registration_no = ?");
$stmt_email->bind_param("s", $student_reg_no);
$stmt_email->execute();
$result_email = $stmt_email->get_result();
$student_email = '';
$student_name = '';
if ($row_email = $result_email->fetch_assoc()) {
    $student_email = $row_email['email'];
    $student_name = $row_email['full_name'];
}
$stmt_email->close();

// Sanitize and validate the book_id
$book_id = isset($_POST['book_id']) ? intval($_POST['book_id']) : 0;
if ($book_id <= 0) {
    echo "Invalid Book ID";
    exit();
}

// Fetch the current quantity of the book
$book_query = $db->prepare("SELECT quantity FROM books WHERE id = ?");
$book_query->bind_param("i", $book_id);
$book_query->execute();
$book_result = $book_query->get_result();
$book = $book_result->fetch_assoc();

if (!$book) {
    echo "Book not found";
    exit();
}

// Check if the student already has a reservation for the book
$check_sql = $db->prepare("SELECT id FROM reservations WHERE student_email = ? AND book_id = ?");
$check_sql->bind_param("si", $student_email, $book_id);
$check_sql->execute();
$check_result = $check_sql->get_result();

    if ($check_result->num_rows > 0) {
        // Unbook (delete reservation)
        $delete_sql = $db->prepare("DELETE FROM reservations WHERE student_email = ? AND book_id = ?");
        $delete_sql->bind_param("si", $student_email, $book_id);
        $delete_sql->execute();

        // Removed increment of book quantity on unbooking
        /*
        $update_quantity = $db->prepare("UPDATE books SET quantity = quantity + 1 WHERE id = ?");
        $update_quantity->bind_param("i", $book_id);
        $update_quantity->execute();
        */

        echo "unbooked";
    } else {
        // Book (insert reservation if available)
        if ($book['quantity'] > 0) {
            // Check if book is already issued to the student
            $check_issued_sql = "SELECT * FROM issued_books WHERE student_id = (SELECT id FROM students WHERE email = ?) AND book_id = ? AND return_date IS NULL";
            $stmt_issued = $db->prepare($check_issued_sql);
            $stmt_issued->bind_param("si", $student_email, $book_id);
            $stmt_issued->execute();
            $result_issued = $stmt_issued->get_result();
            if ($result_issued->num_rows > 0) {
                echo "already_issued";
                exit();
            }
            $stmt_issued->close();

            // Insert reservation
            $insert_sql = $db->prepare("INSERT INTO reservations (student_name, student_email, book_id, status) VALUES (?, ?, ?, 'Booked')");
            $insert_sql->bind_param("ssi", $student_name, $student_email, $book_id);
            $insert_sql->execute();

            // Removed decrement of book quantity on booking
            /*
            $update_quantity = $db->prepare("UPDATE books SET quantity = quantity - 1 WHERE id = ?");
            $update_quantity->bind_param("i", $book_id);
            $update_quantity->execute();
            */

            echo "booked";
        } else {
            echo "no_stock";
        }
    }
?>
