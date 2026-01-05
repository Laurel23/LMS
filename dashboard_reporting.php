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
  <title>Dashboard & Reporting | Booker Library</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body>
<div class="container mt-5">
  <h1>Dashboard & Reporting</h1>
  <p>This is a placeholder page for dashboard and reporting features. Implement analytics and reports here.</p>
  <a href="staff_index.php" class="btn btn-primary">Back to Dashboard</a>
</div>
</body>
</html>
