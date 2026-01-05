<?php
include "connection.php";
session_start();
if (!isset($_SESSION['student_reg_no'])) {
    header("Location: student_login.php");
    exit();
}

$student = $_SESSION['student_reg_no'] ?? null;

// Fetch cart items from database
$cart_items = [];
if ($student) {
    $cart_query = "SELECT b.id, b.title, b.author FROM cart c JOIN books b ON c.book_id = b.id WHERE c.student_email = '" . mysqli_real_escape_string($db, $student) . "'";
    $result = mysqli_query($db, $cart_query);
    while ($row = mysqli_fetch_assoc($result)) {
        $cart_items[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en" class="h-100" style="scroll-behavior: smooth;">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>My Cart | Booker Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f4f9;
            margin: 0;
        }
        .container {
            margin-top: 40px;
            max-width: 900px;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
        }
        .list-group-item {
            font-size: 18px;
        }
        .btn-remove {
            background-color: #dc3545;
            color: white;
            transition: background-color 0.3s ease;
        }
        .btn-remove:hover {
            background-color: #bb2d3b;
        }
    </style>
</head>
<body>

<div class="container">
    <h2 class="mb-4">📚 My Cart</h2>
    <?php if (count($cart_items) > 0): ?>
        <ul class="list-group">
            <?php foreach ($cart_items as $book): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <strong><?php echo htmlspecialchars($book['title']); ?></strong> by <?php echo htmlspecialchars($book['author']); ?>
                    </div>
                    <form method="POST" action="update_cart_fixed.php" style="display:inline;">
                        <input type="hidden" name="book_id" value="<?php echo intval($book['id']); ?>" />
                        <input type="hidden" name="action" value="remove" />
                        <input type="hidden" name="redirect_to" value="cart" />
                        <button type="submit" class="btn btn-remove btn-sm">Remove</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>No books in your cart.</p>
    <?php endif; ?>
    <button class="btn btn-secondary mt-3 me-2" onclick="window.location.href='student_dashboard.php'">⬅ Back to Dashboard</button>
    <button class="btn btn-primary mt-3" onclick="window.location.href='books.php'">Go to Books</button>
</div>

<script>
function removeFromCart(bookId) {
    fetch('update_cart_fixed.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'book_id=' + bookId + '&action=remove',
        credentials: 'same-origin'
    }).then(response => {
        if (response.redirected) {
            window.location.href = response.url;
        } else {
            location.reload();
        }
    });
}
</script>

</body>
</html>
