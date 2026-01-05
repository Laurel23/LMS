<?php
session_start();
if (!isset($_SESSION['staff'])) {
    header("Location: staff_login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Book Management | Booker Library</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body>
<div class="container mt-4">
  <h1>Book Management</h1>
  <ul class="nav nav-tabs" id="bookManagementTabs" role="tablist">
    <li class="nav-item" role="presentation">
      <button class="nav-link active" id="add-tab" data-bs-toggle="tab" data-bs-target="#add" type="button" role="tab" aria-controls="add" aria-selected="true">Add New Book</button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link" id="view-tab" data-bs-toggle="tab" data-bs-target="#view" type="button" role="tab" aria-controls="view" aria-selected="false">View/Edit Books</button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link" id="delete-tab" data-bs-toggle="tab" data-bs-target="#delete" type="button" role="tab" aria-controls="delete" aria-selected="false">Delete Books</button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link" id="booked-tab" data-bs-toggle="tab" data-bs-target="#booked" type="button" role="tab" aria-controls="booked" aria-selected="false">Booked Books</button>
    </li>
  </ul>
  <div class="tab-content" id="bookManagementTabsContent">
    <div class="tab-pane fade show active" id="add" role="tabpanel" aria-labelledby="add-tab">
      <p class="mt-3">Add New Book form and functionality goes here.</p>
    </div>
    <div class="tab-pane fade" id="view" role="tabpanel" aria-labelledby="view-tab">
      <p class="mt-3">View and edit books list and functionality goes here.</p>
    </div>
    <div class="tab-pane fade" id="delete" role="tabpanel" aria-labelledby="delete-tab">
      <p class="mt-3">Delete books functionality goes here.</p>
    </div>
    <div class="tab-pane fade" id="booked" role="tabpanel" aria-labelledby="booked-tab">
      <div class="mt-3">
        <?php
        include "connection.php";
        $booked_query = "SELECT b.id, b.title, b.author, bk.student_email FROM bookings bk JOIN books b ON bk.book_id = b.id WHERE bk.status = 'booked'";
        $result = mysqli_query($db, $booked_query);
        if (mysqli_num_rows($result) > 0) {
            echo '<table class="table table-striped">';
            echo '<thead><tr><th>Book ID</th><th>Title</th><th>Author</th><th>Student Email</th><th>Action</th></tr></thead><tbody>';
            while ($row = mysqli_fetch_assoc($result)) {
                echo '<tr>';
                echo '<td>' . htmlspecialchars($row['id']) . '</td>';
                echo '<td>' . htmlspecialchars($row['title']) . '</td>';
                echo '<td>' . htmlspecialchars($row['author']) . '</td>';
                echo '<td>' . htmlspecialchars($row['student_email']) . '</td>';
                echo '<td>';
                echo '<form method="POST" action="issue_book.php">';
                echo '<input type="hidden" name="book_id" value="' . htmlspecialchars($row['id']) . '">';
                echo '<input type="hidden" name="student_email" value="' . htmlspecialchars($row['student_email']) . '">';
                echo '<button type="submit" class="btn btn-primary btn-sm">Issue</button>';
                echo '</form>';
                echo '</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        } else {
            echo '<p>No booked books found.</p>';
        }
        ?>
      </div>
    </div>
  </div>
  <a href="staff_index.php" class="btn btn-secondary mt-4">Back to Dashboard</a>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
