<?php
include 'staff_session_check.php';

include 'connection.php';

function errorAndExit($msg) {
    die('<div class="alert alert-danger">' . htmlspecialchars($msg) . '</div>');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['booking_id'])) {
    $action = $_POST['action'];
    $booking_id = filter_var($_POST['booking_id'], FILTER_VALIDATE_INT);

    if ($booking_id === false || $booking_id <= 0) {
        errorAndExit("Invalid booking ID.");
    }

    switch ($action) {
case 'reject':
    $stmt = $db->prepare("UPDATE reservations SET status = 'Rejected', rejected_at = NOW() WHERE id = ?");
    if (!$stmt) {
        errorAndExit('Prepare failed: ' . $db->error);
    }
    $stmt->bind_param("i", $booking_id);
    if (!$stmt->execute()) {
        $stmt->close();
        errorAndExit('Execution failed: ' . $stmt->error);
    }
    $stmt->close();
    header("Location: bookings_reservations.php");
    exit();
            // break; unreachable code after exit()
        
        case 'issue':
            $db->begin_transaction();

            $stmt = $db->prepare("SELECT r.book_id, r.student_email, b.quantity FROM reservations r JOIN books b ON r.book_id = b.id WHERE r.id = ?");
            if (!$stmt) {
                $db->rollback();
                errorAndExit("Prepare failed: " . $db->error);
            }
            $stmt->bind_param("i", $booking_id);
            if (!$stmt->execute()) {
                $stmt->close();
                $db->rollback();
                errorAndExit("Execution failed: " . $stmt->error);
            }
            $stmt->bind_result($book_id, $student_email, $quantity);
            $stmt->fetch();
            $stmt->close();

            if ($quantity <= 0) {
                $db->rollback();
                errorAndExit("Book is out of stock.");
            }

            $stmt = $db->prepare("SELECT id FROM students WHERE email = ?");
            if (!$stmt) {
                $db->rollback();
                errorAndExit("Prepare failed: " . $db->error);
            }
            $stmt->bind_param("s", $student_email);
            if (!$stmt->execute()) {
                $stmt->close();
                $db->rollback();
                errorAndExit("Execution failed: " . $stmt->error);
            }
            $stmt->bind_result($student_id);
            $stmt->fetch();
            $stmt->close();

            if (!$student_id) {
                $db->rollback();
                errorAndExit("Student not found.");
            }

            // Use SELECT ... FOR UPDATE to lock the issued_books row to prevent race conditions
            $stmt = $db->prepare("SELECT id FROM issued_books WHERE student_id = ? AND book_id = ? AND return_date IS NULL FOR UPDATE");
            if (!$stmt) {
                $db->rollback();
                errorAndExit("Prepare failed: " . $db->error);
            }
            $stmt->bind_param("ii", $student_id, $book_id);
            if (!$stmt->execute()) {
                $stmt->close();
                $db->rollback();
                errorAndExit("Execution failed: " . $stmt->error);
            }
            $stmt->store_result();

            if ($stmt->num_rows === 0) {
                $stmt->close();

                // Update books quantity on issue
                $stmt = $db->prepare("UPDATE books SET quantity = quantity - 1 WHERE id = ?");
                if (!$stmt) {
                    $db->rollback();
                    errorAndExit("Prepare failed: " . $db->error);
                }
                $stmt->bind_param("i", $book_id);
                if (!$stmt->execute()) {
                    $stmt->close();
                    $db->rollback();
                    errorAndExit("Execution failed: " . $stmt->error);
                }
                $stmt->close();

                $stmt = $db->prepare("UPDATE reservations SET status = 'Issued' WHERE id = ?");
                if (!$stmt) {
                    $db->rollback();
                    errorAndExit("Prepare failed: " . $db->error);
                }
                $stmt->bind_param("i", $booking_id);
                if (!$stmt->execute()) {
                    $stmt->close();
                    $db->rollback();
                    errorAndExit("Execution failed: " . $stmt->error);
                }
                $stmt->close();

                $stmt = $db->prepare("INSERT INTO issued_books (student_id, book_id, issue_date, source, issued_via_booking) VALUES (?, ?, NOW(), 'bookings', 1)");
                if (!$stmt) {
                    $db->rollback();
                    errorAndExit("Prepare failed: " . $db->error);
                }
                $stmt->bind_param("ii", $student_id, $book_id);
                if (!$stmt->execute()) {
                    $stmt->close();
                    $db->rollback();
                    errorAndExit("Execution failed: " . $stmt->error);
                }
                $stmt->close();

                if (!$db->commit()) {
                    $db->rollback();
                    errorAndExit("Commit failed: " . $db->error);
                }
            } else {
                $stmt->close();
                $db->rollback();
                errorAndExit("Book is already issued to this student.");
            }

            header("Location: bookings_reservations.php");
            exit();
            // break; unreachable code after exit()
        
        case 'return':
            $db->begin_transaction();

            $stmt = $db->prepare("SELECT r.book_id, r.student_email FROM reservations r WHERE r.id = ?");
            if (!$stmt) {
                $db->rollback();
                errorAndExit("Prepare failed: " . $db->error);
            }
            $stmt->bind_param("i", $booking_id);
            if (!$stmt->execute()) {
                $stmt->close();
                $db->rollback();
                errorAndExit("Execution failed: " . $stmt->error);
            }
            $stmt->bind_result($book_id, $student_email);
            $stmt->fetch();
            $stmt->close();

            // Fetch student_id using student_email
            $stmt = $db->prepare("SELECT id FROM students WHERE email = ?");
            if (!$stmt) {
                $db->rollback();
                errorAndExit("Prepare failed: " . $db->error);
            }
            $stmt->bind_param("s", $student_email);
            if (!$stmt->execute()) {
                $stmt->close();
                $db->rollback();
                errorAndExit("Execution failed: " . $stmt->error);
            }
            $stmt->bind_result($student_id);
            $stmt->fetch();
            $stmt->close();

            $stmt = $db->prepare("UPDATE reservations SET status = 'Returned', returned_at = NOW() WHERE id = ?");
            if (!$stmt) {
                $db->rollback();
                errorAndExit("Prepare failed: " . $db->error);
            }
            $stmt->bind_param("i", $booking_id);
            if (!$stmt->execute()) {
                $stmt->close();
                $db->rollback();
                errorAndExit("Execution failed: " . $stmt->error);
            }
            $stmt->close();

            // Update books quantity on return
            $stmt = $db->prepare("UPDATE books SET quantity = quantity + 1 WHERE id = ?");
            if (!$stmt) {
                $db->rollback();
                errorAndExit("Prepare failed: " . $db->error);
            }
            $stmt->bind_param("i", $book_id);
            if (!$stmt->execute()) {
                $stmt->close();
                $db->rollback();
                errorAndExit("Execution failed: " . $stmt->error);
            }
            $stmt->close();

            $stmt = $db->prepare("UPDATE issued_books SET return_date = NOW() WHERE book_id = ? AND student_id = ? AND return_date IS NULL");
            if (!$stmt) {
                $db->rollback();
                errorAndExit("Prepare failed: " . $db->error);
            }
            $stmt->bind_param("ii", $book_id, $student_id);
            if (!$stmt->execute()) {
                $stmt->close();
                $db->rollback();
                errorAndExit("Execution failed: " . $stmt->error);
            }
            $stmt->close();

            if (!$db->commit()) {
                $db->rollback();
                errorAndExit("Commit failed: " . $db->error);
            }

            header("Location: bookings_reservations.php");
            exit();
            // break; unreachable code after exit()
        
        default:
            errorAndExit("Invalid action.");
    }
}

// Fetch reservations
$sql = "
SELECT 
    r.id as booking_id,
    r.student_email,
    CONCAT(s.first_name, ' ', s.last_name) as student_name,
    b.title as book_title,
    r.status,
    r.reservation_date as booked_at,
    r.returned_at as date_returned,
    CASE WHEN r.status IN ('Issued', 'Returned') THEN COALESCE(ib.issue_date, r.reservation_date) ELSE NULL END as issue_date,
    CASE WHEN r.status IN ('Issued', 'Returned') THEN COALESCE(ib.return_date, DATE_ADD(COALESCE(ib.issue_date, r.reservation_date), INTERVAL 7 DAY)) ELSE NULL END as return_date
FROM reservations r
JOIN books b ON r.book_id = b.id
JOIN students s ON s.email = r.student_email
LEFT JOIN issued_books ib ON ib.id = (
    SELECT id FROM issued_books 
    WHERE student_id = s.id AND book_id = r.book_id AND return_date IS NULL
    ORDER BY issue_date DESC LIMIT 1
)
ORDER BY r.reservation_date DESC
";
$result = $db->query($sql);
if (!$result) {
    errorAndExit("SQL query failed: " . $db->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Bookings & Reservations | Booker Library</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
  <h2>Bookings & Reservations</h2>
  <a href="staff_index.php" class="btn btn-outline-primary mb-3">← Back to Dashboard</a>

  <?php if ($result->num_rows > 0): ?>
  <table class="table table-bordered table-hover">
    <thead class="table-light">
      <tr><th>ID</th><th>Student</th><th>Book</th><th>Status</th><th>Booked At</th><th>Issue Date</th><th>Return Date</th><th>Date Returned</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
<td><?php echo htmlspecialchars($row['booking_id']); ?></td>
<td><?php echo htmlspecialchars($row['student_name']); ?></td>
<td><?php echo htmlspecialchars($row['book_title']); ?></td>
<td><?php echo htmlspecialchars($row['status']); ?></td>
<td><?php echo !empty($row['booked_at']) && $row['booked_at'] !== '0000-00-00' ? htmlspecialchars(date('Y-m-d', strtotime($row['booked_at']))) : '-'; ?></td>
<td><?php echo !empty($row['issue_date']) && $row['issue_date'] !== '0000-00-00' ? htmlspecialchars(date('Y-m-d', strtotime($row['issue_date']))) : '-'; ?></td>
<td><?php echo !empty($row['return_date']) && $row['return_date'] !== '0000-00-00' ? htmlspecialchars(date('Y-m-d', strtotime($row['return_date']))) : '-'; ?></td>
<td><?php echo !empty($row['date_returned']) && $row['date_returned'] !== '0000-00-00' ? htmlspecialchars(date('Y-m-d', strtotime($row['date_returned']))) : '-'; ?></td>
          <td>
            <?php if ($row['status'] === 'Booked'): ?>
              <form method="POST" style="display:inline-block;" onsubmit="return confirm('Reject this booking?');">
                <input type="hidden" name="booking_id" value="<?php echo $row['booking_id']; ?>">
                <input type="hidden" name="action" value="reject">
                <button class="btn btn-sm btn-danger">Reject</button>
              </form>
              <form method="POST" style="display:inline-block;" onsubmit="return confirm('Issue this book?');">
                <input type="hidden" name="booking_id" value="<?php echo $row['booking_id']; ?>">
                <input type="hidden" name="action" value="issue">
                <button class="btn btn-sm btn-success">Issue</button>
              </form>
            <?php elseif ($row['status'] === 'Issued'): ?>
              <form method="POST" style="display:inline-block;" onsubmit="return confirm('Mark as returned?');">
                <input type="hidden" name="booking_id" value="<?php echo $row['booking_id']; ?>">
                <input type="hidden" name="action" value="return">
                <button class="btn btn-sm btn-warning">Return</button>
              </form>
            <?php elseif ($row['status'] === 'Rejected'): ?>
              <span class="text-muted">Rejected</span>
            <?php elseif ($row['status'] === 'Returned'): ?>
              <button class="btn btn-sm btn-secondary" disabled>Returned</button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
  <?php else: ?>
    <div class="alert alert-info">No bookings found.</div>
  <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
