<?php
session_start();
include "connection.php";

$error_message = "";
$success_message = "";

if (!isset($_SESSION['pending_verification_email'])) {
    header("Location: registration.php");
    exit();
}

$email = $_SESSION['pending_verification_email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['verification_code'] ?? '');

    if (empty($code)) {
        $error_message = "Please enter the verification code.";
    } else {
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND verification_code = ? AND is_verified = 0");
        $stmt->bind_param("ss", $email, $code);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 1) {
            $update_stmt = $db->prepare("UPDATE users SET is_verified = 1, verification_code = NULL WHERE email = ?");
            $update_stmt->bind_param("s", $email);
            if ($update_stmt->execute()) {
                $success_message = "Your account has been verified successfully. You can now <a href='student_login.php'>login</a>.";
                unset($_SESSION['pending_verification_email']);
            } else {
                $error_message = "Error verifying account. Please try again.";
            }
            $update_stmt->close();
        } else {
            $error_message = "Invalid verification code or account already verified.";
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
    <title>Verify Email | Booker Library</title>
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
        <h2>Verify Your Email</h2>
        <?php if ($error_message): ?>
            <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        <?php if ($success_message): ?>
            <div class="success-message"><?php echo $success_message; ?></div>
        <?php else: ?>
            <form method="post" action="verify_email.php" id="verificationForm">
                <label for="verification_code">Enter Verification Code</label>
                <div style="display: flex; justify-content: center; gap: 10px; margin-bottom: 15px;">
                    <input type="text" maxlength="1" class="code-input" required />
                    <input type="text" maxlength="1" class="code-input" required />
                    <input type="text" maxlength="1" class="code-input" required />
                    <input type="text" maxlength="1" class="code-input" required />
                    <input type="text" maxlength="1" class="code-input" required />
                    <input type="text" maxlength="1" class="code-input" required />
                </div>
                <input type="hidden" name="verification_code" id="verification_code" />
                <button type="submit" class="btn btn-primary btn-block">Verify</button>
            </form>
            <script>
                const inputs = document.querySelectorAll('.code-input');
                inputs.forEach((input, index) => {
                    input.style.width = '40px';
                    input.style.height = '40px';
                    input.style.textAlign = 'center';
                    input.style.fontSize = '24px';
                    input.style.backgroundColor = 'black';
                    input.style.color = 'white';
                    input.style.border = 'none';
                    input.style.borderRadius = '6px';
                    input.style.outline = 'none';
                    input.addEventListener('input', () => {
                        if (input.value.length === 1 && index < inputs.length - 1) {
                            inputs[index + 1].focus();
                        }
                        updateHiddenInput();
                    });
                    input.addEventListener('keydown', (e) => {
                        if (e.key === 'Backspace' && input.value === '' && index > 0) {
                            inputs[index - 1].focus();
                        }
                    });
                });
                function updateHiddenInput() {
                    let code = '';
                    inputs.forEach(input => {
                        code += input.value;
                    });
                    document.getElementById('verification_code').value = code;
                }
                document.getElementById('verificationForm').addEventListener('submit', (e) => {
                    if (document.getElementById('verification_code').value.length !== 6) {
                        e.preventDefault();
                        alert('Please enter the 6-digit verification code.');
                    }
                });
                inputs[0].focus();
            </script>
        <?php endif; ?>
    </div>
</body>
</html>
