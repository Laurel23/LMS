<?php
session_start();
if (!isset($_SESSION['staff'])) {
    header("Location: staff_login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Staff Resources Management | Booker Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body>
<div class="container mt-5">
    <a href="staff_index.php" class="btn btn-primary mb-3">Dashboard</a>
    <h2>Manage Resources</h2>
    <p>Upload and update learning materials for students.</p>
    <form action="upload_resource.php" method="POST" enctype="multipart/form-data" class="mb-4">
        <div class="mb-3">
            <label for="resource_type" class="form-label">Resource Type</label>
            <select class="form-select" id="resource_type" name="resource_type" required>
                <option value="">Select type</option>
            <option value="notes">Notes</option>
            <option value="past_papers">Past Papers</option>
            <option value="novels">Novels</option>
            <option value="videos">Videos</option>
            </select>
        </div>
        <div class="mb-3">
            <label for="resource_title" class="form-label">Title</label>
            <input type="text" class="form-control" id="resource_title" name="resource_title" required />
        </div>
        <div class="mb-3">
            <label for="resource_file" class="form-label">Upload File (PDF, DOCX)</label>
            <input type="file" class="form-control" id="resource_file" name="resource_file" accept=".pdf,.docx" />
            <small class="form-text text-muted">For videos, please provide a URL below.</small>
        </div>
        <div class="mb-3">
            <label for="video_url" class="form-label">Video URL (YouTube, Vimeo, etc.)</label>
            <input type="url" class="form-control" id="video_url" name="video_url" placeholder="https://example.com/video" />
        </div>
        <button type="submit" class="btn btn-primary">Upload Resource</button>
    </form>

    <h3>Existing Resources</h3>
    <?php
    include 'connection.php';

    // Initialize arrays for each category
    $notes = [];
    $past_papers = [];
    $novels = [];
    $videos = [];

    $sql = "SELECT * FROM resources ORDER BY uploaded_at DESC";
    $result = $db->query($sql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            switch ($row['resource_type']) {
                case 'notes':
                    $notes[] = $row;
                    break;
                case 'past_papers':
                    $past_papers[] = $row;
                    break;
                case 'novels':
                    $novels[] = $row;
                    break;
                case 'videos':
                    $videos[] = $row;
                    break;
            }
        }
    }
    ?>

    <div class="row">
        <div class="col-md-3">
            <h4>Notes</h4>
            <?php if (!empty($notes)): ?>
                <?php foreach ($notes as $note): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($note['title']); ?></h5>
                            <?php if ($note['file_path']): ?>
                                <a href="<?php echo htmlspecialchars($note['file_path']); ?>" target="_blank" class="btn btn-primary btn-sm mb-2 d-block">Download</a>
                                <div class="d-flex flex-wrap gap-2 mb-2">
                                    <button class="btn btn-danger btn-sm flex-grow-1" onclick="deleteResource(<?php echo $note['id']; ?>)">Delete</button>
                                    <button class="btn btn-warning btn-sm flex-grow-1" onclick="showReplaceForm(<?php echo $note['id']; ?>)">Replace</button>
                                </div>
                                <form id="replace-form-<?php echo $note['id']; ?>" style="display:none; margin-top:10px;" enctype="multipart/form-data" method="POST" action="replace_resource.php">
                                    <input type="hidden" name="resource_id" value="<?php echo $note['id']; ?>">
                                    <input type="file" name="new_file" accept=".pdf,.docx" required>
                                    <button type="submit" class="btn btn-primary btn-sm mt-1">Upload</button>
                                    <button type="button" class="btn btn-secondary btn-sm mt-1" onclick="hideReplaceForm(<?php echo $note['id']; ?>)">Cancel</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No notes available.</p>
            <?php endif; ?>
        </div>

        <div class="col-md-3">
            <h4>Past Papers</h4>
            <?php if (!empty($past_papers)): ?>
                <?php foreach ($past_papers as $paper): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($paper['title']); ?></h5>
                            <?php if ($paper['file_path']): ?>
                                <a href="<?php echo htmlspecialchars($paper['file_path']); ?>" target="_blank" class="btn btn-primary btn-sm mb-2">Download</a>
                                <button class="btn btn-danger btn-sm" onclick="deleteResource(<?php echo $paper['id']; ?>)">Delete</button>
                                <button class="btn btn-warning btn-sm" onclick="showReplaceForm(<?php echo $paper['id']; ?>)">Replace</button>
                                <form id="replace-form-<?php echo $paper['id']; ?>" style="display:none; margin-top:10px;" enctype="multipart/form-data" method="POST" action="replace_resource.php">
                                    <input type="hidden" name="resource_id" value="<?php echo $paper['id']; ?>">
                                    <input type="file" name="new_file" accept=".pdf,.docx" required>
                                    <button type="submit" class="btn btn-primary btn-sm mt-1">Upload</button>
                                    <button type="button" class="btn btn-secondary btn-sm mt-1" onclick="hideReplaceForm(<?php echo $paper['id']; ?>)">Cancel</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No past papers available.</p>
            <?php endif; ?>
        </div>

        <div class="col-md-3">
            <h4>Novels</h4>
            <?php if (!empty($novels)): ?>
                <?php foreach ($novels as $novel): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($novel['title']); ?></h5>
                            <?php if ($novel['file_path']): ?>
                                <a href="<?php echo htmlspecialchars($novel['file_path']); ?>" target="_blank" class="btn btn-primary btn-sm mb-2">Download</a>
                                <button class="btn btn-danger btn-sm" onclick="deleteResource(<?php echo $novel['id']; ?>)">Delete</button>
                                <button class="btn btn-warning btn-sm" onclick="showReplaceForm(<?php echo $novel['id']; ?>)">Replace</button>
                                <form id="replace-form-<?php echo $novel['id']; ?>" style="display:none; margin-top:10px;" enctype="multipart/form-data" method="POST" action="replace_resource.php">
                                    <input type="hidden" name="resource_id" value="<?php echo $novel['id']; ?>">
                                    <input type="file" name="new_file" accept=".pdf,.docx" required>
                                    <button type="submit" class="btn btn-primary btn-sm mt-1">Upload</button>
                                    <button type="button" class="btn btn-secondary btn-sm mt-1" onclick="hideReplaceForm(<?php echo $novel['id']; ?>)">Cancel</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No novels available.</p>
            <?php endif; ?>
        </div>

        <div class="col-md-3">
            <h4>Videos</h4>
            <?php if (!empty($videos)): ?>
                <?php foreach ($videos as $video): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($video['title']); ?></h5>
                            <?php if ($video['video_url']): ?>
                                <a href="<?php echo htmlspecialchars($video['video_url']); ?>" target="_blank" class="btn btn-secondary btn-sm mb-2">Watch Video</a>
                                <button class="btn btn-danger btn-sm" onclick="deleteResource(<?php echo $video['id']; ?>)">Delete</button>
                                <button class="btn btn-warning btn-sm" onclick="showReplaceForm(<?php echo $video['id']; ?>)">Replace</button>
                                <form id="replace-form-<?php echo $video['id']; ?>" style="display:none; margin-top:10px;" enctype="multipart/form-data" method="POST" action="replace_resource.php">
                                    <input type="hidden" name="resource_id" value="<?php echo $video['id']; ?>">
                                    <input type="file" name="new_file" accept=".pdf,.docx" required>
                                    <button type="submit" class="btn btn-primary btn-sm mt-1">Upload</button>
                                    <button type="button" class="btn btn-secondary btn-sm mt-1" onclick="hideReplaceForm(<?php echo $video['id']; ?>)">Cancel</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No videos available.</p>
            <?php endif; ?>
        </div>
    </div>

<script>
function deleteResource(id) {
    if (confirm('Are you sure you want to delete this resource?')) {
        window.location.href = 'delete_resource.php?id=' + id;
    }
}

function showReplaceForm(id) {
    document.getElementById('replace-form-' + id).style.display = 'block';
}

function hideReplaceForm(id) {
    document.getElementById('replace-form-' + id).style.display = 'none';
}
</script>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
