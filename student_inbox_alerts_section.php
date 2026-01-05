<?php
// Ensure $db and $student_reg_no are available

// Get student_id from students table using registration_no
$student_id = null;
$stmt_student = $db->prepare("SELECT id FROM students WHERE registration_no = ?");
if ($stmt_student) {
    $stmt_student->bind_param("s", $student_reg_no);
    $stmt_student->execute();
    $stmt_student->bind_result($student_id);
    $stmt_student->fetch();
    $stmt_student->close();
}

// Initialize reminder data
$reminder_count = 0;
$reminders = [];

if ($student_id !== null) {
    // Query issued_books joined with books for this student where return_date IS NULL
    $sql_issued = "SELECT ib.issue_date, ib.return_date, bk.title
                   FROM issued_books ib
                   JOIN books bk ON ib.book_id = bk.id
                   WHERE ib.student_id = ? AND ib.return_date IS NULL";
    $stmt_issued = $db->prepare($sql_issued);
    if ($stmt_issued) {
        $stmt_issued->bind_param("i", $student_id);
        $stmt_issued->execute();
        $result_issued = $stmt_issued->get_result();
        $today = new DateTime();

        while ($row = $result_issued->fetch_assoc()) {
            $issue_date = new DateTime($row['issue_date']);
            $book_title = $row['title'];

            // Calculate days since issue
            $interval = $issue_date->diff($today);
            $days_since_issue = (int)$interval->format('%a');

            // Calculate days left to return (7 days - days since issue)
            $days_left = 7 - $days_since_issue;

            if ($days_left === 2) {
                $reminder_count++;
                $reminders[] = [
                    'type' => 'book_return',
                    'message' => "Return book '{$book_title}' in 2 days.",
                    'date' => $issue_date->format('Y-m-d')
                ];
            }
        }
        $stmt_issued->close();
    }

    // Fetch reminders from staff_reminders table
    $sql_staff_reminders = "SELECT reminder_message, created_at FROM staff_reminders WHERE student_reg_no = ? ORDER BY created_at DESC";
    $stmt_reminders = $db->prepare($sql_staff_reminders);
    if ($stmt_reminders) {
        $stmt_reminders->bind_param("s", $student_reg_no);
        $stmt_reminders->execute();
        $result_reminders = $stmt_reminders->get_result();

        $seen_reminders = [];
        while ($row = $result_reminders->fetch_assoc()) {
            $key = $row['reminder_message']; // Changed to only reminder_message to avoid duplicates regardless of created_at
            if (!isset($seen_reminders[$key])) {
                $reminder_count++;
                $reminders[] = [
                    'type' => 'staff_reminder',
                    'message' => $row['reminder_message'],
                    'date' => $row['created_at']
                ];
                $seen_reminders[$key] = true;
            }
        }
        $stmt_reminders->close();
    }
}
?>

<div class="reminders-section" style="padding: 20px; width: 100%; max-height: 300px; overflow-y: auto;">
  <?php if ($reminder_count > 0): ?>
    <?php foreach ($reminders as $reminder): ?>
      <div class="alert alert-warning" role="alert" style="margin-bottom: 10px; width: 100%; text-align: left;">
        <div><strong>Staff</strong></div>
        <div><?php echo htmlspecialchars($reminder['message']); ?></div>
        <small class="text-muted"><?php echo date("M j, Y g:i a", strtotime($reminder['date'])); ?></small>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <p class="no-messages" style="display: flex; justify-content: center; align-items: center; height: 100%; font-size: 1.2rem; color: #7f8c8d; margin: 0;">No reminders at this time.</p>
  <?php endif; ?>
</div>
