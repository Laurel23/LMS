<?php
session_start();
include "connection.php";

if (!isset($_SESSION['student_reg_no'])) {
    http_response_code(401);
    echo "Unauthorized: Please log in.";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo "Method Not Allowed";
    exit();
}

$student_reg_no = $_SESSION['student_reg_no'];

// Fetch student email and full name from registration number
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

$action = isset($_POST['action']) ? $_POST['action'] : '';
$book_id = isset($_POST['book_id']) ? intval($_POST['book_id']) : 0;

if ($book_id <= 0) {
    http_response_code(400);
    echo "Invalid book ID.";
    exit();
}

if ($action === 'book') {
    // Fetch max_reservations from system_settings
    $settings_result = mysqli_query($db, "SELECT max_reservations FROM system_settings WHERE id=1");
    $max_reservations = 3; // default
    if ($settings_result && mysqli_num_rows($settings_result) > 0) {
        $row = mysqli_fetch_assoc($settings_result);
        $max_reservations = intval($row['max_reservations']);
    }

    // Count current active bookings for the student
    $count_sql = "SELECT COUNT(*) as count FROM reservations WHERE student_email = ? AND status = 'Booked'";
    $stmt = $db->prepare($count_sql);
    $stmt->bind_param("s", $student_email);
    $stmt->execute();
    $result_count = $stmt->get_result();
    $current_bookings = 0;
    if ($row_count = $result_count->fetch_assoc()) {
        $current_bookings = intval($row_count['count']);
    }
    $stmt->close();

    if ($current_bookings >= $max_reservations) {
        http_response_code(409);
        echo "You have reached the maximum number of active reservations allowed ($max_reservations).";
        exit();
    }

    // Check if book is already booked by the student
    $check_sql = "SELECT * FROM reservations WHERE student_email = ? AND book_id = ? AND status = 'Booked'";
    $stmt = $db->prepare($check_sql);
    $stmt->bind_param("si", $student_email, $book_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        http_response_code(409);
        echo "Book is already booked.";
        exit();
    }
    $stmt->close();

    // Check if book is already issued to the student
    $check_issued_sql = "SELECT * FROM issued_books WHERE student_id = (SELECT id FROM students WHERE email = ?) AND book_id = ? AND return_date IS NULL";
    $stmt = $db->prepare($check_issued_sql);
    $stmt->bind_param("si", $student_email, $book_id);
    $stmt->execute();
    $result_issued = $stmt->get_result();
    if ($result_issued->num_rows > 0) {
        http_response_code(409);
        echo "Book is already issued to you.";
        exit();
    }
    $stmt->close();

    // Insert booking record with current timestamp
    $insert_sql = "INSERT INTO reservations (student_name, student_email, book_id, status, reservation_date) VALUES (?, ?, ?, 'Booked', NOW())";
    $stmt = $db->prepare($insert_sql);
    $stmt->bind_param("ssi", $student_name, $student_email, $book_id);
    $booking_inserted = $stmt->execute();
    $stmt->close();

    if ($booking_inserted) {
        echo "Book successfully booked.";
    } else {
        http_response_code(500);
        echo "Failed to book the book.";
    }
} else if ($action === 'unbook') {
    // Delete booking record with status 'Booked'
    $update_sql = "DELETE FROM reservations WHERE student_email = ? AND book_id = ? AND status = 'Booked'";
    $stmt = $db->prepare($update_sql);
    $stmt->bind_param("si", $student_email, $book_id);
    $booking_deleted = $stmt->execute();
    $stmt->close();

    if ($booking_deleted) {
        echo "Book successfully unbooked.";
    } else {
        http_response_code(500);
        echo "Failed to unbook the book.";
    }
} else {
    http_response_code(400);
    echo "Invalid action.";
}
?>
