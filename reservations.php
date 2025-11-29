<?php
session_start();
include 'config.php';

// Security Check
if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Fetch Reservations
$reservations = [];
$sql = "SELECT b.*, 
               u.email as user_email, 
               u.username as user_username,
               a.image_path 
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.id
        LEFT JOIN artworks a ON b.artwork_id = a.id
        WHERE b.deleted_at IS NULL
        ORDER BY b.created_at DESC";

if ($res = mysqli_query($conn, $sql)) {
    while ($row = mysqli_fetch_assoc($res)) {
        $reservations[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments | ManCave Admin</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="admin_new_style.css">
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js'></script>

    <style>
        /* Page Specific Styles */
        .tabs-container { display: flex; gap: 15px; margin-bottom: 25px; border-bottom: 2px solid var(--border); padding-bottom: 0; }
        .tab-btn {
            background: none; border: none; padding: 10px 20px;
            font-size: 1rem; font-weight: 700; color: var(--secondary);
            cursor: pointer; position: relative; transition: 0.3s;
            border-bottom: 3px solid transparent; margin-bottom: -2px;
        }
        .tab-btn:hover { color: var(--primary); }
        .tab-btn.active { color: var(--accent); border-bottom-color: var(--accent); }

        .view-pane { display: none; animation: fadeIn 0.3s ease; }
        .view-pane.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }

        /* Controls */
        .controls-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
        .search-wrapper { position: relative; width: 100%; max-width: 350px; }
        .search-wrapper input { width: 100%; padding: 10px 15px 10px 40px; border-radius: 50px; border: 1px solid var(--border); outline: none; }
        .search-wrapper i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--secondary); }

        .filter-group { background: var(--white); padding: 4px; border-radius: 50px; border: 1px solid var(--border); display: flex; }
        .filter-btn { border: none; background: none; padding: 6px 15px; border-radius: 50px; font-size: 0.85rem; font-weight: 700; color: var(--secondary); cursor: pointer; transition: 0.3s; }
        .filter-btn.active { background: var(--primary); color: var(--white); }

        /* Table Styling */
        .art-cell { display: flex; align-items: center; gap: 15px; }
        .art-thumb { width: 50px; height: 50px; border-radius: 8px; object-fit: cover; border: 1px solid var(--border); }
        .info-sub { font-size: 0.85rem; color: var(--secondary); display: block; margin-top: 2px; cursor: pointer; transition: 0.2s; }
        .info-sub:hover { color: var(--accent); text-decoration: underline; }
        
        /* Calendar */
        .fc { background: var(--white); padding: 20px; border-radius: 16px; box-shadow: var(--shadow-sm); }
        .fc-toolbar-title { font-family: var(--font-head); font-size: 1.5rem !important; }
        .fc-button-primary { background-color: var(--primary) !important; border: none !important; }

        /* Modal Animation Keyframe */
        @keyframes modalPop { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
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
                <li class="active"><a href="reservations.php"><i class="fas fa-calendar-check"></i> <span>Appointments</span></a></li>
                <li><a href="content.php"><i class="fas fa-layer-group"></i> <span>Inventory & Services</span></a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> <span>Customers</span></a></li>
                <li><a href="feedback.php"><i class="fas fa-comments"></i> <span>Feedback</span></a></li>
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
                <h1>Appointments</h1>
                <p>Manage viewings, schedule, and customer requests.</p>
            </div>
            <div class="user-profile">
                <div class="profile-info">
                    <span class="name">Administrator</span>
                    <span class="role">Super Admin</span>
                </div>
                <div class="avatar"><img src="https://ui-avatars.com/api/?name=Admin&background=cd853f&color=fff" alt="Admin"></div>
            </div>
        </header>

        <div class="tabs-container">
            <button class="tab-btn active" onclick="switchView('list')"><i class="fas fa-list-ul"></i> List View</button>
            <button class="tab-btn" onclick="switchView('calendar')"><i class="far fa-calendar-alt"></i> Calendar</button>
        </div>

        <div id="listView" class="view-pane active">
            <div class="controls-bar">
                <div class="search-wrapper">
                    <i class="fas fa-search"></i>
                    <input type="text" id="reqSearch" placeholder="Search by name, artwork, or date...">
                </div>
                <div class="filter-group">
                    <button class="filter-btn active" onclick="filterTable('all', this)">All</button>
                    <button class="filter-btn" onclick="filterTable('pending', this)">Pending</button>
                    <button class="filter-btn" onclick="filterTable('approved', this)">Approved</button>
                    <button class="filter-btn" onclick="filterTable('completed', this)">Completed</button>
                </div>
            </div>

            <div class="card table-card">
                <div class="table-responsive">
                    <table class="styled-table" id="resTable">
                        <thead>
                            <tr>
                                <th>Booking Detail</th>
                                <th>Customer Info</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($reservations)): ?>
                                <tr><td colspan="5" class="text-center" style="padding:40px; color:#999;">No appointments found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($reservations as $r): 
                                    $status = strtolower($r['status']); 
                                    $img = !empty($r['image_path']) ? 'uploads/'.$r['image_path'] : 'https://placehold.co/50x50/eee/999?text=Art';
                                    $title = !empty($r['service']) ? $r['service'] : 'General Appointment';
                                    $name = !empty($r['full_name']) ? $r['full_name'] : ($r['user_username'] ?? 'Guest');
                                    $contact = !empty($r['phone_number']) ? $r['phone_number'] : 'N/A';
                                    $email = !empty($r['user_email']) ? $r['user_email'] : 'N/A';
                                    
                                    // Prepare JSON for JS
                                    $jsonData = htmlspecialchars(json_encode([
                                        'title' => $title,
                                        'name' => $name,
                                        'contact' => $contact,
                                        'email' => $email,
                                        'date' => date('F d, Y', strtotime($r['preferred_date'])),
                                        'status' => ucfirst($status),
                                        'request' => $r['special_requests']
                                    ]));
                                ?>
                                <tr data-status="<?= $status ?>">
                                    <td>
                                        <div class="art-cell">
                                            <img src="<?= htmlspecialchars($img) ?>" class="art-thumb" alt="Thumb">
                                            <div>
                                                <strong><?= htmlspecialchars($title) ?></strong>
                                                <span class="info-sub" onclick='viewBooking(<?= $jsonData ?>)' title="Click to view full details">
                                                    <?= htmlspecialchars(substr($r['special_requests'], 0, 30)) . (strlen($r['special_requests']) > 30 ? '...' : '') ?>
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($name) ?></strong>
                                        <span class="info-sub"><i class="fas fa-phone" style="font-size:0.7rem;"></i> <?= htmlspecialchars($contact) ?></span>
                                        <span class="info-sub" style="font-size:0.75rem;"><?= htmlspecialchars($email) ?></span>
                                    </td>
                                    <td>
                                        <i class="far fa-calendar" style="color:var(--secondary); margin-right:5px;"></i>
                                        <?= date('M d, Y', strtotime($r['preferred_date'])) ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= $status ?>">
                                            <?= ucfirst($status) ?>
                                        </span>
                                    </td>
                                    <td style="text-align:right;">
                                        <div class="actions" style="justify-content: flex-end;">
                                            <button class="btn-icon" style="background:#e0e7ff; color:#4338ca;" onclick='viewBooking(<?= $jsonData ?>)' title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>

                                            <?php if ($status == 'pending'): ?>
                                                <button class="btn-icon edit" onclick="updateStatus(<?= $r['id'] ?>, 'approved')" title="Approve"><i class="fas fa-check"></i></button>
                                                <button class="btn-icon delete" onclick="updateStatus(<?= $r['id'] ?>, 'rejected')" title="Reject"><i class="fas fa-times"></i></button>
                                            <?php elseif ($status == 'approved'): ?>
                                                <button class="btn-icon" style="background:var(--blue-light); color:var(--blue);" onclick="updateStatus(<?= $r['id'] ?>, 'completed')" title="Mark Completed"><i class="fas fa-flag-checkered"></i></button>
                                            <?php endif; ?>

                                            <button class="btn-icon delete" onclick="updateStatus(<?= $r['id'] ?>, 'delete')" title="Move to Trash"><i class="far fa-trash-alt"></i></button>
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

        <div id="calendarView" class="view-pane">
            <div id="calendar"></div>
        </div>

    </main>

    <div id="viewModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.6); z-index: 9999; align-items: center; justify-content: center; transition: opacity 0.3s;">
        <div style="background: #fff; width: 550px; max-width: 95%; border-radius: 16px; padding: 30px; box-shadow: 0 20px 60px rgba(0,0,0,0.4); position: relative; animation: modalPop 0.3s ease-out; max-height: 90vh; overflow-y: auto;">
            
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 1px solid #f0f0f0; padding-bottom: 15px;">
                <h3 style="margin: 0; font-family: 'Playfair Display', serif; color: #2c3e50; font-size: 1.6rem;">Booking Details</h3>
                <button onclick="closeViewModal()" style="background: none; border: none; font-size: 2rem; line-height: 1; cursor: pointer; color: #999; transition: 0.2s;">&times;</button>
            </div>

            <div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; background: #f9f9f9; padding: 15px; border-radius: 8px;">
                    <strong id="view-title" style="color: #cd853f; font-size: 1.1rem;"></strong>
                    <span id="view-status" style="padding: 5px 12px; border-radius: 30px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1px;"></span>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div>
                        <span style="font-size: 0.75rem; text-transform: uppercase; color: #888; font-weight: 700; letter-spacing: 0.5px; display: block; margin-bottom: 4px;">Customer Name</span>
                        <div id="view-name" style="font-weight: 600; color: #333;"></div>
                    </div>
                    <div>
                        <span style="font-size: 0.75rem; text-transform: uppercase; color: #888; font-weight: 700; letter-spacing: 0.5px; display: block; margin-bottom: 4px;">Date</span>
                        <div id="view-date" style="font-weight: 600; color: #333;"></div>
                    </div>
                    <div>
                        <span style="font-size: 0.75rem; text-transform: uppercase; color: #888; font-weight: 700; letter-spacing: 0.5px; display: block; margin-bottom: 4px;">Contact</span>
                        <div id="view-contact" style="font-weight: 600; color: #333;"></div>
                    </div>
                    <div>
                        <span style="font-size: 0.75rem; text-transform: uppercase; color: #888; font-weight: 700; letter-spacing: 0.5px; display: block; margin-bottom: 4px;">Email</span>
                        <div id="view-email" style="font-weight: 600; color: #333;"></div>
                    </div>
                </div>

                <div style="margin-top: 20px;">
                    <span style="font-size: 0.75rem; text-transform: uppercase; color: #888; font-weight: 700; letter-spacing: 0.5px; display: block; margin-bottom: 8px;">Special Requests / Notes</span>
                    <div id="view-request" style="background: #fff; border: 1px solid #eee; padding: 15px; border-radius: 8px; font-size: 0.95rem; line-height: 1.6; color: #555; min-height: 80px; word-wrap: break-word; word-break: break-word; white-space: pre-wrap; overflow-wrap: break-word;"></div>
                </div>
            </div>

            <div style="text-align: right; margin-top: 25px;">
                <button onclick="closeViewModal()" style="background: #2c3e50; color: white; padding: 12px 30px; border: none; border-radius: 50px; font-weight: 700; cursor: pointer; transition: 0.3s;">Close Details</button>
            </div>
        </div>
    </div>

    <script>
        const viewModal = document.getElementById('viewModal');

        function viewBooking(data) {
            document.getElementById('view-title').innerText = data.title;
            document.getElementById('view-name').innerText = data.name;
            document.getElementById('view-contact').innerText = data.contact;
            document.getElementById('view-email').innerText = data.email;
            document.getElementById('view-date').innerText = data.date;
            document.getElementById('view-request').innerText = data.request || "No special requests provided.";
            
            // Status Styling
            const statusEl = document.getElementById('view-status');
            statusEl.innerText = data.status;
            let bg = '#f0f0f0', col = '#555';
            
            if(data.status === 'Pending') { bg = '#fff3cd'; col = '#856404'; }
            else if(data.status === 'Approved') { bg = '#d4edda'; col = '#155724'; }
            else if(data.status === 'Completed') { bg = '#cce5ff'; col = '#004085'; }
            else if(data.status === 'Rejected') { bg = '#f8d7da'; col = '#721c24'; }
            
            statusEl.style.backgroundColor = bg;
            statusEl.style.color = col;

            viewModal.style.display = 'flex';
        }

        function closeViewModal() {
            viewModal.style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target === viewModal) closeViewModal();
        }

        // --- VIEW SWITCHER ---
        function switchView(viewName) {
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            event.currentTarget.classList.add('active');
            document.querySelectorAll('.view-pane').forEach(pane => pane.classList.remove('active'));
            document.getElementById(viewName + 'View').classList.add('active');
            if (viewName === 'calendar') setTimeout(renderCalendar, 100);
        }

        // --- FILTER & SEARCH ---
        function filterTable(status, btn) {
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            document.querySelectorAll('#resTable tbody tr').forEach(row => {
                row.style.display = (status === 'all' || row.dataset.status === status) ? '' : 'none';
            });
        }

        document.getElementById('reqSearch').addEventListener('keyup', function() {
            const val = this.value.toLowerCase();
            document.querySelectorAll('#resTable tbody tr').forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(val) ? '' : 'none';
            });
        });

        // --- UPDATE STATUS ---
        async function updateStatus(id, action) {
            if(!confirm(`Are you sure you want to ${action} this appointment?`)) return;
            const formData = new FormData();
            formData.append('id', id);
            formData.append('action', action);
            try {
                await fetch('update_booking.php', { method: 'POST', body: formData });
                location.reload(); 
            } catch (error) {
                alert('An error occurred.');
            }
        }

        // --- CALENDAR ---
        let calendarInstance;
        function renderCalendar() {
            if (calendarInstance) { calendarInstance.render(); return; }
            const calendarEl = document.getElementById('calendar');
            calendarInstance = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,listWeek' },
                events: 'booking_events.php',
                eventColor: '#cd853f'
            });
            calendarInstance.render();
        }
    </script>
</body>
</html>