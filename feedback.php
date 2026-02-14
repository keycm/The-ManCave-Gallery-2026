<?php
session_start();
include 'config.php';

// Security Check
if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// --- SEARCH LOGIC ---
$search = $_GET['search'] ?? '';
$search_sql_inq = "";
$search_sql_rate = "";

if (!empty($search)) {
    $s = mysqli_real_escape_string($conn, $search);
    // Filter for Inquiries
    $search_sql_inq = "AND (username LIKE '%$s%' OR email LIKE '%$s%' OR message LIKE '%$s%')";
    
    // Filter for Ratings
    $search_sql_rate = "WHERE (u.username LIKE '%$s%' OR s.name LIKE '%$s%' OR r.review LIKE '%$s%')";
}

// 1. Fetch Inquiries (EXCLUDING Copy Requests)
$inquiries = [];
$sql_inq = "SELECT * FROM inquiries WHERE message NOT LIKE '%requesting a copy%' $search_sql_inq ORDER BY created_at DESC";
if ($res_inq = mysqli_query($conn, $sql_inq)) {
    while ($row = mysqli_fetch_assoc($res_inq)) {
        $inquiries[] = $row;
    }
}

// 2. Fetch Ratings
$ratings = [];
$sql_rate = "SELECT r.*, u.username, s.name as service_name 
             FROM ratings r 
             LEFT JOIN users u ON r.user_id = u.id 
             LEFT JOIN services s ON r.service_id = s.id 
             $search_sql_rate
             ORDER BY r.created_at DESC";
             
if ($res_rate = mysqli_query($conn, $sql_rate)) {
    while ($row = mysqli_fetch_assoc($res_rate)) {
        $ratings[] = $row;
    }
}

// Time-based greeting
$hour = date('H');
if ($hour < 12) $greeting = "Good Morning";
elseif ($hour < 18) $greeting = "Good Afternoon";
else $greeting = "Good Evening";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Message & Feedback | ManCave Admin</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&family=Playfair+Display:wght@600;700&family=Pacifico&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="admin_new_style.css">
    
    <style>
        /* === THEME VARIABLES (LIGHT DEFAULT) === */
        :root {
            /* Base Colors */
            --bg-body: #f8f9fc;
            --text-main: #333333;
            --text-muted: #888888;
            --border-color: rgba(0,0,0,0.05);
            --card-bg: #ffffff;
            --shadow-color: rgba(0,0,0,0.05);
            --input-bg: #ffffff;

            /* Sidebar Colors */
            --sidebar-bg: #ffffff; 
            --sidebar-text: #666666;
            --sidebar-active-bg: #cd853f;
            --sidebar-active-text: #ffffff;
            --sidebar-hover: #fff5eb;
            --logo-color: #333333;
            
            /* Accents */
            --accent: #cd853f;
            --accent-hover: #b07236;
            --red: #ef4444;
            --green: #10b981;
            --blue: #3b82f6;
            
            /* Dimensions */
            --sidebar-width: 280px;
            --radius-soft: 12px;
            
            /* Fonts */
            --font-head: 'Playfair Display', serif;
            --font-main: 'Nunito Sans', sans-serif;
            --font-script: 'Pacifico', cursive;
        }

        /* === DARK MODE OVERRIDES === */
        [data-theme="dark"] {
            /* Base Colors */
            --bg-body: #121212;
            --text-main: #e0e0e0;
            --text-muted: #a0a0a0;
            --border-color: rgba(255,255,255,0.1);
            --card-bg: #1e1e1e;
            --shadow-color: rgba(0,0,0,0.3);
            --input-bg: #2a2a2a;

            /* Sidebar Colors */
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

        /* === SIDEBAR DESIGN === */
        .sidebar {
            position: fixed;
            top: 0; left: 0; bottom: 0;
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            padding: 30px 20px;
            display: flex;
            flex-direction: column;
            border-right: 1px solid var(--border-color);
            box-shadow: 5px 0 25px var(--shadow-color);
            z-index: 1000;
            transition: all 0.3s ease;
        }

        /* Sidebar Logo Area */
        .sidebar-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
        }
        .sidebar-logo {
            text-decoration: none;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0;
            line-height: 1;
        }
        
        .logo-top {
            font-family: var(--font-head);
            font-size: 0.85rem; 
            font-weight: 700;
            color: var(--text-muted); 
            letter-spacing: 2px;
            margin-bottom: -5px;
        }

        .logo-main {
            font-family: var(--font-script);
            font-size: 3rem;
            font-weight: 400;
            color: var(--logo-color);
            transform: rotate(-4deg);
            text-shadow: 0 3px 6px rgba(0,0,0,0.15);
            margin: 0;
            padding: 5px 0;
            transition: all 0.4s ease;
        }
        
        .logo-red { color: #ff4d4d; }

        .logo-bottom {
            font-family: var(--font-main);
            font-size: 0.75rem;
            font-weight: 800;
            color: var(--text-muted);
            letter-spacing: 8px;
            text-transform: uppercase;
            margin-top: -2px;
            margin-right: -8px;
        }

        /* Sidebar Navigation */
        .sidebar-nav { flex: 1; overflow-y: auto; }
        .sidebar-nav ul { list-style: none; padding: 0; }
        .sidebar-nav li { margin-bottom: 8px; }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 14px 20px;
            color: var(--sidebar-text);
            text-decoration: none;
            font-weight: 700;
            font-size: 0.95rem;
            border-radius: var(--radius-soft);
            transition: all 0.3s ease;
        }

        .sidebar-nav a i {
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
            opacity: 0.7;
            transition: 0.3s;
        }

        .sidebar-nav a:hover {
            background: var(--sidebar-hover);
            color: var(--accent);
            transform: translateX(3px);
        }
        .sidebar-nav a:hover i { color: var(--accent); opacity: 1; }

        .sidebar-nav li.active a {
            background: var(--sidebar-active-bg);
            color: var(--sidebar-active-text);
            box-shadow: 0 4px 12px rgba(205, 133, 63, 0.3);
        }
        .sidebar-nav li.active a i { color: var(--white); opacity: 1; }

        /* Sidebar Footer */
        .sidebar-footer {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
        }
        .btn-logout {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            padding: 12px;
            background: rgba(255, 77, 77, 0.1);
            color: #ff4d4d;
            border-radius: var(--radius-soft);
            font-weight: 700;
            transition: 0.3s;
            text-decoration: none;
        }
        .btn-logout:hover {
            background: #ff4d4d;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(255, 77, 77, 0.2);
        }

        /* === MAIN CONTENT === */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px 40px;
            width: calc(100% - var(--sidebar-width));
        }

        /* === PAGE ELEMENTS === */
        .page-header h1 { color: var(--text-main); font-family: var(--font-head); }
        .page-header p { color: var(--text-muted); }

        /* Controls */
        .controls-bar { margin-bottom: 25px; display: flex; gap: 10px; }
        .search-wrapper { position: relative; max-width: 400px; width: 100%; }
        .search-wrapper input { width: 100%; padding: 12px 15px 12px 45px; border-radius: 50px; border: 1px solid var(--border-color); outline: none; transition: 0.3s; background: var(--input-bg); color: var(--text-main); }
        .search-wrapper input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(205, 133, 63, 0.1); }
        .search-wrapper i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--text-muted); }

        /* Tabs */
        .tabs { margin-bottom: 30px; display: flex; gap: 10px; flex-wrap: wrap; }
        .tab-btn { background: var(--card-bg); border: 1px solid var(--border-color); padding: 10px 25px; border-radius: 50px; font-weight: 700; color: var(--text-muted); cursor: pointer; transition: 0.3s; }
        .tab-btn:hover { background: var(--sidebar-hover); color: var(--accent); }
        .tab-btn.active { background: var(--accent); color: var(--white); border-color: var(--accent); }
        .tab-pane { display: none; animation: fadeIn 0.3s ease; }
        .tab-pane.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }

        /* Cards & Tables */
        .card { background: var(--card-bg); border-radius: var(--radius-soft); box-shadow: 0 5px 15px var(--shadow-color); padding: 20px; border: 1px solid var(--border-color); }
        .card-header h3 { color: var(--text-main); font-family: var(--font-head); margin-bottom: 20px; font-size: 1.3rem; }
        
        .styled-table { width: 100%; border-collapse: collapse; }
        .styled-table th { text-align: left; padding: 15px; color: var(--text-muted); border-bottom: 2px solid var(--border-color); font-weight: 700; }
        .styled-table td { padding: 15px; border-bottom: 1px solid var(--border-color); color: var(--text-main); vertical-align: middle; }
        .styled-table tr:hover td { background-color: var(--sidebar-hover); }

        /* Table Specifics */
        .user-cell strong { display: block; font-size: 0.95rem; color: var(--text-main); }
        .user-cell small { color: var(--text-muted); }
        .msg-preview { max-width: 350px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--text-muted); }
        
        .unread-row { background-color: rgba(205, 133, 63, 0.05); }
        .unread-row td { font-weight: 600; color: var(--text-main); } 
        /* Removed border-left: 3px solid var(--accent); per request */
        
        .stars { color: #f39c12; font-size: 0.85rem; letter-spacing: 2px; }
        .star-empty { color: var(--border-color); }

        /* Actions */
        .actions { display: flex; gap: 5px; }
        .btn-icon { width: 32px; height: 32px; border-radius: 50%; border: none; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: 0.2s; }
        .btn-icon.edit { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .btn-icon.delete { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .btn-icon:hover { transform: translateY(-2px); }

        /* Status Badges */
        .status-badge { padding: 4px 10px; border-radius: 30px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; display: inline-block; }
        .status-pending { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        .status-approved { background: rgba(209, 213, 219, 0.2); color: var(--text-muted); } /* Read */
        .status-completed { background: rgba(16, 185, 129, 0.1); color: #10b981; } /* Replied */

        /* --- HEADER ACTIONS --- */
        .header-actions { display: flex; align-items: center; gap: 20px; }
        .notif-wrapper { position: relative; }
        .icon-btn { 
            background: var(--card-bg); width: 45px; height: 45px; border-radius: 50%; 
            display: flex; align-items: center; justify-content: center; 
            font-size: 1.2rem; color: var(--text-muted); cursor: pointer; 
            box-shadow: 0 4px 10px var(--shadow-color); border: 1px solid var(--border-color); transition: 0.3s; 
        }
        .icon-btn:hover { color: var(--accent); transform: translateY(-2px); box-shadow: 0 6px 15px rgba(0,0,0,0.1); }
        .notif-bell .dot { position: absolute; top: -2px; right: -2px; background: #ff4d4d; color: white; font-size: 0.65rem; font-weight: 700; border-radius: 50%; min-width: 18px; height: 18px; display: flex; align-items: center; justify-content: center; border: 2px solid var(--card-bg); }
        
        .notif-dropdown { display: none; position: absolute; right: -10px; top: 60px; width: 340px; background: var(--card-bg); border-radius: 16px; box-shadow: 0 15px 50px rgba(0,0,0,0.2); border: 1px solid var(--border-color); z-index: 1100; overflow: hidden; animation: slideDown 0.2s ease-out; }
        .notif-dropdown.active { display: block; }
        .notif-header { padding: 15px 25px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; background: var(--sidebar-hover); font-weight: 800; font-size: 0.95rem; color: var(--text-main); }
        .notif-item { padding: 15px 35px 15px 25px; border-bottom: 1px solid var(--border-color); font-size: 0.9rem; cursor: pointer; position: relative; color: var(--text-main); }
        .notif-item:hover { background: var(--sidebar-hover); }
        .notif-msg { color: var(--text-main); }
        .notif-time { color: var(--text-muted); }
        .no-notif { padding: 30px; text-align: center; color: var(--text-muted); font-style: italic; }
        .small-btn { border: none; background: none; font-size: 0.75rem; cursor: pointer; font-weight: 700; color: var(--accent); text-transform: uppercase; }
        .btn-notif-close { background: none; border: none; color: var(--text-muted); font-size: 1.2rem; cursor: pointer; position: absolute; top:12px; right:12px; }
        
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

        /* Modals */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); backdrop-filter: blur(4px); display: flex; align-items: center; justify-content: center; opacity: 0; visibility: hidden; transition: 0.3s; z-index: 2000; }
        .modal-overlay.active { opacity: 1; visibility: visible; }
        .modal-card { background: var(--card-bg); border: 1px solid var(--border-color); color: var(--text-main); }
        
        .modal-card.form-modal { width: 500px; max-width: 95%; padding: 30px; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,0.2); }
        .modal-card.small { width: 400px; max-width: 90%; padding: 40px 30px; text-align: center; border-radius: 20px; }
        .modal-card.large { width: 650px; max-width: 95%; border-radius: 12px; overflow: hidden; display: flex; flex-direction: column; }

        .modal-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding: 20px 25px; background: var(--sidebar-hover); }
        .modal-header h3 { font-family: var(--font-head); font-size: 1.5rem; color: var(--text-main); margin: 0; }
        .modal-body { padding: 25px; max-height: 70vh; overflow-y: auto; }
        
        .modal-header-icon { width: 70px; height: 70px; border-radius: 50%; margin: 0 auto 20px; display: flex; align-items: center; justify-content: center; font-size: 2rem; }
        .delete-icon { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .success-icon { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        
        .modal-card.small h3 { font-family: var(--font-head); font-size: 1.5rem; margin-bottom: 10px; color: var(--text-main); }
        .modal-card.small p { color: var(--text-muted); font-size: 0.95rem; margin-bottom: 25px; }

        .inquiry-box { background: var(--bg-body); border: 1px solid var(--border-color); border-radius: 8px; padding: 20px; margin-bottom: 25px; color: var(--text-main); }
        .reply-section label { display:block; font-weight:700; font-size:0.85rem; color:var(--text-muted); margin-bottom:5px; }
        .reply-section input, .reply-section textarea { width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 6px; font-size: 0.95rem; outline: none; margin-bottom: 15px; background: var(--input-bg); color: var(--text-main); font-family: var(--font-main); }
        .reply-section input:focus, .reply-section textarea:focus { border-color: var(--accent); }

        .btn-group { display: flex; gap: 10px; justify-content: center; }
        .btn-friendly { padding: 12px 25px; border-radius: 50px; font-weight: 700; border: none; cursor: pointer; transition: 0.2s; font-size: 0.9rem; }
        .btn-friendly:hover { transform: translateY(-2px); opacity: 0.9; }
        .btn-close-modal { background: none; border: none; font-size: 1.8rem; cursor: pointer; color: var(--text-muted); line-height: 1; }
        .btn-close-modal:hover { color: var(--red); }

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
        (function() {
            const savedTheme = localStorage.getItem('adminTheme');
            if (savedTheme === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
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
                <li><a href="manage_hero.php"><i class="fas fa-images"></i> <span>Manage Slider</span></a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> <span>Customers & Staff</span></a></li>
                <li class="active"><a href="feedback.php"><i class="fas fa-comments"></i> <span>Message & Feedback</span></a></li>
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
                <h1>Message & Feedback Center</h1>
                <p>Manage customer inquiries and service reviews.</p>
            </div>
            
            <div class="header-actions">
                <button class="icon-btn" id="themeToggle" title="Toggle Dark Mode">
                    <i class="fas fa-moon"></i>
                </button>

                <div class="notif-wrapper">
                    <div class="icon-btn notif-bell" id="adminNotifBtn">
                        <i class="far fa-bell"></i>
                        <span class="dot" id="adminNotifBadge" style="display:none;">0</span>
                    </div>
                    
                    <div class="notif-dropdown" id="adminNotifDropdown">
                        <div class="notif-header">
                            <span>Notifications</span>
                            <button id="adminMarkAllRead" class="small-btn">Mark all read</button>
                        </div>
                        <ul class="notif-list" id="adminNotifList">
                            <li class="no-notif">Loading...</li>
                        </ul>
                    </div>
                </div>

                <div class="user-profile">
                    <div class="profile-info">
                        <span class="name">Administrator</span>
                        <span class="role">Super Admin</span>
                    </div>
                    <div class="avatar"><img src="https://ui-avatars.com/api/?name=Admin&background=cd853f&color=fff" alt="Admin"></div>
                </div>
            </div>
        </header>

        <div class="controls-bar">
            <form method="GET" class="search-wrapper">
                <i class="fas fa-search"></i>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search messages, emails, or reviews...">
            </form>
        </div>

        <div class="tabs">
            <button class="tab-btn active" onclick="switchTab('inquiries', this)"><i class="fas fa-envelope"></i> Message Inquiries</button>
            <button class="tab-btn" onclick="switchTab('ratings', this)"><i class="fas fa-star"></i> Service Ratings</button>
        </div>

        <div id="inquiries" class="tab-pane active">
            <div class="card table-card">
                <div class="card-header"><h3>Customer Messages</h3></div>
                <div class="table-responsive">
                    <table class="styled-table">
                        <thead>
                            <tr>
                                <th style="width: 20%;">Username</th>
                                <th style="width: 20%;">Email Address</th>
                                <th style="width: 20%;">Message Preview</th>
                                <th style="width: 15%;">Status</th>
                                <th style="width: 15%;">Date</th>
                                <th style="width: 10%; text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($inquiries)): ?>
                                <tr><td colspan="6" class="text-center" style="padding:50px; color:var(--text-muted);">No general inquiries found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($inquiries as $inq): 
                                    $isUnread = ($inq['status'] !== 'read' && $inq['status'] !== 'replied');
                                    // Map statuses to badge classes
                                    $statusClass = 'status-approved'; // Default Read
                                    if ($inq['status'] == 'replied') $statusClass = 'status-completed';
                                    if ($isUnread) $statusClass = 'status-pending';
                                    
                                    $statusLabel = ($inq['status'] == 'replied') ? 'Replied' : ($isUnread ? 'Unread' : 'Read');
                                ?>
                                <tr class="<?= $isUnread ? 'unread-row' : '' ?>">
                                    <td>
                                        <div class="user-cell">
                                            <strong><?= htmlspecialchars($inq['username']) ?></strong>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="user-cell">
                                            <small><?= htmlspecialchars($inq['email']) ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="msg-preview"><?= htmlspecialchars($inq['message']) ?></div>
                                    </td>
                                    <td><span class="status-badge <?= $statusClass ?>"><?= $statusLabel ?></span></td>
                                    <td><?= date('M d, Y', strtotime($inq['created_at'])) ?></td>
                                    <td style="text-align:right;">
                                        <div class="actions" style="justify-content: flex-end;">
                                            <button class="btn-icon edit" onclick="viewInquiry(<?= $inq['id'] ?>)" title="View & Reply">
                                                <i class="fas fa-envelope-open-text"></i>
                                            </button>
                                            <button class="btn-icon delete" onclick="confirmAction('inquiry', <?= $inq['id'] ?>)" title="Move to Trash">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="ratings" class="tab-pane">
            <div class="card table-card">
                <div class="card-header"><h3>Service Reviews</h3></div>
                <div class="table-responsive">
                    <table class="styled-table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Service Rated</th>
                                <th>Rating</th>
                                <th>Review</th>
                                <th style="text-align:left;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($ratings)): ?>
                                <tr><td colspan="5" class="text-center" style="padding:50px; color:var(--text-muted);">No ratings yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($ratings as $rate): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($rate['username'] ?? 'Guest') ?></strong></td>
                                    <td><?= htmlspecialchars($rate['service_name'] ?? 'General/Artwork') ?></td>
                                    <td>
                                        <div class="stars">
                                            <?php for($i=1; $i<=5; $i++): ?>
                                                <i class="fas fa-star <?= $i <= $rate['rating'] ? '' : 'star-empty' ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </td>
                                    <td><div class="msg-preview"><?= htmlspecialchars($rate['review']) ?></div></td>
                                    <td style="text-align:left;">
                                        <button class="btn-icon delete" onclick="confirmAction('rating', <?= $rate['id'] ?>)" title="Delete Review">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </main>

    <div class="modal-overlay" id="inquiryModal">
        <div class="modal-card large">
            <div class="modal-header">
                <h3>Inquiry Details</h3>
                <button onclick="closeModal('inquiryModal')" class="btn-close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <div id="inquiryContent" class="inquiry-box">
                    <p style="text-align:center; color:var(--text-muted);">Loading details...</p>
                </div>
                <div class="reply-section">
                    <h4 style="margin: 0 0 15px 0; color: var(--accent); font-size: 0.95rem; text-transform: uppercase; letter-spacing: 1px;">Reply to Customer</h4>
                    <form id="replyForm">
                        <input type="hidden" id="replyId" name="id">
                        <div style="margin-bottom: 15px;">
                            <label>Subject</label>
                            <input type="text" name="subject" value="Re: Your Inquiry - ManCave Gallery" required>
                        </div>
                        <div style="margin-bottom: 20px;">
                            <label>Message</label>
                            <textarea name="message" rows="5" placeholder="Type your reply here..." required></textarea>
                        </div>
                        <button type="submit" class="btn-friendly" style="width:100%; background:var(--accent); color:white;">Send Reply <i class="fas fa-paper-plane"></i></button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="confirmModal">
        <div class="modal-card small">
            <div class="modal-header-icon delete-icon">
                <i class="fas fa-trash-alt"></i>
            </div>
            <h3 id="confirmTitle">Delete Item?</h3>
            <p id="confirmText">Are you sure you want to move this to the recycle bin?</p>
            <div class="btn-group">
                <button class="btn-friendly" style="background:var(--border-color); color:var(--text-main);" onclick="closeModal('confirmModal')">Cancel</button>
                <button class="btn-friendly" id="confirmBtnAction" style="background:#ef4444; color:white;">Delete</button>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="alertModal">
        <div class="modal-card small">
            <div class="modal-header-icon success-icon" id="alertIcon">
                <i class="fas fa-check"></i>
            </div>
            <h3 id="alertTitle">Success!</h3>
            <p id="alertMessage">Action completed successfully.</p>
            <button class="btn-friendly" style="background:var(--text-main); color:var(--bg-body); width:100%;" onclick="closeModal('alertModal');">Okay</button>
        </div>
    </div>

    <script>
        // === THEME & NOTIFICATION LOGIC ===
        document.addEventListener('DOMContentLoaded', () => {
            // Theme Toggle
            const themeToggleBtn = document.getElementById('themeToggle');
            const themeIcon = themeToggleBtn.querySelector('i');
            const savedTheme = localStorage.getItem('adminTheme');
            if (savedTheme === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
                themeIcon.classList.replace('fa-moon', 'fa-sun');
            }

            themeToggleBtn.addEventListener('click', () => {
                const currentTheme = document.documentElement.getAttribute('data-theme');
                if (currentTheme === 'dark') {
                    document.documentElement.removeAttribute('data-theme');
                    localStorage.setItem('adminTheme', 'light');
                    themeIcon.classList.replace('fa-sun', 'fa-moon');
                } else {
                    document.documentElement.setAttribute('data-theme', 'dark');
                    localStorage.setItem('adminTheme', 'dark');
                    themeIcon.classList.replace('fa-moon', 'fa-sun');
                }
            });

            // Notifications
            const notifBtn = document.getElementById('adminNotifBtn');
            const notifDropdown = document.getElementById('adminNotifDropdown');
            const notifBadge = document.getElementById('adminNotifBadge');
            const notifList = document.getElementById('adminNotifList');
            const markAllBtn = document.getElementById('adminMarkAllRead');

            if (notifBtn) {
                notifBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    notifDropdown.classList.toggle('active');
                });

                function fetchNotifications() {
                    fetch('fetch_notifications.php')
                        .then(res => res.json())
                        .then(data => {
                            if (data.status === 'success') {
                                if (data.unread_count > 0) {
                                    notifBadge.innerText = data.unread_count;
                                    notifBadge.style.display = 'flex';
                                } else {
                                    notifBadge.style.display = 'none';
                                }
                                notifList.innerHTML = '';
                                if (data.notifications.length === 0) {
                                    notifList.innerHTML = '<li class="no-notif">No new notifications</li>';
                                } else {
                                    data.notifications.forEach(notif => {
                                        const li = document.createElement('li');
                                        li.className = `notif-item ${notif.is_read == 0 ? 'unread' : ''}`;
                                        li.innerHTML = `
                                            <div class="notif-msg">${notif.message}</div>
                                            <div class="notif-time">${notif.created_at}</div>
                                            <button class="btn-notif-close" title="Delete">×</button>
                                        `;
                                        li.addEventListener('click', (e) => {
                                            if (e.target.classList.contains('btn-notif-close')) return;
                                            const formData = new FormData();
                                            formData.append('id', notif.id);
                                            fetch('mark_as_read.php', { method: 'POST', body: formData }).then(() => fetchNotifications());
                                        });
                                        li.querySelector('.btn-notif-close').addEventListener('click', (e) => {
                                            e.stopPropagation();
                                            if (!confirm('Delete notification?')) return;
                                            const formData = new FormData();
                                            formData.append('id', notif.id);
                                            fetch('delete_notifications.php', { method: 'POST', body: formData }).then(res => res.json()).then(d => { if (d.status === 'success') fetchNotifications(); });
                                        });
                                        notifList.appendChild(li);
                                    });
                                }
                            }
                        });
                }

                if (markAllBtn) {
                    markAllBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        fetch('mark_all_as_read.php', { method: 'POST' }).then(() => fetchNotifications());
                    });
                }

                window.addEventListener('click', () => {
                    if (notifDropdown.classList.contains('active')) notifDropdown.classList.remove('active');
                });
                notifDropdown.addEventListener('click', (e) => e.stopPropagation());

                fetchNotifications();
                setInterval(fetchNotifications, 30000);
            }
        });

        // --- TABS ---
        function switchTab(tabId, btn) {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById(tabId).classList.add('active');
        }

        // --- MODAL LOGIC ---
        let actionCallback = null;

        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }

        function showAlert(title, msg, type, reload = false) {
            document.getElementById('alertTitle').innerText = title;
            document.getElementById('alertMessage').innerText = msg;
            const icon = document.getElementById('alertIcon');
            if (type === 'success') {
                icon.className = 'modal-header-icon success-icon';
                icon.innerHTML = '<i class="fas fa-check"></i>';
            } else {
                icon.className = 'modal-header-icon delete-icon';
                icon.innerHTML = '<i class="fas fa-exclamation-triangle"></i>';
            }
            const btn = document.querySelector('#alertModal button');
            btn.onclick = function() {
                closeModal('alertModal');
                if (reload) location.reload();
            };
            document.getElementById('alertModal').classList.add('active');
        }

        function confirmAction(type, id) {
            if (type === 'inquiry') {
                document.getElementById('confirmTitle').innerText = 'Trash Inquiry?';
                document.getElementById('confirmText').innerText = 'This message will be moved to the recycle bin.';
                actionCallback = () => deleteInquiry(id);
            } else if (type === 'rating') {
                document.getElementById('confirmTitle').innerText = 'Delete Review?';
                document.getElementById('confirmText').innerText = 'This will move the review to the recycle bin.';
                actionCallback = () => deleteRating(id);
            }
            document.getElementById('confirmModal').classList.add('active');
        }

        document.getElementById('confirmBtnAction').addEventListener('click', () => {
            if (actionCallback) actionCallback();
            closeModal('confirmModal');
        });

        // --- INQUIRY LOGIC ---
        function viewInquiry(id) {
            document.getElementById('inquiryModal').classList.add('active');
            document.getElementById('inquiryContent').innerHTML = '<p style="text-align:center; color:var(--text-muted);">Loading details...</p>';
            document.getElementById('replyId').value = id;

            fetch(`get_inquiry.php?id=${id}`)
                .then(res => res.json())
                .then(data => {
                    if (data.error) {
                        document.getElementById('inquiryContent').innerHTML = `<p style="color:red;">${data.error}</p>`;
                    } else {
                        document.getElementById('inquiryContent').innerHTML = `
                            <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--border-color); padding-bottom:10px; margin-bottom:10px;">
                                <div>
                                    <span style="display:block; font-size:0.85rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px;">From</span>
                                    <strong style="font-size:1.1rem; color:var(--text-main);">${data.username}</strong>
                                    <div style="color:var(--text-muted); font-size:0.9rem;">${data.email}</div>
                                </div>
                                <div style="text-align:right;">
                                    <span style="display:block; font-size:0.85rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px;">Date</span>
                                    <div style="font-weight:600; color:var(--text-muted);">${data.created_at}</div>
                                </div>
                            </div>
                            <div style="margin-bottom:10px;">
                                <span style="font-size:0.85rem; color:var(--text-muted); font-weight:700;">Contact:</span> 
                                <span style="color:var(--text-main);">${data.mobile}</span>
                            </div>
                            <div style="margin-top:15px;">
                                <span style="display:block; font-size:0.85rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:5px;">Message</span>
                                <p style="line-height:1.6; color:var(--text-main); white-space: pre-wrap; margin:0;">${data.message}</p>
                            </div>
                        `;
                    }
                });
        }

        // Reply Form
        document.getElementById('replyForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const btn = e.target.querySelector('button');
            const originalText = btn.innerHTML;
            btn.disabled = true; btn.innerHTML = 'Sending...';

            try {
                const res = await fetch('reply_inquiry.php', { method: 'POST', body: formData });
                const text = await res.text();
                if (text.trim() === 'success') {
                    closeModal('inquiryModal');
                    showAlert('Sent!', 'Reply sent successfully!', 'success', true);
                } else {
                    showAlert('Error', 'Error sending email. Please try again.', 'error');
                }
            } catch (err) {
                showAlert('Error', 'Request failed.', 'error');
            } finally {
                btn.disabled = false; btn.innerHTML = originalText;
            }
        });

        // Delete Functions
        function deleteInquiry(id) {
            const formData = new FormData();
            formData.append('id', id);
            fetch('delete_inquiry.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') showAlert('Deleted!', 'Inquiry moved to trash.', 'success', true);
                    else showAlert('Error', data.message, 'error');
                });
        }

        function deleteRating(id) {
            const formData = new FormData();
            formData.append('id', id);
            formData.append('action', 'delete_rating');
            fetch('manage_feedback.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) showAlert('Deleted!', 'Review moved to trash.', 'success', true);
                    else showAlert('Error', 'Error deleting rating.', 'error');
                });
        }
    </script>
</body>
</html>