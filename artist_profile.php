<?php
session_start();
include 'config.php';

// Check login status
$loggedIn = isset($_SESSION['username']);

// Get Artist Name from URL
$artistName = isset($_GET['artist']) ? urldecode($_GET['artist']) : 'Unknown Artist';

// --- MOCK DATABASE FOR ARTIST INFO ---
$artist_db = [
    "Elena Vance" => [
        "image" => "https://images.unsplash.com/photo-1534528741775-53994a69daeb?q=80&w=600&auto=format&fit=crop",
        "style" => "Abstract Expressionism",
        "quote" => "Art is not what you see, but what you make others see.",
        "bio" => "Elena Vance is known for her bold use of color and chaotic textures. Her work explores the relationship between urban decay and natural beauty."
    ],
    "Marco Rossi" => [
        "image" => "https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=600&auto=format&fit=crop",
        "style" => "Modern Sculpture",
        "quote" => "Every block of stone has a statue inside it and it is the task of the sculptor to discover it.",
        "bio" => "Marco Rossi combines classical techniques with modern minimalism. His sculptures focus on the human form, stripping away the unnecessary."
    ],
    "Sarah Jenkins" => [
        "image" => "https://images.unsplash.com/photo-1580489944761-15a19d654956?q=80&w=600&auto=format&fit=crop",
        "style" => "Contemporary Realism",
        "quote" => "Realism is a corruption of reality.",
        "bio" => "Sarah captures the fleeting moments of everyday life with haunting precision. Her oil paintings are celebrated for their lighting."
    ],
    "David Kim" => [
        "image" => "https://images.unsplash.com/photo-1544005313-94ddf0286df2?q=80&w=600&auto=format&fit=crop",
        "style" => "Digital Art",
        "quote" => "Digital design is like painting, except the paint never dries.",
        "bio" => "A pioneer in the digital art space, David Kim uses algorithms and code to generate intricate patterns that mimic organic growth."
    ],
    "Lara Croft" => [
        "image" => "https://images.unsplash.com/photo-1531123897727-8f129e1688ce?q=80&w=600&auto=format&fit=crop",
        "style" => "Oil Painting",
        "quote" => "Adventure is worthwhile in itself.",
        "bio" => "Lara brings a sense of adventure to her landscapes. Specializing in large-scale oil paintings, she travels to the most remote corners of the world."
    ]
];

// Fallback data
$data = $artist_db[$artistName] ?? [
    "image" => "https://ui-avatars.com/api/?name=".urlencode($artistName)."&size=500",
    "style" => "Fine Art",
    "quote" => "Creativity takes courage.",
    "bio" => "A talented artist featured in ManCave Gallery."
];

// --- FETCH ARTWORKS ---
$artworks = [];
$stmt = $conn->prepare("SELECT * FROM artworks WHERE artist = ? ORDER BY id DESC");
$stmt->bind_param("s", $artistName);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $artworks[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($artistName); ?> | Artist Profile</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Pacifico&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <style>
        /* === PAGE SPECIFIC STYLES === */
        body { background-color: #fcfcfc; }
        
        /* Fixed Header Styles (Same as Index) */
        .header-icon-btn {
            background: #f8f8f8; border: 1px solid #eee; width: 40px; height: 40px;
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            color: var(--primary); font-size: 1.1rem; cursor: pointer; transition: all 0.3s ease; position: relative;
        }
        .header-icon-btn:hover { background: #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1); color: var(--accent); }
        .notif-badge { position: absolute; top: -2px; right: -2px; background: var(--brand-red); color: white; font-size: 0.65rem; font-weight: bold; padding: 2px 5px; border-radius: 50%; min-width: 18px; text-align: center; border: 2px solid #fff; }
        .profile-pill { display: flex; align-items: center; gap: 10px; background: #f8f8f8; padding: 4px 15px 4px 4px; border-radius: 50px; border: 1px solid #eee; cursor: pointer; transition: all 0.3s ease; }
        .profile-pill:hover { background: #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .profile-img { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 2px solid var(--accent); }
        .profile-name { font-weight: 700; font-size: 0.9rem; color: var(--primary); padding-right: 5px; }
        .nav-actions { display: flex; align-items: center; gap: 15px; }
        
        /* Dropdowns */
        .user-dropdown, .notification-wrapper { position: relative; }
        .dropdown-content, .notif-dropdown { display: none; position: absolute; top: 140%; right: 0; background: #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.1); border-radius: 8px; z-index: 1001; }
        .dropdown-content { min-width: 180px; padding: 10px 0; }
        .notif-dropdown { width: 320px; right: -10px; top: 160%; }
        .user-dropdown.active .dropdown-content, .notif-dropdown.active { display: block; animation: fadeIn 0.2s ease-out; }
        .notif-header { padding: 15px; border-bottom: 1px solid #f0f0f0; display: flex; justify-content: space-between; font-weight: 700; background: #fafafa; font-size: 0.9rem; }
        .notif-list { max-height: 300px; overflow-y: auto; list-style: none; padding: 0; margin: 0; }
        .notif-item { padding: 15px; border-bottom: 1px solid #f9f9f9; font-size: 0.9rem; }
        .no-notif { padding: 20px; text-align: center; color: #999; font-style: italic; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-5px); } to { opacity: 1; transform: translateY(0); } }

        /* === ARTIST PROFILE LAYOUT === */
        .artist-header-section {
            padding-top: 130px; 
            padding-bottom: 60px;
            background: #fff;
            border-bottom: 1px solid #eaeaea;
        }

        .back-btn-wrapper { margin-bottom: 30px; }
        .btn-back-link {
            display: inline-flex; align-items: center; gap: 8px;
            color: var(--secondary); font-weight: 700; font-size: 0.95rem;
            transition: 0.3s;
        }
        .btn-back-link:hover { color: var(--accent); transform: translateX(-5px); }

        .profile-layout {
            display: grid;
            grid-template-columns: 350px 1fr; 
            gap: 60px;
            align-items: start;
        }

        .artist-img-container {
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            aspect-ratio: 1/1.2;
        }
        .artist-img-container img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
        .artist-img-container:hover img { transform: scale(1.03); }

        .artist-details { padding-top: 10px; }
        .name-row {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 20px; border-bottom: 1px solid #f0f0f0; padding-bottom: 15px;
        }
        .artist-name-lg { font-family: 'Playfair Display', serif; font-size: 3rem; color: var(--primary); margin: 0; line-height: 1; }

        .btn-follow {
            width: 50px; height: 50px; border-radius: 50%; border: 2px solid #eee; background: #fff;
            color: #ccc; font-size: 1.5rem; display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: 0.3s;
        }
        .btn-follow:hover { border-color: var(--brand-red); color: var(--brand-red); transform: scale(1.1); }
        .btn-follow.active { background: var(--brand-red); border-color: var(--brand-red); color: #fff; }

        .artist-quote-lg {
            font-size: 1.4rem; font-style: italic; color: var(--accent); margin-bottom: 30px;
            font-family: 'Playfair Display', serif; position: relative; padding-left: 20px;
            border-left: 4px solid var(--accent);
        }

        .bio-section h4 { text-transform: uppercase; letter-spacing: 2px; font-size: 0.9rem; color: #999; margin-bottom: 10px; }
        .bio-text { font-size: 1.05rem; line-height: 1.8; color: #555; margin-bottom: 30px; }

        .featured-section { padding: 80px 0; }
        .section-header-row { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 40px; }
        .section-title-sm { font-size: 2rem; margin: 0; font-family: 'Playfair Display', serif; }

        /* Card Styles (Reused) */
        .art-card-new { background: transparent; transition: transform 0.3s ease; }
        .art-card-new:hover { transform: translateY(-5px); }
        .art-img-wrapper-new { position: relative; width: 100%; aspect-ratio: 4/5; overflow: hidden; background: #f4f4f4; margin-bottom: 15px; border-radius: 4px; }
        .art-img-wrapper-new img { width: 100%; height: 100%; object-fit: cover; }
        .badge-new { position: absolute; top: 10px; left: 10px; padding: 4px 10px; border-radius: 4px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: #fff; z-index: 2; }
        .available { background: rgba(39, 174, 96, 0.9); }
        .reserved { background: rgba(243, 156, 18, 0.9); }
        .sold { background: rgba(192, 57, 43, 0.9); }
        .art-title-new { font-size: 1.1rem; font-weight: 800; color: var(--accent-orange); margin-bottom: 4px; }
        .price-new { font-weight: 600; color: #666; font-size: 1.1rem; }

        @media (max-width: 900px) {
            .profile-layout { grid-template-columns: 1fr; gap: 30px; }
            .artist-img-container { max-width: 400px; margin: 0 auto; }
            .artist-name-lg { font-size: 2.2rem; }
        }
    </style>
</head>
<body>

    <nav class="navbar scrolled">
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
                <li><a href="collection.php">Collection</a></li>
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
                                <button id="markAllRead" style="border:none; background:none; color:var(--accent); cursor:pointer; font-size:0.8rem; font-weight:700;">Mark all read</button>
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
                    <a href="index.php?login=1" class="btn-nav">Sign In</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <header class="artist-header-section">
        <div class="container">
            
            <div class="back-btn-wrapper">
                <a href="index.php#artists" class="btn-back-link">
                    <i class="fas fa-arrow-left"></i> Back to Artists
                </a>
            </div>

            <div class="profile-layout">
                <div class="artist-img-container" data-aos="fade-right">
                    <img src="<?php echo $data['image']; ?>" alt="<?php echo htmlspecialchars($artistName); ?>">
                </div>

                <div class="artist-details" data-aos="fade-left">
                    <div class="name-row">
                        <h1 class="artist-name-lg"><?php echo htmlspecialchars($artistName); ?></h1>
                        <button class="btn-follow" onclick="this.classList.toggle('active')" title="Follow Artist">
                            <i class="fas fa-heart"></i>
                        </button>
                    </div>

                    <div class="artist-quote-lg">
                        "<?php echo $data['quote']; ?>"
                    </div>

                    <div class="bio-section">
                        <h4>Professional Art Style</h4>
                        <p class="bio-text" style="font-weight:700; color:var(--primary); font-size:1.2rem;">
                            <?php echo $data['style']; ?>
                        </p>
                        
                        <h4>About the Artist</h4>
                        <p class="bio-text">
                            <?php echo $data['bio']; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <section class="featured-section">
        <div class="container">
            <div class="section-header-row">
                <h2 class="section-title-sm">Featured Works</h2>
                <a href="collection.php" class="btn-nav-outline" style="color:#333; border-color:#333;">View All Collection</a>
            </div>

            <div class="latest-grid">
                <?php if (empty($artworks)): ?>
                    <div class="col-12 text-center" style="padding:40px; background:#f9f9f9; border-radius:8px;">
                        <p style="color:#888;">No artworks found for this artist in our current inventory.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($artworks as $art): 
                        $imgSrc = !empty($art['image_path']) ? 'uploads/'.$art['image_path'] : 'img-21.jpg';
                        $statusClass = strtolower($art['status']);
                    ?>
                    <div class="art-card-new" data-aos="fade-up">
                        <div class="art-img-wrapper-new">
                            <span class="badge-new <?php echo $statusClass; ?>"><?php echo $art['status']; ?></span>
                            <a href="artwork_details.php?id=<?php echo $art['id']; ?>" class="art-link-wrapper">
                                <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($art['title']); ?>">
                                <div class="explore-overlay">
                                    <div class="explore-icon"><i class="fas fa-eye"></i></div>
                                    <p class="explore-text">VIEW DETAILS</p>
                                </div>
                            </a>
                        </div>
                        <div class="art-content-new">
                            <div class="art-title-new"><?php echo htmlspecialchars($art['title']); ?></div>
                            <div class="art-footer-new">
                                <span class="price-new">Php <?php echo number_format($art['price']); ?></span>
                                <div class="action-btns-new">
                                    <button class="btn-circle"><i class="far fa-heart"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({ duration: 800, offset: 50 });
        
        // --- HEADER JS (Copied from Index) ---
        document.addEventListener('DOMContentLoaded', () => {
            const notifBtn = document.getElementById('notifBtn');
            const notifDropdown = document.getElementById('notifDropdown');
            const notifBadge = document.getElementById('notifBadge');
            const notifList = document.getElementById('notifList');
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

                // Fetch Notifications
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
    </script>
</body>
</html>