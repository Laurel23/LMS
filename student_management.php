<?php
include 'staff_session_check.php';
include 'connection.php';

// Create students table if not exists (with your specified fields)
$create_students_table_sql = "
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    registration_no VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

if (!mysqli_query($db, $create_students_table_sql)) {
    die('Error creating students table: ' . mysqli_error($db));
}

// Handle Add New Student form submission
$add_message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    $first_name = mysqli_real_escape_string($db, $_POST['first_name']);
    $last_name = mysqli_real_escape_string($db, $_POST['last_name']);
    $registration_no = mysqli_real_escape_string($db, $_POST['registration_no']);
    $email = mysqli_real_escape_string($db, $_POST['email']);
    $phone = mysqli_real_escape_string($db, $_POST['phone']);

    // Check if registration_no already exists
    $check_sql = "SELECT id FROM students WHERE registration_no = '$registration_no' LIMIT 1";
    $check_result = mysqli_query($db, $check_sql);
    if ($check_result && mysqli_num_rows($check_result) > 0) {
        $add_message = "Error: A student with this registration number already exists.";
    } else {
        $insert_sql = "INSERT INTO students (first_name, last_name, registration_no, email, phone) 
                      VALUES ('$first_name', '$last_name', '$registration_no', '$email', '$phone')";
        if (mysqli_query($db, $insert_sql)) {
            $add_message = "Student added successfully.";
        } else {
            $add_message = "Error adding student: " . mysqli_error($db);
        }
    }
}

// Handle Edit Student form submission
$edit_message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_student'])) {
    $edit_id = intval($_POST['edit_id']);
    $first_name = mysqli_real_escape_string($db, $_POST['edit_first_name']);
    $last_name = mysqli_real_escape_string($db, $_POST['edit_last_name']);
    $registration_no = mysqli_real_escape_string($db, $_POST['edit_registration_no']);
    $email = mysqli_real_escape_string($db, $_POST['edit_email']);
    $phone = mysqli_real_escape_string($db, $_POST['edit_phone']);

    // Check if registration_no already exists for another student
    $check_sql = "SELECT id FROM students WHERE registration_no = '$registration_no' AND id != $edit_id LIMIT 1";
    $check_result = mysqli_query($db, $check_sql);
    if ($check_result && mysqli_num_rows($check_result) > 0) {
        $edit_message = "Error: Another student with this registration number already exists.";
    } else {
        $update_sql = "UPDATE students SET 
                      first_name='$first_name', 
                      last_name='$last_name', 
                      registration_no='$registration_no', 
                      email='$email', 
                      phone='$phone' 
                      WHERE id=$edit_id";
        if (mysqli_query($db, $update_sql)) {
            $edit_message = "Student updated successfully.";
        } else {
            $edit_message = "Error updating student: " . mysqli_error($db);
        }
    }
}

// Handle Delete Student action
$delete_message = "";
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $delete_sql = "DELETE FROM students WHERE id = $delete_id";
    if (mysqli_query($db, $delete_sql)) {
        $delete_message = "Student deleted successfully.";
    } else {
        $delete_message = "Error deleting student: " . mysqli_error($db);
    }
}

// Fetch all students for view/edit and delete tabs
$students_result = mysqli_query($db, "SELECT * FROM students ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Student Management | Booker Library</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      padding-top: 70px;
    }
    .container {
      max-width: 960px;
    }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">Student Management</a>
    <a href="staff_index.php" class="btn btn-outline-light">Back to Dashboard</a>
  </div>
</nav>
<div class="container mt-4">
  <ul class="nav nav-tabs" id="studentManagementTabs" role="tablist">
    <li class="nav-item" role="presentation">
      <button class="nav-link active" id="add-tab" data-bs-toggle="tab" data-bs-target="#add" type="button" role="tab" aria-controls="add" aria-selected="true">Add New Student</button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link" id="view-tab" data-bs-toggle="tab" data-bs-target="#view" type="button" role="tab" aria-controls="view" aria-selected="false">View/Edit Students</button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link" id="delete-tab" data-bs-toggle="tab" data-bs-target="#delete" type="button" role="tab" aria-controls="delete" aria-selected="false">Delete Students</button>
    </li>
  </ul>
  <div class="tab-content" id="studentManagementTabsContent">
    <div class="tab-pane fade show active" id="add" role="tabpanel" aria-labelledby="add-tab">
      <form method="POST" class="mt-3">
        <?php if ($add_message): ?>
          <div class="alert alert-info"><?php echo $add_message; ?></div>
        <?php endif; ?>
        <div class="mb-3">
          <label for="first_name" class="form-label">First Name</label>
          <input type="text" class="form-control" id="first_name" name="first_name" required />
        </div>
        <div class="mb-3">
          <label for="last_name" class="form-label">Last Name</label>
          <input type="text" class="form-control" id="last_name" name="last_name" required />
        </div>
        <div class="mb-3">
          <label for="registration_no" class="form-label">Registration No</label>
          <input type="text" class="form-control" id="registration_no" name="registration_no" required />
        </div>
        <div class="mb-3">
          <label for="email" class="form-label">Email</label>
          <input type="email" class="form-control" id="email" name="email" required />
        </div>
        <div class="mb-3">
          <label for="phone" class="form-label">Phone</label>
          <input type="text" class="form-control" id="phone" name="phone" />
        </div>
        <button type="submit" name="add_student" class="btn btn-primary">Add Student</button>
      </form>
    </div>
    <div class="tab-pane fade" id="view" role="tabpanel" aria-labelledby="view-tab">
      <?php if ($edit_message): ?>
        <div class="alert alert-info mt-3"><?php echo $edit_message; ?></div>
      <?php endif; ?>
      <table class="table table-striped mt-3">
        <thead>
          <tr>
            <th>ID</th>
            <th>First Name</th>
            <th>Last Name</th>
            <th>Registration No</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Edit</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($student = mysqli_fetch_assoc($students_result)): ?>
            <tr>
              <td><?php echo $student['id']; ?></td>
              <td><?php echo htmlspecialchars($student['first_name'] ?? ''); ?></td>
              <td><?php echo htmlspecialchars($student['last_name'] ?? ''); ?></td>
              <td><?php echo htmlspecialchars($student['registration_no'] ?? ''); ?></td>
              <td><?php echo htmlspecialchars($student['email'] ?? ''); ?></td>
              <td><?php echo htmlspecialchars($student['phone'] ?? ''); ?></td>
              <td>
                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $student['id']; ?>">Edit</button>
                <!-- Edit Modal -->
                <div class="modal fade" id="editModal<?php echo $student['id']; ?>" tabindex="-1" aria-labelledby="editModalLabel<?php echo $student['id']; ?>" aria-hidden="true">
                  <div class="modal-dialog">
                    <form method="POST" class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel<?php echo $student['id']; ?>">Edit Student</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                      </div>
                      <div class="modal-body">
                        <input type="hidden" name="edit_id" value="<?php echo $student['id']; ?>" />
                        <div class="mb-3">
                          <label for="edit_first_name<?php echo $student['id']; ?>" class="form-label">First Name</label>
                          <input type="text" class="form-control" id="edit_first_name<?php echo $student['id']; ?>" name="edit_first_name" value="<?php echo htmlspecialchars($student['first_name'] ?? ''); ?>" required />
                        </div>
                        <div class="mb-3">
                          <label for="edit_last_name<?php echo $student['id']; ?>" class="form-label">Last Name</label>
                          <input type="text" class="form-control" id="edit_last_name<?php echo $student['id']; ?>" name="edit_last_name" value="<?php echo htmlspecialchars($student['last_name'] ?? ''); ?>" required />
                        </div>
                        <div class="mb-3">
                          <label for="edit_registration_no<?php echo $student['id']; ?>" class="form-label">Registration No</label>
                          <input type="text" class="form-control" id="edit_registration_no<?php echo $student['id']; ?>" name="edit_registration_no" value="<?php echo htmlspecialchars($student['registration_no'] ?? ''); ?>" required />
                        </div>
                        <div class="mb-3">
                          <label for="edit_email<?php echo $student['id']; ?>" class="form-label">Email</label>
                          <input type="email" class="form-control" id="edit_email<?php echo $student['id']; ?>" name="edit_email" value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>" required />
                        </div>
                        <div class="mb-3">
                          <label for="edit_phone<?php echo $student['id']; ?>" class="form-label">Phone</label>
                          <input type="text" class="form-control" id="edit_phone<?php echo $student['id']; ?>" name="edit_phone" value="<?php echo htmlspecialchars($student['phone'] ?? ''); ?>" />
                        </div>
                      </div>
                      <div class="modal-footer">
                        <button type="submit" name="edit_student" class="btn btn-primary">Save changes</button>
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
    <div class="tab-pane fade" id="delete" role="tabpanel" aria-labelledby="delete-tab">
      <?php if ($delete_message): ?>
        <div class="alert alert-info mt-3"><?php echo $delete_message; ?></div>
      <?php endif; ?>
      <table class="table table-striped mt-3">
        <thead>
          <tr>
            <th>ID</th>
            <th>First Name</th>
            <th>Last Name</th>
            <th>Registration No</th>
            <th>Email</th>
            <th>Delete</th>
          </tr>
        </thead>
        <tbody>
          <?php
          // Re-fetch students for delete tab to reflect any changes
          $students_result_delete = mysqli_query($db, "SELECT * FROM students ORDER BY id ASC");
          while ($student = mysqli_fetch_assoc($students_result_delete)):
          ?>
            <tr>
              <td><?php echo $student['id']; ?></td>
              <td><?php echo htmlspecialchars($student['first_name'] ?? ''); ?></td>
              <td><?php echo htmlspecialchars($student['last_name'] ?? ''); ?></td>
              <td><?php echo htmlspecialchars($student['registration_no'] ?? ''); ?></td>
              <td><?php echo htmlspecialchars($student['email'] ?? ''); ?></td>
              <td>
                <a href="student_management.php?delete_id=<?php echo $student['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this student?');">Delete</a>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
