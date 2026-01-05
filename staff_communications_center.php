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

// Handle new feedback submission from staff
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_feedback_message'], $_POST['student_reg_no_for_feedback'])) {
    $new_feedback_message = trim($_POST['new_feedback_message']);
    $student_reg_no_for_feedback = trim($_POST['student_reg_no_for_feedback']);
    $staff_id = $_SESSION['staff_id'] ?? null;

    if (!$new_feedback_message || !$student_reg_no_for_feedback) {
        $error_message = "Please provide both student registration number and feedback message.";
    } elseif (!$staff_id) {
        $error_message = "Staff not authenticated properly.";
    } else {
        // Check for duplicate feedback from the same staff to the same student with the same message in the last 5 minutes
        $stmt_check = $db->prepare("SELECT COUNT(*) FROM feedback WHERE staff_id = ? AND registration_no = ? AND message = ? AND submitted_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
        if ($stmt_check) {
            $stmt_check->bind_param("iss", $staff_id, $student_reg_no_for_feedback, $new_feedback_message);
            $stmt_check->execute();
            $stmt_check->bind_result($count);
            $stmt_check->fetch();
            $stmt_check->close();

            if ($count > 0) {
                $error_message = "Duplicate feedback detected. Please wait before sending the same message again.";
            } else {
                // Find latest student feedback id for this student to set as parent_feedback_id
                $parent_feedback_id = null;
                $stmt_parent = $db->prepare("SELECT id FROM feedback WHERE registration_no = ? AND staff_id IS NULL AND is_staff_only = 0 ORDER BY submitted_at DESC LIMIT 1");
                if ($stmt_parent) {
                    $stmt_parent->bind_param("s", $student_reg_no_for_feedback);
                    $stmt_parent->execute();
                    $stmt_parent->bind_result($parent_id);
                    if ($stmt_parent->fetch()) {
                        $parent_feedback_id = $parent_id;
                    }
                    $stmt_parent->close();
                }

                if ($parent_feedback_id === null) {
                    // No existing student feedback, insert as new feedback with parent_feedback_id null
                    $stmt_insert_feedback = $db->prepare("INSERT INTO feedback (full_name, registration_no, message, submitted_at, staff_id, is_staff_only, parent_feedback_id) VALUES (?, ?, ?, NOW(), ?, 0, NULL)");
                    if ($stmt_insert_feedback) {
                        $staff_full_name = $_SESSION['staff_name'] ?? 'Staff';
                        $stmt_insert_feedback->bind_param("sssi", $staff_full_name, $student_reg_no_for_feedback, $new_feedback_message, $staff_id);
                        if ($stmt_insert_feedback->execute()) {
                            $success_message = "Feedback sent successfully.";
                        } else {
                            $error_message = "Failed to send feedback: " . $stmt_insert_feedback->error;
                        }
                        $stmt_insert_feedback->close();
                    } else {
                        $error_message = "Failed to prepare feedback insert statement: " . $db->error;
                    }
                } else {
                    // Insert staff message as a reply with parent_feedback_id set
                    $stmt_insert_reply = $db->prepare("INSERT INTO feedback_replies (feedback_id, reply_message, staff_id, replied_at, is_staff_only) VALUES (?, ?, ?, NOW(), 0)");
                    if ($stmt_insert_reply) {
                        $stmt_insert_reply->bind_param("iss", $parent_feedback_id, $new_feedback_message, $staff_id);
                        if ($stmt_insert_reply->execute()) {
                            $success_message = "Feedback sent successfully.";
                        } else {
                            $error_message = "Failed to send feedback reply: " . $stmt_insert_reply->error;
                        }
                        $stmt_insert_reply->close();
                    } else {
                        $error_message = "Failed to prepare feedback reply insert statement: " . $db->error;
                    }
                }
            }
        } else {
            $error_message = "Failed to prepare duplicate check statement: " . $db->error;
        }
    }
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
        // Check for duplicate reminder from the same staff to the same student with the same message in the last 5 minutes
        $stmt_check = $db->prepare("SELECT COUNT(*) FROM staff_reminders WHERE staff_id = ? AND student_reg_no = ? AND reminder_message = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
        if ($stmt_check) {
            $stmt_check->bind_param("iss", $staff_id, $student_reg_no, $reminder_message);
            $stmt_check->execute();
            $stmt_check->bind_result($count);
            $stmt_check->fetch();
            $stmt_check->close();

            if ($count > 0) {
                $error_message = "Duplicate reminder detected. Please wait before sending the same reminder again.";
            } else {
                // Insert reminder into staff_reminders table to show in student inbox reminders section
                $stmt = $db->prepare("INSERT INTO staff_reminders (student_reg_no, staff_id, reminder_message, created_at) VALUES (?, ?, ?, NOW())");

                if ($stmt) {
                    $stmt->bind_param("sis", $student_reg_no, $staff_id, $reminder_message);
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
        } else {
            $error_message = "Failed to prepare duplicate check statement: " . $db->error;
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
    // Then delete the feedback itself
    $stmt_delete_feedback = $db->prepare("DELETE FROM feedback WHERE id = ?");
    if ($stmt_delete_feedback) {
        $stmt_delete_feedback->bind_param("i", $delete_feedback_id);
        $stmt_delete_feedback->execute();
        $stmt_delete_feedback->close();
        $success_message = "Feedback thread deleted successfully.";
    } else {
        $error_message = "Failed to prepare feedback delete statement: " . $db->error;
    }
}

// Handle reply message submission
$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

$reply_message = trim($_POST['reply_message'] ?? '');
$feedback_id = intval($_POST['feedback_id'] ?? 0);
$staff_id = $_SESSION['staff_id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reply_message !== '' && $feedback_id > 0) {
    if (!$staff_id) {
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
    // Fetch all feedback messages for the registration_no including staff sent messages
    $sql = "SELECT f.id AS feedback_id, f.full_name AS full_name, f.message, f.submitted_at, f.staff_id, f.parent_feedback_id, f.is_staff_only
            FROM feedback f
            WHERE f.registration_no = ? AND f.message IS NOT NULL AND f.message != ''
            ORDER BY f.submitted_at ASC";

    $stmt = $db->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("s", $registration_no);
        $stmt->execute();
        $result = $stmt->get_result();
        $seen_feedbacks = [];
        while ($row = $result->fetch_assoc()) {
            // Use message content + submitted_at as key to avoid duplicates
            $key = $row['message'] . '|' . $row['submitted_at'];
            if (!isset($seen_feedbacks[$key])) {
                $threads[$row['feedback_id']] = [
                    'id' => $row['feedback_id'],
                    'name' => $row['full_name'],
                    'message' => $row['message'],
                    'submitted_at' => $row['submitted_at'],
                    'staff_id' => $row['staff_id'],
                    'is_staff_only' => $row['is_staff_only'],
                    'parent_feedback_id' => $row['parent_feedback_id'],
                    'replies' => []
                ];
                $seen_feedbacks[$key] = true;
            }
        }
        $stmt->close();
    }

    // Fetch replies from feedback_replies table and attach to threads
    if (!empty($threads)) {
        $feedback_ids = array_keys($threads);
        $replies_sql = "SELECT fr.id, fr.feedback_id, fr.reply_message, fr.replied_at, s.first_name, s.last_name
                        FROM feedback_replies fr
                        LEFT JOIN staff_users s ON fr.staff_id = s.id
                        WHERE fr.feedback_id IN (" . implode(',', $feedback_ids) . ")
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

        // Fetch replies from student_feedback_replies table and attach to threads
        $student_replies_sql = "SELECT sfr.id, sfr.feedback_id, sfr.reply_message, sfr.replied_at, u.first_name, u.last_name
                                FROM student_feedback_replies sfr
                                LEFT JOIN users u ON sfr.student_reg_no = u.registration_no
                                WHERE sfr.feedback_id IN (" . implode(',', $feedback_ids) . ")
                                ORDER BY sfr.replied_at ASC";

        $student_replies_result = $db->query($student_replies_sql);
        if ($student_replies_result) {
            while ($reply = $student_replies_result->fetch_assoc()) {
                $feedback_id = $reply['feedback_id'];
                if (isset($threads[$feedback_id])) {
                    $threads[$feedback_id]['replies'][] = [
                        'id' => $reply['id'],
                        'name' => $reply['first_name'] ? trim($reply['first_name'] . ' ' . $reply['last_name']) : 'Student',
                        'message' => $reply['reply_message'],
                        'submitted_at' => $reply['replied_at'],
                        'staff_id' => null
                    ];
                }
            }
        }

        // Sort replies by submitted_at for each thread
        foreach ($threads as &$thread) {
            usort($thread['replies'], function ($a, $b) {
                return strtotime($a['submitted_at']) - strtotime($b['submitted_at']);
            });
        }
        unset($thread);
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
        <div id="successAlert" class="alert alert-success" style="transition: opacity 0.5s ease;"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    <?php if ($error_message): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

<?php if (!empty($senders)): ?>
        <div class="accordion" id="sendersAccordion">
<?php foreach ($senders as $index => $sender): ?>
                <?php $thread = fetch_message_thread($db, $sender['registration_no']); ?>
                <div class="accordion-item">
                    <h2 class="accordion-header d-flex justify-content-between align-items-center" id="heading<?php echo $index; ?>">
                        <?php
                            $first_feedback_id = array_key_first($thread);
                            $is_expanded = ($expand_thread_id !== null && $expand_thread_id === $first_feedback_id);
                            $button_class = $is_expanded ? 'accordion-button' : 'accordion-button collapsed';
                            $aria_expanded = $is_expanded ? 'true' : 'false';
                            $collapse_class = $is_expanded ? 'accordion-collapse collapse show' : 'accordion-collapse collapse';
                        ?>
                        <button class="<?php echo $button_class; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $index; ?>" aria-expanded="<?php echo $aria_expanded; ?>" aria-controls="collapse<?php echo $index; ?>">
                            <?php echo htmlspecialchars($sender['full_name']); ?>
                        </button>
                        <form method="POST" onsubmit="return confirm('Are you sure you want to delete this entire thread?');" style="margin: 0;">
                            <input type="hidden" name="delete_feedback_id" value="<?php echo htmlspecialchars($first_feedback_id); ?>" />
                            <button type="submit" class="btn btn-danger btn-sm" title="Delete Thread"><i class="bi bi-trash"></i></button>
                        </form>
                    </h2>
                    <div id="collapse<?php echo $index; ?>" class="<?php echo $collapse_class; ?>" aria-labelledby="heading<?php echo $index; ?>" data-bs-parent="#sendersAccordion">
                        <div class="accordion-body" style="background-color: #f8f9fa;">
<div class="chat-messages" style="max-height: 300px; overflow-y: auto;" id="chatMessages<?php echo $index; ?>">
                                <?php foreach ($thread as $feedback_id => $msg): ?>
                                    <?php
                                        // Determine if message is from staff or student
                                        $is_sender = !empty($msg['staff_id']);
                                        $alignment_class = $is_sender ? 'text-end bg-white rounded' : 'text-start bg-light rounded';
                                        $name_display = $is_sender ? 'You' : htmlspecialchars($msg['name']);
                                    ?>
                                    <div class="mb-2 p-2 <?php echo $alignment_class; ?>" style="max-width: 70%; <?php echo $is_sender ? 'margin-left: auto;' : 'margin-right: auto;'; ?>">
                                        <div class="fw-bold" style="font-size: 0.9rem;">
                                            <?php echo $name_display; ?>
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
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Scroll chat messages containers to bottom to show newest messages
    <?php foreach ($senders as $index => $sender): ?>
    var chatMessages = document.getElementById('chatMessages<?php echo $index; ?>');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
    <?php endforeach; ?>
});
</script>
    <?php else: ?>
        <p class="text-muted">No feedback messages found.</p>
    <?php endif; ?>

    <!-- Removed Send New Feedback to Student section as per user request -->
    <div class="mt-4">
        <h4>Send Reminder to Student</h4>
        <form method="POST" action="staff_communications_center.php">
            <div class="mb-3">
                <label for="student_reg_no_for_reminder" class="form-label">Student Registration Number</label>
                <select class="form-select" id="student_reg_no_for_reminder" name="student_reg_no" required>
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
            <button type="submit" name="send_reminder" class="btn btn-warning">Send Reminder</button>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Auto-hide success alert after 30 seconds
    const successAlert = document.getElementById('successAlert');
    if (successAlert) {
        setTimeout(() => {
            // Fade out effect
            successAlert.style.opacity = '0';
            setTimeout(() => {
                successAlert.style.display = 'none';
            }, 500);
        }, 30000);
    }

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
                        newReplyDiv.innerHTML = '<div class="fw-bold" style="font-size: 0.9rem;">You</div><div>' + data.reply.message + '</div><div class="text-muted" style="font-size: 0.75rem;">' + data.reply.submitted_at + '</div>';
                        chatMessages.appendChild(newReplyDiv);
                        textarea.value = '';
                        sendButton.disabled = false;
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    } else {
                        alert('Error: ' + data.error);
                        sendButton.disabled = false;
                    }
                })
                .catch(error => {
                    alert('Error sending reply: ' + error);
                    sendButton.disabled = false;
                });
            });
        }
    });
});
</script>
</body>
</html>
