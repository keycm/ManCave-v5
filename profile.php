<?php
session_start();
include 'config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$msg = "";
$msg_type = "";

// --- HANDLE FORM SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. Update Profile Info
    if (isset($_POST['update_profile'])) {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        
        if (!empty($username) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $stmt = $conn->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
            $stmt->bind_param("ssi", $username, $email, $user_id);
            if ($stmt->execute()) {
                $_SESSION['username'] = $username; // Update session
                $msg = "Profile updated successfully!";
                $msg_type = "success";
            } else {
                $msg = "Error updating profile.";
                $msg_type = "error";
            }
        } else {
            $msg = "Invalid input.";
            $msg_type = "error";
        }
    }

    // 2. Change Password
    if (isset($_POST['change_password'])) {
        $new_pass = $_POST['new_password'];
        $confirm_pass = $_POST['confirm_password'];

        if (strlen($new_pass) < 8) {
            $msg = "Password must be at least 8 characters.";
            $msg_type = "error";
        } elseif ($new_pass !== $confirm_pass) {
            $msg = "Passwords do not match.";
            $msg_type = "error";
        } else {
            $hash = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hash, $user_id);
            if ($stmt->execute()) {
                $msg = "Password changed successfully!";
                $msg_type = "success";
            } else {
                $msg = "Error updating password.";
                $msg_type = "error";
            }
        }
    }
}

// Fetch Current User Data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile Settings | ManCave Gallery</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    
    <style>
        .settings-layout { display: grid; grid-template-columns: 250px 1fr; gap: 40px; margin-top: 120px; margin-bottom: 80px; }
        
        .settings-nav { background: #f8f8f8; padding: 20px; border-radius: 8px; height: fit-content; }
        .settings-nav a { display: block; padding: 12px 15px; color: #666; font-weight: 600; border-radius: 6px; margin-bottom: 5px; transition: 0.2s; }
        .settings-nav a:hover, .settings-nav a.active { background: #fff; color: var(--accent-orange); box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .settings-nav i { width: 25px; }

        .settings-content { background: #fff; border: 1px solid #eee; padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.03); }
        .settings-header { margin-bottom: 30px; padding-bottom: 15px; border-bottom: 1px solid #eee; }
        .settings-header h2 { font-family: 'Playfair Display', serif; margin-bottom: 5px; }

        .alert-box { padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: 600; }
        .alert-success { background: #e8f5e9; color: #2e7d32; }
        .alert-error { background: #ffebee; color: #c62828; }

        .form-section { margin-bottom: 40px; }
        .form-section h4 { color: var(--primary); margin-bottom: 15px; font-size: 1.1rem; }
        
        .avatar-preview { width: 80px; height: 80px; border-radius: 50%; margin-bottom: 20px; object-fit: cover; border: 3px solid #eee; }
    </style>
</head>
<body>

    <nav class="navbar scrolled">
        <div class="container nav-container">
            <a href="index.php" class="logo">
                <span class="logo-top">THE</span>
                <span class="logo-main"><span class="logo-red">M</span><span class="logo-text">an</span><span class="logo-red">C</span><span class="logo-text">ave</span></span>
            </a>
            <div class="nav-actions">
                <a href="index.php" class="btn-nav-outline" style="border-color:#333; color:#333;">Back to Home</a>
            </div>
        </div>
    </nav>

    <div class="container settings-layout">
        <aside class="settings-nav">
            <a href="#" class="active"><i class="fas fa-user-circle"></i> General Info</a>
            <a href="favorites.php"><i class="far fa-heart"></i> My Favorites</a>
            <a href="logout.php" style="color:#d32f2f; margin-top:20px; border-top:1px solid #ddd; border-radius:0;"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </aside>

        <main class="settings-content">
            <div class="settings-header">
                <h2>Profile Settings</h2>
                <p style="color:#888;">Manage your account details and password.</p>
            </div>

            <?php if($msg): ?>
                <div class="alert-box <?php echo ($msg_type == 'success') ? 'alert-success' : 'alert-error'; ?>">
                    <?php echo $msg; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="form-section">
                <div style="display:flex; align-items:center; gap:20px; margin-bottom:20px;">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['username']); ?>&background=cd853f&color=fff" class="avatar-preview">
                    <div>
                        <h4 style="margin:0;"><?php echo htmlspecialchars($user['username']); ?></h4>
                        <span style="color:#888; font-size:0.9rem;"><?php echo htmlspecialchars($user['role'] === 'admin' ? 'Administrator' : 'Collector'); ?></span>
                    </div>
                </div>

                <div class="form-group">
                    <label>Display Name</label>
                    <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                <button type="submit" name="update_profile" class="btn-full" style="width:auto; padding:12px 30px;">Save Changes</button>
            </form>

            <hr style="border:0; border-top:1px solid #eee; margin:30px 0;">

            <form method="POST" class="form-section">
                <h4>Change Password</h4>
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required placeholder="Min. 8 characters">
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required placeholder="Retype new password">
                </div>
                <button type="submit" name="change_password" class="btn-full" style="width:auto; padding:12px 30px; background:#666;">Update Password</button>
            </form>
        </main>
    </div>

</body>
</html>