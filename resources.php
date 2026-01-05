<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['student_reg_no'])) {
    header("Location: student_login.php");
    exit();
}
include 'connection.php';
?>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['student_reg_no'])) {
    header("Location: student_login.php");
    exit();
}
include 'connection.php';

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
<div class="p-4 bg-white rounded shadow-sm">
    <a href="student_dashboard.php" class="btn btn-primary mb-3">Dashboard</a>
    <h2>Resources</h2>
    <p>Access learning materials including notes, past papers, novels, and videos.</p>
    <div class="row">
        <div class="col-md-3">
            <h4>Notes</h4>
            <?php if (!empty($notes)): ?>
                <?php
                $unique_notes = [];
                foreach ($notes as $note) {
                    $key = strtolower(trim($note['title']));
                    if (!array_key_exists($key, $unique_notes)) {
                        $unique_notes[$key] = $note;
                    }
                }
                ?>
                <?php foreach ($unique_notes as $note): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($note['title']); ?></h5>
                            <?php if ($note['file_path']): ?>
                                <span><?php echo htmlspecialchars($note['title']); ?></span>
                                <a href="<?php echo htmlspecialchars($note['file_path']); ?>" download class="btn btn-success btn-sm ms-2">Download</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No notes available.</p>
            <?php endif; ?>
        </div>
        <script>
        function openFile(filePath) {
            // Hide all viewers
            document.querySelectorAll('.file-viewer').forEach(viewer => {
                viewer.style.display = 'none';
                viewer.querySelector('iframe').src = '';
            });
            // Hide all options popups
            document.querySelectorAll('.options-popup').forEach(popup => {
                popup.style.display = 'none';
            });
            // Show the viewer for the clicked file
            const viewerId = 'viewer-' + hashCode(filePath);
            const viewer = document.getElementById(viewerId);
            if (viewer) {
                viewer.style.display = 'block';
                // Fix for URL encoding issues
                viewer.querySelector('iframe').src = decodeURIComponent(filePath);
                // Scroll to viewer
                viewer.scrollIntoView({ behavior: 'smooth' });
            } else {
                alert('Viewer not found for this file.');
            }
        }

        function showOptions(event, filePath, id) {
            event.preventDefault();
            // Hide all other options popups
            document.querySelectorAll('.options-popup').forEach(popup => {
                popup.style.display = 'none';
            });
            // Position and show the options popup for this file
            const options = document.getElementById('options-' + id);
            if (options) {
                options.style.display = 'block';
                options.style.top = event.pageY + 'px';
                options.style.left = event.pageX + 'px';
            }
        }

        function hideOptions(id) {
            const options = document.getElementById('options-' + id);
            if (options) {
                options.style.display = 'none';
            }
        }

        // Simple hash function for generating IDs
        function hashCode(str) {
            var hash = 0, i, chr;
            if (str.length === 0) return hash;
            for (i = 0; i < str.length; i++) {
                chr = str.charCodeAt(i);
                hash = ((hash << 5) - hash) + chr;
                hash |= 0; // Convert to 32bit integer
            }
            return hash.toString();
        }
        </script>
        <div class="col-md-3">
            <h4>Past Papers</h4>
            <?php if (!empty($past_papers)): ?>
                <?php foreach ($past_papers as $paper): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($paper['title']); ?></h5>
                            <?php if ($paper['file_path']): ?>
                                <a href="<?php echo htmlspecialchars($paper['file_path']); ?>" target="_blank" class="btn btn-success btn-sm">Download</a>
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
                                <a href="<?php echo htmlspecialchars($novel['file_path']); ?>" target="_blank" class="btn btn-info btn-sm">Download</a>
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
                                <a href="<?php echo htmlspecialchars($video['video_url']); ?>" target="_blank" class="btn btn-secondary btn-sm">Watch Video</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No videos available.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
