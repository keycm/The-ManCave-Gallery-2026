<?php
session_start();
include 'config.php';

// Check Admin Access
if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// --- LOGIC: HANDLE UPLOAD & DELETE ---
$msg = "";
$error = "";

// Handle Image Upload
if (isset($_POST['upload_image'])) {
    $target_dir = "uploads/hero/";
    if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
    
    $file_name = time() . '_' . basename($_FILES["hero_image"]["name"]);
    $target_file = $target_dir . $file_name;
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];

    if (in_array($imageFileType, $allowed)) {
        if (move_uploaded_file($_FILES["hero_image"]["tmp_name"], $target_file)) {
            $stmt = $conn->prepare("INSERT INTO hero_slides (image_path) VALUES (?)");
            $stmt->bind_param("s", $file_name);
            $stmt->execute();
            $msg = "Image uploaded successfully.";
        } else {
            $error = "Failed to upload file.";
        }
    } else {
        $error = "Only JPG, JPEG, PNG, & WEBP files are allowed.";
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("SELECT image_path FROM hero_slides WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $file_path = "uploads/hero/" . $row['image_path'];
        if (file_exists($file_path)) { unlink($file_path); }
        $del = $conn->prepare("DELETE FROM hero_slides WHERE id = ?");
        $del->bind_param("i", $id);
        $del->execute();
        header("Location: manage_hero.php?msg=deleted");
        exit;
    }
}

if (isset($_GET['msg']) && $_GET['msg'] == 'deleted') {
    $msg = "Slide deleted successfully.";
}

// Fetch Slides
$slides = [];
$res = mysqli_query($conn, "SELECT * FROM hero_slides ORDER BY id DESC");
while ($row = mysqli_fetch_assoc($res)) { $slides[] = $row; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Hero Slider | ManCave Admin</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&family=Playfair+Display:wght@600;700&family=Pacifico&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="admin_new_style.css">
    
    <style>
        /* === COPYING ADMIN.PHP VARIABLES TO ENSURE CONSISTENCY === */
        :root {
            --bg-body: #f8f9fc;
            --text-main: #333333;
            --text-muted: #888888;
            --border-color: rgba(0,0,0,0.05);
            --card-bg: #ffffff;
            --shadow-color: rgba(0,0,0,0.05);
            --input-bg: #ffffff;
            --sidebar-bg: #ffffff; 
            --sidebar-text: #666666;
            --sidebar-active-bg: #cd853f;
            --sidebar-active-text: #ffffff;
            --sidebar-hover: #fff5eb;
            --logo-color: #333333;
            --accent: #cd853f;
            --accent-hover: #b07236;
            --sidebar-width: 280px;
            --radius-soft: 12px;
            --font-head: 'Playfair Display', serif;
            --font-main: 'Nunito Sans', sans-serif;
            --font-script: 'Pacifico', cursive;
        }

        [data-theme="dark"] {
            --bg-body: #121212;
            --text-main: #e0e0e0;
            --text-muted: #a0a0a0;
            --border-color: rgba(255,255,255,0.1);
            --card-bg: #1e1e1e;
            --shadow-color: rgba(0,0,0,0.3);
            --input-bg: #2a2a2a;
            --sidebar-bg: #1a1a1a; 
            --sidebar-text: #b0b0b0;
            --sidebar-active-bg: #cd853f;
            --sidebar-active-text: #ffffff;
            --sidebar-hover: #2c2c2c;
            --logo-color: #ffffff;
        }

        body {
            background-color: var(--bg-body);
            color: var(--text-main);
            font-family: var(--font-main);
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        /* Re-using Admin Sidebar & Main Content Styles */
        .sidebar { position: fixed; top: 0; left: 0; bottom: 0; width: var(--sidebar-width); background: var(--sidebar-bg); padding: 30px 20px; display: flex; flex-direction: column; border-right: 1px solid var(--border-color); z-index: 1000; }
        .sidebar-header { text-align: center; margin-bottom: 40px; padding-bottom: 20px; border-bottom: 1px solid var(--border-color); }
        .sidebar-logo { text-decoration: none; display: flex; flex-direction: column; align-items: center; gap: 0; line-height: 1; }
        .logo-top { font-family: var(--font-head); font-size: 0.85rem; font-weight: 700; color: var(--text-muted); letter-spacing: 2px; }
        .logo-main { font-family: var(--font-script); font-size: 3rem; font-weight: 400; color: var(--logo-color); transform: rotate(-4deg); margin: 0; padding: 5px 0; }
        .logo-red { color: #ff4d4d; }
        .logo-bottom { font-family: var(--font-main); font-size: 0.75rem; font-weight: 800; color: var(--text-muted); letter-spacing: 8px; text-transform: uppercase; }
        .sidebar-nav { flex: 1; overflow-y: auto; }
        .sidebar-nav ul { list-style: none; padding: 0; }
        .sidebar-nav li { margin-bottom: 8px; }
        .sidebar-nav a { display: flex; align-items: center; gap: 15px; padding: 14px 20px; color: var(--sidebar-text); text-decoration: none; font-weight: 700; font-size: 0.95rem; border-radius: var(--radius-soft); transition: all 0.3s ease; }
        .sidebar-nav a:hover { background: var(--sidebar-hover); color: var(--accent); transform: translateX(3px); }
        .sidebar-nav li.active a { background: var(--sidebar-active-bg); color: var(--sidebar-active-text); box-shadow: 0 4px 12px rgba(205, 133, 63, 0.3); }
        .btn-logout { display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; padding: 12px; background: rgba(255, 77, 77, 0.1); color: #ff4d4d; border-radius: var(--radius-soft); font-weight: 700; text-decoration: none; margin-top: 20px; }
        .btn-logout:hover { background: #ff4d4d; color: white; }

        .main-content { margin-left: var(--sidebar-width); padding: 30px 40px; width: calc(100% - var(--sidebar-width)); }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .page-header h1 { font-size: 1.8rem; margin-bottom: 5px; color: var(--text-main); }
        .page-header p { color: var(--text-muted); }

        /* Specific Page Styles */
        .card { background: var(--card-bg); padding: 30px; border-radius: 12px; box-shadow: 0 5px 20px var(--shadow-color); border: 1px solid var(--border-color); margin-bottom: 30px; }
        .form-control-file { background: var(--input-bg); padding: 10px; border: 1px dashed var(--border-color); width: 100%; border-radius: 8px; color: var(--text-main); }
        .btn-primary { background: var(--accent); color: white; border: none; padding: 12px 25px; border-radius: 8px; font-weight: 700; cursor: pointer; transition: 0.3s; }
        .btn-primary:hover { background: var(--accent-hover); transform: translateY(-2px); }

        .slide-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 25px; }
        .slide-item { position: relative; border-radius: 12px; overflow: hidden; height: 180px; box-shadow: 0 5px 15px var(--shadow-color); border: 1px solid var(--border-color); group; }
        .slide-item img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
        .slide-item:hover img { transform: scale(1.05); }
        .delete-btn { 
            position: absolute; top: 10px; right: 10px; 
            background: rgba(255, 255, 255, 0.9); color: #ff4d4d; 
            border: none; width: 35px; height: 35px; border-radius: 50%; 
            cursor: pointer; display: flex; align-items: center; justify-content: center; 
            box-shadow: 0 4px 10px rgba(0,0,0,0.1); transition: 0.2s; 
            opacity: 0; transform: translateY(-10px);
        }
        .slide-item:hover .delete-btn { opacity: 1; transform: translateY(0); }
        .delete-btn:hover { background: #ff4d4d; color: white; }
        
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 25px; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: rgba(39, 174, 96, 0.1); color: #27ae60; border: 1px solid rgba(39, 174, 96, 0.2); }
        .alert-error { background: rgba(192, 57, 43, 0.1); color: #c0392b; border: 1px solid rgba(192, 57, 43, 0.2); }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar { width: 80px; padding: 20px 10px; }
            .sidebar-logo span:not(.logo-main), .logo-bottom, .sidebar-nav span, .sidebar-footer span { display: none; }
            .logo-main { font-size: 1.5rem; transform: rotate(0); }
            .sidebar-nav a { justify-content: center; padding: 15px; }
            .main-content { margin-left: 80px; width: calc(100% - 80px); }
        }
    </style>
</head>
<body>
    <script>
        // Dark Mode Check
        const savedTheme = localStorage.getItem('adminTheme');
        if (savedTheme === 'dark') { document.documentElement.setAttribute('data-theme', 'dark'); }
    </script>

    <aside class="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="sidebar-logo">
                <span class="logo-top">THE</span>
                <span class="logo-main"><span class="logo-red">M</span>an<span class="logo-red">C</span>ave</span>
                <span class="logo-bottom">GALLERY</span>
            </a>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="admin.php"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
                <li><a href="reservations.php"><i class="fas fa-calendar-check"></i> <span>Appointments</span></a></li>
                <li><a href="content.php"><i class="fas fa-layer-group"></i> <span>Website Content</span></a></li>
                <li class="active"><a href="manage_hero.php"><i class="fas fa-images"></i> <span>Manage Slider</span></a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> <span>Customers & Staff</span></a></li>
                <li><a href="feedback.php"><i class="fas fa-comments"></i> <span>Message & Feedback</span></a></li>
                <li><a href="trash.php"><i class="fas fa-trash-alt"></i> <span>Recycle Bin</span></a></li>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <header class="top-bar">
            <div class="page-header">
                <h1>Manage Hero Slider</h1>
                <p>Upload and manage the rotating background images for your homepage.</p>
            </div>
            
            <div style="display: flex; gap: 15px;">
                <button class="icon-btn" id="themeToggle" style="background:var(--card-bg); width:40px; height:40px; border-radius:50%; border:1px solid var(--border-color); color:var(--text-muted); cursor:pointer;">
                    <i class="fas fa-moon"></i>
                </button>
            </div>
        </header>

        <?php if(!empty($msg)): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $msg; ?></div>
        <?php endif; ?>
        <?php if(!empty($error)): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card">
            <h3 style="margin-bottom: 20px; font-family: var(--font-head); color: var(--text-main);">Upload New Background</h3>
            <form method="POST" enctype="multipart/form-data" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 250px;">
                    <input type="file" name="hero_image" required accept="image/*" class="form-control-file">
                </div>
                <button type="submit" name="upload_image" class="btn-primary">
                    <i class="fas fa-cloud-upload-alt"></i> Upload Image
                </button>
            </form>
            <p style="margin-top: 10px; font-size: 0.85rem; color: var(--text-muted);">Recommended size: 1920x1080px (JPG, PNG, WEBP)</p>
        </div>

        <h3 style="margin-bottom: 20px; font-family: var(--font-head); color: var(--text-main);">Active Slides</h3>
        <?php if(empty($slides)): ?>
            <div class="card" style="text-align:center; padding: 40px;">
                <i class="fas fa-images" style="font-size: 3rem; color: var(--border-color); margin-bottom: 15px;"></i>
                <p style="color: var(--text-muted);">No slides uploaded. The website will use default images.</p>
            </div>
        <?php else: ?>
            <div class="slide-grid">
                <?php foreach($slides as $slide): ?>
                <div class="slide-item">
                    <img src="uploads/hero/<?php echo htmlspecialchars($slide['image_path']); ?>" alt="Slide">
                    <a href="?delete=<?php echo $slide['id']; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this slide?')" title="Delete Slide">
                        <i class="fas fa-trash-alt"></i>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </main>

    <script>
        // Theme Toggle Logic (Matches Admin.php)
        const themeToggleBtn = document.getElementById('themeToggle');
        const themeIcon = themeToggleBtn.querySelector('i');
        
        // Initial Icon Set
        if(document.documentElement.getAttribute('data-theme') === 'dark') {
            themeIcon.classList.replace('fa-moon', 'fa-sun');
        }

        themeToggleBtn.addEventListener('click', () => {
            const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            if (isDark) {
                document.documentElement.removeAttribute('data-theme');
                localStorage.setItem('adminTheme', 'light');
                themeIcon.classList.replace('fa-sun', 'fa-moon');
            } else {
                document.documentElement.setAttribute('data-theme', 'dark');
                localStorage.setItem('adminTheme', 'dark');
                themeIcon.classList.replace('fa-moon', 'fa-sun');
            }
        });
    </script>
</body>
</html>