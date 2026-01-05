<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['staff'])) {
    header("Location: staff_login.php");
    exit();
}

include 'connection.php';

$success_message = "";
$error_message = "";

// Handle delete feedback submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_feedback_id'])) {
    $delete_feedback_id = intval($_POST['delete_feedback_id']);
    // Only delete feedback if it is a staff reply (staff_id is not null)
    $stmt_check = $db->prepare("SELECT staff_id FROM feedback WHERE id = ?");
    if ($stmt_check) {
        $stmt_check->bind_param("i", $delete_feedback_id);
        $stmt_check->execute();
        $stmt_check->bind_result($staff_id);
        if ($stmt_check->fetch() && !is_null($staff_id)) {
            $stmt_check->close();
            $stmt_delete = $db->prepare("DELETE FROM feedback WHERE id = ?");
            if ($stmt_delete) {
                $stmt_delete->bind_param("i", $delete_feedback_id);
                if ($stmt_delete->execute()) {
                    $success_message = "Feedback deleted successfully.";
                } else {
                    $error_message = "Failed to delete feedback: " . $stmt_delete->error;
                }
                $stmt_delete->close();
            } else {
                $error_message = "Failed to prepare delete statement: " . $db->error;
            }
        } else {
            $error_message = "Cannot delete original feedback messages.";
            $stmt_check->close();
        }
    } else {
        $error_message = "Failed to prepare check statement: " . $db->error;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_message'], $_POST['feedback_id'])) {
    $reply_message = trim($_POST['reply_message']);
    $feedback_id = intval($_POST['feedback_id']);
    $staff_email = $_SESSION['staff'] ?? null;

    if (!$staff_email) {
        $error_message = "Staff not authenticated.";
    } elseif (empty($reply_message)) {
        $error_message = "Reply message cannot be empty.";
    } else {
        // Verify that the parent feedback ID exists and is valid
        $parent_exists = false;
        $stmt_verify = $db->prepare("SELECT id, registration_no FROM feedback WHERE id = ? AND parent_feedback_id IS NULL");
        if ($stmt_verify) {
            $stmt_verify->bind_param("i", $feedback_id);
            $stmt_verify->execute();
            $stmt_verify->store_result();
            $parent_exists = $stmt_verify->num_rows > 0;
            if ($parent_exists) {
                $stmt_verify->bind_result($parent_id, $student_reg_no);
                $stmt_verify->fetch();
            }
            $stmt_verify->close();
        }

        if (!$parent_exists) {
            $error_message = "The feedback you are replying to does not exist or is invalid.";
        } else {
            // Confirm staff email exists in the staff_users table and get their ID and name
            $staff_exists = false;
            $first_name = '';
            $last_name = '';
            $staff_id = null;

            // Try to fetch from staff_users
            $stmt = $db->prepare("SELECT id, first_name, last_name FROM staff_users WHERE email = ?");
            $stmt->bind_param("s", $staff_email);
            $stmt->execute();
            $stmt->store_result();
            $staff_exists = $stmt->num_rows > 0;
            if ($staff_exists) {
                $stmt->bind_result($staff_id, $first_name, $last_name);
                $stmt->fetch();
            }
            $stmt->close();

            if (!$staff_exists) {
                $error_message = "Staff not authenticated or does not exist.";
            } else {
                $staff_name = trim($first_name . ' ' . $last_name);
                if (empty($staff_name)) {
                    $staff_name = "Staff ID $staff_id";
                }
                // Insert reply into feedback_replies table
                $stmt = $db->prepare("INSERT INTO feedback_replies (feedback_id, reply_message, staff_id, replied_at) VALUES (?, ?, ?, NOW())");
                if ($stmt === false) {
                    $error_message = "Failed to prepare reply statement: " . $db->error;
                } else {
                    $stmt->bind_param("isi", $feedback_id, $reply_message, $staff_id);
                    if ($stmt->execute()) {
                        $success_message = "Reply sent successfully.";
                    } else {
                        $error_message = "Failed to send reply: " . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }
    }
}

// Fetch all feedback messages and replies, including student replies if any
$sql = "SELECT f.id AS feedback_id, f.full_name AS name, f.message, f.submitted_at, f.staff_id, f.registration_no, f.parent_feedback_id
        FROM feedback f
        WHERE f.message IS NOT NULL AND f.message != ''
        ORDER BY f.submitted_at DESC";

$result = mysqli_query($db, $sql);

$threads = [];
if (!$result) {
    $error_message = "Database query failed: " . mysqli_error($db);
} else {
    while ($row = mysqli_fetch_assoc($result)) {
        $reg_no = $row['registration_no'] ?? 'unknown';

        // This is a top-level feedback message
        if ($row['parent_feedback_id'] === null) {
            if (!isset($threads[$reg_no])) {
                $threads[$reg_no] = [
                    'name' => $row['name'],
                    'messages' => [],
                    'registration_no' => $reg_no
                ];
            }
            $threads[$reg_no]['messages'][$row['feedback_id']] = [
                'id' => $row['feedback_id'],
                'message' => $row['message'],
                'submitted_at' => $row['submitted_at'],
                'staff_id' => $row['staff_id'],
                'replies' => []
            ];
        }
    }

    // Fetch replies from feedback_replies table and attach to threads
    $replies_sql = "SELECT fr.id, fr.feedback_id, fr.reply_message, fr.replied_at, s.first_name, s.last_name
                    FROM feedback_replies fr
                    JOIN staff_users s ON fr.staff_id = s.id
                    ORDER BY fr.replied_at ASC";
    $replies_result = mysqli_query($db, $replies_sql);
    if ($replies_result) {
        while ($reply = mysqli_fetch_assoc($replies_result)) {
            $feedback_id = $reply['feedback_id'];
            foreach ($threads as &$thread) {
                if (isset($thread['messages'][$feedback_id])) {
                    $thread['messages'][$feedback_id]['replies'][] = [
                        'id' => $reply['id'],
                        'name' => trim($reply['first_name'] . ' ' . $reply['last_name']),
                        'message' => $reply['reply_message'],
                        'submitted_at' => $reply['replied_at'],
                        'staff_id' => null
                    ];
                    break;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Communications Center | Booker Library Staff</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f8f9fa;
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
      border-radius: 8px;
      padding: 15px;
      margin-bottom: 30px;
    }
    .feedback-header {
      font-weight: 600;
      margin-bottom: 10px;
      font-size: 1.1rem;
      color: #333;
    }
    .feedback-message {
      margin-bottom: 15px;
      white-space: pre-wrap;
    }
    .reply-message {
      background-color: #d0e7ff;
      border-radius: 12px;
      padding: 10px 15px;
      margin-bottom: 10px;
      position: relative;
    }
    .reply-message .delete-button {
      position: absolute;
      top: 5px;
      right: 10px;
      background: transparent;
      border: none;
      color: #888;
      cursor: pointer;
      font-size: 1rem;
    }
    .reply-message .delete-button:hover {
      color: #e74c3c;
    }
    .reply-time {
      font-size: 0.75rem;
      color: #666;
      margin-top: 2px;
      text-align: right;
    }
    .reply-form textarea {
      resize: vertical;
    }
    .reply-button-container {
      text-align: right;
      margin-top: 10px;
    }
    .alert {
      margin-top: 20px;
    }
    .back-link {
      display: block;
      margin-top: 30px;
      text-align: center;
      font-weight: 600;
      color: #3498db;
      text-decoration: none;
    }
    .back-link:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <div class="container">
    <h1>Communications Center - Feedback from Students</h1>

    <?php if ($error_message): ?>
      <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>
    <?php if ($success_message): ?>
      <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>

    <?php if (!empty($threads)): ?>
      <?php 
        // Group threads by registration_no to create separate user threads
        $user_threads = [];
        foreach ($threads as $feedback_id => $thread) {
            $reg_no = $thread['registration_no'] ?? 'unknown';
            if (!isset($user_threads[$reg_no])) {
                $user_threads[$reg_no] = [];
            }
            $user_threads[$reg_no][$feedback_id] = $thread;
        }
      ?>
      <style>
        .chat-thread {
          border: 1px solid #ddd;
          border-radius: 12px;
          margin-bottom: 20px;
          padding: 10px;
          background-color: #f9f9f9;
        }
        .chat-thread-header {
          font-weight: 700;
          font-size: 1.2rem;
          margin-bottom: 10px;
          color: #2c3e50;
        }
        .chat-message {
          display: flex;
          justify-content: space-between;
          align-items: center;
          background-color: white;
          border-radius: 12px;
          padding: 10px 15px;
          margin-bottom: 10px;
          box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .chat-message-left {
          font-weight: 600;
          color: #34495e;
          max-width: 20%;
          word-wrap: break-word;
        }
        .chat-message-center {
          max-width: 60%;
          word-wrap: break-word;
          white-space: pre-wrap;
          color: #2c3e50;
        }
        .chat-message-right {
          font-size: 0.8rem;
          color: #888;
          white-space: nowrap;
          margin-left: 10px;
        }
        .reply-button {
          display: block;
          margin-top: 5px;
          font-size: 0.85rem;
          padding: 4px 8px;
          border: none;
          background-color: #4a90e2;
          color: white;
          border-radius: 8px;
          cursor: pointer;
          transition: background-color 0.3s ease;
        }
        .reply-button:hover {
          background-color: #357abd;
        }
        .reply-form {
          margin-top: 10px;
        }
        .reply-textarea {
          width: 100%;
          border-radius: 8px;
          border: 1px solid #ccc;
          padding: 6px 10px;
          resize: vertical;
          min-height: 50px;
          font-size: 0.9rem;
        }
        .reply-submit {
          margin-top: 5px;
          padding: 6px 12px;
          background-color: #50e3c2;
          border: none;
          border-radius: 8px;
          color: white;
          font-weight: 600;
          cursor: pointer;
          transition: background-color 0.3s ease;
        }
        .reply-submit:hover {
          background-color: #3bc3b2;
        }
      </style>
      <?php foreach ($user_threads as $reg_no => $messages): ?>
        <div class="chat-thread">
          <div class="chat-thread-header">
            <?php 
            // Display user name for the thread
            $first_message = reset($messages);
            $thread_name = !empty($first_message['name']) ? htmlspecialchars($first_message['name']) : "Anonymous";
            echo $thread_name . " (" . htmlspecialchars($reg_no) . ")";
            ?>
          </div>
<?php foreach ($messages as $msg_id => $msg): ?>
  <?php if (!empty($msg['message'])): ?>
    <?php if (trim($msg['message']) !== $thread_name): ?>
      <div class="chat-message" id="message-<?php echo $msg_id; ?>">
        <div class="chat-message-left">
          <?php echo htmlspecialchars($msg['name'] ?? 'Anonymous'); ?>
        </div>
        <div class="chat-message-center">
          <?php echo nl2br(htmlspecialchars($msg['message'] ?? '')); ?>
        </div>
        <div class="chat-message-right">
          <?php echo isset($msg['submitted_at']) ? date('g:i a', strtotime($msg['submitted_at'])) : ''; ?>
        </div>
      </div>
      <?php if (!isset($msg['parent_feedback_id']) || $msg['parent_feedback_id'] === null): ?>
      <button class="reply-button" onclick="document.getElementById('reply-form-<?php echo $msg_id; ?>').style.display='block'; this.style.display='none';">Reply</button>
      <form method="POST" class="reply-form" id="reply-form-<?php echo $msg_id; ?>" style="display:none;">
        <input type="hidden" name="feedback_id" value="<?php echo $msg_id; ?>" />
        <textarea name="reply_message" class="reply-textarea" placeholder="Write your reply here..." required></textarea>
        <button type="submit" class="reply-submit">Send Reply</button>
      </form>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>
<?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <a href="staff_index.php" class="back-link">&larr; Back to Staff Dashboard</a>
  </div>
</body>
</html>
