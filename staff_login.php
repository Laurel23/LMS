<?php
session_start();
include 'connection.php';

if (isset($_SESSION['staff'])) {
    header("Location: staff_index.php");
    exit();
}

$error_message = '';

$redirect_url = isset($_GET['redirect']) ? $_GET['redirect'] : 'staff_index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $redirect_url = $_POST['redirect'] ?? 'staff_index.php';

    if (!$email || !$password) {
        $error_message = "Please enter both email and password.";
    } else {
        // Changed from password_hash to password to match registration
        $stmt = $db->prepare("SELECT password FROM staff_users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 1) {
            $stmt->bind_result($db_password);  // Changed variable name for clarity
            $stmt->fetch();
            // Compare plain text passwords directly (insecure)
            if (trim($password) === trim($db_password)) {
                $_SESSION['staff'] = $email;

                // Fetch staff user id
                $stmt_id = $db->prepare("SELECT id FROM staff_users WHERE email = ?");
                $stmt_id->bind_param("s", $email);
                $stmt_id->execute();
                $stmt_id->bind_result($staff_id);
                $stmt_id->fetch();
                $stmt_id->close();

                // Set staff_id in session for reply_contact.php
                $_SESSION['staff_id'] = $staff_id;

                // Insert or update active_sessions for staff
                if ($staff_id) {
                    $stmt_active = $db->prepare("INSERT INTO active_sessions (user_id, user_type, last_activity) VALUES (?, 'staff', NOW()) ON DUPLICATE KEY UPDATE last_activity = NOW()");
                    $stmt_active->bind_param("i", $staff_id);
                    $stmt_active->execute();
                    $stmt_active->close();
                }

                header("Location: " . $redirect_url);
                exit();
            } else {
                $error_message = "Invalid email or password.";
            }
        } else {
            $error_message = "Invalid email or password.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Staff Login | Booker Library</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    .password-container {
      position: relative;
    }
    #togglePassword {
      position: absolute;
      top: 38px;
      right: 12px;
      cursor: pointer;
      user-select: none;
      font-size: 1.2rem;
      color: #444;
    }
  </style>
</head>
<body class="bg-light">

<div class="container mt-5" style="max-width: 400px;">
  <div style="text-align: center; margin-bottom: 20px;">
    <img src="booker library1.png" alt="Booker Library Logo" style="height: 80px;" />
  </div>
  <h2 class="mb-4 text-center">Staff Portal - Login</h2>
  <?php if ($error_message): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>
  <form method="POST" action="staff_login.php<?php echo isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : ''; ?>">
    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect_url); ?>" />
    <div class="mb-3">
      <label for="email" class="form-label">Email</label>
      <input type="email" class="form-control" id="email" name="email" required autofocus />
    </div>
    <div class="mb-3 password-container" style="position: relative;">
      <label for="password" class="form-label">Password</label>
      <input type="password" class="form-control" id="password" name="password" required />
      <span id="togglePassword">&#128065;</span>
    </div>
    <button type="submit" class="btn btn-primary w-100">Login</button>
    <p class="mt-3 text-center">
      Don't have an account? <a href="staff_register.php">Sign up here</a>.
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
  // Toggle icon (eye open/closed)
  this.textContent = type === 'password' ? '\u{1F441}' : '\u{1F576}';
});
</script>

</body>
</html>
