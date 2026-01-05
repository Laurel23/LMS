<?php
// stats.php - World-class stats page for library system

// Include database connection
include 'connection.php';

// Initialize variables for stats
$totalBooks = 0;
$activeUsers = 0;
$totalStudents = 0;
$borrowedBooks = 0;
$overdueReturns = 0;
$newBookings = 0;

// Query total books
$result = mysqli_query($db, "SELECT SUM(quantity) AS total FROM books");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $totalBooks = $row['total'] ?? 0;
} else {
    die("Error fetching total books: " . mysqli_error($db));
}

// Query active users - updated to count all users as active due to missing 'is_logged_in' column
$result = mysqli_query($db, "SELECT COUNT(*) AS total FROM users");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $activeUsers = $row['total'];
} else {
    die("Error fetching active users: " . mysqli_error($db));
}

// Query total students - same as total users
$result = mysqli_query($db, "SELECT COUNT(*) AS total FROM users");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $totalStudents = $row['total'];
} else {
    die("Error fetching total students: " . mysqli_error($db));
}

// Query borrowed books - count only issued_books with return_date IS NULL
$result = mysqli_query($db, "SELECT COUNT(*) AS total FROM issued_books WHERE return_date IS NULL");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $borrowedBooks = $row['total'] ?? 0;
} else {
    die("Error fetching borrowed books: " . mysqli_error($db));
}

// Adjust total books by subtracting borrowed books
// $totalBooks = max(0, $totalBooks - $borrowedBooks);

// Query overdue returns - changed to use borrow_history table with returned_date and borrowed_date
$result = mysqli_query($db, "SELECT COUNT(*) AS total FROM borrow_history WHERE status = 'borrowed' AND returned_date IS NOT NULL AND returned_date > DATE_ADD(borrowed_date, INTERVAL 14 DAY)");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $overdueReturns = $row['total'];
} else {
    die("Error fetching overdue returns: " . mysqli_error($db));
}

// Query new bookings - updated to use reservations table with status = 'booked'
$result = mysqli_query($db, "SELECT COUNT(*) AS total FROM reservations WHERE status = 'booked'");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $newBookings = $row['total'];
} else {
    die("Error fetching new bookings: " . mysqli_error($db));
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Library Statistics</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f7f8;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        h1 {
            text-align: center;
            color: #2c3e50;
            margin-top: 60px;
            margin-bottom: 20px;
        }
        .stats-container {
            max-width: 1000px;
            margin: 30px auto;
            display: flex;
            flex-wrap: nowrap;
            justify-content: space-between;
            gap: 20px;
        }
        .stat-box {
            background: #fff;
            border-radius: 8px;
            padding: 30px 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s ease;
            flex: 1;
            min-width: 0;
        }
        .stat-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.15);
        }
        .stat-number {
            font-size: 48px;
            font-weight: bold;
            color: #2980b9;
            margin-bottom: 10px;
        }
        .stat-label {
            font-size: 18px;
            font-weight: 600;
            color: #7f8c8d;
        }
    </style>
</head>
<body>
    <h1>Library Statistics Dashboard</h1>
    <div class="stats-container">
        <div class="stat-box">
            <div class="stat-number"><?php echo $totalBooks; ?></div>
            <div class="stat-label">Total Books</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo $activeUsers; ?></div>
            <div class="stat-label">Active Users</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo $borrowedBooks; ?></div>
            <div class="stat-label">Borrowed Books</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo $overdueReturns; ?></div>
            <div class="stat-label">Overdue Returns</div>
        </div>
    <div class="stat-box">
        <div class="stat-number"><?php echo $newBookings; ?></div>
        <div class="stat-label">New Bookings</div>
    </div>
    <div class="stat-box">
        <div class="stat-number"><?php echo $totalStudents; ?></div>
        <div class="stat-label">Total Students</div>
    </div>
</div>
</body>
</html>
