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

// Handle Add Member
if (isset($_POST['add_member'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    
    $target_dir = "uploads/team/";
    if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
    
    $file_name = time() . '_' . basename($_FILES["profile_image"]["name"]);
    $target_file = $target_dir . $file_name;
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];

    if (in_array($imageFileType, $allowed)) {
        if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
            $stmt = $conn->prepare("INSERT INTO about_artists (name, role, image_path) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $name, $role, $file_name);
            $stmt->execute();
            $msg = "Artist added successfully.";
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
    $stmt = $conn->prepare("SELECT image_path FROM about_artists WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $file_path = "uploads/team/" . $row['image_path'];
        if (file_exists($file_path)) { unlink($file_path); }
        $del = $conn->prepare("DELETE FROM about_artists WHERE id = ?");
        $del->bind_param("i", $id);
        $del->execute();
        header("Location: manage_team.php?msg=deleted");
        exit;
    }
}

if (isset($_GET['msg']) && $_GET['msg'] == 'deleted') {
    $msg = "Artist removed successfully.";
}

// Fetch Members
$members = [];
$res = mysqli_query($conn, "SELECT * FROM about_artists ORDER BY id DESC");
while ($row = mysqli_fetch_assoc($res)) { $members[] = $row; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Artists | ManCave Admin</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&family=Playfair+Display:wght@600;700&family=Pacifico&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="admin_new_style.css">
    
    <style>
        /* === COPYING ADMIN VARIABLES FOR CONSISTENCY === */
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

        /* Sidebar & Main */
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

        /* Card & Form */
        .card { background: var(--card-bg); padding: 30px; border-radius: 12px; box-shadow: 0 5px 20px var(--shadow-color); border: 1px solid var(--border-color); margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 700; font-size: 0.9rem; color: var(--text-main); }
        .form-control { width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--input-bg); color: var(--text-main); }
        .btn-primary { background: var(--accent); color: white; border: none; padding: 12px 25px; border-radius: 8px; font-weight: 700; cursor: pointer; transition: 0.3s; }
        .btn-primary:hover { background: var(--accent-hover); transform: translateY(-2px); }

        /* Member Grid */
        .member-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 25px; }
        .member-card { background: var(--card-bg); border-radius: 12px; overflow: hidden; box-shadow: 0 5px 15px var(--shadow-color); border: 1px solid var(--border-color); text-align: center; position: relative; }
        .member-img { width: 100%; height: 250px; object-fit: cover; }
        .member-info { padding: 15px; }
        .member-name { font-weight: 700; font-size: 1.1rem; color: var(--text-main); margin-bottom: 5px; }
        .member-role { color: var(--accent); font-size: 0.85rem; text-transform: uppercase; font-weight: 700; }
        .delete-btn { 
            position: absolute; top: 10px; right: 10px; 
            background: rgba(255, 255, 255, 0.9); color: #ff4d4d; 
            border: none; width: 35px; height: 35px; border-radius: 50%; 
            cursor: pointer; display: flex; align-items: center; justify-content: center; 
            box-shadow: 0 4px 10px rgba(0,0,0,0.1); transition: 0.2s; 
        }
        .delete-btn:hover { background: #ff4d4d; color: white; }
        
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 25px; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: rgba(39, 174, 96, 0.1); color: #27ae60; border: 1px solid rgba(39, 174, 96, 0.2); }
        .alert-error { background: rgba(192, 57, 43, 0.1); color: #c0392b; border: 1px solid rgba(192, 57, 43, 0.2); }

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
                <li class="active"><a href="manage_team.php"><i class="fas fa-user-tie"></i> <span>Manage Artists</span></a></li>
                <li><a href="manage_hero.php"><i class="fas fa-images"></i> <span>Manage Slider</span></a></li>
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
                <h1>Manage Artists</h1>
                <p>Add or remove artists featured on the About Us page.</p>
            </div>
            <button class="icon-btn" id="themeToggle" style="background:var(--card-bg); width:40px; height:40px; border-radius:50%; border:1px solid var(--border-color); color:var(--text-muted); cursor:pointer;">
                <i class="fas fa-moon"></i>
            </button>
        </header>

        <?php if(!empty($msg)): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $msg; ?></div>
        <?php endif; ?>
        <?php if(!empty($error)): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card">
            <h3 style="margin-bottom: 20px; font-family: var(--font-head); color: var(--text-main);">Add New Artist</h3>
            <form method="POST" enctype="multipart/form-data">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label>Artist Name</label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g. Leonardo Da Vinci">
                    </div>
                    <div class="form-group">
                        <label>Role / Style</label>
                        <input type="text" name="role" class="form-control" required placeholder="e.g. Abstract Expressionist">
                    </div>
                </div>
                <div class="form-group">
                    <label>Profile Image</label>
                    <input type="file" name="profile_image" class="form-control" required accept="image/*" style="padding: 10px;">
                </div>
                <button type="submit" name="add_member" class="btn-primary">
                    <i class="fas fa-plus"></i> Add Artist
                </button>
            </form>
        </div>

        <h3 style="margin-bottom: 20px; font-family: var(--font-head); color: var(--text-main);">Current Artists</h3>
        
        <?php if(empty($members)): ?>
            <div class="card" style="text-align:center; padding: 40px;">
                <p style="color: var(--text-muted);">No artists added yet.</p>
            </div>
        <?php else: ?>
            <div class="member-grid">
                <?php foreach($members as $m): ?>
                <div class="member-card">
                    <img src="uploads/team/<?php echo htmlspecialchars($m['image_path']); ?>" alt="<?php echo htmlspecialchars($m['name']); ?>" class="member-img">
                    <div class="member-info">
                        <div class="member-name"><?php echo htmlspecialchars($m['name']); ?></div>
                        <div class="member-role"><?php echo htmlspecialchars($m['role']); ?></div>
                    </div>
                    <a href="?delete=<?php echo $m['id']; ?>" class="delete-btn" onclick="return confirm('Remove this artist?')" title="Delete">
                        <i class="fas fa-trash-alt"></i>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <script>
        const themeToggleBtn = document.getElementById('themeToggle');
        const themeIcon = themeToggleBtn.querySelector('i');
        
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