<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Student Login | Modern Form</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .login-container {
            background: white;
            padding: 2rem 3rem;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
            width: 100%;
            max-width: 400px;
        }
        h2 {
            text-align: center;
            margin-bottom: 1.5rem;
            color: #333;
        }
        .form-group {
            margin-bottom: 1.25rem;
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #444;
        }
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1.5px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }
        input[type="text"]:focus,
        input[type="password"]:focus {
            border-color: #2575fc;
            outline: none;
        }
        .error-message {
            background-color: #ffdddd;
            color: #d8000c;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-weight: 600;
            text-align: center;
        }
        button {
            width: 100%;
            padding: 0.85rem;
            background-color: #2575fc;
            border: none;
            border-radius: 8px;
            color: white;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        button:hover {
            background-color: #1a52d1;
        }
        .footer-text {
            margin-top: 1rem;
            text-align: center;
            color: #666;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div style="text-align: center; margin-bottom: 20px;">
        <img src="booker library1.png" alt="Booker Library Logo" style="height: 80px;" />
        </div>
        <h2>Student Login</h2>
        <?php
            session_start();
            if (isset($_SESSION['error'])) {
                echo '<div class="error-message">' . htmlspecialchars($_SESSION['error']) . '</div>';
                unset($_SESSION['error']);
            }
        ?>
        <form action="student_login_process.php" method="POST" novalidate>
            <div class="form-group">
                <label for="registration_no">Registration Number</label>
                <input type="text" id="registration_no" name="registration_no" required placeholder="Enter your registration number" autofocus />
            </div>
            <div class="form-group password-container" style="position: relative;">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Enter your password" />
                <span id="togglePassword" style="position: absolute; top: 38px; right: 12px; cursor: pointer; user-select: none; font-size: 1.2rem; color: #444;">&#128065;</span>
            </div>
            <button type="submit">Login</button>
        </form>
        <button id="homeButton" style="margin-top: 1rem; width: 48%; padding: 0.85rem; background-color: #28a745; border: none; border-radius: 8px; color: white; font-size: 1.1rem; font-weight: 700; cursor: pointer; transition: background-color 0.3s ease; float: left;">
            Home
        </button>
        <button id="signupButton" style="margin-top: 1rem; width: 48%; padding: 0.85rem; background-color: #007bff; border: none; border-radius: 8px; color: white; font-size: 1.1rem; font-weight: 700; cursor: pointer; transition: background-color 0.3s ease; float: right;">
            Sign Up
        </button>
        <div style="clear: both;"></div>
        <div class="footer-text">
            &copy; <?php echo date("Y"); ?> Student Portal
        </div>
    </div>
    <script>
        const homeButton = document.getElementById('homeButton');
        homeButton.addEventListener('click', function () {
            window.location.href = 'http://localhost:8000/index.php';
        });

        const signupButton = document.getElementById('signupButton');
        signupButton.addEventListener('click', function () {
            window.location.href = 'registration.php';
        });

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
