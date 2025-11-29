<?php
session_start();
include 'config.php';

// Security Check
if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Fetch Trash Items
$trash_items = [];
$sql = "SELECT * FROM trash_bin ORDER BY deleted_at DESC";
$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $trash_items[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recycle Bin | ManCave Admin</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="admin_new_style.css">
    
    <style>
        /* Page Specific Styles */
        .controls-bar {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 25px;
        }
        .search-wrapper { position: relative; width: 100%; max-width: 400px; }
        .search-wrapper i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--secondary); }
        .search-wrapper input {
            width: 100%; padding: 12px 15px 12px 45px;
            border-radius: 50px; border: 1px solid var(--border);
            outline: none; transition: 0.3s;
        }
        .search-wrapper input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(205, 133, 63, 0.1); }

        /* Trash Source Badges */
        .badge-source {
            padding: 5px 12px; border-radius: 50px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase;
        }
        .source-artworks { background: var(--purple-light); color: var(--purple); }
        .source-bookings { background: var(--blue-light); color: var(--blue); }
        .source-services { background: var(--orange-light); color: var(--orange); }
        .source-users { background: var(--red-light); color: var(--red); }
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
                <li><a href="content.php"><i class="fas fa-layer-group"></i> <span>Inventory & Services</span></a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> <span>Customers</span></a></li>
                <li class="active"><a href="trash.php"><i class="fas fa-trash-alt"></i> <span>Recycle Bin</span></a></li>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <header class="top-bar">
            <div class="page-header">
                <h1>Recycle Bin</h1>
                <p>Restore deleted items or remove them permanently.</p>
            </div>
            <div class="user-profile">
                <div class="profile-info">
                    <span class="name">Administrator</span>
                    <span class="role">Super Admin</span>
                </div>
                <div class="avatar"><img src="https://ui-avatars.com/api/?name=Admin&background=cd853f&color=fff" alt="Admin"></div>
            </div>
        </header>

        <div class="controls-bar">
            <div class="search-wrapper">
                <i class="fas fa-search"></i>
                <input type="text" id="trashSearch" placeholder="Search deleted items...">
            </div>
        </div>

        <div class="card table-card">
            <div class="table-responsive">
                <table class="styled-table" id="trashTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Item Details</th>
                            <th>Source</th>
                            <th>Deleted Date</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($trash_items)): ?>
                            <tr><td colspan="5" class="text-center" style="padding:40px; color:#999;">The trash bin is empty.</td></tr>
                        <?php else: ?>
                            <?php foreach ($trash_items as $item): 
                                // Parse item name (Name|JSON_Data)
                                $parts = explode('|', $item['item_name'], 2);
                                $displayName = $parts[0];
                                
                                // Badge Color Logic
                                $sourceClass = 'source-' . strtolower($item['source']);
                            ?>
                            <tr>
                                <td><span class="id-badge">#<?= $item['id'] ?></span></td>
                                
                                <td>
                                    <strong><?= htmlspecialchars($displayName) ?></strong>
                                </td>
                                
                                <td>
                                    <span class="badge-source <?= $sourceClass ?>">
                                        <?= ucfirst($item['source']) ?>
                                    </span>
                                </td>
                                
                                <td>
                                    <i class="far fa-clock" style="color:var(--secondary); margin-right:5px;"></i>
                                    <?= date('M d, Y h:i A', strtotime($item['deleted_at'])) ?>
                                </td>
                                
                                <td style="text-align: right;">
                                    <div class="actions" style="justify-content: flex-end;">
                                        <button class="btn-icon edit" onclick="restoreItem(<?= $item['id'] ?>)" title="Restore Item">
                                            <i class="fas fa-undo"></i>
                                        </button>
                                        <button class="btn-icon delete" onclick="deletePermanently(<?= $item['id'] ?>)" title="Delete Permanently">
                                            <i class="fas fa-times"></i>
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

    </main>

    <script>
        // === SEARCH LOGIC ===
        document.getElementById('trashSearch').addEventListener('keyup', function() {
            const val = this.value.toLowerCase();
            document.querySelectorAll('#trashTable tbody tr').forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(val) ? '' : 'none';
            });
        });

        // === RESTORE ITEM ===
        async function restoreItem(id) {
            if(!confirm('Are you sure you want to restore this item?')) return;
            
            const formData = new FormData();
            formData.append('id', id);
            formData.append('action', 'restore');
            
            try {
                const res = await fetch('restore_item.php', { method: 'POST', body: formData });
                const data = await res.json();
                
                if(data.status === 'success') {
                    alert('Item Restored Successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (err) {
                console.error(err);
                alert('An error occurred while restoring.');
            }
        }

        // === PERMANENT DELETE ===
        async function deletePermanently(id) {
            if(!confirm('Warning: This action cannot be undone. Delete permanently?')) return;
            
            const formData = new FormData();
            formData.append('id', id);
            formData.append('action', 'permanent_delete');
            
            try {
                const res = await fetch('restore_item.php', { method: 'POST', body: formData });
                const data = await res.json();
                
                if(data.status === 'success') {
                    // Remove row from UI instantly
                    location.reload(); 
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (err) {
                console.error(err);
                alert('An error occurred while deleting.');
            }
        }
    </script>
</body>
</html>