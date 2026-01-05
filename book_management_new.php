<?php
session_start();
include 'connection.php';
if (!isset($_SESSION['staff'])) {
    header("Location: staff_login.php");
    exit();
}

// Handle Add New Book form submission
$add_message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_book'])) {
    $title = mysqli_real_escape_string($db, $_POST['title']);
    $author = mysqli_real_escape_string($db, $_POST['author']);
    $edition = mysqli_real_escape_string($db, $_POST['edition']);
    $status = mysqli_real_escape_string($db, $_POST['status']);
    $quantity = intval($_POST['quantity']);
    $department = mysqli_real_escape_string($db, $_POST['department']);

    $insert_sql = "INSERT INTO books (title, author, edition, status, quantity, department) 
                   VALUES ('$title', '$author', '$edition', '$status', $quantity, '$department')";
    $add_message = mysqli_query($db, $insert_sql) ? "Book added successfully." : "Error adding book: " . mysqli_error($db);
}

// Handle Edit Book form submission
$edit_message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_book'])) {
    $edit_id = intval($_POST['edit_id']);
    $title = mysqli_real_escape_string($db, $_POST['edit_title']);
    $author = mysqli_real_escape_string($db, $_POST['edit_author']);
    $edition = mysqli_real_escape_string($db, $_POST['edit_edition']);
    $status = mysqli_real_escape_string($db, $_POST['edit_status']);
    $quantity = intval($_POST['edit_quantity']);
    $department = mysqli_real_escape_string($db, $_POST['edit_department']);

    $update_sql = "UPDATE books 
                   SET title='$title', author='$author', edition='$edition', 
                       status='$status', quantity=$quantity, department='$department' 
                   WHERE id=$edit_id";
    $edit_message = mysqli_query($db, $update_sql) ? "Book updated successfully." : "Error updating book: " . mysqli_error($db);
}

// Handle Delete Book action
$delete_message = "";
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $delete_sql = "DELETE FROM books WHERE id = $delete_id";
    $delete_message = mysqli_query($db, $delete_sql) ? "Book deleted successfully." : "Error deleting book: " . mysqli_error($db);
}

// Fetch all books
$books_result = mysqli_query($db, "SELECT * FROM books ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Book Management | Booker Library</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body { padding-top: 70px; }
    .container { max-width: 960px; }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">Book Management</a>
    <a href="staff_index.php" class="btn btn-outline-light">Back to Dashboard</a>
  </div>
</nav>
<div class="container mt-4">
  <ul class="nav nav-tabs" id="bookTabs" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#add">Add New Book</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#view">View/Edit Books</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#delete">Delete Books</button></li>
  </ul>
  <div class="tab-content">
    <!-- Add New Book -->
    <div class="tab-pane fade show active" id="add">
      <form method="POST" class="mt-3 needs-validation" novalidate>
        <?php if ($add_message): ?><div class="alert alert-info"><?php echo $add_message; ?></div><?php endif; ?>
        <div class="mb-3"><label class="form-label">Title *</label><input type="text" class="form-control" name="title" required></div>
        <div class="mb-3"><label class="form-label">Author *</label><input type="text" class="form-control" name="author" required></div>
        <div class="mb-3"><label class="form-label">Edition</label><input type="text" class="form-control" name="edition"></div>
        <div class="mb-3"><label class="form-label">Status</label><input type="text" class="form-control" name="status"></div>
        <div class="mb-3"><label class="form-label">Quantity</label><input type="number" class="form-control" name="quantity" min="1"></div>
        <div class="mb-3"><label class="form-label">Department</label><input type="text" class="form-control" name="department"></div>
        <button type="submit" name="add_book" class="btn btn-primary">Add Book</button>
      </form>
    </div>

    <!-- View/Edit Books -->
    <div class="tab-pane fade" id="view">
      <?php if ($edit_message): ?><div class="alert alert-info mt-3"><?php echo $edit_message; ?></div><?php endif; ?>
      <table class="table table-striped mt-3">
        <thead>
          <tr><th>ID</th><th>Title</th><th>Author</th><th>Edition</th><th>Status</th><th>Quantity</th><th>Department</th><th>Edit</th></tr>
        </thead>
        <tbody>
        <?php while ($book = mysqli_fetch_assoc($books_result)): ?>
          <tr>
            <td><?= $book['id'] ?></td>
            <td><?= htmlspecialchars($book['title']) ?></td>
            <td><?= htmlspecialchars($book['author']) ?></td>
            <td><?= htmlspecialchars($book['edition']) ?></td>
            <td><?= htmlspecialchars($book['status']) ?></td>
            <td><?= htmlspecialchars($book['quantity']) ?></td>
            <td><?= htmlspecialchars($book['department']) ?></td>
            <td>
              <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editModal<?= $book['id'] ?>">Edit</button>
              <div class="modal fade" id="editModal<?= $book['id'] ?>" tabindex="-1">
                <div class="modal-dialog">
                  <form method="POST" class="modal-content needs-validation" novalidate>
                    <div class="modal-header"><h5 class="modal-title">Edit Book</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                      <input type="hidden" name="edit_id" value="<?= $book['id'] ?>">
                      <div class="mb-3"><label class="form-label">Title *</label><input type="text" name="edit_title" class="form-control" value="<?= htmlspecialchars($book['title']) ?>" required></div>
                      <div class="mb-3"><label class="form-label">Author *</label><input type="text" name="edit_author" class="form-control" value="<?= htmlspecialchars($book['author']) ?>" required></div>
                      <div class="mb-3"><label class="form-label">Edition</label><input type="text" name="edit_edition" class="form-control" value="<?= htmlspecialchars($book['edition']) ?>"></div>
                      <div class="mb-3"><label class="form-label">Status</label><input type="text" name="edit_status" class="form-control" value="<?= htmlspecialchars($book['status']) ?>"></div>
                      <div class="mb-3"><label class="form-label">Quantity</label><input type="number" name="edit_quantity" class="form-control" value="<?= htmlspecialchars($book['quantity']) ?>"></div>
                      <div class="mb-3"><label class="form-label">Department</label><input type="text" name="edit_department" class="form-control" value="<?= htmlspecialchars($book['department']) ?>"></div>
                    </div>
                    <div class="modal-footer">
                      <button type="submit" name="edit_book" class="btn btn-primary">Save Changes</button>
                      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    </div>
                  </form>
                </div>
              </div>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>

    <!-- Delete Books -->
    <div class="tab-pane fade" id="delete">
      <?php if ($delete_message): ?><div class="alert alert-info mt-3"><?= $delete_message ?></div><?php endif; ?>
      <table class="table table-striped mt-3">
        <thead>
          <tr><th>ID</th><th>Title</th><th>Author</th><th>Edition</th><th>Status</th><th>Quantity</th><th>Department</th><th>Delete</th></tr>
        </thead>
        <tbody>
        <?php
        $books_result_delete = mysqli_query($db, "SELECT * FROM books ORDER BY id ASC");
        while ($book = mysqli_fetch_assoc($books_result_delete)): ?>
          <tr>
            <td><?= $book['id'] ?></td>
            <td><?= htmlspecialchars($book['title']) ?></td>
            <td><?= htmlspecialchars($book['author']) ?></td>
            <td><?= htmlspecialchars($book['edition']) ?></td>
            <td><?= htmlspecialchars($book['status']) ?></td>
            <td><?= htmlspecialchars($book['quantity']) ?></td>
            <td><?= htmlspecialchars($book['department']) ?></td>
            <td>
              <a href="?delete_id=<?= $book['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this book?');">Delete</a>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
  'use strict';
  const forms = document.querySelectorAll('.needs-validation');
  forms.forEach(form => {
    form.addEventListener('submit', event => {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      }
      form.classList.add('was-validated');
    }, false);
  });
})();
</script>
</body>
</html>
