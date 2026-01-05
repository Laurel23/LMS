<?php
session_start();
include 'connection.php';
include 'phpmailer_setup.php';

// Authentication Check
if (!isset($_SESSION['staff'])) {
    header("Location: staff_login.php");
    exit();
}

$feedback_id = $_GET['id'] ?? null;
if (!$feedback_id) {
    header("Location: staff_index.php");
    exit();
}

// Fetch feedback message details
$stmt = $db->prepare("SELECT id, name, email, message, submitted_at FROM contact_messages WHERE id = ?");
$stmt->bind_param("i", $feedback_id);
$stmt->execute();
$result = $stmt->get_result();
$contact_message = $result->fetch_assoc();

if (!$contact_message) {
    header("Location: staff_index.php");
    exit();
}

$reply_message = "";
$success_message = "";
$error_message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reply_message = trim($_POST['reply_message'] ?? '');
    if (empty($reply_message)) {
        $error_message = "Reply message cannot be empty.";
    } else {
        $staff_id = $_SESSION['staff_id'] ?? null;

        $stmt_insert = $db->prepare("INSERT INTO contact_message_replies (contact_message_id, reply_message, staff_id, replied_at) VALUES (?, ?, ?, NOW())");
        if ($stmt_insert === false) {
            $error_message = "Failed to prepare reply statement: " . $db->error;
        } else {
            $stmt_insert->bind_param("isi", $feedback_id, $reply_message, $staff_id);
            if ($stmt_insert->execute()) {
                // Send email notification to user
                $to = $contact_message['email'];
                $subject = "Reply to your message from Booker Library Staff";
                $headers = "From: Booker Library Staff <no-reply@bookerlibrary.com>\r\n";
                $headers .= "Reply-To: booker.library@gmail.com\r\n";
                $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

                $email_body = "Dear " . $contact_message['name'] . ",\n\n";
                $email_body .= "You have received a reply to your message:\n\n";
                $email_body .= $reply_message . "\n\n";
                $email_body .= "Best regards,\nBooker Library Staff";

                $email_sent = sendEmail($to, $subject, $email_body, 'booker.library@gmail.com');

                if ($email_sent === true) {
                    $success_message = "Reply sent successfully.";
                    $reply_message = "";
                    // Refresh to show the new reply
                    header("Location: reply_contact.php?id=" . $feedback_id . "&success=1");
                    exit();
                } else {
                    // Show detailed PHPMailer error message
                    $error_message = "Reply saved but failed to send email notification. Mailer Error: " . htmlspecialchars($email_sent);
                }
            } else {
                $error_message = "Failed to send reply: " . $stmt_insert->error;
            }
            $stmt_insert->close();
        }
    }
}

$thread = [];

// Add original message as received message
$thread[] = [
    'message' => $contact_message['message'],
    'timestamp' => $contact_message['submitted_at'],
    'sender_type' => 'received',
    'sender_name' => $contact_message['name'],
    'sender_email' => $contact_message['email'],
];

$replies_stmt = $db->prepare("SELECT fr.reply_message, fr.replied_at, fr.staff_id, s.first_name, s.last_name FROM contact_message_replies fr LEFT JOIN staff_users s ON fr.staff_id = s.id WHERE fr.contact_message_id = ? ORDER BY fr.replied_at ASC");
$replies_stmt->bind_param("i", $feedback_id);
$replies_stmt->execute();
$replies_result = $replies_stmt->get_result();

while ($reply = $replies_result->fetch_assoc()) {
    if (!empty($reply['staff_id'])) {
        $sender_name = 'Staff';
        if (!empty($reply['first_name']) || !empty($reply['last_name'])) {
            $sender_name = trim(($reply['first_name'] ?? '') . ' ' . ($reply['last_name'] ?? ''));
        }
        $sender_type = 'sent';
    } else {
        // Assume user reply
        $sender_name = $contact_message['name'];
        $sender_type = 'received';
    }
    $thread[] = [
        'message' => $reply['reply_message'],
        'timestamp' => $reply['replied_at'],
        'sender_type' => $sender_type,
        'sender_name' => $sender_name,
        'sender_email' => $sender_type === 'received' ? $contact_message['email'] : null,
    ];
}

usort($thread, function ($a, $b) {
    return strtotime($a['timestamp']) - strtotime($b['timestamp']);
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Reply to Contact Message | Booker Library Staff</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body>
<div class="container mt-5">
    <h2>Reply to Contact Message</h2>

    <ul class="list-group mb-4" style="padding-left: 0;">
        <?php foreach ($thread as $msg): ?>
            <li class="list-group-item d-flex <?php echo $msg['sender_type'] === 'received' ? 'justify-content-start' : 'justify-content-end'; ?>" style="border: none; background: transparent;">
                <div style="max-width: 70%; background-color: <?php echo $msg['sender_type'] === 'received' ? '#f1f0f0' : '#007bff'; ?>; color: <?php echo $msg['sender_type'] === 'received' ? 'black' : 'white'; ?>; padding: 10px 15px; border-radius: 15px;">
                    <div><strong><?php echo htmlspecialchars($msg['sender_name']); ?></strong><?php if ($msg['sender_type'] === 'received' && $msg['sender_email']) { echo " <" . htmlspecialchars($msg['sender_email']) . ">"; } ?></div>
                    <div><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                    <div style="font-size: 0.8em; color: #666;"><?php echo date('F j, Y, g:i a', strtotime($msg['timestamp'])); ?></div>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if ($error_message): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>
    <?php if ($success_message || isset($_GET['success'])): ?>
        <div class="alert alert-success">Reply sent successfully.</div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="mb-3">
            <textarea class="form-control" id="reply_message" name="reply_message" rows="4" required placeholder="Write your reply here..."><?php echo htmlspecialchars($reply_message); ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Send Reply</button>
        <a href="staff_index.php" class="btn btn-secondary ms-2">Back to Dashboard</a>
    </form>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
