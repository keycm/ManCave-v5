<?php
session_start();
include 'config.php';

// --- FETCH USER FAVORITES (For Heart State) ---
$user_favorites = [];
if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    $fav_sql = "SELECT artwork_id FROM favorites WHERE user_id = $uid";
    if ($fav_res = mysqli_query($conn, $fav_sql)) {
        while($r = mysqli_fetch_assoc($fav_res)){
            $user_favorites[] = $r['artwork_id'];
        }
    }
}

// --- LOGIN LOGIC (For Modal) ---
if (isset($_POST['login'])) {     
    $identifier = $_POST['identifier'];     
    $password = $_POST['password'];      
    $sql = "SELECT * FROM users WHERE username=? OR email=? LIMIT 1";     
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $identifier, $identifier);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);     
    if ($result && mysqli_num_rows($result) === 1) {
        $row = mysqli_fetch_assoc($result);
        if (!empty($row['account_activation_hash'])) {
            $_SESSION['error_message'] = "Account not activated. Check email.";
            header("Location: verify_otp.php");
            exit();
        }
        if (password_verify($password, $row['password'])) {
            $_SESSION['username'] = $row['username'];
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['role'] = $row['role'];
            header("Location: collection.php");
            exit();
        } else {
            $_SESSION['error_message'] = "Invalid password!";
        }
    } else {
        $_SESSION['error_message'] = "User not found!";
    }
    if(isset($_SESSION['error_message'])) header("Location: collection.php?login=1");
    exit();
} 

// --- FILTER & SORT LOGIC ---
$filter_artist = $_GET['artist'] ?? '';
$sort_option = $_GET['sort'] ?? 'newest';

// Build Query Parts
$where_clause = "1";
if (!empty($filter_artist)) {
    $clean_artist = mysqli_real_escape_string($conn, $filter_artist);
    $where_clause .= " AND artist = '$clean_artist'";
}

$order_clause = "id DESC"; // Default
switch ($sort_option) {
    case 'price_low': $order_clause = "price ASC"; break;
    case 'price_high': $order_clause = "price DESC"; break;
    case 'oldest': $order_clause = "id ASC"; break;
    case 'newest': default: $order_clause = "id DESC"; break;
}

// Fetch Artists for Dropdown
$artists_list = [];
$res_artists = mysqli_query($conn, "SELECT DISTINCT artist FROM artworks ORDER BY artist ASC");
if ($res_artists) {
    while($row = mysqli_fetch_assoc($res_artists)) {
        $artists_list[] = $row['artist'];
    }
}

// --- PAGINATION ---
$limit = 9; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Count total with filters
$count_sql = "SELECT COUNT(*) FROM artworks WHERE $where_clause";
$total_result = mysqli_query($conn, $count_sql);
$total_rows = mysqli_fetch_array($total_result)[0];
$total_pages = ceil($total_rows / $limit);

// Fetch Artworks
$artworks = [];
// Note: We order by status ASC first to keep 'Available' items generally visible, 
// then apply user sort. You can remove 'status ASC' if you want strict sorting.
$sql_art = "SELECT * FROM artworks WHERE $where_clause ORDER BY status ASC, $order_clause LIMIT $limit OFFSET $offset";
$res_art = mysqli_query($conn, $sql_art);
if ($res_art) {
    while ($row = mysqli_fetch_assoc($res_art)) {
        $artworks[] = $row;
    }
}

$loggedIn = isset($_SESSION['username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Collection | ManCave Gallery</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Pacifico&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        /* =========================================
           UI VARIABLES & RESET
           ========================================= */
        :root {
            --primary: #333333;       
            --secondary: #666666;     
            --accent-orange: #f36c21;
            --brand-red: #ff4d4d;
            --bg-light: #ffffff;      
            --font-main: 'Nunito Sans', sans-serif;       
            --font-head: 'Playfair Display', serif; 
            --font-script: 'Pacifico', cursive;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: var(--font-main);
            color: var(--secondary);
            background-color: var(--bg-light);
            line-height: 1.6;
            font-size: 0.95rem;
            overflow-x: hidden;
        }

        a { text-decoration: none; color: inherit; transition: all 0.3s ease; }
        ul { list-style: none; }

        /* =========================================
           NAVBAR (Updated UI)
           ========================================= */
        .navbar {
            position: fixed; top: 0; width: 100%;
            background: rgba(255, 255, 255, 0.98);
            padding: 15px 0;
            z-index: 1000; 
            border-bottom: 1px solid #eee;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .nav-container { display: flex; justify-content: space-between; align-items: center; }

        .logo {
            text-decoration: none; display: flex; flex-direction: row; gap: 8px;
            align-items: baseline; line-height: 1; white-space: nowrap;
        }
        .logo:hover { transform: scale(1.02); }
        .logo-top { font-family: var(--font-head); font-size: 1rem; font-weight: 700; color: var(--primary); letter-spacing: 1px; margin-bottom: 0; }
        .logo-main { font-family: var(--font-script); font-size: 1.8rem; font-weight: 400; transform: rotate(-2deg); margin: 0; padding: 0; }
        .logo-red { color: #ff4d4d; }
        .logo-text { color: var(--primary); }
        .logo-bottom { font-family: var(--font-main); font-size: 0.85rem; font-weight: 800; color: var(--primary); letter-spacing: 2px; text-transform: uppercase; margin: 0; }

        .nav-links { display: flex; gap: 30px; }
        .nav-links a { font-weight: 700; color: var(--primary); font-size: 1rem; position: relative; transition: color 0.3s; }
        .nav-links a:hover, .nav-links a.active { color: var(--accent-orange); }

        .btn-nav { background: var(--primary); color: #fff; padding: 10px 25px; border-radius: 50px; border: none; cursor: pointer; font-weight: 700; margin-left: 15px; font-size: 0.9rem; transition: 0.3s; }
        .btn-nav-outline { background: transparent; color: var(--primary); border: 2px solid var(--primary); padding: 8px 20px; border-radius: 50px; font-weight: 700; cursor: pointer; font-size: 0.9rem; transition: 0.3s; }

        /* Header Icons & Profile */
        .nav-actions { display: flex; align-items: center; gap: 15px; }
        .header-icon-btn {
            background: #f8f8f8; border: 1px solid #eee; width: 40px; height: 40px;
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            color: var(--primary); font-size: 1.1rem; cursor: pointer; transition: all 0.3s ease; position: relative;
        }
        .header-icon-btn:hover { background: #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1); color: var(--accent-orange); }
        
        .notif-badge { position: absolute; top: -2px; right: -2px; background: var(--brand-red); color: white; font-size: 0.65rem; font-weight: bold; padding: 2px 5px; border-radius: 50%; min-width: 18px; text-align: center; border: 2px solid #fff; }
        
        .profile-pill { display: flex; align-items: center; gap: 10px; background: #f8f8f8; padding: 4px 15px 4px 4px; border-radius: 50px; border: 1px solid #eee; cursor: pointer; transition: all 0.3s ease; }
        .profile-pill:hover { background: #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .profile-img { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 2px solid var(--accent-orange); }
        .profile-name { font-weight: 700; font-size: 0.9rem; color: var(--primary); padding-right: 5px; }

        /* Dropdowns */
        .user-dropdown, .notification-wrapper { position: relative; }
        .dropdown-content, .notif-dropdown { display: none; position: absolute; top: 140%; right: 0; background: #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.1); border-radius: 8px; z-index: 1001; }
        .dropdown-content { min-width: 180px; padding: 10px 0; }
        .notif-dropdown { width: 320px; right: -10px; top: 160%; }
        .user-dropdown.active .dropdown-content, .notif-dropdown.active { display: block; animation: fadeIn 0.2s ease-out; }
        
        .dropdown-content a { display: block; padding: 10px 20px; color: var(--primary); font-size: 0.9rem; }
        .dropdown-content a:hover { background: #f9f9f9; color: var(--accent-orange); }
        
        .notif-header { padding: 15px; border-bottom: 1px solid #f0f0f0; display: flex; justify-content: space-between; font-weight: 700; background: #fafafa; font-size: 0.9rem; }
        .notif-list { max-height: 300px; overflow-y: auto; list-style: none; padding: 0; margin: 0; }
        .notif-item { padding: 15px; border-bottom: 1px solid #f9f9f9; font-size: 0.9rem; cursor: pointer; }
        .notif-item:hover { background: #fdfbf7; }
        .notif-item.unread { background: #fff8f0; border-left: 4px solid var(--accent-orange); }
        .no-notif { padding: 20px; text-align: center; color: #999; font-style: italic; }
        
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-5px); } to { opacity: 1; transform: translateY(0); } }
        
        .mobile-menu-icon { display: none; font-size: 1.8rem; cursor: pointer; color: var(--primary); }

        /* =========================================
           COLLECTION HEADER
           ========================================= */
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .section-padding { padding: 20px 0 80px; }

        .collection-header {
            padding-top: 140px;
            padding-bottom: 25px;
            margin-bottom: 40px;
            border-bottom: 1px solid #eaeaea; 
        }

        .header-content {
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;
        }

        .collection-header h1 {
            font-size: 2.2rem; font-weight: 700; color: var(--primary); margin: 0; font-family: var(--font-head); letter-spacing: -0.5px;
        }

        .filter-actions { display: flex; align-items: center; gap: 15px; }
        
        /* Custom Select Styling */
        .select-container {
            position: relative;
            min-width: 200px;
        }
        
        .styled-select {
            appearance: none;
            width: 100%;
            padding: 10px 40px 10px 20px;
            font-family: var(--font-main);
            font-weight: 700;
            font-size: 0.85rem;
            color: var(--primary);
            border: 1px solid #e0e0e0;
            border-radius: 50px;
            background: #fff;
            cursor: pointer;
            transition: 0.3s;
            outline: none;
            text-transform: uppercase;
        }
        .styled-select:hover, .styled-select:focus {
            border-color: var(--accent-orange);
            color: var(--accent-orange);
            box-shadow: 0 4px 12px rgba(243, 108, 33, 0.1);
        }
        
        .select-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--secondary);
            pointer-events: none;
            font-size: 0.8rem;
        }

        /* =========================================
           GRID & CARD STYLES
           ========================================= */
        .collection-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 40px 30px; padding-bottom: 40px;
        }

        .art-card { background: transparent; transition: transform 0.3s ease; }
        .art-card:hover { transform: translateY(-5px); }

        .art-image-wrapper {
            position: relative; width: 100%; aspect-ratio: 4/5; overflow: hidden;
            background: #f4f4f4; margin-bottom: 15px; border-radius: 8px;
        }
        .art-link-wrapper { display: block; width: 100%; height: 100%; }
        .art-image-wrapper img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
        .art-card:hover .art-image-wrapper img { transform: scale(1.05); }

        .explore-overlay {
            position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.5); display: flex; flex-direction: column;
            align-items: center; justify-content: center; opacity: 0; transition: 0.4s; z-index: 3;
        }
        .art-card:hover .explore-overlay { opacity: 1; }
        
        .explore-icon {
            width: 60px; height: 60px; border: 2px solid rgba(255,255,255,0.8); border-radius: 50%;
            display: flex; align-items: center; justify-content: center; color: white; font-size: 24px; margin-bottom: 15px;
        }
        .explore-text { color: white; font-size: 0.85rem; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; }

        .badge {
            position: absolute; top: 10px; left: 10px; padding: 5px 12px; border-radius: 4px;
            font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #fff; z-index: 2;
        }
        .available { background: #27ae60; }
        .reserved { background: #f39c12; }
        .sold { background: #c0392b; }

        .art-content { text-align: left; }
        .art-title { font-size: 1.1rem; font-weight: 800; color: var(--accent-orange); text-transform: uppercase; margin-bottom: 2px; }
        .art-meta-row { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 8px; }
        .artist-name { font-size: 0.95rem; color: #555; font-style: italic; font-weight: 600; }
        .art-dims { font-size: 0.9rem; color: #999; }

        .art-footer {
            display: flex; justify-content: space-between; align-items: center;
            margin-top: 5px; padding-top: 10px; border-top: 1px solid #f9f9f9;
        }
        .price { font-weight: 600; color: #888; font-size: 1.1rem; }

        .action-buttons { display: flex; gap: 10px; }
        
        .btn-circle {
            width: 38px; height: 38px; border-radius: 50%; border: 1px solid #ddd;
            background: transparent; color: var(--accent-orange); display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: 0.3s; font-size: 0.95rem;
        }
        .btn-circle:hover { border-color: var(--accent-orange); background: var(--accent-orange); color: #fff; }
        .btn-circle.disabled { border-color: #eee; color: #ccc; cursor: not-allowed; }
        .btn-circle.disabled:hover { background: transparent; color: #ccc; }

        /* === NEW ANIMATIONS === */
        @keyframes heartPump {
            0% { transform: scale(1); }
            50% { transform: scale(1.4); }
            100% { transform: scale(1); }
        }
        @keyframes popBtn {
            0% { transform: scale(1); }
            50% { transform: scale(0.9); }
            100% { transform: scale(1); }
        }
        
        .btn-heart.animating i { animation: heartPump 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .btn-heart.active i { color: #ff4d4d; font-weight: 900; } /* Filled heart */
        .btn-cart.animating { animation: popBtn 0.3s ease; }

        /* Pagination */
        .pagination { display: flex; justify-content: center; gap: 10px; margin-top: 60px; }
        .page-link {
            display: flex; align-items: center; justify-content: center; width: 40px; height: 40px;
            border: 1px solid #ddd; border-radius: 50%; color: #333; font-weight: 600; transition: 0.3s; background: #fff;
        }
        .page-link:hover, .page-link.active { background: #333; border-color: #333; color: #fff; }

        /* Footer */
        footer { background: #1a1a1a; color: #bbb; padding: 80px 0 30px; margin-top: auto; }
        .footer-grid { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 50px; margin-bottom: 50px; }
        .footer-about h3 { color: #fff; margin-bottom: 20px; font-family: var(--font-head); font-size: 1.6rem; }
        .socials a { display: inline-flex; width: 40px; height: 40px; background: #333; color: #fff; align-items: center; justify-content: center; border-radius: 50%; margin-right: 10px; transition: 0.3s; }
        .socials a:hover { background: var(--accent-orange); }
        .footer-bottom { border-top: 1px solid #333; padding-top: 30px; text-align: center; font-size: 0.9rem; }

        /* Modals */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); backdrop-filter: blur(5px); display: flex; align-items: center; justify-content: center; opacity: 0; visibility: hidden; transition: 0.3s; z-index: 2000; }
        .modal-overlay.active { opacity: 1; visibility: visible; }
        .modal-card { background: #fff; padding: 40px; border-radius: 12px; width: 500px; max-width: 90%; position: relative; transform: translateY(20px); transition: 0.3s; }
        .modal-overlay.active .modal-card { transform: translateY(0); }
        .modal-close { position: absolute; top: 15px; right: 15px; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #888; }
        .btn-full { width: 100%; background: var(--primary); color: #fff; padding: 14px; border-radius: 8px; border: none; font-weight: 700; cursor: pointer; margin-top: 10px; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; margin-bottom: 15px; }

        @media (max-width: 768px) {
            .header-content { flex-direction: column; align-items: flex-start; }
            .filter-actions { width: 100%; justify-content: space-between; }
            .collection-grid { grid-template-columns: 1fr; gap: 30px; }
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="container nav-container">
            <a href="index.php" class="logo">
                <span class="logo-top">THE</span>
                <span class="logo-main">
                    <span class="logo-red">M</span><span class="logo-text">an</span><span class="logo-red">C</span><span class="logo-text">ave</span>
                </span>
                <span class="logo-bottom">GALLERY</span>
            </a>
            
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="collection.php" class="active">Collection</a></li>
                <li><a href="index.php#artists">Artists</a></li>
                <li><a href="index.php#services">Services</a></li>
                <li><a href="index.php#contact-form">Visit</a></li>
            </ul>
            
            <div class="nav-actions">
                <?php if ($loggedIn): ?>
                    
                    <a href="favorites.php" class="header-icon-btn" title="My Favorites">
                        <i class="far fa-heart"></i>
                    </a>

                    <div class="notification-wrapper">
                        <button class="header-icon-btn" id="notifBtn" title="Notifications">
                            <i class="far fa-bell"></i>
                            <span class="notif-badge" id="notifBadge" style="display:none;">0</span>
                        </button>
                        <div class="notif-dropdown" id="notifDropdown">
                            <div class="notif-header">
                                <span>Notifications</span>
                                <button id="markAllRead" style="border:none; background:none; color:var(--accent-orange); cursor:pointer; font-size:0.8rem; font-weight:700;">Mark all read</button>
                            </div>
                            <ul class="notif-list" id="notifList">
                                <li class="no-notif">Loading...</li>
                            </ul>
                        </div>
                    </div>

                    <div class="user-dropdown">
                        <div class="profile-pill">
                            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['username']); ?>&background=cd853f&color=fff&rounded=true&bold=true" alt="Profile" class="profile-img">
                            <span class="profile-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                            <i class="fas fa-chevron-down" style="font-size: 0.7rem; color: var(--secondary);"></i>
                        </div>
                        <div class="dropdown-content">
                            <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                <a href="admin.php"><i class="fas fa-cog"></i> Dashboard</a>
                            <?php endif; ?>
                            <a href="profile.php"><i class="fas fa-user-cog"></i> Profile Settings</a>
                            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>

                <?php else: ?>
                    <button id="openSignupBtn" class="btn-nav-outline">Sign Up</button>
                    <button id="openLoginBtn" class="btn-nav">Sign In</button>
                <?php endif; ?>
            </div>
            <div class="mobile-menu-icon"><i class="fas fa-bars"></i></div>
        </div>
    </nav>

    <div class="container">
        <header class="collection-header">
            <div class="header-content">
                <h1>All Artworks</h1>
                
                <form method="GET" class="filter-actions">
                    
                    <div class="select-container">
                        <select name="artist" class="styled-select" onchange="this.form.submit()">
                            <option value="">All Artists</option>
                            <?php foreach($artists_list as $artist_name): ?>
                                <option value="<?php echo htmlspecialchars($artist_name); ?>" <?php echo ($filter_artist == $artist_name) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($artist_name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <i class="fas fa-chevron-down select-icon"></i>
                    </div>

                    <div class="select-container">
                        <select name="sort" class="styled-select" onchange="this.form.submit()">
                            <option value="newest" <?php echo ($sort_option == 'newest') ? 'selected' : ''; ?>>Sort By: Newest</option>
                            <option value="oldest" <?php echo ($sort_option == 'oldest') ? 'selected' : ''; ?>>Sort By: Oldest</option>
                            <option value="price_low" <?php echo ($sort_option == 'price_low') ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_high" <?php echo ($sort_option == 'price_high') ? 'selected' : ''; ?>>Price: High to Low</option>
                        </select>
                        <i class="fas fa-chevron-down select-icon"></i>
                    </div>

                </form>
            </div>
        </header>
    </div>

    <section class="section-padding">
        <div class="container">
            
            <div class="collection-grid">
                <?php if (empty($artworks)): ?>
                    <div class="col-12 text-center" style="grid-column: 1/-1; padding: 50px;">
                        <h3>No artworks found.</h3>
                        <p>Try adjusting your filters or check back later.</p>
                        <a href="collection.php" class="btn-nav-outline" style="color:#333; border-color:#333; margin-top:20px; display:inline-block;">Reset Filters</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($artworks as $art): 
                        $isAvailable = ($art['status'] === 'Available');
                        $statusClass = strtolower($art['status']);
                        $imgSrc = !empty($art['image_path']) ? 'uploads/'.$art['image_path'] : 'https://placehold.co/600x800?text=Art';
                        
                        // Check if in favorites
                        $isFav = in_array($art['id'], $user_favorites);
                        $heartIcon = $isFav ? 'fas fa-heart' : 'far fa-heart'; // Solid if active
                        $heartAction = $isFav ? 'remove_id' : 'add_id';
                    ?>
                    
                    <div class="art-card" data-aos="fade-up">
                        <div class="art-image-wrapper">
                            <?php if(!$isAvailable): ?>
                                <span class="badge <?php echo $statusClass; ?>"><?php echo $art['status']; ?></span>
                            <?php endif; ?>
                            
                            <a href="artwork_details.php?id=<?php echo $art['id']; ?>" class="art-link-wrapper">
                                <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($art['title']); ?>">
                                <div class="explore-overlay">
                                    <div class="explore-icon">
                                        <i class="fas fa-eye"></i>
                                    </div>
                                    <p class="explore-text">CLICK TO VIEW</p>
                                </div>
                            </a>
                        </div>
                        
                        <div class="art-content">
                            <div class="art-title"><?php echo htmlspecialchars($art['title']); ?></div>
                            
                            <div class="art-meta-row">
                                <span class="artist-name"><?php echo htmlspecialchars($art['artist']); ?></span>
                                <span class="art-dims">16" x 12"</span> 
                            </div>
                            
                            <div class="art-footer">
                                <span class="price">Php <?php echo number_format($art['price']); ?></span>
                                
                                <div class="action-buttons">
                                    
                                    <button class="btn-circle btn-heart <?php echo $isFav ? 'active' : ''; ?>" 
                                            onclick="toggleFavorite(this, <?php echo $art['id']; ?>)" 
                                            title="Toggle Favorite">
                                        <i class="<?php echo $heartIcon; ?>"></i>
                                    </button>
                                    
                                    <?php if($isAvailable): ?>
                                        <button class="btn-circle btn-cart" 
                                                onclick="animateCart(this); openReserveModal(<?php echo $art['id']; ?>, '<?php echo addslashes($art['title']); ?>')" 
                                                title="Reserve Artwork">
                                            <i class="fas fa-shopping-cart"></i>
                                        </button>
                                    <?php else: ?>
                                        <button class="btn-circle disabled" title="Unavailable">
                                            <i class="fas fa-ban"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php
                    // Build query string for pagination links
                    $queryParams = $_GET; 
                    unset($queryParams['page']); // Remove current page from params
                    $queryString = http_build_query($queryParams);
                    $linkPrefix = "?{$queryString}&page=";
                ?>

                <?php if ($page > 1): ?>
                    <a href="<?php echo $linkPrefix . ($page-1); ?>" class="page-link">&laquo;</a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="<?php echo $linkPrefix . $i; ?>" class="page-link <?php echo ($i == $page) ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="<?php echo $linkPrefix . ($page+1); ?>" class="page-link">&raquo;</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div>
    </section>

    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-about">
                    <h3>ManCave Gallery</h3>
                    <p>Where passion meets preservation.</p>
                    <div class="socials">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
                <div class="footer-links">
                    <h4>Explore</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="collection.php">Collection</a></li>
                        <li><a href="login.php">Admin</a></li>
                    </ul>
                </div>
                <div class="footer-contact">
                    <h4>Contact</h4>
                    <p><i class="fas fa-envelope"></i> info@mancave.gallery</p>
                    <p><i class="fas fa-phone"></i> +63 912 345 6789</p>
                </div>
            </div>
            <div class="footer-bottom">
                &copy; 2025 Man Cave Art Gallery. All Rights Reserved.
            </div>
        </div>
    </footer>

    <div class="modal-overlay" id="loginModal">
        <div class="modal-card small">
            <button class="modal-close">&times;</button>
            <h3>Member Login</h3>
            <p>Please log in to reserve artworks.</p>
            <?php if(isset($_SESSION['error_message']) && isset($_GET['login'])): ?>
                <div class="alert-error" style="color:red; margin-bottom:10px;"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
            <?php endif; ?>
            <form action="collection.php" method="POST">
                <div class="form-group">
                    <input type="text" name="identifier" placeholder="Username or Email" required>
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <button type="submit" name="login" class="btn-full">Log In</button>
                <div style="margin-top:15px; text-align:center;">
                    Don't have an account? <a href="index.php?signup=1" style="color:var(--accent-orange); font-weight:700;">Sign Up</a>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="reserveModal">
        <div class="modal-card">
            <button class="modal-close">&times;</button>
            <h3>Reserve Artwork</h3>
            <p>We will hold this piece for 48 hours.</p>
            <form action="submit_booking.php" method="POST">
                <input type="hidden" id="res_art_id" name="artwork_id">
                <div class="form-group">
                    <label>Selected Artwork</label>
                    <input type="text" id="res_art_title" name="artwork_title" readonly style="background:#f9f9f9; color:#777;">
                </div>
                <div class="form-group">
                    <label>Preferred Viewing Date</label>
                    <input type="date" name="preferred_date" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="remarks" rows="3" placeholder="Any specific requests?"></textarea>
                </div>
                <button type="submit" name="submit_reservation" class="btn-full">Confirm Reservation</button>
            </form>
        </div>
    </div>

    <script>const isLoggedIn = <?php echo $loggedIn ? 'true' : 'false'; ?>;</script>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({ duration: 800, offset: 50 });

        // Modal Logic
        const loginModal = document.getElementById('loginModal');
        const reserveModal = document.getElementById('reserveModal');
        const closeBtns = document.querySelectorAll('.modal-close');

        function closeModal() {
            document.querySelectorAll('.modal-overlay').forEach(el => el.classList.remove('active'));
        }

        closeBtns.forEach(btn => btn.addEventListener('click', closeModal));
        window.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal-overlay')) closeModal();
        });

        document.getElementById('openLoginBtn')?.addEventListener('click', () => {
            closeModal(); loginModal.classList.add('active');
        });

        window.openReserveModal = function(id, title) {
            if(!isLoggedIn) {
                loginModal.classList.add('active');
                return;
            }
            document.getElementById('res_art_id').value = id;
            document.getElementById('res_art_title').value = title;
            reserveModal.classList.add('active');
        }

        <?php if(isset($_GET['login'])): ?> loginModal.classList.add('active'); <?php endif; ?>

        // Header Logic (Copied from Index for consistency)
        document.addEventListener('DOMContentLoaded', () => {
            const notifBtn = document.getElementById('notifBtn');
            const notifDropdown = document.getElementById('notifDropdown');
            const userDropdown = document.querySelector('.user-dropdown');
            const profilePill = document.querySelector('.profile-pill');

            if (profilePill && userDropdown) {
                profilePill.addEventListener('click', (e) => {
                    e.stopPropagation(); 
                    userDropdown.classList.toggle('active');
                    if (notifDropdown) notifDropdown.classList.remove('active');
                });
                userDropdown.addEventListener('click', (e) => e.stopPropagation());
            }

            if (notifBtn) {
                notifBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    notifDropdown.classList.toggle('active');
                    if (userDropdown) userDropdown.classList.remove('active');
                });

                function fetchNotifications() {
                    fetch('fetch_notifications.php')
                        .then(res => res.json())
                        .then(data => {
                            if (data.status === 'success') {
                                if (data.unread_count > 0) {
                                    notifBadge.innerText = data.unread_count;
                                    notifBadge.style.display = 'block';
                                } else {
                                    notifBadge.style.display = 'none';
                                }
                                notifList.innerHTML = '';
                                if (data.notifications.length === 0) {
                                    notifList.innerHTML = '<li class="no-notif">No new notifications</li>';
                                } else {
                                    data.notifications.forEach(notif => {
                                        const item = document.createElement('li');
                                        item.className = `notif-item ${notif.is_read == 0 ? 'unread' : ''}`;
                                        item.innerHTML = `<div>${notif.message}</div>`;
                                        notifList.appendChild(item);
                                    });
                                }
                            }
                        });
                }
                fetchNotifications();
            }

            window.addEventListener('click', () => {
                if (notifDropdown) notifDropdown.classList.remove('active');
                if (userDropdown) userDropdown.classList.remove('active');
            });
        });

        // --- INTERACTION: FAVORITES (AJAX) ---
        window.toggleFavorite = function(btn, id) {
            if(!isLoggedIn) { loginModal.classList.add('active'); return; }
            
            const icon = btn.querySelector('i');
            const isLiked = btn.classList.contains('active');
            const action = isLiked ? 'remove_id' : 'add_id';

            // Optimistic UI Update
            btn.classList.add('animating');
            if(isLiked) {
                btn.classList.remove('active');
                icon.classList.remove('fas'); icon.classList.add('far');
            } else {
                btn.classList.add('active');
                icon.classList.remove('far'); icon.classList.add('fas');
            }

            // Send Request
            const formData = new FormData();
            formData.append(action, id);
            fetch('favorites.php', { method: 'POST', body: formData }); // Ignore response

            setTimeout(() => btn.classList.remove('animating'), 400);
        }

        // --- INTERACTION: CART ANIMATION ---
        window.animateCart = function(btn) {
            btn.classList.add('animating');
            setTimeout(() => btn.classList.remove('animating'), 300);
        }
    </script>
</body>
</html>