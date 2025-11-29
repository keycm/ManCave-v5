<?php
session_start();
include 'config.php';

// Security Check
if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// 1. Fetch Artworks
$artworks = [];
$res_art = mysqli_query($conn, "SELECT * FROM artworks ORDER BY id DESC");
if ($res_art) while ($row = mysqli_fetch_assoc($res_art)) $artworks[] = $row;

// 2. Fetch Services
$services = [];
$res_serv = mysqli_query($conn, "SELECT * FROM services ORDER BY id DESC");
if ($res_serv) while ($row = mysqli_fetch_assoc($res_serv)) $services[] = $row;

// 3. Fetch Events
$events = [];
if($res_evt = mysqli_query($conn, "SELECT * FROM events ORDER BY event_date ASC")) {
    while ($row = mysqli_fetch_assoc($res_evt)) $events[] = $row;
}

// 4. Fetch Artists
$artists = [];
if($res_artist = mysqli_query($conn, "SELECT * FROM artists ORDER BY name ASC")) {
    while ($row = mysqli_fetch_assoc($res_artist)) $artists[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Content Management | ManCave Admin</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="admin_new_style.css">
    
    <style>
        /* Page Specific Tweaks */
        .tabs { margin-bottom: 30px; display: flex; gap: 10px; flex-wrap: wrap; }
        .tab-pane { display: none; animation: fadeIn 0.3s ease; }
        .tab-pane.active { display: block; }
        
        /* Grid Layout */
        .grid-layout { display: grid; grid-template-columns: 350px 1fr; gap: 30px; }
        
        /* Thumbnails */
        .thumb-img { width: 50px; height: 50px; border-radius: 8px; object-fit: cover; box-shadow: var(--shadow-sm); border: 1px solid var(--border); }
        .artist-avatar { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; border: 2px solid var(--accent); }
        
        .item-meta { font-size: 0.85rem; color: var(--secondary); display: block; margin-top: 4px; }
        .item-title { font-weight: 700; color: var(--primary); font-size: 1rem; }
        
        .form-card { position: sticky; top: 20px; }
        
        @media (max-width: 1024px) {
            .grid-layout { grid-template-columns: 1fr; }
            .form-card { position: static; margin-bottom: 30px; }
        }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="sidebar-logo">
                <i class="fas fa-palette logo-icon"></i>
                <div><span class="logo-main">ManCave</span><span class="logo-sub">ADMINISTRATOR</span></div>
            </a>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="admin.php"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
                <li><a href="reservations.php"><i class="fas fa-calendar-check"></i> <span>Appointments</span></a></li>
                <li class="active"><a href="content.php"><i class="fas fa-layer-group"></i> <span>Content Manager</span></a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> <span>Customers</span></a></li>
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
                <h1>Website Content</h1>
                <p>Manage Artworks, Services, Events, and Artists.</p>
            </div>
            <div class="user-profile">
                <div class="profile-info">
                    <span class="name">Administrator</span>
                    <span class="role">Super Admin</span>
                </div>
                <div class="avatar"><img src="https://ui-avatars.com/api/?name=Admin&background=cd853f&color=fff" alt="Admin"></div>
            </div>
        </header>

        <div class="tabs">
            <button class="tab-btn active" id="tab-artworks" onclick="switchTab('artworks', this)"><i class="fas fa-paint-brush"></i> Artworks</button>
            <button class="tab-btn" id="tab-services" onclick="switchTab('services', this)"><i class="fas fa-concierge-bell"></i> Services</button>
            <button class="tab-btn" id="tab-events" onclick="switchTab('events', this)"><i class="fas fa-calendar-alt"></i> Upcoming Events</button>
            <button class="tab-btn" id="tab-artists" onclick="switchTab('artists', this)"><i class="fas fa-user-friends"></i> Meet Artists</button>
        </div>

        <div id="artworks" class="tab-pane active">
            <div class="grid-layout">
                <div class="card form-card">
                    <div class="card-header"><h3 id="artFormTitle">Add New Artwork</h3></div>
                    <form id="artworkForm" enctype="multipart/form-data">
                        <input type="hidden" id="art-id" name="id">
                        
                        <div class="form-group">
                            <label>Artwork Title</label>
                            <input type="text" id="art-title" name="title" required placeholder="e.g., Starry Night">
                        </div>
                        <div class="form-group">
                            <label>Artist Name</label>
                            <input type="text" id="art-artist" name="artist" required placeholder="e.g., Vincent van Gogh">
                        </div>
                        <div class="form-group">
                            <label>Category</label>
                            <select id="art-category" name="category">
                                <option value="Oil Painting">Oil Painting</option>
                                <option value="Acrylic">Acrylic</option>
                                <option value="Sculpture">Sculpture</option>
                                <option value="Digital Art">Digital Art</option>
                            </select>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Price (PHP)</label>
                                <input type="number" id="art-price" name="price" step="0.01" required placeholder="0.00">
                            </div>
                            <div class="form-group">
                                <label>Status</label>
                                <select id="art-status" name="status">
                                    <option value="Available">Available</option>
                                    <option value="Reserved">Reserved</option>
                                    <option value="Sold">Sold</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea id="art-desc" name="description" rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label>Upload Image</label>
                            <input type="file" id="art-img" name="image" accept="image/*">
                        </div>
                        <button type="submit" class="btn-primary" id="art-btn-text">Save Artwork</button>
                        <button type="button" id="cancelArtEdit" class="btn-text" style="display:none;" onclick="resetArtForm()">Cancel Edit</button>
                    </form>
                </div>

                <div class="card list-card">
                    <div class="card-header"><h3>Current Inventory</h3></div>
                    <div class="table-responsive">
                        <table class="styled-table">
                            <thead><tr><th>Image</th><th>Details</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($artworks as $art): $img = !empty($art['image_path']) ? 'uploads/'.$art['image_path'] : 'https://placehold.co/50'; ?>
                                <tr id="art-row-<?= $art['id'] ?>">
                                    <td><img src="<?= htmlspecialchars($img) ?>" class="thumb-img"></td>
                                    <td><div class="item-title"><?= htmlspecialchars($art['title']) ?></div><span class="item-meta">By <?= htmlspecialchars($art['artist']) ?></span></td>
                                    <td><span class="status-badge status-<?= strtolower($art['status']) ?>"><?= $art['status'] ?></span></td>
                                    <td>
                                        <div class="actions">
                                            <button class="btn-icon edit" onclick='editArtwork(<?= json_encode($art) ?>)'><i class="fas fa-pen"></i></button>
                                            <button class="btn-icon delete" onclick="deleteArtwork(<?= $art['id'] ?>, this)"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div id="services" class="tab-pane">
            <div class="grid-layout">
                <div class="card form-card">
                    <div class="card-header"><h3 id="serviceFormTitle">Manage Service</h3></div>
                    <form id="serviceForm" enctype="multipart/form-data">
                        <input type="hidden" id="service-id" name="id">
                        <div class="form-group">
                            <label>Service Name</label>
                            <input type="text" id="service-name" name="name" required placeholder="e.g., Art Appraisal">
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Price</label>
                                <input type="number" id="service-price" name="price" required>
                            </div>
                            <div class="form-group">
                                <label>Duration</label>
                                <input type="text" id="service-duration" name="duration">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea id="service-desc" name="description" rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label>Service Image</label>
                            <input type="file" name="image" accept="image/*">
                        </div>
                        <button type="submit" class="btn-primary" id="service-btn-text">Save Service</button>
                        <button type="button" id="cancelServiceEdit" class="btn-text" style="display:none;" onclick="resetServiceForm()">Cancel</button>
                    </form>
                </div>

                <div class="card list-card">
                    <div class="card-header"><h3>Gallery Services</h3></div>
                    <div class="table-responsive">
                        <table class="styled-table">
                            <thead><tr><th>Service</th><th>Price</th><th>Duration</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($services as $srv): ?>
                                <tr id="srv-row-<?= $srv['id'] ?>">
                                    <td><div class="item-title"><?= htmlspecialchars($srv['name']) ?></div></td>
                                    <td style="color:var(--accent); font-weight:700;">₱<?= number_format($srv['price']) ?></td>
                                    <td><?= htmlspecialchars($srv['duration']) ?></td>
                                    <td>
                                        <div class="actions">
                                            <button class="btn-icon edit" onclick='editService(<?= json_encode($srv) ?>)'><i class="fas fa-pen"></i></button>
                                            <button class="btn-icon delete" onclick="deleteService(<?= $srv['id'] ?>, this)"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div id="events" class="tab-pane">
            <div class="grid-layout">
                <div class="card form-card">
                    <div class="card-header"><h3 id="eventFormTitle">Add Event</h3></div>
                    <form id="eventForm">
                        <input type="hidden" id="event-id" name="id">
                        <input type="hidden" name="action" value="save">
                        
                        <div class="form-group">
                            <label>Event Title</label>
                            <input type="text" id="event-title" name="title" required placeholder="e.g. Modern Abstract Night">
                        </div>
                        <div class="form-group">
                            <label>Date</label>
                            <input type="date" id="event-date" name="event_date" required>
                        </div>
                        <div class="form-group">
                            <label>Time</label>
                            <input type="text" id="event-time" name="event_time" placeholder="e.g. 6:00 PM - 9:00 PM">
                        </div>
                        <div class="form-group">
                            <label>Location</label>
                            <input type="text" id="event-location" name="location" placeholder="e.g. Main Gallery Hall">
                        </div>
                        <button type="submit" class="btn-primary" id="event-btn-text">Publish Event</button>
                        <button type="button" id="cancelEventEdit" class="btn-text" style="display:none;" onclick="resetEventForm()">Cancel</button>
                    </form>
                </div>

                <div class="card list-card">
                    <div class="card-header"><h3>Upcoming Events</h3></div>
                    <div class="table-responsive">
                        <table class="styled-table">
                            <thead><tr><th>Date</th><th>Event Details</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($events as $evt): ?>
                                <tr id="evt-row-<?= $evt['id'] ?>">
                                    <td>
                                        <div class="item-title" style="color:var(--accent);"><?= date('M d', strtotime($evt['event_date'])) ?></div>
                                        <span class="item-meta"><?= date('Y', strtotime($evt['event_date'])) ?></span>
                                    </td>
                                    <td>
                                        <div class="item-title"><?= htmlspecialchars($evt['title']) ?></div>
                                        <span class="item-meta"><i class="far fa-clock"></i> <?= htmlspecialchars($evt['event_time']) ?> | <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($evt['location']) ?></span>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            <button class="btn-icon edit" onclick='editEvent(<?= json_encode($evt) ?>)'><i class="fas fa-pen"></i></button>
                                            <button class="btn-icon delete" onclick="deleteEvent(<?= $evt['id'] ?>, this)"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div id="artists" class="tab-pane">
            <div class="grid-layout">
                <div class="card form-card">
                    <div class="card-header"><h3 id="artistFormTitle">Add Artist</h3></div>
                    <form id="artistForm" enctype="multipart/form-data">
                        <input type="hidden" id="artist-id" name="id">
                        <input type="hidden" name="action" value="save">
                        
                        <div class="form-group">
                            <label>Artist Name</label>
                            <input type="text" id="artist-name" name="name" required placeholder="e.g. Elena Vance">
                        </div>
                        <div class="form-group">
                            <label>Art Style</label>
                            <input type="text" id="artist-style" name="style" placeholder="e.g. Abstract Expressionism">
                        </div>
                        <div class="form-group">
                            <label>Quote</label>
                            <textarea id="artist-quote" name="quote" rows="2" placeholder="Inspiring quote..."></textarea>
                        </div>
                        <div class="form-group">
                            <label>Biography</label>
                            <textarea id="artist-bio" name="bio" rows="4" placeholder="Artist background..."></textarea>
                        </div>
                        <div class="form-group">
                            <label>Profile Image</label>
                            <input type="file" id="artist-img" name="image" accept="image/*">
                        </div>
                        <button type="submit" class="btn-primary" id="artist-btn-text">Save Artist</button>
                        <button type="button" id="cancelArtistEdit" class="btn-text" style="display:none;" onclick="resetArtistForm()">Cancel</button>
                    </form>
                </div>

                <div class="card list-card">
                    <div class="card-header"><h3>Gallery Artists</h3></div>
                    <div class="table-responsive">
                        <table class="styled-table">
                            <thead><tr><th>Profile</th><th>Info</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($artists as $artist): 
                                    $avatar = !empty($artist['image_path']) ? 'uploads/'.$artist['image_path'] : 'https://ui-avatars.com/api/?name='.urlencode($artist['name']);
                                ?>
                                <tr id="artist-row-<?= $artist['id'] ?>">
                                    <td><img src="<?= htmlspecialchars($avatar) ?>" class="artist-avatar"></td>
                                    <td>
                                        <div class="item-title"><?= htmlspecialchars($artist['name']) ?></div>
                                        <span class="item-meta"><?= htmlspecialchars($artist['style']) ?></span>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            <button class="btn-icon edit" onclick='editArtist(<?= json_encode($artist) ?>)'><i class="fas fa-pen"></i></button>
                                            <button class="btn-icon delete" onclick="deleteArtist(<?= $artist['id'] ?>, this)"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </main>

    <script>
        // --- 1. TAB STATE MEMORY ---
        document.addEventListener('DOMContentLoaded', () => {
            // Restore active tab from localStorage
            const activeTabId = localStorage.getItem('adminActiveTab') || 'artworks';
            const btn = document.getElementById('tab-' + activeTabId);
            if(btn) switchTab(activeTabId, btn);
        });

        function switchTab(tabId, btn) {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
            
            btn.classList.add('active');
            document.getElementById(tabId).classList.add('active');
            
            // Save state
            localStorage.setItem('adminActiveTab', tabId);
        }

        // --- 2. ARTWORK LOGIC ---
        const artForm = document.getElementById('artworkForm');
        artForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(artForm);
            const action = document.getElementById('art-id').value ? 'update' : 'add';
            if(action === 'update') formData.append('id', document.getElementById('art-id').value);
            
            try {
                const res = await fetch(`artworks.php?action=${action}`, { method: 'POST', body: formData });
                const data = await res.json();
                if(data.success) location.reload();
                else alert('Error: ' + data.message);
            } catch(err) { console.error(err); alert('Request failed.'); }
        });

        function editArtwork(art) {
            document.getElementById('art-id').value = art.id;
            document.getElementById('art-title').value = art.title;
            document.getElementById('art-artist').value = art.artist;
            document.getElementById('art-price').value = art.price;
            document.getElementById('art-status').value = art.status;
            document.getElementById('art-desc').value = art.description;
            if(art.category) document.getElementById('art-category').value = art.category;
            
            document.getElementById('artFormTitle').textContent = 'Edit Artwork';
            document.getElementById('art-btn-text').textContent = 'Update Artwork';
            document.getElementById('cancelArtEdit').style.display = 'block';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function resetArtForm() {
            artForm.reset();
            document.getElementById('art-id').value = '';
            document.getElementById('artFormTitle').textContent = 'Add New Artwork';
            document.getElementById('art-btn-text').textContent = 'Save Artwork';
            document.getElementById('cancelArtEdit').style.display = 'none';
        }

        function deleteArtwork(id, btn) {
            if(confirm('Are you sure you want to move this artwork to the trash?')) {
                const formData = new FormData(); formData.append('id', id);
                fetch(`artworks.php?action=delete`, { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(data => { 
                        if(data.success) {
                            // Instant removal from UI
                            btn.closest('tr').remove();
                        } else alert('Error deleting item');
                    });
            }
        }

        // --- 3. SERVICE LOGIC ---
        const serviceForm = document.getElementById('serviceForm');
        serviceForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(serviceForm);
            const action = document.getElementById('service-id').value ? 'update' : 'add';
            try {
                const res = await fetch(`services.php?action=${action}`, { method: 'POST', body: formData });
                const data = await res.json();
                if(data.success) location.reload();
                else alert('Error: ' + data.message);
            } catch(err) { console.error(err); alert('Request failed.'); }
        });

        function editService(srv) {
            document.getElementById('service-id').value = srv.id;
            document.getElementById('service-name').value = srv.name;
            document.getElementById('service-price').value = srv.price;
            document.getElementById('service-duration').value = srv.duration;
            document.getElementById('service-desc').value = srv.description;
            document.getElementById('serviceFormTitle').textContent = 'Edit Service';
            document.getElementById('service-btn-text').textContent = 'Update Service';
            document.getElementById('cancelServiceEdit').style.display = 'block';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function resetServiceForm() {
            serviceForm.reset();
            document.getElementById('service-id').value = '';
            document.getElementById('serviceFormTitle').textContent = 'Manage Service';
            document.getElementById('service-btn-text').textContent = 'Save Service';
            document.getElementById('cancelServiceEdit').style.display = 'none';
        }

        function deleteService(id, btn) {
            if(confirm('Delete this service?')) {
                const formData = new FormData(); formData.append('id', id);
                fetch(`services.php?action=delete`, { method: 'POST', body: formData })
                    .then(r=>r.json()).then(d=>{ if(d.success) btn.closest('tr').remove(); });
            }
        }

        // --- 4. EVENT LOGIC ---
        const eventForm = document.getElementById('eventForm');
        eventForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(eventForm);
            try {
                const res = await fetch('manage_events.php', { method: 'POST', body: formData });
                const data = await res.json();
                if(data.success) location.reload(); else alert('Error saving event');
            } catch(err) { alert('Request failed'); }
        });

        function editEvent(evt) {
            document.getElementById('event-id').value = evt.id;
            document.getElementById('event-title').value = evt.title;
            document.getElementById('event-date').value = evt.event_date;
            document.getElementById('event-time').value = evt.event_time;
            document.getElementById('event-location').value = evt.location;
            document.getElementById('eventFormTitle').textContent = 'Edit Event';
            document.getElementById('event-btn-text').textContent = 'Update Event';
            document.getElementById('cancelEventEdit').style.display = 'block';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function resetEventForm() {
            eventForm.reset();
            document.getElementById('event-id').value = '';
            document.getElementById('eventFormTitle').textContent = 'Add Event';
            document.getElementById('event-btn-text').textContent = 'Publish Event';
            document.getElementById('cancelEventEdit').style.display = 'none';
        }

        function deleteEvent(id, btn) {
            if(confirm('Delete this event?')) {
                const formData = new FormData(); formData.append('id', id); formData.append('action', 'delete');
                fetch('manage_events.php', { method: 'POST', body: formData })
                    .then(r=>r.json()).then(d=>{ if(d.success) btn.closest('tr').remove(); });
            }
        }

        // --- 5. ARTIST LOGIC ---
        const artistForm = document.getElementById('artistForm');
        artistForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(artistForm);
            try {
                const res = await fetch('manage_artists.php', { method: 'POST', body: formData });
                const data = await res.json();
                if(data.success) location.reload(); else alert('Error saving artist');
            } catch(err) { alert('Request failed'); }
        });

        function editArtist(artist) {
            document.getElementById('artist-id').value = artist.id;
            document.getElementById('artist-name').value = artist.name;
            document.getElementById('artist-style').value = artist.style;
            document.getElementById('artist-quote').value = artist.quote;
            document.getElementById('artist-bio').value = artist.bio;
            document.getElementById('artistFormTitle').textContent = 'Edit Artist';
            document.getElementById('artist-btn-text').textContent = 'Update Artist';
            document.getElementById('cancelArtistEdit').style.display = 'block';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function resetArtistForm() {
            artistForm.reset();
            document.getElementById('artist-id').value = '';
            document.getElementById('artistFormTitle').textContent = 'Add Artist';
            document.getElementById('artist-btn-text').textContent = 'Save Artist';
            document.getElementById('cancelArtistEdit').style.display = 'none';
        }

        function deleteArtist(id, btn) {
            if(confirm('Delete this artist?')) {
                const formData = new FormData(); formData.append('id', id); formData.append('action', 'delete');
                fetch('manage_artists.php', { method: 'POST', body: formData })
                    .then(r=>r.json()).then(d=>{ if(d.success) btn.closest('tr').remove(); });
            }
        }
    </script>
</body>
</html>