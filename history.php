<?php
session_start();
include 'connection.php';

if (!isset($_SESSION['student_reg_no'])) {
    header("Location: student_login.php");
    exit();
}

$student_reg_no = $_SESSION['student_reg_no'];

// Fetch student email and id from students table using registration number
$stmt_student_info = $db->prepare("SELECT id, email FROM students WHERE registration_no = ?");
$stmt_student_info->bind_param("s", $student_reg_no);
$stmt_student_info->execute();
$result_info = $stmt_student_info->get_result();
$student_email = '';
$student_id = null;
if ($row_info = $result_info->fetch_assoc()) {
    $student_email = $row_info['email'];
    $student_id = $row_info['id'];
}
$stmt_student_info->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>History</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        .container {
            display: flex;
            justify-content: space-between;
        }
        table {
            border-collapse: collapse;
            width: 48%;
            box-shadow: 0 0 5px rgba(0,0,0,0.1);
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        th {
            background-color: #f2f2f2;
        }
        h2 {
            text-align: center;
        }
    </style>
</head>
<body>
    <div style="margin-bottom: 20px;">
        <a href="student_dashboard.php" style="display: inline-block; padding: 10px 20px; background-color: #007bff; color: white; text-decoration: none; border-radius: 4px;">&larr; Back to Dashboard</a>
    </div>
    <div class="container">
        <div class="borrowed-books">
            <h2>Borrowed Books</h2>
            <table>
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Booked At</th>
                        <th>Issue Date</th>
                        <th>Return Date</th>
                        <th>Date Returned</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Query borrowed books filtered by logged-in student
                    $sql_borrowed = "
                    SELECT b.title AS book_title, r.reservation_date AS booked_at,
                           CASE WHEN r.status IN ('Issued', 'Returned') THEN COALESCE(ib.issue_date, r.reservation_date) ELSE NULL END AS issue_date,
                           CASE WHEN r.status IN ('Issued', 'Returned') THEN COALESCE(ib.return_date, DATE_ADD(COALESCE(ib.issue_date, r.reservation_date), INTERVAL 7 DAY)) ELSE NULL END AS return_date,
                           r.returned_at AS date_returned,
                           r.status AS status
                    FROM reservations r
                    JOIN books b ON r.book_id = b.id
                    LEFT JOIN issued_books ib ON ib.id = (
                        SELECT id FROM issued_books 
                        WHERE student_id = (SELECT id FROM students WHERE email = r.student_email LIMIT 1)
                          AND book_id = r.book_id
                          AND return_date IS NULL
                          AND issued_via_booking = 1
                        ORDER BY issue_date DESC LIMIT 1
                    )
                    WHERE r.status IN ('Issued', 'Returned')
                      AND r.student_email = ?
                    UNION
                    SELECT b.title AS book_title, ib.issue_date AS booked_at,
                           ib.issue_date AS issue_date,
                           DATE_ADD(ib.issue_date, INTERVAL 7 DAY) AS return_date,
                           ib.return_date AS date_returned,
                           CASE WHEN ib.return_date IS NULL THEN 'Issued' ELSE 'Returned' END AS status
                    FROM issued_books ib
                    JOIN books b ON ib.book_id = b.id
                    WHERE ib.issued_via_booking = 0
                      AND ib.student_id = ?
                    ORDER BY booked_at DESC
                    ";
                    $stmt = $db->prepare($sql_borrowed);
                    $stmt->bind_param("si", $student_email, $student_id);
                    $stmt->execute();
                    $result_borrowed = $stmt->get_result();

                    if ($result_borrowed && $result_borrowed->num_rows > 0) {
                        while ($row = $result_borrowed->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($row['book_title']) . "</td>";
                            echo "<td>" . htmlspecialchars(date('Y-m-d', strtotime($row['booked_at']))) . "</td>";
                            echo "<td>" . (!empty($row['issue_date']) ? htmlspecialchars(date('Y-m-d', strtotime($row['issue_date']))) : '-') . "</td>";
                            echo "<td>" . (!empty($row['return_date']) ? htmlspecialchars(date('Y-m-d', strtotime($row['return_date']))) : '-') . "</td>";
                            echo "<td>" . (!empty($row['date_returned']) ? htmlspecialchars(date('Y-m-d', strtotime($row['date_returned']))) : '-') . "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='5'>No borrowed books found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
        <div class="rejected-books">
            <h2>Rejected Books</h2>
            <table>
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Booked At</th>
                        <th>Rejected Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Query rejected books filtered by logged-in student from reservations table
                    $sql_rejected = "SELECT DISTINCT b.title AS book_title, r.reservation_date AS booked_at, r.rejected_at AS rejected_date
                                     FROM reservations r
                                     JOIN books b ON r.book_id = b.id
                                     WHERE r.status = 'Rejected'
                                       AND r.student_email = ?
                                     ORDER BY r.rejected_at DESC";
                    $stmt_rejected = $db->prepare($sql_rejected);
                    $stmt_rejected->bind_param("s", $student_email);
                    $stmt_rejected->execute();
                    $result_rejected = $stmt_rejected->get_result();

                    if ($result_rejected && $result_rejected->num_rows > 0) {
                        while ($row = $result_rejected->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($row['book_title']) . "</td>";
                            echo "<td>" . htmlspecialchars(date('Y-m-d', strtotime($row['booked_at']))) . "</td>";
                            echo "<td>" . htmlspecialchars(date('Y-m-d', strtotime($row['rejected_date']))) . "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='3'>No rejected books found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
    </div>
</body>
</html>
