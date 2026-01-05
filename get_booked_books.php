<?php
session_start();
include "connection.php";

if (!isset($_SESSION['student_reg_no'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$student_reg_no = $_SESSION['student_reg_no'];

$booked_books = [];
$booked_query = "SELECT book_id FROM bookings WHERE student_email = ? AND status = 'booked'";
$stmt = $db->prepare($booked_query);
$stmt->bind_param("s", $student_reg_no);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $booked_books[] = (int)$row['book_id'];
}
$stmt->close();

header('Content-Type: application/json');
echo json_encode(['booked_books' => $booked_books]);
?>
