<?php
session_start();
include 'connection.php';

if (!isset($_SESSION['staff'])) {
    header("Location: staff_login.php");
    exit();
}

$email = $_GET['email'] ?? null;
if (!$email) {
    header("Location: emails.php");
    exit();
}

// Fetch messages from contact_messages by email
$stmt = $db->prepare("SELECT id, name, email, phone, message, submitted_at FROM contact_messages WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$contact_messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Collect message IDs for replies
$message_ids = array_column($contact_messages, 'id');

$timeline = $contact_messages;

if (!empty($message_ids)) {
    $placeholders = implode(',', array_fill(0, count($message_ids), '?'));
    $types = str_repeat('i', count($message_ids));

    $reply_sql = "SELECT cmr.contact_message_id, cmr.reply_message AS message, cmr.replied_at AS submitted_at, s.first_name, s.last_name
                  FROM contact_message_replies cmr 
                  JOIN staff_users s ON cmr.staff_id = s.id
                  WHERE cmr.contact_message_id IN ($placeholders)";
    
    $stmt = $db->prepare($reply_sql);

    // Prepare parameters for bind_param
    $bind_names[] = $types;
    for ($i = 0; $i < count($message_ids); $i++) {
        $bind_name = 'bind' . $i;
        $$bind_name = $message_ids[$i];
        $bind_names[] = &$$bind_name;
    }

    call_user_func_array(array($stmt, 'bind_param'), $bind_names);

    $stmt->execute();
    $reply_messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($reply_messages as $reply) {
        $reply['is_reply'] = true;
        $timeline[] = $reply;
    }
}

// Sort timeline by submitted_at (oldest to newest)
usort($timeline, function($a, $b) {
    return strtotime($a['submitted_at']) <=> strtotime($b['submitted_at']);
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Email Thread</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body, html {
            height: 100%;
            margin: 0;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background-color: #ece5dd;
        }
        .chat-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #fff;
            height: 80vh;
            display: flex;
            flex-direction: column;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .chat-header {
            font-weight: bold;
            font-size: 1.2rem;
            padding-bottom: 10px;
            border-bottom: 1px solid #ddd;
        }
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 10px 0;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .message-left {
            background-color: #dcf8c6;
            text-align: left;
            margin-right: auto;
            border-radius: 7.5px 7.5px 7.5px 0;
            padding: 10px 15px;
            max-width: 70%;
            box-shadow: 0 1px 0.5px rgba(0,0,0,0.13);
            word-wrap: break-word;
        }
        .message-right {
            background-color: #fff;
            text-align: right;
            margin-left: auto;
            border-radius: 7.5px 7.5px 0 7.5px;
            padding: 10px 15px;
            max-width: 70%;
            box-shadow: 0 1px 0.5px rgba(0,0,0,0.13);
            word-wrap: break-word;
            border: 1px solid #ddd;
        }
        .chat-box {
            display: flex;
            width: 100%;
        }
        .timestamp {
            font-size: 0.75rem;
            color: #999;
            margin-top: 3px;
        }
        .sender-name {
            font-weight: 600;
            margin-bottom: 3px;
            font-size: 0.85rem;
            color: #555;
        }
        .reply-button-container {
            border-top: 1px solid #ddd;
            padding-top: 10px;
            text-align: right;
        }
        .btn-primary {
            background-color: #128c7e;
            border-color: #128c7e;
        }
        .btn-primary:hover {
            background-color: #075e54;
            border-color: #075e54;
        }
        a.btn-secondary {
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
<div class="chat-container">
    <div class="chat-header">
        Conversation with <?php echo htmlspecialchars($timeline[0]['email'] ?? $email); ?>
    </div>
    <a href="emails.php" class="btn btn-secondary">Back to Emails</a>
    <div class="chat-messages">
    <?php foreach ($timeline as $msg): ?>
        <div class="chat-box <?php echo !empty($msg['is_reply']) ? 'justify-content-end' : 'justify-content-start'; ?>">
            <div class="<?php echo !empty($msg['is_reply']) ? 'message-right' : 'message-left'; ?>">
                <div class="sender-name">
                    <?php
                        echo !empty($msg['is_reply']) 
                            ? htmlspecialchars($msg['first_name'] . ' ' . $msg['last_name'])
                            : htmlspecialchars($msg['name']);
                    ?>
                </div>
                <div><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                <div class="timestamp">
                    <?php echo date("M j, Y g:i a", strtotime($msg['submitted_at'])); ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
    <div class="reply-button-container">
        <?php $last_id = end($message_ids); ?>
        <a href="reply_contact.php?id=<?php echo $last_id; ?>" class="btn btn-primary">Reply</a>
    </div>
</div>
</body>
</html>
