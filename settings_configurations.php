<?php
include 'staff_session_check.php';
include 'connection.php';

/* Removed debug code for columns and auto-alter table */

// Add columns site_name and library_hours to system_settings table if not exist
$columns_result = mysqli_query($db, "SHOW COLUMNS FROM system_settings");
$columns = [];
if ($columns_result) {
    while ($col = mysqli_fetch_assoc($columns_result)) {
        $columns[] = $col['Field'];
    }
}
if (!in_array('site_name', $columns)) {
    mysqli_query($db, "ALTER TABLE system_settings ADD COLUMN site_name VARCHAR(255) NOT NULL DEFAULT 'Booker Library'");
}
if (!in_array('library_hours', $columns)) {
    mysqli_query($db, "ALTER TABLE system_settings ADD COLUMN library_hours VARCHAR(255) NOT NULL DEFAULT '9 AM - 6 PM'");
}

if (!function_exists('get_system_settings')) {
    // Function to fetch system settings
    function get_system_settings($db) {
        $settings = [
            'site_name' => 'Booker Library',
            'library_hours' => '9 AM - 6 PM',
            'max_borrow_days' => 7,
            'fine_per_day' => 100.00,
            'max_reservations' => 3
        ];
        $result = mysqli_query($db, "SELECT site_name, library_hours, max_borrow_days, fine_per_day, max_reservations FROM system_settings WHERE id=1");
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            $settings['site_name'] = $row['site_name'];
            $settings['library_hours'] = $row['library_hours'];
            $settings['max_borrow_days'] = intval($row['max_borrow_days']);
            $settings['fine_per_day'] = floatval($row['fine_per_day']);
            $settings['max_reservations'] = intval($row['max_reservations']);
        }
        return $settings;
    }
}

// Handle system settings update
$system_message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_system_settings'])) {
    // Use posted values from form to update settings (allow editing)
    $site_name = mysqli_real_escape_string($db, $_POST['site_name']);
    $library_hours = mysqli_real_escape_string($db, $_POST['library_hours']);
    $max_borrow_days = intval($_POST['max_borrow_days']);
    $fine_per_day = floatval($_POST['fine_per_day']);
    $max_reservations = intval($_POST['max_reservations']);

    $update_sql = "UPDATE system_settings SET site_name=?, library_hours=?, max_borrow_days=?, fine_per_day=?, max_reservations=? WHERE id=1";
    $stmt = $db->prepare($update_sql);
    $stmt->bind_param("ssidi", $site_name, $library_hours, $max_borrow_days, $fine_per_day, $max_reservations);
    
    if ($stmt->execute()) {
        $system_message = "System settings updated successfully.";
    } else {
        $system_message = "Error updating system settings: " . $db->error;
    }
    $stmt->close();
}

// Handle staff account actions: add, edit, delete
$staff_message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_staff'])) {
    $first_name = mysqli_real_escape_string($db, $_POST['first_name']);
    $last_name = mysqli_real_escape_string($db, $_POST['last_name']);
    $email = mysqli_real_escape_string($db, $_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = mysqli_real_escape_string($db, $_POST['role']);

    // First ensure the role column exists
    $check_column = mysqli_query($db, "SHOW COLUMNS FROM staff_users LIKE 'role'");
    if (mysqli_num_rows($check_column) == 0) {
        mysqli_query($db, "ALTER TABLE staff_users ADD COLUMN role VARCHAR(50) DEFAULT 'librarian'");
    }

    $insert_sql = "INSERT INTO staff_users (first_name, last_name, email, password, role) VALUES (?, ?, ?, ?, ?)";
    $stmt = $db->prepare($insert_sql);
    $stmt->bind_param("sssss", $first_name, $last_name, $email, $password, $role);
    
    if ($stmt->execute()) {
        $staff_message = "Staff account added successfully.";
    } else {
        $staff_message = "Error adding staff account: " . $db->error;
    }
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_staff'])) {
    $staff_id = intval($_POST['staff_id']);
    $first_name = mysqli_real_escape_string($db, $_POST['edit_first_name']);
    $last_name = mysqli_real_escape_string($db, $_POST['edit_last_name']);
    $email = mysqli_real_escape_string($db, $_POST['edit_email']);
    $role = mysqli_real_escape_string($db, $_POST['edit_role']);
    
    $update_sql = "UPDATE staff_users SET first_name=?, last_name=?, email=?, role=?";
    $params = array($first_name, $last_name, $email, $role);
    $types = "ssss";
    
    if (!empty($_POST['edit_password'])) {
        $password = password_hash($_POST['edit_password'], PASSWORD_DEFAULT);
        $update_sql .= ", password=?";
        $params[] = $password;
        $types .= "s";
    }
    
    $update_sql .= " WHERE id=?";
    $params[] = $staff_id;
    $types .= "i";
    
    $stmt = $db->prepare($update_sql);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        $staff_message = "Staff account updated successfully.";
    } else {
        $staff_message = "Error updating staff account: " . $db->error;
    }
    $stmt->close();
}

if (isset($_GET['delete_staff'])) {
    $delete_id = intval($_GET['delete_staff']);
    $delete_sql = "DELETE FROM staff_users WHERE id = ?";
    $stmt = $db->prepare($delete_sql);
    $stmt->bind_param("i", $delete_id);
    
    if ($stmt->execute()) {
        $staff_message = "Staff account deleted successfully.";
    } else {
        $staff_message = "Error deleting staff account: " . $db->error;
    }
    $stmt->close();
}

// Create system_settings table if not exists
$create_system_settings_sql = "
CREATE TABLE IF NOT EXISTS system_settings (
    id INT PRIMARY KEY,
    max_borrow_days INT NOT NULL DEFAULT 7,
    fine_per_day DECIMAL(10,2) NOT NULL DEFAULT 100.00,
    max_reservations INT NOT NULL DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

if (!mysqli_query($db, $create_system_settings_sql)) {
    die('Error creating system_settings table: ' . mysqli_error($db));
}

// Insert default system settings if not exists
$check_settings = mysqli_query($db, "SELECT COUNT(*) as count FROM system_settings WHERE id=1");
$row = mysqli_fetch_assoc($check_settings);
if ($row['count'] == 0) {
    mysqli_query($db, "INSERT INTO system_settings (id, max_borrow_days, fine_per_day, max_reservations) VALUES (1, 7, 100.00, 5)");
}

// Fetch current system settings
$settings_result = mysqli_query($db, "SELECT * FROM system_settings WHERE id=1");
$settings = mysqli_fetch_assoc($settings_result);

// Create staff_users table if not exists (with role column)
$create_staff_table_sql = "
CREATE TABLE IF NOT EXISTS staff_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'librarian',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

if (!mysqli_query($db, $create_staff_table_sql)) {
    die('Error creating staff_users table: ' . mysqli_error($db));
}

// Ensure role column exists (for existing tables)
$check_role_column = mysqli_query($db, "SHOW COLUMNS FROM staff_users LIKE 'role'");
if (mysqli_num_rows($check_role_column) == 0) {
    mysqli_query($db, "ALTER TABLE staff_users ADD COLUMN role VARCHAR(50) DEFAULT 'librarian'");
}

// Fetch all staff accounts
$staff_result = mysqli_query($db, "SELECT * FROM staff_users ORDER BY email ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Settings & Configurations | Booker Library</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      padding-top: 70px;
    }
    .container {
      max-width: 900px;
    }
    .tab-content > .tab-pane {
      padding-top: 20px;
    }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">Settings & Configurations</a>
    <a href="staff_index.php" class="btn btn-outline-light">Back to Dashboard</a>
  </div>
</nav>
<div class="container mt-4">
  <?php if ($system_message): ?>
    <div class="alert alert-info"><?php echo $system_message; ?></div>
  <?php endif; ?>
  <?php if ($staff_message): ?>
    <div class="alert alert-info"><?php echo $staff_message; ?></div>
  <?php endif; ?>

  <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
    <li class="nav-item" role="presentation">
      <button class="nav-link active" id="system-settings-tab" data-bs-toggle="tab" data-bs-target="#system-settings" type="button" role="tab" aria-controls="system-settings" aria-selected="true">System Settings</button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link" id="staff-accounts-tab" data-bs-toggle="tab" data-bs-target="#staff-accounts" type="button" role="tab" aria-controls="staff-accounts" aria-selected="false">Manage Staff Accounts</button>
    </li>
  </ul>
  <div class="tab-content" id="settingsTabsContent">
    <div class="tab-pane fade show active" id="system-settings" role="tabpanel" aria-labelledby="system-settings-tab">
      <form method="POST" class="mt-3">
        <div class="mb-3">
          <label for="site_name" class="form-label">Site Name</label>
          <input type="text" class="form-control" id="site_name" name="site_name" value="<?php echo htmlspecialchars($settings['site_name'] ?? ''); ?>" required />
        </div>
        <div class="mb-3">
          <label for="library_hours" class="form-label">Library Hours</label>
          <input type="text" class="form-control" id="library_hours" name="library_hours" value="<?php echo htmlspecialchars($settings['library_hours'] ?? ''); ?>" required />
        </div>
        <div class="mb-3">
          <label for="max_borrow_days" class="form-label">Max Borrow Days</label>
          <input type="number" class="form-control" id="max_borrow_days" name="max_borrow_days" value="<?php echo htmlspecialchars($settings['max_borrow_days'] ?? ''); ?>" min="1" required />
        </div>
        <div class="mb-3">
          <label for="fine_per_day" class="form-label">Fine Per Day (KES)</label>
          <input type="number" step="0.01" class="form-control" id="fine_per_day" name="fine_per_day" value="<?php echo htmlspecialchars($settings['fine_per_day'] ?? ''); ?>" min="0" required />
        </div>
        <div class="mb-3">
          <label for="max_reservations" class="form-label">Max Reservations Per Student</label>
          <input type="number" class="form-control" id="max_reservations" name="max_reservations" value="<?php echo htmlspecialchars($settings['max_reservations'] ?? ''); ?>" min="1" required />
        </div>
        <button type="submit" name="update_system_settings" class="btn btn-primary">Update System Settings</button>
      </form>
    </div>
    <div class="tab-pane fade" id="staff-accounts" role="tabpanel" aria-labelledby="staff-accounts-tab">
      <h4 class="mt-3">Add New Staff Account</h4>
      <form method="POST" class="mb-4">
        <div class="mb-3">
          <label for="first_name" class="form-label">First Name</label>
          <input type="text" class="form-control" id="first_name" name="first_name" required />
        </div>
        <div class="mb-3">
          <label for="last_name" class="form-label">Last Name</label>
          <input type="text" class="form-control" id="last_name" name="last_name" required />
        </div>
        <div class="mb-3">
          <label for="email" class="form-label">Email</label>
          <input type="email" class="form-control" id="email" name="email" required />
        </div>
        <div class="mb-3">
          <label for="password" class="form-label">Password</label>
          <input type="password" class="form-control" id="password" name="password" required />
        </div>
        <div class="mb-3">
          <label for="role" class="form-label">Role</label>
          <select class="form-select" id="role" name="role" required>
            <option value="librarian">Librarian</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <button type="submit" name="add_staff" class="btn btn-success">Add Staff</button>
      </form>

      <h4>Existing Staff Accounts</h4>
      <table class="table table-striped">
        <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($staff = mysqli_fetch_assoc($staff_result)): ?>
            <tr>
              <td><?php echo htmlspecialchars(($staff['first_name'] ?? '') . ' ' . ($staff['last_name'] ?? '')); ?></td>
              <td><?php echo htmlspecialchars($staff['email'] ?? ''); ?></td>
              <td><?php echo htmlspecialchars($staff['role'] ?? 'librarian'); ?></td>
              <td>
                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editStaffModal<?php echo $staff['id']; ?>">Edit</button>
                <a href="settings_configurations.php?delete_staff=<?php echo $staff['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this staff account?');">Delete</a>

                <!-- Edit Staff Modal -->
                <div class="modal fade" id="editStaffModal<?php echo $staff['id']; ?>" tabindex="-1" aria-labelledby="editStaffModalLabel<?php echo $staff['id']; ?>" aria-hidden="true">
                  <div class="modal-dialog">
                    <form method="POST" class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title" id="editStaffModalLabel<?php echo $staff['id']; ?>">Edit Staff Account</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                      </div>
                      <div class="modal-body">
                        <input type="hidden" name="staff_id" value="<?php echo $staff['id']; ?>" />
                        <div class="mb-3">
                          <label for="edit_first_name<?php echo $staff['id']; ?>" class="form-label">First Name</label>
                          <input type="text" class="form-control" id="edit_first_name<?php echo $staff['id']; ?>" name="edit_first_name" value="<?php echo htmlspecialchars($staff['first_name'] ?? ''); ?>" required />
                        </div>
                        <div class="mb-3">
                          <label for="edit_last_name<?php echo $staff['id']; ?>" class="form-label">Last Name</label>
                          <input type="text" class="form-control" id="edit_last_name<?php echo $staff['id']; ?>" name="edit_last_name" value="<?php echo htmlspecialchars($staff['last_name'] ?? ''); ?>" required />
                        </div>
                        <div class="mb-3">
                          <label for="edit_email<?php echo $staff['id']; ?>" class="form-label">Email</label>
                          <input type="email" class="form-control" id="edit_email<?php echo $staff['id']; ?>" name="edit_email" value="<?php echo htmlspecialchars($staff['email'] ?? ''); ?>" required />
                        </div>
                        <div class="mb-3">
                          <label for="edit_password<?php echo $staff['id']; ?>" class="form-label">Password (leave blank to keep current)</label>
                          <input type="password" class="form-control" id="edit_password<?php echo $staff['id']; ?>" name="edit_password" />
                        </div>
                        <div class="mb-3">
                          <label for="edit_role<?php echo $staff['id']; ?>" class="form-label">Role</label>
                          <select class="form-select" id="edit_role<?php echo $staff['id']; ?>" name="edit_role" required>
                            <option value="librarian" <?php echo (($staff['role'] ?? 'librarian') == 'librarian' ? 'selected' : ''); ?>>Librarian</option>
                            <option value="admin" <?php echo (($staff['role'] ?? 'librarian') == 'admin' ? 'selected' : ''); ?>>Admin</option>
                          </select>
                        </div>
                      </div>
                      <div class="modal-footer">
                        <button type="submit" name="edit_staff" class="btn btn-primary">Save changes</button>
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
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
