<?php
include 'connection.php';

$result = mysqli_query($db, "SELECT source, COUNT(*) as count FROM issued_books GROUP BY source");
while ($row = mysqli_fetch_assoc($result)) {
    echo "Source: " . ($row['source'] ?? 'NULL') . " - Count: " . $row['count'] . "<br>";
}
?>
