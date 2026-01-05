<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
error_reporting(0);
ini_set('display_errors', 0);
include "connection.php";

if (!isset($_SESSION['student_reg_no'])) {
    header("Location: student_login.php");
    exit;
}

$success_message = "";
$error_message = "";

// Determine which thread to expand after reply submission
$expand_thread_id = null;
if (isset($_GET['expand'])) {
    $expand_thread_id = intval($_GET['expand']);
}

// Handle new feedback submission from student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_feedback_message'])) {
    $new_feedback_message = trim($_POST['new_feedback_message']);
    if ($new_feedback_message === '') {
        $error_message = "Feedback message cannot be empty.";
    } else {
        // Check for duplicate feedback from the same student with the same message in the last 5 minutes
        $stmt_check = $db->prepare("SELECT COUNT(*) FROM feedback WHERE registration_no = ? AND message = ? AND submitted_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
        if ($stmt_check) {
            $stmt_check->bind_param("ss", $_SESSION['student_reg_no'], $new_feedback_message);
            $stmt_check->execute();
            $stmt_check->bind_result($count);
            $stmt_check->fetch();
            $stmt_check->close();

            if ($count > 0) {
                $error_message = "Duplicate feedback detected. Please wait before sending the same message again.";
            } else {
                $stmt_insert_feedback = $db->prepare("INSERT INTO feedback (full_name, registration_no, message, submitted_at) VALUES (?, ?, ?, NOW())");
                if ($stmt_insert_feedback) {
                    $stmt_insert_feedback->bind_param("sss", $_SESSION['student_name'], $_SESSION['student_reg_no'], $new_feedback_message);
                    if ($stmt_insert_feedback->execute()) {
                        $success_message = "Feedback sent successfully.";
                    } else {
                        $error_message = "Failed to send feedback: " . $stmt_insert_feedback->error;
                    }
                    $stmt_insert_feedback->close();
                } else {
                    $error_message = "Failed to prepare feedback insert statement: " . $db->error;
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
    // Then delete the feedback
    $stmt_delete = $db->prepare("DELETE FROM feedback WHERE id = ? AND registration_no = ?");
    if ($stmt_delete) {
        $stmt_delete->bind_param("is", $delete_feedback_id, $_SESSION['student_reg_no']);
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

// Handle reply submission from student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_message'], $_POST['feedback_id'])) {
    // Detect if request is AJAX
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    $reply_message = trim($_POST['reply_message']);
    $feedback_id = intval($_POST['feedback_id']);

    if ($reply_message === '') {
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Reply message cannot be empty.']);
            exit;
        } else {
            $error_message = "Reply message cannot be empty.";
        }
    } else {
        // Check for duplicate reply before inserting
        $stmt_check = $db->prepare("SELECT COUNT(*) FROM feedback_replies WHERE feedback_id = ? AND reply_message = ?");
        if ($stmt_check) {
            $stmt_check->bind_param("is", $feedback_id, $reply_message);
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
                // Insert reply into feedback_replies table with staff_id as NULL for student replies
                $staff_id = null;
                $stmt_insert = $db->prepare("INSERT INTO feedback_replies (feedback_id, reply_message, staff_id, replied_at) VALUES (?, ?, ?, NOW())");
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
$senders = [];
// Fetch distinct senders: students and staff feedback threads for this student
$sql_senders = "
    SELECT DISTINCT
        CASE
            WHEN staff_id IS NOT NULL THEN 'staff'
            ELSE registration_no
        END AS sender_id,
        CASE
            WHEN staff_id IS NOT NULL THEN 'Staff'
            ELSE full_name
        END AS sender_name
    FROM feedback
    WHERE registration_no = ? AND is_staff_only = 0
    ORDER BY sender_name ASC
";
$stmt_senders = $db->prepare($sql_senders);
if ($stmt_senders) {
    $stmt_senders->bind_param("s", $_SESSION['student_reg_no']);
    $stmt_senders->execute();
    $result_senders = $stmt_senders->get_result();
    while ($row = $result_senders->fetch_assoc()) {
        $senders[] = ['registration_no' => $row['sender_id'], 'full_name' => $row['sender_name']];
    }
    $stmt_senders->close();
}

// Function to fetch message thread for a sender by registration_no
function fetch_message_thread($db, $registration_no) {
    $threads = [];
    if ($registration_no === 'staff') {
        // Fetch all staff feedback for the logged-in student
        $sql = "SELECT f.id AS feedback_id, f.full_name AS name, f.message, f.submitted_at, f.staff_id, f.registration_no, f.parent_feedback_id
                FROM feedback f
                WHERE f.registration_no = ? AND f.staff_id IS NOT NULL AND f.message IS NOT NULL AND f.message != '' AND f.is_staff_only = 0
                ORDER BY f.submitted_at ASC";
        $stmt = $db->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("s", $_SESSION['student_reg_no']);
            $stmt->execute();
            $result = $stmt->get_result();
            $seen_feedbacks = [];
            while ($row = $result->fetch_assoc()) {
                if ($row['parent_feedback_id'] === null) {
                    $key = $row['message'] . '|' . $row['submitted_at'];
                    if (!isset($seen_feedbacks[$key])) {
                        $threads[$row['feedback_id']] = [
                            'id' => $row['feedback_id'],
                            'name' => $row['name'],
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
    } else {
        $sql = "SELECT f.id AS feedback_id, f.full_name AS name, f.message, f.submitted_at, f.staff_id, f.registration_no, f.parent_feedback_id
                FROM feedback f
                WHERE (f.registration_no = ? OR f.staff_id = ?) AND f.message IS NOT NULL AND f.message != '' AND f.is_staff_only = 0
                ORDER BY f.submitted_at ASC";
        $stmt = $db->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("ss", $registration_no, $registration_no);
            $stmt->execute();
            $result = $stmt->get_result();
            $seen_feedbacks = [];
            while ($row = $result->fetch_assoc()) {
                if ($row['parent_feedback_id'] === null) {
                    $key = $row['message'] . '|' . $row['submitted_at'];
                    if (!isset($seen_feedbacks[$key])) {
                        $threads[$row['feedback_id']] = [
                            'id' => $row['feedback_id'],
                            'name' => $row['name'],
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
    <title>Feedback from Students</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
<div class="container mt-4">
    <h2><i class="bi bi-chat-left-text"></i> Feedback from Students</h2>
    <?php if (!empty($senders)): ?>
<div class="accordion" id="sendersAccordion">
            <?php foreach ($senders as $index => $sender): ?>
                <?php $thread = fetch_message_thread($db, $sender['registration_no']); ?>
                <div class="accordion-item">
            <h2 class="accordion-header" id="heading<?php echo $index; ?>">
                <?php
                    // Determine if this thread should be expanded
                    $is_expanded = ($expand_thread_id !== null && in_array($expand_thread_id, array_keys($thread)));
                    $button_class = $is_expanded ? 'accordion-button' : 'accordion-button collapsed';
                    $aria_expanded = $is_expanded ? 'true' : 'false';
                    $collapse_class = $is_expanded ? 'accordion-collapse collapse show' : 'accordion-collapse collapse';
                ?>
                <button class="<?php echo $button_class; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $index; ?>" aria-expanded="<?php echo $aria_expanded; ?>" aria-controls="collapse<?php echo $index; ?>">
                    <?php echo htmlspecialchars($sender['full_name']); ?>
                </button>
            </h2>
            <div id="collapse<?php echo $index; ?>" class="<?php echo $collapse_class; ?>" aria-labelledby="heading<?php echo $index; ?>">
                <div class="accordion-body" style="background-color: #f8f9fa;">
                            <div class="chat-messages" style="max-height: 300px; overflow-y: auto;" id="chatMessages<?php echo $index; ?>">
                                <?php foreach ($thread as $feedback_id => $msg): ?>
                                    <?php
                                        // Determine if message is from sender (student) or staff
                                        $is_sender = empty($msg['staff_id']);
                                        $alignment_class = $is_sender ? 'text-start bg-light rounded' : 'text-end bg-white rounded';
                                        $name_display = $is_sender ? htmlspecialchars($msg['name']) : 'Staff';
                                    ?>
                                    <div class="mb-2 p-2 <?php echo $alignment_class; ?>" style="max-width: 70%; <?php echo $is_sender ? 'margin-right: auto;' : 'margin-left: auto;'; ?>">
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
                                <!-- Removed reply form as per user request -->
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <!-- Removed Send New Feedback section as per user request -->
    <?php else: ?>
        <p class="text-muted">No feedback messages found.</p>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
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
</body>
</html>
