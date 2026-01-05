<?php
session_start();
include 'staff_session_check.php';
include 'connection.php';


$senders = [];
$sql_senders = "SELECT DISTINCT email, name FROM contact_messages ORDER BY email ASC";
$result_senders = mysqli_query($db, $sql_senders);
while ($row = mysqli_fetch_assoc($result_senders)) {
    $senders[] = $row;
}

// Function to fetch message thread for a sender by email
function fetch_message_thread($db, $email) {
    $stmt = $db->prepare("SELECT id, name, email, phone, message, submitted_at FROM contact_messages WHERE email = ? ORDER BY submitted_at ASC");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $contact_messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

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

        $bind_names = [];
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

    usort($timeline, function($a, $b) {
        return strtotime($a['submitted_at']) <=> strtotime($b['submitted_at']);
    });

    return $timeline;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Emails | Booker Library Staff</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="bi bi-envelope"></i> Emails</h2>
        <a href="staff_index.php" class="btn btn-primary">Dashboard</a>
    </div>
    <div class="accordion" id="sendersAccordion">
        <?php if (!empty($senders)): ?>
            <?php foreach ($senders as $index => $sender): ?>
                <?php
            $thread = fetch_message_thread($db, $sender['email']);
            $last_message_id = end($thread)['id'] ?? null;
                ?>
                <div class="accordion-item">
                    <h2 class="accordion-header" id="heading<?php echo $index; ?>">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $index; ?>" aria-expanded="false" aria-controls="collapse<?php echo $index; ?>">
                            <?php echo htmlspecialchars($sender['name']) . " (" . htmlspecialchars($sender['email']) . ")"; ?>
                        </button>
                    </h2>
                    <div id="collapse<?php echo $index; ?>" class="accordion-collapse collapse" aria-labelledby="heading<?php echo $index; ?>" data-bs-parent="#sendersAccordion">
                        <div class="accordion-body" style="background-color: #f8f9fa;">
                            <div class="chat-messages" style="max-height: 300px; overflow-y: auto;">
                                <?php foreach ($thread as $msg): ?>
                                    <div class="mb-2 p-2 <?php echo !empty($msg['is_reply']) ? 'text-end bg-white rounded' : 'text-start bg-light rounded'; ?>">
                                        <div class="fw-bold" style="font-size: 0.9rem;">
                                            <?php
                                                echo !empty($msg['is_reply']) 
                                                    ? htmlspecialchars($msg['first_name'] . ' ' . $msg['last_name'])
                                                    : htmlspecialchars($msg['name']);
                                            ?>
                                        </div>
                                        <div><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;">
                                            <?php echo date("M j, Y g:i a", strtotime($msg['submitted_at'])); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="mt-3 text-end">
                                <?php if ($last_message_id): ?>
                                    <a href="reply_contact.php?id=<?php echo $last_message_id; ?>" class="btn btn-primary btn-sm">Reply</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-muted">No senders found.</p>
        <?php endif; ?>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
