<?php
session_start();
include "connection.php";

if (!isset($_SESSION['student_reg_no'])) {
    header("Location: student_login.php");
    exit();
}

// Get student details from session
$student_reg_no = $_SESSION['student_reg_no'] ?? '';

$sql = "SELECT id, full_name, message, submitted_at, registration_no, parent_feedback_id
        FROM feedback
        WHERE registration_no = ? AND message IS NOT NULL AND message != '' AND is_staff_only = 0
        ORDER BY submitted_at ASC";

$stmt = $db->prepare($sql);
$threads = [];
if ($stmt) {
    $stmt->bind_param("s", $student_reg_no);
    $stmt->execute();
    $result = $stmt->get_result();
    $seen_feedbacks = [];
    while ($row = $result->fetch_assoc()) {
        if ($row['parent_feedback_id'] === null) {
            $key = $row['message'] . '|' . $row['submitted_at'];
            if (!isset($seen_feedbacks[$key])) {
                $threads[$row['id']] = [
                    'id' => $row['id'],
                    'message' => $row['message'],
                    'submitted_at' => $row['submitted_at'],
                    'replies' => []
                ];
                $seen_feedbacks[$key] = true;
            }
        }
    }
    $stmt->close();

    // Fetch replies for the feedback threads
    if (!empty($threads)) {
        $feedback_ids = array_keys($threads);
        $placeholders = implode(',', array_fill(0, count($feedback_ids), '?'));
        $types = str_repeat('i', count($feedback_ids));
        $sql_replies = "SELECT fr.id, fr.feedback_id, fr.reply_message, fr.replied_at, s.first_name, s.last_name
                        FROM feedback_replies fr
                        JOIN staff_users s ON fr.staff_id = s.id
                        WHERE fr.feedback_id IN ($placeholders) AND fr.is_staff_only = 0
                        ORDER BY fr.replied_at ASC";
        $stmt_replies = $db->prepare($sql_replies);
        if ($stmt_replies) {
            $stmt_replies->bind_param($types, ...$feedback_ids);
            $stmt_replies->execute();
            $result_replies = $stmt_replies->get_result();
            while ($reply = $result_replies->fetch_assoc()) {
                $feedback_id = $reply['feedback_id'];
                if (isset($threads[$feedback_id])) {
                    $threads[$feedback_id]['replies'][] = [
                        'reply_message' => $reply['reply_message'],
                        'replied_at' => $reply['replied_at'],
                        'first_name' => $reply['first_name'],
                        'last_name' => $reply['last_name']
                    ];
                }
            }
            $stmt_replies->close();
        }
    }
} else {
    $error_message = "Failed to fetch feedback: " . $db->error;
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
    <div style="display: flex; gap: 20px;">
      <div style="flex: 1; display: flex; flex-direction: column; align-items: center;">
      </div>
    </div>
    <div style="display: flex; gap: 20px; flex-direction: column;">
      <div style="position: sticky; top: 0; background: white; padding: 10px 0; z-index: 20; display: flex; gap: 10px; border-bottom: 2px solid blue;">
        <a href="feedback.php" class="back-link" style="flex: 1; text-align: center;">&larr; Back to Feedback</a>
        <a href="student_dashboard.php" class="back-link" style="flex: 1; text-align: center;">&larr; Back to Dashboard</a>
      </div>
      <div style="display: flex; gap: 20px;">
        <div style="flex: 1; text-align: center; margin-bottom: 10px;">
          <h2>Feedback</h2>
        </div>
        <div style="flex: 1; text-align: center; margin-bottom: 10px;">
          <h2>Reminders</h2>
        </div>
      </div>
      <div style="display: flex; gap: 20px; height: 80vh;">
        <!-- Feedback Messages Box -->
        <div style="flex: 1; background: white; border: 2px solid blue; border-radius: 12px; padding: 20px; box-sizing: border-box; overflow-y: auto; display: flex; flex-direction: column;">
          <!-- Removed Close button as per user feedback -->
          <div class="chat-messages" style="flex: 1; overflow-y: auto; display: flex; flex-direction: column; gap: 10px;">
            <?php foreach ($threads as $msg): ?>
              <div style="max-width: 70%; <?php echo empty($msg['staff_id']) ? 'margin-right: auto; background-color: #dcf8c6; text-align: left;' : 'margin-left: auto; background-color: #fff; text-align: right; border: 1px solid #ddd;'; ?> padding: 10px 15px; border-radius: 7.5px; box-shadow: 0 1px 0.5px rgba(0,0,0,0.13); word-wrap: break-word;">
                <div style="font-weight: 600; font-size: 0.85rem; color: #555; margin-bottom: 3px;">
                  <?php echo htmlspecialchars($msg['full_name'] ?? ''); ?>
                </div>
                <div><?php echo nl2br(htmlspecialchars($msg['message'] ?? '')); ?></div>
                <div style="font-size: 0.75rem; color: #999; margin-top: 3px;">
                  <?php echo isset($msg['submitted_at']) ? date("M j, Y g:i a", strtotime($msg['submitted_at'])) : ''; ?>
                </div>
              </div>
              <?php foreach ($msg['replies'] as $reply): ?>
                <div style="max-width: 70%; margin-left: auto; background-color: #fff; text-align: right; border: 1px solid #ddd; padding: 10px 15px; border-radius: 7.5px; box-shadow: 0 1px 0.5px rgba(0,0,0,0.13); word-wrap: break-word;">
                  <div style="font-weight: 600; font-size: 0.85rem; color: #555; margin-bottom: 3px;">
                    <?php echo htmlspecialchars(trim(($reply['first_name'] ?? '') . ' ' . ($reply['last_name'] ?? '')) ?: 'Staff'); ?>
                  </div>
                  <div><?php echo nl2br(htmlspecialchars($reply['reply_message'] ?? '')); ?></div>
                  <div style="font-size: 0.75rem; color: #999; margin-top: 3px;">
                    <?php echo isset($reply['replied_at']) ? date("M j, Y g:i a", strtotime($reply['replied_at'])) : ''; ?>
                  </div>
                </div>
              <?php endforeach; ?>
          <!-- Removed reply button and form as per user request -->
            <?php endforeach; ?>

            <!-- Moved new feedback submission form inside chat-messages div at the end -->
            <div class="mt-3" style="margin-top: auto;">
              <form method="POST" action="reply_feedback_student.php" style="display: flex; flex-direction: column; gap: 10px;">
                <textarea id="new_feedback_message" name="new_feedback_message" rows="3" class="form-control" placeholder="Write your feedback here..." required style="border-radius: 12px; padding: 10px;"></textarea>
                <button type="submit" class="btn btn-primary align-self-end">Send Feedback</button>
              </form>
            </div>
          </div>
        </div>

        <!-- Reminders Box -->
        <div style="flex: 1; background: white; border: 2px solid blue; border-radius: 12px; padding: 20px; box-sizing: border-box; overflow-y: auto;">
          <?php include 'student_inbox_alerts_section.php'; ?>
        </div>
      </div>
    </div>
  </div>

          </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
