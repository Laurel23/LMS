<?php
session_start();
include "connection.php";

if (!isset($_SESSION['staff'])) {
    header("Location: staff_login.php");
    exit;
}

$success_message = "";
$error_message = "";

// Determine which thread to expand after reply submission
$expand_thread_id = null;
if (isset($_GET['expand'])) {
    $expand_thread_id = intval($_GET['expand']);
}

// Handle new reminder submission from staff
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reminder'])) {
    $student_reg_no = trim($_POST['student_reg_no'] ?? '');
    $reminder_message = trim($_POST['reminder_message'] ?? '');
    $staff_id = $_SESSION['staff_id'] ?? null;

    if (!$student_reg_no || !$reminder_message) {
        $error_message = "Please provide both student registration number and reminder message.";
    } elseif (!$staff_id) {
        $error_message = "Staff not authenticated properly.";
    } else {
        // Insert reminder as feedback with is_staff_only=0 to show in student inbox
        $stmt = $db->prepare("INSERT INTO feedback (full_name, message, submitted_at, is_staff_only) VALUES (?, ?, NOW(), 0)");
        // Fetch student name for full_name field
        $stmt_student = $db->prepare("SELECT CONCAT(first_name, ' ', last_name) AS full_name FROM users WHERE registration_no = ?");
        $stmt_student->bind_param("s", $student_reg_no);
        $stmt_student->execute();
        $stmt_student->bind_result($student_name);
        $stmt_student->fetch();
        $stmt_student->close();

        if ($stmt) {
            $stmt->bind_param("ss", $student_name, $reminder_message);
            if ($stmt->execute()) {
                $success_message = "Reminder sent successfully to student " . htmlspecialchars($student_reg_no) . ".";
            } else {
                $error_message = "Failed to send reminder: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $error_message = "Failed to prepare statement: " . $db->error;
        }
    }
}

// Handle delete feedback request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_feedback_id'])) {
    $delete_feedback_id = intval($_POST['delete_feedback_id']);
    // First delete related replies to avoid foreign key constraint error
    $stmt_delete_replies = $db->prepare("DELETE FROM feedback_replies WHERE feedback_id = ?");
    if ($stmt_delete_replies) {
        $stmt_delete_replies->bind_param("i", $delete_feedback_id);
        $stmt_delete_replies->execute();
        $stmt_delete_replies->close();
    }
    // Then delete the feedback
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
}

// Handle reply submission from staff
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_message'], $_POST['feedback_id'])) {
    // Detect if request is AJAX
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    $reply_message = trim($_POST['reply_message']);
    $feedback_id = intval($_POST['feedback_id']);
    $staff_id = $_SESSION['staff_id'] ?? null;

    if ($reply_message === '') {
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Reply message cannot be empty.']);
            exit;
        } else {
            $error_message = "Reply message cannot be empty.";
        }
    } elseif (!$staff_id) {
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Staff not authenticated.']);
            exit;
        } else {
            $error_message = "Staff not authenticated.";
        }
    } else {
        // Check for duplicate reply before inserting
        $stmt_check = $db->prepare("SELECT COUNT(*) FROM feedback_replies WHERE feedback_id = ? AND reply_message = ? AND staff_id = ?");
        if ($stmt_check) {
            $stmt_check->bind_param("iss", $feedback_id, $reply_message, $staff_id);
            $stmt_check->execute();
            $stmt_check->bind_result($count);
            $stmt_check->fetch();
            $stmt_check->close();

            if ($count > 0) {
                if ($is_ajax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'Duplicate reply detected. Reply not sent.']);
                    exit;
                } else {
                    $error_message = "Duplicate reply detected. Reply not sent.";
                }
            } else {
                // Insert reply into feedback_replies table with is_staff_only=0 to show in student inbox
                $stmt_insert = $db->prepare("INSERT INTO feedback_replies (feedback_id, reply_message, staff_id, replied_at, is_staff_only) VALUES (?, ?, ?, NOW(), 0)");
                if ($stmt_insert) {
                    $stmt_insert->bind_param("iss", $feedback_id, $reply_message, $staff_id);
                    if ($stmt_insert->execute()) {
                        if ($is_ajax) {
                            // Return success JSON with reply data
                            header('Content-Type: application/json');
                            echo json_encode([
                                'success' => true,
                                'reply' => [
                                    'message' => htmlspecialchars($reply_message),
                                    'submitted_at' => date("M j, Y g:i a"),
                                    'name' => 'You'
                                ]
                            ]);
                            exit;
                        } else {
                            // Redirect to same page with expand query param to keep thread open
                            header("Location: " . $_SERVER['PHP_SELF'] . "?expand=" . $feedback_id);
                            exit;
                        }
                    } else {
                        if ($is_ajax) {
                            header('Content-Type: application/json');
                            echo json_encode(['success' => false, 'error' => 'Failed to send reply: ' . $stmt_insert->error]);
                            exit;
                        } else {
                            $error_message = "Failed to send reply: " . $stmt_insert->error;
                        }
                    }
                    $stmt_insert->close();
                } else {
                    if ($is_ajax) {
                        header('Content-Type: application/json');
                        echo json_encode(['success' => false, 'error' => 'Failed to prepare reply statement: ' . $db->error]);
                        exit;
                    } else {
                        $error_message = "Failed to prepare reply statement: " . $db->error;
                    }
                }
            }
        } else {
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Failed to prepare duplicate check statement: ' . $db->error]);
                exit;
            } else {
                $error_message = "Failed to prepare duplicate check statement: " . $db->error;
            }
        }
    }
}

$senders = [];
$sql_senders = "SELECT f.registration_no, MIN(f.full_name) AS full_name
                FROM feedback f
                WHERE f.is_staff_only = 0
                GROUP BY f.registration_no
                ORDER BY full_name ASC";
$result_senders = $db->query($sql_senders);
if ($result_senders) {
    while ($row = $result_senders->fetch_assoc()) {
        $senders[] = $row;
    }
}

// Fetch all students for the reminder dropdown
$all_students = [];
$sql_students = "SELECT registration_no, CONCAT(first_name, ' ', last_name) AS full_name FROM users ORDER BY first_name ASC, last_name ASC";
$result_students = $db->query($sql_students);
if ($result_students) {
    while ($row = $result_students->fetch_assoc()) {
        $all_students[] = $row;
    }
}

function fetch_message_thread($db, $registration_no) {
    $threads = [];
    $sql = "SELECT f.id AS feedback_id, f.full_name AS full_name, f.message, f.submitted_at, f.staff_id, f.parent_feedback_id
            FROM feedback f
            WHERE f.registration_no = ? AND f.is_staff_only = 0 AND f.message IS NOT NULL AND f.message != ''
            ORDER BY f.submitted_at DESC";

    $stmt = $db->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("s", $registration_no);
        $stmt->execute();
        $result = $stmt->get_result();
        $seen_feedbacks = [];
        while ($row = $result->fetch_assoc()) {
            if ($row['parent_feedback_id'] === null) {
                $key = $row['message'] . '|' . $row['submitted_at'];
                if (!isset($seen_feedbacks[$key])) {
                    $threads[$row['feedback_id']] = [
                        'id' => $row['feedback_id'],
                        'name' => $row['full_name'],
                        'message' => $row['message'],
                        'submitted_at' => $row['submitted_at'],
                        'staff_id' => $row['staff_id'],
                        'replies' => []
                    ];
                    $seen_feedbacks[$key] = true;
                }
            }
        }
        $stmt->close();
    }

    // Fetch replies from feedback_replies table and attach to threads
    if (!empty($threads)) {
        $replies_sql = "SELECT fr.id, fr.feedback_id, fr.reply_message, fr.replied_at, s.first_name, s.last_name
                        FROM feedback_replies fr
                        LEFT JOIN staff_users s ON fr.staff_id = s.id
                        WHERE fr.feedback_id IN (" . implode(',', array_keys($threads)) . ")
                        ORDER BY fr.replied_at ASC";

        $replies_result = $db->query($replies_sql);
        if ($replies_result) {
            while ($reply = $replies_result->fetch_assoc()) {
                $feedback_id = $reply['feedback_id'];
                if (isset($threads[$feedback_id])) {
                    $threads[$feedback_id]['replies'][] = [
                        'id' => $reply['id'],
                        'name' => $reply['first_name'] ? trim($reply['first_name'] . ' ' . $reply['last_name']) : 'Staff',
                        'message' => $reply['reply_message'],
                        'submitted_at' => $reply['replied_at'],
                        'staff_id' => null
                    ];
                }
            }
        }
    }
    return $threads;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Communications Center - Feedback from Students</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
<div class="container mt-4">
    <div class="mb-3" style="position: sticky; top: 10px; z-index: 1050; background-color: white; padding: 10px; border-radius: 5px;">
        <a href="staff_index.php" class="btn btn-secondary"><i class="bi bi-speedometer2"></i> Dashboard</a>
    </div>
    <h2><i class="bi bi-chat-left-text"></i> Feedback from Students</h2>
    <?php if ($success_message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    <?php if ($error_message): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <?php if (!empty($senders)): ?>
        <div class="accordion" id="sendersAccordion">
<?php foreach ($senders as $index => $sender): ?>
                <?php $thread = fetch_message_thread($db, $sender['full_name']); ?>
                <div class="accordion-item">
                    <h2 class="accordion-header" id="heading<?php echo $index; ?>">
                        <?php
                            $is_expanded = ($expand_thread_id !== null && $expand_thread_id === array_key_first($thread));
                            $button_class = $is_expanded ? 'accordion-button' : 'accordion-button collapsed';
                            $aria_expanded = $is_expanded ? 'true' : 'false';
                            $collapse_class = $is_expanded ? 'accordion-collapse collapse show' : 'accordion-collapse collapse';
                        ?>
                        <button class="<?php echo $button_class; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $index; ?>" aria-expanded="<?php echo $aria_expanded; ?>" aria-controls="collapse<?php echo $index; ?>">
                            <?php echo htmlspecialchars($sender['full_name']); ?>
                        </button>
                    </h2>
                    <div id="collapse<?php echo $index; ?>" class="<?php echo $collapse_class; ?>" aria-labelledby="heading<?php echo $index; ?>" data-bs-parent="#sendersAccordion">
                        <div class="accordion-body" style="background-color: #f8f9fa;">
                            <div class="chat-messages" style="max-height: 300px; overflow-y: auto;">
                                <?php foreach ($thread as $feedback_id => $msg): ?>
                                    <div class="mb-2 p-2 <?php echo !empty($msg['staff_id']) ? 'text-start bg-light rounded' : 'text-end bg-white rounded'; ?>">
                                        <div class="fw-bold" style="font-size: 0.9rem;">
                                            <?php echo !empty($msg['staff_id']) ? htmlspecialchars($msg['name']) : 'Staff'; ?>
                                        </div>
                                        <div><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;">
                                            <?php echo date("M j, Y g:i a", strtotime($msg['submitted_at'])); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="mt-3 text-end">
                                <form method="POST" style="margin-top: 10px;">
                                    <label for="reply_message_<?php echo $index; ?>" class="form-label fw-bold">Write your reply here...</label>
                                    <textarea id="reply_message_<?php echo $index; ?>" name="reply_message" class="form-control" rows="3" placeholder="Write your reply here..." required style="border-radius: 12px; padding: 10px;"></textarea>
                                    <input type="hidden" name="feedback_id" value="<?php echo $feedback_id; ?>" />
                                    <button type="submit" class="btn btn-primary mt-2" style="border-radius: 12px;">Send Reply</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="text-muted">No feedback messages found.</p>
    <?php endif; ?>

    <div class="mt-4">
        <h4>Send Reminder to Student</h4>
        <form method="POST" action="staff_communications_center.php">
            <div class="mb-3">
                <label for="student_reg_no" class="form-label">Student Registration Number</label>
                <select class="form-select" id="student_reg_no" name="student_reg_no" required>
                    <option value="" disabled selected>Select a student</option>
                    <?php foreach ($all_students as $student): ?>
                        <option value="<?php echo htmlspecialchars($student['registration_no']); ?>">
                            <?php echo htmlspecialchars($student['full_name'] . " (" . $student['registration_no'] . ")"); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label for="reminder_message" class="form-label">Reminder Message</label>
                <textarea class="form-control" id="reminder_message" name="reminder_message" rows="4" required style="border-radius: 12px; padding: 10px;"></textarea>
            </div>
            <button type="submit" name="send_reminder" class="btn btn-success">Send Reminder</button>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Attach submit event listener to all reply forms
    document.querySelectorAll('form').forEach(function(form) {
        if (form.querySelector('textarea[name="reply_message"]')) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();

                const textarea = form.querySelector('textarea[name="reply_message"]');
                const feedbackIdInput = form.querySelector('input[name="feedback_id"]');
                const sendButton = form.querySelector('button[type="submit"]');
                const feedbackId = feedbackIdInput ? feedbackIdInput.value : null;
                const replyMessage = textarea.value.trim();

                if (!replyMessage) {
                    alert('Reply message cannot be empty.');
                    return;
                }

                // Disable send button to prevent multiple submissions
                sendButton.disabled = true;

                // Prepare form data
                const formData = new FormData();
                formData.append('reply_message', replyMessage);
                formData.append('feedback_id', feedbackId);

                // Send AJAX request
fetch(window.location.pathname, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Append new reply to the thread
                        const chatMessages = form.closest('.accordion-body').querySelector('.chat-messages');
                        const newReplyDiv = document.createElement('div');
                        newReplyDiv.classList.add('mb-2', 'p-2', 'text-end', 'bg-white', 'rounded');
                        newReplyDiv.innerHTML = `
                            <div class="fw-bold" style="font-size: 0.9rem;">${data.reply.name}</div>
                            <div>${data.reply.message}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">${data.reply.submitted_at}</div>
                        `;
                        chatMessages.appendChild(newReplyDiv);

                        // Clear textarea immediately
                        textarea.value = '';
                        // Scroll to bottom
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    } else {
                        alert(data.error || 'Failed to send reply.');
                    }
                    // Re-enable send button
                    sendButton.disabled = false;
                })
                .catch(() => {
                    alert('Failed to send reply due to network error.');
                    // Re-enable send button
                    sendButton.disabled = false;
                });
            });
        }
    });
});
</script>
</body>
</html>
