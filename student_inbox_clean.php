<?php
session_start();
include "connection.php";

if (!isset($_SESSION['student_reg_no'])) {
    header("Location: student_login.php");
    exit();
}

$student_name = $_SESSION['student_name'] ?? '';
$student_email = $_SESSION['student_email'] ?? '';

// Handle student reply submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_message'], $_POST['feedback_id'])) {
    $reply_message = trim($_POST['reply_message']);
    $feedback_id = intval($_POST['feedback_id']);

    if ($reply_message !== '') {
        // Check if student_feedback_replies table exists
        $table_check = $db->query("SHOW TABLES LIKE 'student_feedback_replies'");
        if ($table_check && $table_check->num_rows > 0) {
            $stmt = $db->prepare("INSERT INTO student_feedback_replies (feedback_id, student_reg_no, reply_message, replied_at) VALUES (?, ?, ?, NOW())");
            if ($stmt) {
                $stmt->bind_param("iss", $feedback_id, $_SESSION['student_reg_no'], $reply_message);
                $stmt->execute();
                $stmt->close();
            }
        } else {
            die("Reply feature is currently unavailable. Please contact support.");
        }
    }
    // Redirect to avoid form resubmission
    header("Location: student_inbox.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_feedback_id'])) {
    $delete_feedback_id = intval($_POST['delete_feedback_id']);
    // Verify ownership before deleting
    $stmt = $db->prepare("SELECT id FROM feedback WHERE id = ? AND name = ? AND email = ?");
    $stmt->bind_param("iss", $delete_feedback_id, $student_name, $student_email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->close();
        $del_stmt = $db->prepare("DELETE FROM feedback WHERE id = ?");
        $del_stmt->bind_param("i", $delete_feedback_id);
        if ($del_stmt->execute()) {
            $success_message = "Feedback deleted successfully.";
        } else {
            $error_message = "Failed to delete feedback: " . $del_stmt->error;
        }
        $del_stmt->close();
    } else {
        $error_message = "You are not authorized to delete this feedback.";
        $stmt->close();
    }
}

// Check if feedback_replies table exists
$table_check = $db->query("SHOW TABLES LIKE 'feedback_replies'");
$feedback_replies_exists = ($table_check && $table_check->num_rows > 0);

// Check if student_feedback_replies table exists
$table_check_student = $db->query("SHOW TABLES LIKE 'student_feedback_replies'");
$student_feedback_replies_exists = ($table_check_student && $table_check_student->num_rows > 0);

if ($feedback_replies_exists || $student_feedback_replies_exists) {
    // Prepare and execute query with replies
    $sql = "SELECT f.id AS feedback_id, f.message, f.submitted_at,
            fr.id AS staff_reply_id, fr.staff_id, fr.reply_message AS staff_reply_message, fr.replied_at AS staff_replied_at,
            sfr.id AS student_reply_id, sfr.reply_message AS student_reply_message, sfr.replied_at AS student_replied_at
            FROM feedback f
            LEFT JOIN feedback_replies fr ON f.id = fr.feedback_id
            LEFT JOIN student_feedback_replies sfr ON f.id = sfr.feedback_id
            WHERE f.name = ? AND f.email = ?
            ORDER BY f.submitted_at DESC, fr.replied_at ASC, sfr.replied_at ASC";

    $stmt = $db->prepare($sql);
    if ($stmt === false) {
        die("Database prepare failed: " . htmlspecialchars($db->error));
    }
    $stmt->bind_param("ss", $student_name, $student_email);
    $stmt->execute();
    $result = $stmt->get_result();

    $threads = [];
    while ($row = $result->fetch_assoc()) {
        $feedback_id = $row['feedback_id'];
        if (!isset($threads[$feedback_id])) {
            $threads[$feedback_id] = [
                'message' => $row['message'],
                'submitted_at' => $row['submitted_at'],
                'replies' => []
            ];
        }
        if ($row['staff_reply_id']) {
            $threads[$feedback_id]['replies'][] = [
                'id' => $row['staff_reply_id'],
                'type' => 'staff',
                'staff_id' => $row['staff_id'],
                'reply_message' => $row['staff_reply_message'],
                'replied_at' => $row['staff_replied_at']
            ];
        }
        if ($row['student_reply_id']) {
            $threads[$feedback_id]['replies'][] = [
                'id' => $row['student_reply_id'],
                'type' => 'student',
                'reply_message' => $row['student_reply_message'],
                'replied_at' => $row['student_replied_at']
            ];
        }
    }
    $stmt->close();
} else {
    // Prepare and execute query without replies
    $sql = "SELECT id AS feedback_id, message, submitted_at FROM feedback WHERE name = ? AND email = ? ORDER BY submitted_at DESC";

    $stmt = $db->prepare($sql);
    if ($stmt === false) {
        die("Database prepare failed: " . htmlspecialchars($db->error));
    }
    $stmt->bind_param("ss", $student_name, $student_email);
    $stmt->execute();
    $result = $stmt->get_result();

    $threads = [];
    while ($row = $result->fetch_assoc()) {
        $threads[$row['feedback_id']] = [
            'message' => $row['message'],
            'submitted_at' => $row['submitted_at'],
            'replies' => []
        ];
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Inbox | Booker Library</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f0f2f5;
      padding: 20px;
      color: #2c3e50;
    }
    .container {
      max-width: 900px;
      margin: 0 auto;
      background: white;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.1);
    }
    h1 {
      margin-bottom: 20px;
      font-weight: 700;
      color: #2c3e50;
      text-align: center;
    }
    .feedback-item {
      background-color: #fff;
      border: 1px solid #ddd;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 30px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }
    .feedback-message {
      margin-bottom: 15px;
      white-space: pre-wrap;
      font-weight: 600;
      font-size: 1.1rem;
      color: #34495e;
    }
    .reply-message {
      background-color: #e9f0ff;
      border-radius: 12px;
      padding: 15px 20px;
      margin-bottom: 15px;
      position: relative;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
      font-size: 1rem;
      color: #2c3e50;
    }
    .reply-time {
      font-size: 0.75rem;
      color: #7f8c8d;
      margin-top: 5px;
      text-align: right;
    }
    .no-messages {
      text-align: center;
      font-size: 1.2rem;
      color: #7f8c8d;
      margin-top: 50px;
    }
    .back-link {
      display: inline-block;
      margin-top: 30px;
      font-weight: 600;
      color: #3498db;
      text-decoration: none;
      transition: color 0.3s ease;
    }
    .back-link:hover {
      color: #1d6fa5;
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <div class="container">
    <h1>Your Inbox - Feedback and Replies</h1>

    <?php if (empty($threads)): ?>
      <div class="no-messages">No feedback messages found.</div>
    <?php else: ?>
      <?php foreach ($threads as $feedback_id => $thread): ?>
        <div class="feedback-item">
          <div class="feedback-message"><?php echo htmlspecialchars($thread['message']); ?></div>
          <div><small>Sent on: <?php echo date('F j, Y, g:i a', strtotime($thread['submitted_at'])); ?></small></div>

          <?php if (!empty($thread['replies'])): ?>
            <?php foreach ($thread['replies'] as $reply): ?>
              <div class="reply-message">
                <?php echo nl2br(htmlspecialchars($reply['reply_message'])); ?>
                <div class="reply-time"><?php echo date('F j, Y, g:i a', strtotime($reply['replied_at'])); ?></div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div><em>No replies yet.</em></div>
          <?php endif; ?>

          <form method="POST" class="mt-3">
            <input type="hidden" name="feedback_id" value="<?php echo $feedback_id; ?>" />
            <textarea name="reply_message" class="form-control" rows="3" placeholder="Write your reply here..." required></textarea>
            <button type="submit" class="btn btn-primary mt-2">Send Reply</button>
          </form>

          <form method="POST" onsubmit="return confirm('Are you sure you want to delete this feedback?');" style="margin-top: 10px;">
            <input type="hidden" name="delete_feedback_id" value="<?php echo $feedback_id; ?>" />
            <button type="submit" class="btn btn-danger btn-sm">Delete Feedback</button>
          </form>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <a href="feedback.php" class="back-link">&larr; Back to Feedback</a>
    <a href="student_dashboard.php" class="back-link">&larr; Back to Dashboard</a>
  </div>
</body>
</html>
