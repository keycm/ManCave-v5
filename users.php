<?php
session_start();
include 'config.php';

// Security Check - Only Admins can access this page
if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Fetch Users
$users = [];
$sql = "SELECT id, username, email, role FROM users ORDER BY id ASC";
$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $users[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers & Staff | ManCave Admin</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="admin_new_style.css">
    
    <style>
        /* Page Specific Styles */
        .controls-bar {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 25px; gap: 15px; flex-wrap: wrap;
        }
        .search-wrapper { position: relative; flex: 1; max-width: 400px; }
        .search-wrapper i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--secondary); }
        .search-wrapper input {
            width: 100%; padding: 12px 15px 12px 45px;
            border-radius: 50px; border: 1px solid var(--border);
            outline: none; transition: 0.3s;
        }
        .search-wrapper input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(205, 133, 63, 0.1); }

        .btn-add {
            background: var(--primary); color: white; padding: 12px 25px;
            border-radius: 50px; font-weight: 700; border: none; cursor: pointer;
            display: flex; align-items: center; gap: 10px; transition: 0.3s;
            box-shadow: var(--shadow-sm);
        }
        .btn-add:hover { background: var(--accent); transform: translateY(-2px); }

        /* Modal Specifics - Auto Resize Added */
        .modal-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5); backdrop-filter: blur(5px);
            display: flex; align-items: center; justify-content: center;
            opacity: 0; visibility: hidden; transition: 0.3s; z-index: 2000;
            padding: 20px;
        }
        .modal-overlay.show { opacity: 1; visibility: visible; }
        
        .modal-container {
            background: white; width: 500px; max-width: 100%;
            max-height: 90vh; overflow-y: auto; /* Auto resize & scroll */
            border-radius: 16px; padding: 30px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.2);
            transform: translateY(20px); transition: 0.3s;
        }
        .modal-overlay.show .modal-container { transform: translateY(0); }
        
        /* Modal Scrollbar */
        .modal-container::-webkit-scrollbar { width: 6px; }
        .modal-container::-webkit-scrollbar-thumb { background: #ccc; border-radius: 10px; }
        
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .modal-header h3 { font-family: var(--font-head); font-size: 1.5rem; color: var(--primary); margin: 0; }
        .btn-close-modal { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--secondary); transition: 0.3s; }
        .btn-close-modal:hover { color: var(--red); transform: rotate(90deg); }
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
                <li class="active"><a href="users.php"><i class="fas fa-users"></i> <span>Customers & Staff</span></a></li>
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
                <h1>User Management</h1>
                <p>Manage customers, managers, and administrators.</p>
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
                <input type="text" id="userSearch" placeholder="Search by name or email...">
            </div>
            <button class="btn-add" id="addNewUserBtn">
                <i class="fas fa-user-plus"></i> Add New User
            </button>
        </div>

        <div class="card table-card">
            <div class="table-responsive">
                <table class="styled-table" id="usersTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User Profile</th>
                            <th>Email Address</th>
                            <th>Role</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="5" class="text-center" style="padding:40px; color:#999;">No users found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): 
                                // Role Logic
                                $role = strtolower($user['role']);
                                $roleClass = 'status-approved'; // Default Green (User)
                                $roleLabel = 'Collector';

                                if ($role === 'admin') {
                                    $roleClass = 'status-cancelled'; // Red
                                    $roleLabel = 'Admin';
                                } elseif ($role === 'manager') {
                                    $roleClass = 'status-completed'; // Blue
                                    $roleLabel = 'Manager';
                                }

                                $initial = strtoupper(substr($user['username'], 0, 1));
                            ?>
                            <tr data-id="<?= $user['id'] ?>" 
                                data-username="<?= htmlspecialchars($user['username']) ?>"
                                data-email="<?= htmlspecialchars($user['email']) ?>"
                                data-role="<?= htmlspecialchars($role) ?>">
                                
                                <td><span class="id-badge">#<?= $user['id'] ?></span></td>
                                
                                <td>
                                    <div class="user-cell">
                                        <div class="user-avatar-sm"><?= $initial ?></div>
                                        <strong><?= htmlspecialchars($user['username']) ?></strong>
                                    </div>
                                </td>
                                
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                
                                <td>
                                    <span class="status-badge <?= $roleClass ?>"><?= $roleLabel ?></span>
                                </td>
                                
                                <td style="text-align: right;">
                                    <div class="actions" style="justify-content: flex-end;">
                                        <button class="btn-icon edit" onclick="editUser(this)" title="Edit User">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <button class="btn-icon delete" onclick="deleteUser(<?= $user['id'] ?>)" title="Delete User">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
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

    <div class="modal-overlay" id="userModal">
        <div class="modal-container">
            <div class="modal-header">
                <h3 id="modalTitle">Add New User</h3>
                <button class="btn-close-modal" onclick="closeModal()">&times;</button>
            </div>
            <form id="userForm">
                <input type="hidden" id="userId" name="id">
                <input type="hidden" id="actionType" name="action" value="add">
                
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" id="username" name="username" required placeholder="Enter full name">
                </div>
                
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" id="email" name="email" required placeholder="name@example.com">
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" id="password" name="password" placeholder="Leave blank to keep current">
                    <small style="color:var(--secondary); font-size:0.8rem; margin-top:5px; display:block;">
                        Minimum 8 characters. Required for new users.
                    </small>
                </div>
                
                <div class="form-group">
                    <label>Role</label>
                    <select id="role" name="role">
                        <option value="user">Collector (User)</option>
                        <option value="manager">Manager</option>
                        <option value="admin">Admin</option>
                    </select>
                    <small style="color:var(--secondary); font-size:0.75rem; margin-top:5px;">
                        <strong>Manager:</strong> Can manage content. <strong>Admin:</strong> Full access.
                    </small>
                </div>
                
                <button type="submit" class="btn-primary" style="margin-top:10px;">Save User</button>
            </form>
        </div>
    </div>

    <script>
        // === MODAL LOGIC ===
        const modal = document.getElementById('userModal');
        const form = document.getElementById('userForm');

        function closeModal() { modal.classList.remove('show'); }

        // Open Add Modal
        document.getElementById('addNewUserBtn').addEventListener('click', () => {
            form.reset();
            document.getElementById('userId').value = '';
            document.getElementById('actionType').value = 'add';
            document.getElementById('modalTitle').textContent = 'Add New User';
            modal.classList.add('show');
        });

        // Open Edit Modal
        function editUser(btn) {
            const row = btn.closest('tr');
            document.getElementById('userId').value = row.dataset.id;
            document.getElementById('username').value = row.dataset.username;
            document.getElementById('email').value = row.dataset.email;
            
            // Set Role (defaults to 'user' if undefined)
            const roleVal = row.dataset.role || 'user';
            document.getElementById('role').value = roleVal;
            
            document.getElementById('actionType').value = 'update';
            document.getElementById('modalTitle').textContent = 'Edit User';
            modal.classList.add('show');
        }

        // Close on Overlay Click
        window.onclick = function(event) {
            if (event.target === modal) closeModal();
        }

        // === FORM SUBMISSION ===
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(form);
            const action = document.getElementById('actionType').value;
            
            try {
                const res = await fetch(`manage_user.php?action=${action}`, { 
                    method: 'POST', 
                    body: formData 
                });
                const data = await res.json();
                
                if(data.success) {
                    alert('User saved successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred processing your request.');
            }
        });

        // === DELETE LOGIC ===
        async function deleteUser(id) {
            if(!confirm('Permanently delete this user? This cannot be undone.')) return;
            
            const formData = new FormData();
            formData.append('id', id);
            
            try {
                const res = await fetch('manage_user.php?action=delete', { 
                    method: 'POST', 
                    body: formData 
                });
                const data = await res.json();
                
                if(data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred.');
            }
        }

        // === SEARCH LOGIC ===
        document.getElementById('userSearch').addEventListener('keyup', function() {
            const val = this.value.toLowerCase();
            document.querySelectorAll('#usersTable tbody tr').forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(val) ? '' : 'none';
            });
        });
    </script>
</body>
</html>