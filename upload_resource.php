<?php
session_start();
include 'connection.php';

if (!isset($_SESSION['staff'])) {
    header("Location: staff_login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resource_type = $_POST['resource_type'] ?? '';
    $title = $_POST['resource_title'] ?? '';
    $uploaded_by = $_SESSION['staff']['id'] ?? 0;

    $file_path = null;
    $video_url = null;

    // Handle file upload if present
    if (isset($_FILES['resource_file']) && $_FILES['resource_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'resources/' . $resource_type . '/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $filename = basename($_FILES['resource_file']['name']);
        $target_file = $upload_dir . time() . '_' . $filename;
        if (move_uploaded_file($_FILES['resource_file']['tmp_name'], $target_file)) {
            $file_path = $target_file;
        } else {
            die('Failed to upload file.');
        }
    }

    // Handle video URL if provided
    if (!empty($_POST['video_url'])) {
        $video_url = trim($_POST['video_url']);
    }

    // Insert into database
    $stmt = $db->prepare("INSERT INTO resources (resource_type, title, file_path, video_url, uploaded_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssi", $resource_type, $title, $file_path, $video_url, $uploaded_by);
    if ($stmt->execute()) {
        header("Location: staff_resources.php?success=1");
        exit();
    } else {
        die('Database insert failed: ' . $stmt->error);
    }
} else {
    header("Location: staff_resources.php");
    exit();
}
?>
