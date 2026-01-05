<?php
// register.php
// User registration with email verification

session_start();
include "connection.php";

// Include PHPMailer classes
require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$success_message = "";
$error_message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $registration_no = trim($_POST['registration_no'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$name || !$email || !$password || !$registration_no) {
        $error_message = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } else {
        // Check if student exists with matching email and registration_no
        $student_check_stmt = $db->prepare("SELECT id FROM students WHERE email = ? AND registration_no = ?");
        $student_check_stmt->bind_param("ss", $email, $registration_no);
        $student_check_stmt->execute();
        $student_check_stmt->store_result();
        if ($student_check_stmt->num_rows === 0) {
            $error_message = "You must be registered as a student with the correct admission number before creating an account.";
        } else {
            // Check if email already exists in users table
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $error_message = "Email already registered.";
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $created_at = date('Y-m-d H:i:s');
                $is_verified = 1; // Set verified to true immediately

                $insert_stmt = $db->prepare("INSERT INTO users (name, email, password, is_verified, created_at) VALUES (?, ?, ?, ?, ?)");
                $insert_stmt->bind_param("sssds", $name, $email, $password_hash, $is_verified, $created_at);

                if ($insert_stmt->execute()) {
                    $success_message = "Registration successful! You can now <a href='login.php'>login</a>.";
                    header("Location: student_login.php");
                    exit();
                } else {
                    $error_message = "Error during registration. Please try again.";
                }
                $insert_stmt->close();
            }
            $stmt->close();
        }
        $student_check_stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Register | Booker Library</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f4f9;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
        }
        h2 {
            margin-bottom: 20px;
            text-align: center;
        }
        .error-message {
            color: #dc3545;
            margin-bottom: 15px;
            text-align: center;
        }
        .success-message {
            color: #28a745;
            margin-bottom: 15px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Create an Account</h2>
        <?php if ($error_message): ?>
            <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        <?php if ($success_message): ?>
            <div class="success-message"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <form method="post" action="register.php">
            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" class="form-control" id="name" name="name" required />
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" class="form-control" id="email" name="email" required />
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" class="form-control" id="password" name="password" required />
            </div>
            <button type="submit" class="btn btn-primary btn-block">Sign Up</button>
        </form>
        <p class="mt-3 text-center">
            Already have an account? <a href="login.php">Login here</a>.
        </p>
    </div>
</body>
</html>
