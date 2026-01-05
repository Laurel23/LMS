<?php
session_start();
include 'connection.php';

if (isset($_SESSION['staff'])) {
    header("Location: staff_index.html");
    exit();
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!$first_name || !$last_name || !$email || !$phone || !$password || !$confirm_password) {
        $error_message = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } else {
        // Check if email exists in staff table
        $check_staff_stmt = $db->prepare("SELECT email FROM staff WHERE email = ?");
        $check_staff_stmt->bind_param("s", $email);
        $check_staff_stmt->execute();
        $check_staff_stmt->store_result();
        if ($check_staff_stmt->num_rows === 0) {
            $error_message = "Email not found in staff records. Registration not allowed.";
            $check_staff_stmt->close();
        } else {
            $check_staff_stmt->close();
            // Check if email already exists in staff_users table
            $stmt = $db->prepare("SELECT email FROM staff_users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $error_message = "Email already registered.";
            } else {
                // Save password as plain text (insecure)
                $insert_stmt = $db->prepare("INSERT INTO staff_users (first_name, last_name, email, phone, password) VALUES (?, ?, ?, ?, ?)");
                $insert_stmt->bind_param("sssss", $first_name, $last_name, $email, $phone, $password);

                if ($insert_stmt->execute()) {
                    $success_message = "Registration successful! You can now <a href='staff_login.php'>login</a>.";
                } else {
                    $error_message = "Error during registration. Please try again.";
                }
                $insert_stmt->close();
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Staff Registration | Booker Library</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">

<div class="container mt-5" style="max-width: 500px;">
  <div style="text-align: center; margin-bottom: 20px;">
    <img src="booker library1.png" alt="Booker Library Logo" style="height: 80px;" />
  </div>
  <h2 class="mb-4 text-center">Staff Portal - Registration</h2>
  <?php if ($error_message): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
  <?php elseif ($success_message): ?>
    <div class="alert alert-success"><?php echo $success_message; ?></div>
  <?php endif; ?>
  <form method="POST" action="staff_register.php">
    <div class="mb-3">
      <label for="first_name" class="form-label">First Name</label>
      <input type="text" class="form-control" id="first_name" name="first_name" required autofocus />
    </div>
    <div class="mb-3">
      <label for="last_name" class="form-label">Last Name</label>
      <input type="text" class="form-control" id="last_name" name="last_name" required />
    </div>
    <div class="mb-3">
      <label for="email" class="form-label">Email Address</label>
      <input type="email" class="form-control" id="email" name="email" required />
    </div>
    <div class="mb-3">
      <label for="phone" class="form-label">Phone Number</label>
      <input type="tel" class="form-control" id="phone" name="phone" required />
    </div>
    <div class="mb-3" style="position: relative;">
      <label for="password" class="form-label">Password</label>
      <input type="password" class="form-control" id="password" name="password" required />
      <span id="togglePassword" style="position: absolute; right: 12px; top: 38px; cursor: pointer; user-select: none;">&#128065;</span>
    </div>
    <div class="mb-3" style="position: relative;">
      <label for="confirm_password" class="form-label">Confirm Password</label>
      <input type="password" class="form-control" id="confirm_password" name="confirm_password" required />
      <span id="toggleConfirmPassword" style="position: absolute; right: 12px; top: 38px; cursor: pointer; user-select: none;">&#128065;</span>
    </div>
    <button type="submit" class="btn btn-primary w-100">Register</button>
    <p class="mt-3 text-center">
      Already have an account? <a href="staff_login.php">Login here</a>.
    </p>
  </form>
  <div class="mt-3 text-center">
    <a href="index.php" class="btn btn-secondary">Go Back to Home</a>
  </div>
</div>

<script>
const togglePassword = document.getElementById('togglePassword');
const passwordInput = document.getElementById('password');
togglePassword.addEventListener('click', function () {
  const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
  passwordInput.setAttribute('type', type);
  this.textContent = type === 'password' ? '\u{1F441}' : '\u{1F576}';
});

const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
const confirmPasswordInput = document.getElementById('confirm_password');
toggleConfirmPassword.addEventListener('click', function () {
  const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
  confirmPasswordInput.setAttribute('type', type);
  this.textContent = type === 'password' ? '\u{1F441}' : '\u{1F576}';
});
</script>

</body>
</html>
