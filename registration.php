<?php
session_start();
include 'connection.php';
include 'phpmailer_setup.php';

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $registration_no = trim($_POST['registration_no'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate inputs
    if (empty($registration_no) || empty($first_name) || empty($last_name) || 
        empty($email) || empty($password) || empty($confirm_password)) {
        $error_message = "All fields except phone are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $error_message = "Password must be at least 8 characters long.";
    } else {
        // Start transaction
        $db->begin_transaction();

        try {
            // 1. Verify student exists in admin-maintained students table
            $student_check = $db->prepare("SELECT registration_no FROM students WHERE registration_no = ?");
            if (!$student_check) {
                throw new Exception("Database error: " . $db->error);
            }
            
            $student_check->bind_param("s", $registration_no);
            $student_check->execute();
            $student_check->store_result();
            
            if ($student_check->num_rows == 0) {
                throw new Exception("Registration number not found in official records. Please contact administration.");
            }
            $student_check->close();

            // 2. Check if account already exists in users table
            $user_check = $db->prepare("SELECT registration_no FROM users WHERE registration_no = ? OR email = ?");
            if (!$user_check) {
                throw new Exception("Database error: " . $db->error);
            }
            
            $user_check->bind_param("ss", $registration_no, $email);
            $user_check->execute();
            $user_check->store_result();
            
            if ($user_check->num_rows > 0) {
                throw new Exception("An account already exists with this registration number or email.");
            }
            $user_check->close();

            // 3. Save password as plain text (insecure)
            $user_stmt = $db->prepare("INSERT INTO users 
                                     (first_name, last_name, registration_no, email, phone, password) 
                                     VALUES (?, ?, ?, ?, ?, ?)");
            if (!$user_stmt) {
                throw new Exception("Database error: " . $db->error);
            }
            
            $user_stmt->bind_param("ssssss", $first_name, $last_name, $registration_no, $email, $phone, $password);
            
            if (!$user_stmt->execute()) {
                throw new Exception("Account creation failed: " . $user_stmt->error);
            }
            $user_stmt->close();

            // Commit transaction
            $db->commit();

            // Send registration confirmation email
            $subject = "Registration Successful - Booker Library";
            $body = "Dear $first_name $last_name,\n\nYour registration at Booker Library was successful. You can now log in using your email and password.\n\nThank you for joining us!\n\nBest regards,\nBooker Library Team";
            $mail_result = sendEmail($email, $subject, $body);

            if ($mail_result === true) {
                $success_message = "Registration successful! A confirmation email has been sent. You can now <a href='student_login.php'>login</a>.";
            } else {
                $success_message = "Registration successful! However, the confirmation email could not be sent.";
            }

        } catch (Exception $e) {
            $db->rollback();
            $error_message = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Student Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        .container {
            max-width: 600px;
            margin-top: 50px;
            background: white;
            padding: 2rem 3rem;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
        }
        .form-group {
            margin-bottom: 20px;
        }
        .required-field::after {
            content: "*";
            color: red;
            margin-left: 4px;
        }
        .btn-home {
            margin-top: 1rem;
            width: 100%;
            padding: 0.85rem;
            background-color: #28a745;
            border: none;
            border-radius: 8px;
            color: white;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .btn-home:hover {
            background-color: #1e7e34;
        }
    </style>
</head>
<body>
    <div class="container">
        <div style="text-align: center; margin-bottom: 20px;">
            <img src="booker library1.png" alt="Booker Library Logo" style="height: 80px;" />
        </div>
        <h2 class="text-center mb-4">Student Registration</h2>

        <?php if ($error_message): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <form method="POST" action="registration.php" novalidate>
            <div class="form-group">
                <label for="registration_no" class="required-field">Registration Number</label>
                <input type="text" class="form-control" id="registration_no" name="registration_no" required />
                <small class="form-text text-muted">Must match your official registration number</small>
            </div>

            <div class="form-group">
                <label for="first_name" class="required-field">First Name</label>
                <input type="text" class="form-control" id="first_name" name="first_name" required />
            </div>

            <div class="form-group">
                <label for="last_name" class="required-field">Last Name</label>
                <input type="text" class="form-control" id="last_name" name="last_name" required />
            </div>

            <div class="form-group">
                <label for="email" class="required-field">Email</label>
                <input type="email" class="form-control" id="email" name="email" required />
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" class="form-control" id="phone" name="phone" />
            </div>

            <div class="form-group" style="position: relative;">
                <label for="password" class="required-field">Password</label>
                <input type="password" class="form-control" id="password" name="password" required />
                <span id="togglePassword" style="position: absolute; right: 12px; top: 38px; cursor: pointer; user-select: none;">&#128065;</span>
                <small class="form-text text-muted">Minimum 8 characters</small>
            </div>

            <div class="form-group" style="position: relative;">
                <label for="confirm_password" class="required-field">Confirm Password</label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required />
                <span id="toggleConfirmPassword" style="position: absolute; right: 12px; top: 38px; cursor: pointer; user-select: none;">&#128065;</span>
            </div>

            <button type="submit" class="btn btn-primary w-100">Register</button>
        </form>

        <button id="homeButton" class="btn-home">Home</button>

        <div class="text-center mt-3">
            <p>Already have an account? <a href="student_login.php">Login here</a></p>
            <p>Not in our system? <a href="contact.php">Contact administration</a></p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const homeButton = document.getElementById('homeButton');
        homeButton.addEventListener('click', () => {
            window.location.href = 'http://localhost:8000/index.php';
        });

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
