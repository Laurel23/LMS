<?php
session_start();
if (!isset($_SESSION['student_reg_no'])) {
    header("Location: student_login.php");
    exit();
}
$student_name = $_SESSION['student_name'];
?>
<!DOCTYPE html>
<html lang="en" class="h-100" style="scroll-behavior: smooth;">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Student Dashboard | Booker Library</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet" />

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />

    <!-- Font Awesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />

    <style>
        body, html {
            height: 100%;
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            margin: 0;
        }
        .sidebar {
            height: 100vh;
            width: 250px;
            position: fixed;
            top: 0;
            left: 0;
            background-color: #0d6efd;
            padding-top: 60px;
            overflow-y: auto;
        }
        .sidebar a {
            padding: 15px 20px;
            text-decoration: none;
            font-size: 18px;
            color: white;
            display: flex;
            align-items: center;
            gap: 12px;
            border-left: 4px solid transparent;
            transition: background-color 0.3s, border-left-color 0.3s;
        }
        .sidebar a:hover, .sidebar a.active {
            background-color: #0056b3;
            border-left-color: #ffc107;
            color: #ffc107;
        }
        .sidebar a i {
            min-width: 20px;
            text-align: center;
        }
        .main-content {
            margin-left: 250px;
            padding: 30px;
            min-height: 100vh;
        }
        .header {
            position: fixed;
            top: 0;
            left: 250px;
            right: 0;
            height: 60px;
            background: linear-gradient(90deg, #0d6efd, #6610f2);
            color: white;
            display: flex;
            align-items: center;
            padding: 0 30px;
            font-size: 20px;
            font-weight: 600;
            z-index: 1000;
        }
        .content-area {
            margin-top: 80px;
        }
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 60px;
                padding-top: 60px;
            }
            .sidebar a {
                font-size: 0;
                justify-content: center;
                padding: 15px 0;
            }
            .sidebar a i {
                margin: 0;
            }
            .sidebar a span {
                display: none;
            }
            .main-content {
                margin-left: 60px;
                padding: 20px;
            }
            .header {
                left: 60px;
                padding: 0 20px;
                font-size: 18px;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar" id="sidebar">
        <a href="#" class="active" data-target="dashboard-home"><i class="fas fa-home"></i> <span>Dashboard</span></a>
        <!-- Removed Explore Books link -->
        <a href="#" data-target="view-books"><i class="fas fa-book"></i> <span>View Books</span></a>
        <a href="#" data-target="my-cart"><i class="fas fa-shopping-cart"></i> <span>My Cart</span></a>
        <a href="#" data-target="borrow-history"><i class="fas fa-history"></i> <span>Borrow History</span></a>
        <a href="#" data-target="resources"><i class="fas fa-folder-open"></i> <span>Resources</span></a>
        <a href="#" data-target="edit-profile"><i class="fas fa-user-edit"></i> <span>Edit Profile</span></a>
        <a href="#" data-target="feedback"><i class="fas fa-comment-dots"></i> <span>Feedback</span></a>
        <a href="student_logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
    </div>
    <div class="header" style="display: flex; align-items: center; gap: 15px;">
        <img src="booker library1.png" alt="Booker Library Logo" style="height: 50px;" />
        <span>Welcome, <?php echo htmlspecialchars($student_name); ?></span>
    </div>
    <div class="main-content">
        <div id="content-area" class="content-area">
            <h2>Dashboard Home</h2>
            <p>Welcome to your personalized dashboard. Use the menu to navigate through your library activities.</p>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const sidebarLinks = document.querySelectorAll('.sidebar a[data-target]');
        const contentArea = document.getElementById('content-area');

const loadComponent = (target) => {
    if (target === 'dashboard-home') {
        contentArea.innerHTML = `
            <div class="p-4 bg-white rounded shadow-sm">
                <h2>Dashboard Home</h2>
                <p>Welcome to your personalized dashboard. Use the menu to navigate through your library activities.</p>
                <div class="row mt-4">
                    <div class="col-md-4 mb-3">
                        <div class="card border-primary h-100">
                            <div class="card-body">
                                <h5 class="card-title">My Cart</h5>
                                <p class="card-text">Check and manage books you've added to your cart.</p>
                                <button class="btn btn-primary" onclick="loadComponent('my-cart')">Go to Cart</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card border-success h-100">
                            <div class="card-body">
                                <h5 class="card-title">Borrow History</h5>
                                <p class="card-text">View your borrowing and return history.</p>
                                <button class="btn btn-success" onclick="loadComponent('borrow-history')">View History</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card border-secondary h-100">
                            <div class="card-body">
                                <h5 class="card-title">Account Settings</h5>
                                <p class="card-text">Update your profile, email or password anytime.</p>
                                <button class="btn btn-secondary" onclick="loadComponent('edit-profile')">Edit Profile</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        return;
    }
    let url = '';
    switch(target) {
        case 'explore-books':
        case 'view-books':
            url = 'books.php';
            break;
        case 'my-cart':
            url = 'my_cart.php';
            break;
        case 'borrow-history':
            url = 'history.php';
            break;
        case 'edit-profile':
            url = 'profile.php';
            break;
        case 'feedback':
            url = 'feedback.php';
            break;
        case 'resources':
            url = 'resources.php';
            break;
        default:
            url = target + '.php';
    }
fetch(url, { credentials: 'same-origin' })
    .then(response => {
        // If redirected to login page, redirect whole page
        if (response.redirected && response.url.includes('student_login.php')) {
            window.location.href = response.url;
            return Promise.reject('Redirected to login');
        }
        return response.text();
    })
    .then(html => {
        contentArea.innerHTML = html;

        // After loading resources.php, modify the file links to remove hyperlink and add download button
        if (url === 'resources.php') {
            const resourceLinks = contentArea.querySelectorAll('.resource-link');
            resourceLinks.forEach(link => {
                const filePath = link.getAttribute('onclick').match(/'([^']+)'/)[1];
                // Remove hyperlink element entirely, replace with plain text
                const textNode = document.createTextNode(link.textContent);
                link.parentNode.replaceChild(textNode, link);
                // Create download button
                const downloadBtn = document.createElement('a');
                downloadBtn.href = filePath;
                downloadBtn.download = '';
                downloadBtn.className = 'btn btn-success btn-sm ms-2';
                downloadBtn.textContent = 'Download';
                // Insert download button after the text node
                textNode.parentNode.insertBefore(downloadBtn, textNode.nextSibling);
            });
        }
    })
    .catch(() => {
        contentArea.innerHTML = '<p class="text-danger">Failed to load content.</p>';
    });
};

        sidebarLinks.forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                sidebarLinks.forEach(l => l.classList.remove('active'));
                link.classList.add('active');
                const target = link.getAttribute('data-target');
                loadComponent(target);
            });
        });

        // Load dashboard home by default
        loadComponent('dashboard-home');
    </script>
</body>
</html>
