<?php
include 'staff_session_check.php';
include 'connection.php';

// Get selected student_id from POST or GET for filtering books
$selected_student_id = null;
if (isset($_POST['student_id'])) {
    $selected_student_id = intval($_POST['student_id']);
} elseif (isset($_GET['student_id'])) {
    $selected_student_id = intval($_GET['student_id']);
}

$issue_message = "";
if (isset($_POST['issue_book'])) {
    $student_id = intval($_POST['student_id']);
    $book_id = intval($_POST['book_id']);
    $issue_date = date('Y-m-d H:i:s');  // Use datetime with time

    // Start transaction
    mysqli_begin_transaction($db);

    try {
        // Retrieve max_reservations from system_settings
        $settings_result = mysqli_query($db, "SELECT max_reservations FROM system_settings WHERE id=1");
        $settings_row = mysqli_fetch_assoc($settings_result);
        $max_reservations = intval($settings_row['max_reservations']);

        // Count how many books the student currently has issued and not returned
        $issued_count_result = mysqli_query($db, "SELECT COUNT(*) as issued_count FROM issued_books WHERE student_id = $student_id AND return_date IS NULL");
        $issued_count_row = mysqli_fetch_assoc($issued_count_result);
        $issued_count = intval($issued_count_row['issued_count']);

        if ($issued_count >= $max_reservations) {
            $issue_message = "Cannot issue more books. The student has already reached the maximum allowed issued books of $max_reservations.";
            mysqli_rollback($db);
        } else {
            // Check if book exists and is available
            $book_check = mysqli_query($db, "SELECT * FROM books WHERE id = $book_id FOR UPDATE");
            if (mysqli_num_rows($book_check) == 0) {
                $issue_message = "Book not found.";
                mysqli_rollback($db);
            } else {
                $book_data = mysqli_fetch_assoc($book_check);

                // Check if book is already issued to any student and not returned (prevent duplicate active borrowing)
                $existing_issue = mysqli_query($db, "SELECT id FROM issued_books WHERE book_id = $book_id AND return_date IS NULL");
                if (mysqli_num_rows($existing_issue) > 0) {
                    $issue_message = "This book is already issued and not yet returned.";
                    mysqli_rollback($db);
                } else {
                    // Check if the student already has a booking or reservation for this book with status Booked, Issued, or Rejected
                    $student_email_result = mysqli_query($db, "SELECT email FROM students WHERE id = $student_id");
                    $student_email_row = mysqli_fetch_assoc($student_email_result);
                    $student_email = $student_email_row['email'];

                    $existing_booking = mysqli_query($db, "SELECT id FROM reservations WHERE book_id = $book_id AND student_email = '$student_email' AND status IN ('Booked', 'Issued', 'Rejected')");
                    if (mysqli_num_rows($existing_booking) > 0) {
                        $issue_message = "This student already has a booking or reservation for this book with status Booked, Issued, or Rejected.";
                        mysqli_rollback($db);
                    } else {
                        // Check if an active issue already exists for this book and student
                        $active_issue_check = mysqli_query($db, "SELECT id FROM issued_books WHERE book_id = $book_id AND student_id = $student_id AND return_date IS NULL");
                        if (mysqli_num_rows($active_issue_check) > 0) {
                            $issue_message = "This student already has this book issued and not yet returned.";
                            mysqli_rollback($db);
                        } else {
                            // Insert into issued_books table with source='manual'
                            $insert_sql = "INSERT INTO issued_books (student_id, book_id, issue_date, source, issued_via_booking) VALUES ($student_id, $book_id, '$issue_date', 'manual', 0)";
                            if (mysqli_query($db, $insert_sql)) {
                                // Insert or update borrow_history table
                                $borrow_history_sql = "
                                INSERT INTO borrow_history (book_id, student_email, borrowed_date, status)
                                VALUES ($book_id, (SELECT email FROM students WHERE id = $student_id), '$issue_date', 'Issued')
                                ON DUPLICATE KEY UPDATE status = 'Issued', borrowed_date = '$issue_date'
                                ";
                                mysqli_query($db, $borrow_history_sql);

                                // Decrement book quantity by 1 only if quantity > 0
                                $quantity_check = mysqli_query($db, "SELECT quantity FROM books WHERE id = $book_id FOR UPDATE");
                                $quantity_row = mysqli_fetch_assoc($quantity_check);
                                if ($quantity_row && $quantity_row['quantity'] > 0) {
                                    error_log("Decrementing quantity for book_id: $book_id");
                                    mysqli_query($db, "UPDATE books SET quantity = quantity - 1 WHERE id = $book_id");
                                    error_log("Decremented quantity for book_id: $book_id");
                                } else {
                                    error_log("Quantity for book_id: $book_id is already zero or less, not decrementing.");
                                }

                                mysqli_commit($db);
                                $issue_message = "Book issued successfully.";

                                // Redirect to avoid form resubmission
                                header("Location: issue_return_books.php?student_id=$student_id&issue_success=1");
                                exit();
                            } else {
                                $issue_message = "Error issuing book: " . mysqli_error($db);
                                mysqli_rollback($db);
                            }
                        }
                    }
                }
            }
        }
    } catch (Exception $e) {
        mysqli_rollback($db);
        $issue_message = "Error issuing book: " . $e->getMessage();
    }
}

// Handle return book action
$return_message = "";
if (isset($_POST['return_book'])) {
    $issue_id = intval($_POST['issue_id']);
    $return_date = date('Y-m-d H:i:s');  // Use datetime with time

    // Start transaction
    mysqli_begin_transaction($db);

    try {
        // Get book_id and student_email before returning
        $book_query = mysqli_query($db, "SELECT ib.book_id, s.email as student_email, ib.return_date 
                                         FROM issued_books ib 
                                         JOIN students s ON ib.student_id = s.id 
                                         WHERE ib.id = $issue_id FOR UPDATE");
        if (mysqli_num_rows($book_query) == 0) {
            $return_message = "Issue record not found.";
            mysqli_rollback($db);
        } else {
            $book_data = mysqli_fetch_assoc($book_query);
            $book_id = $book_data['book_id'];
            $student_email = $book_data['student_email'];
            $existing_return_date = $book_data['return_date'];

            if ($existing_return_date !== null) {
                $return_message = "This book has already been returned.";
                mysqli_rollback($db);
            } else {
                // Update issued_books table
                $update_sql = "UPDATE issued_books SET return_date = '$return_date' WHERE id = $issue_id AND return_date IS NULL";
                if (mysqli_query($db, $update_sql)) {
                    // Increment book quantity by 1 only if return_date was null before update (to prevent double increment)
                    if ($existing_return_date === null) {
                        error_log("Incrementing quantity for book_id: $book_id");
                        mysqli_query($db, "UPDATE books SET quantity = quantity + 1 WHERE id = $book_id");
                        error_log("Incremented quantity for book_id: $book_id");
                    } else {
                        error_log("Book_id: $book_id already returned, not incrementing quantity.");
                    }

                    // Update borrow_history table
                    $borrow_history_update_sql = "
                    UPDATE borrow_history 
                    SET returned_date = '$return_date', status = 'Returned' 
                    WHERE book_id = $book_id AND student_email = '$student_email' AND status = 'Issued'
                    ";
                    mysqli_query($db, $borrow_history_update_sql);

                    mysqli_commit($db);
                    $return_message = "Book returned successfully.";

                    // Redirect to avoid form resubmission
                    header("Location: issue_return_books.php?return_success=1");
                    exit();
                } else {
                    $return_message = "Error returning book: " . mysqli_error($db);
                    mysqli_rollback($db);
                }
            }
        }
    } catch (Exception $e) {
        mysqli_rollback($db);
        $return_message = "Error returning book: " . $e->getMessage();
    }
}

// Create issued_books table if not exists
$create_issued_books_table_sql = "
CREATE TABLE IF NOT EXISTS issued_books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    book_id INT NOT NULL,
    issue_date DATE NOT NULL,
    return_date DATE DEFAULT NULL,
    issued_via_booking BOOLEAN NOT NULL DEFAULT 0,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

if (!mysqli_query($db, $create_issued_books_table_sql)) {
    die('Error creating issued_books table: ' . mysqli_error($db));
}

$issued_books_sql = "
SELECT ib.id as issue_id, s.id as student_id,
       CONCAT(s.first_name, ' ', s.last_name) as student_name,
       b.id as book_id, b.title as book_title, ib.issue_date, ib.return_date,
       DATE_ADD(ib.issue_date, INTERVAL 7 DAY) as due_return_date
FROM issued_books ib
JOIN students s ON ib.student_id = s.id
JOIN books b ON ib.book_id = b.id
WHERE ib.issued_via_booking = 0
ORDER BY ib.issue_date DESC
";
$issued_books_result = mysqli_query($db, $issued_books_sql);

// Fetch returned books
$returned_books_sql = "
SELECT ib.id as issue_id, s.id as student_id, 
       CONCAT(s.first_name, ' ', s.last_name) as student_name, 
       b.id as book_id, b.title as book_title, ib.issue_date, ib.return_date
FROM issued_books ib
JOIN students s ON ib.student_id = s.id
JOIN books b ON ib.book_id = b.id
WHERE ib.return_date IS NOT NULL
ORDER BY ib.return_date DESC
";
$returned_books_result = mysqli_query($db, $returned_books_sql);

// Fetch bookings and reservations list
$bookings_reservations_sql = "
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
$bookings_reservations_result = mysqli_query($db, $bookings_reservations_sql);

// Fetch all students for issuing
$students_result = mysqli_query($db, "SELECT id, CONCAT(first_name, ' ', last_name) as name FROM students ORDER BY first_name ASC");

// Fetch available books filtered by selected student
if ($selected_student_id) {
    // Get email of selected student
    $student_email_result = mysqli_query($db, "SELECT email FROM students WHERE id = $selected_student_id");
    $student_email_row = mysqli_fetch_assoc($student_email_result);
    $student_email = $student_email_row['email'];

    $books_query = "
    SELECT id, title FROM books 
    WHERE id NOT IN (
        SELECT book_id FROM reservations WHERE student_email = '$student_email' AND status IN ('Booked', 'Issued')
    )
    ORDER BY title ASC
    ";
} else {
    $books_query = "
    SELECT id, title FROM books 
    ORDER BY title ASC
    ";
}
$books_result = mysqli_query($db, $books_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Issue & Return Books | Booker Library</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      padding-top: 70px;
    }
    .container {
      max-width: 960px;
    }
    .unavailable {
      color: #dc3545;
      font-style: italic;
    }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">Issue & Return Books</a>
    <a href="staff_index.php" class="btn btn-outline-light">Back to Dashboard</a>
  </div>
</nav>
<div class="container mt-4">
  <?php if ($issue_message): ?>
    <div class="alert alert-info"><?php echo $issue_message; ?></div>
  <?php endif; ?>
  <?php if ($return_message): ?>
    <div class="alert alert-info"><?php echo $return_message; ?></div>
  <?php endif; ?>

  <div class="card mb-4">
    <div class="card-header bg-primary text-white">
      <h4 class="mb-0">Issue Book</h4>
    </div>
    <div class="card-body">
      <form method="POST" class="row g-3">
        <div class="col-md-5">
          <label for="student_id" class="form-label">Select Student</label>
          <select class="form-select" id="student_id" name="student_id" required onchange="onStudentChange()">
            <option value="" disabled <?php if ($selected_student_id == 0) echo 'selected'; ?>>Choose a student</option>
            <?php while ($student = mysqli_fetch_assoc($students_result)): ?>
              <option value="<?php echo $student['id']; ?>" <?php if ($student['id'] == $selected_student_id) echo 'selected'; ?>><?php echo htmlspecialchars($student['name']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-5">
          <label for="book_id" class="form-label">Select Book</label>
          <select class="form-select" id="book_id" name="book_id" required>
            <option value="" disabled <?php if (!isset($_POST['issue_book'])) echo 'selected'; ?>>Choose a book</option>
            <?php while ($book = mysqli_fetch_assoc($books_result)): ?>
              <option value="<?php echo $book['id']; ?>"><?php echo htmlspecialchars($book['title']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <button type="submit" name="issue_book" class="btn btn-primary w-100">Issue Book</button>
        </div>
      </form>
    </div>
  </div>
  <div class="card">
    <div class="card-header bg-primary text-white">
      <h4 class="mb-0">Issued Books</h4>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-striped">
          <thead>
            <tr>
              <th>Issue ID</th>
              <th>Student</th>
              <th>Book</th>
              <th>Issue Date</th>
              <th>Return Date</th>
              <th>Date Returned</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>

          <tbody>
            <?php if (mysqli_num_rows($issued_books_result) > 0): ?>
              <?php while ($issued = mysqli_fetch_assoc($issued_books_result)): ?>
                <tr>
                  <td><?php echo $issued['issue_id']; ?></td>
                  <td><?php echo htmlspecialchars($issued['student_name']); ?></td>
                  <td><?php echo htmlspecialchars($issued['book_title']); ?></td>
          <td><?php echo $issued['issue_date']; ?></td>
          <td><?php echo $issued['due_return_date']; ?></td>
          <td>
            <?php
              $today = date('Y-m-d H:i:s');
              $return_date = $issued['return_date'];
              if (!empty($return_date) && $return_date !== '0000-00-00 00:00:00' && $return_date !== null && $return_date <= $today) {
                echo htmlspecialchars($return_date);
              } else {
              echo 'Unknown';
              }
            ?>
          </td>
                  <td>
                    <?php if (empty($issued['return_date'])): ?>
                      <span class="badge bg-warning text-dark">Issued</span>
                    <?php else: ?>
                      <span class="badge bg-secondary text-light">Returned</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if (empty($issued['return_date'])): ?>
                      <form method="POST" style="display:inline;">
                        <input type="hidden" name="issue_id" value="<?php echo $issued['issue_id']; ?>" />
                        <button type="submit" name="return_book" class="btn btn-sm btn-success" onclick="return confirm('Confirm return of this book?');">
                          Return
                        </button>
                      </form>
                    <?php else: ?>
                      <button class="btn btn-sm btn-secondary" disabled>Returned</button>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="8" class="text-center">No books currently issued</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card mt-4">
    <div class="card-header bg-secondary text-white">
      <h4 class="mb-0">Bookings & Reservations</h4>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-bordered table-hover">
          <thead class="table-light">
            <tr>
              <th>ID</th>
              <th>Student</th>
              <th>Email</th>
              <th>Book</th>
              <th>Status</th>
              <th>Booked At</th>
              <th>Issue Date</th>
              <th>Return Date</th>
              <th>Date Returned</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($bookings_reservations_result && mysqli_num_rows($bookings_reservations_result) > 0): ?>
              <?php while ($row = mysqli_fetch_assoc($bookings_reservations_result)): ?>
                <tr>
                  <td><?= htmlspecialchars($row['booking_id']) ?></td>
                  <td><?= htmlspecialchars($row['student_name']) ?></td>
                  <td><?= htmlspecialchars($row['student_email']) ?></td>
                  <td><?= htmlspecialchars($row['book_title']) ?></td>
                  <td><?= htmlspecialchars($row['status']) ?></td>
                  <td><?= htmlspecialchars($row['booked_at']) ?></td>
              <td><?= !empty($row['issue_date']) && $row['issue_date'] !== '0000-00-00 00:00:00' ? htmlspecialchars(date('Y-m-d H:i:s', strtotime($row['issue_date']))) : '-' ?></td>
              <td><?= !empty($row['return_date']) && $row['return_date'] !== '0000-00-00 00:00:00' ? htmlspecialchars(date('Y-m-d H:i:s', strtotime($row['return_date']))) : '-' ?></td>
              <td><?= !empty($row['date_returned']) && $row['date_returned'] !== '0000-00-00 00:00:00' ? htmlspecialchars(date('Y-m-d H:i:s', strtotime($row['date_returned']))) : '-' ?></td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="9" class="text-center">No bookings found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function onStudentChange() {
    var studentSelect = document.getElementById('student_id');
    var selectedStudentId = studentSelect.value;
    var url = new URL(window.location.href);
    url.searchParams.set('student_id', selectedStudentId);
    window.location.href = url.toString();
}
</script>
</body>
</html>
