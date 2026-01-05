<?php
session_start();
include 'connection.php';

// Authentication Check
if (!isset($_SESSION['staff'])) {
    header("Location: staff_login.php");
    exit();
}

session_start();
include 'connection.php';

// Authentication Check
if (!isset($_SESSION['staff'])) {
    header("Location: staff_login.php");
    exit();
}

// Fetch distinct senders (students) who have sent feedback or staff messages
$query = "
    SELECT registration_no AS sender_id, full_name AS name, COUNT(*) AS message_count, MIN(id) AS first_message_id
    FROM feedback
    WHERE is_staff_only = 0 OR staff_id IS NOT NULL
    GROUP BY registration_no, full_name
    ORDER BY MIN(submitted_at) ASC, full_name ASC
";

$result = $db->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Staff Inbox | Booker Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body>
<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Staff Inbox</h2>
        <a href="staff_resources.php" class="btn btn-primary">Resources</a>
    </div>
    <?php if ($result && $result->num_rows > 0): ?>
        <ul class="list-group">
            <?php while ($row = $result->fetch_assoc()): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <a href="staff_thread.php?registration_no=<?php echo urlencode($row['sender_id']); ?>" class="btn btn-outline-primary w-100 text-start">
                        <?php echo htmlspecialchars($row['name']); ?>
                        <?php if ($row['message_count'] > 1): ?>
                            (<?php echo $row['message_count']; ?> messages)
                        <?php endif; ?>
                    </a>
                </li>
            <?php endwhile; ?>
        </ul>
    <?php else: ?>
        <p>No messages found.</p>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
