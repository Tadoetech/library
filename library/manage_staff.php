<?php
session_start();

// SECURITY LOCKOUT: Only 'Super Admin' can access this page.
if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'Super Admin') {
    // If a regular librarian tries to access this, kick them back to the dashboard.
    header("Location: dashboard.php");
    exit();
}

$host = 'localhost'; $dbname = 'library'; $username = 'root'; $password = '';
$message = ""; $msg_type = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Handle Deleting a User
    if (isset($_GET['delete_id'])) {
        $del_id = $_GET['delete_id'];
        if ($del_id == $_SESSION['admin_id']) {
            $message = "Security Protocol: You cannot delete your own active session account.";
            $msg_type = "error";
        } else {
            $stmt = $pdo->prepare("DELETE FROM admin_users WHERE admin_id = ?");
            $stmt->execute([$del_id]);
            $message = "Staff account successfully revoked.";
            $msg_type = "success";
        }
    }

    // Handle Creating a New User
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['new_username'])) {
        $new_user = trim($_POST['new_username']);
        $new_pass = $_POST['new_password'];
        $new_role = $_POST['user_role'];

        // Check if username exists
        $check = $pdo->prepare("SELECT admin_id FROM admin_users WHERE username = ?");
        $check->execute([$new_user]);
        
        if ($check->rowCount() > 0) {
            $message = "Error: The username '$new_user' is already taken.";
            $msg_type = "error";
        } else {
            // Hash the password securely
            $hashed_password = password_hash($new_pass, PASSWORD_DEFAULT);
            $insert = $pdo->prepare("INSERT INTO admin_users (username, password_hash, role) VALUES (?, ?, ?)");
            $insert->execute([$new_user, $hashed_password, $new_role]);
            
            $message = "Success: Account '$new_user' created with $new_role privileges.";
            $msg_type = "success";
        }
    }

    // Fetch Current Staff Roster
    $staff_list = $pdo->query("SELECT admin_id, username, role, created_at FROM admin_users ORDER BY role DESC, username ASC")->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    $message = "System Critical Error: " . $e->getMessage();
    $msg_type = "error";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Staff | Masvingo Library System</title>
    <style>
        :root { --council-blue: #1e3a8a; --council-gold: #fbbf24; --bg-light: #f8fafc; --surface: #ffffff; --text-main: #0f172a; --border: #e2e8f0; }
        body { background-color: var(--bg-light); color: var(--text-main); font-family: 'Segoe UI', system-ui, sans-serif; margin: 0; padding: 40px 20px; }
        .container { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1fr 2fr; gap: 30px; }
        
        .header-nav { grid-column: span 2; display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; background: var(--surface); padding: 20px 30px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border-top: 5px solid var(--council-blue); }
        h2 { color: var(--council-blue); margin: 0; font-size: 1.5rem; text-transform: uppercase; }
        .back-btn { color: #64748b; text-decoration: none; font-weight: 600; }
        .back-btn:hover { color: var(--council-blue); }
        
        .card { background: var(--surface); border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); padding: 30px; border: 1px solid var(--border); }
        h3 { color: var(--council-blue); margin-top: 0; border-bottom: 2px solid var(--border); padding-bottom: 10px; }
        
        .form-group { margin-bottom: 20px; }
        label { font-weight: 600; display: block; margin-bottom: 8px; color: #64748b; font-size: 0.85rem; text-transform: uppercase; }
        input, select { width: 100%; padding: 12px; border: 2px solid var(--border); border-radius: 6px; font-size: 1rem; box-sizing: border-box; outline: none; transition: 0.2s; background: var(--bg-light); }
        input:focus, select:focus { border-color: var(--council-blue); background: #fff; }
        button { background: var(--council-blue); color: #fff; border: none; padding: 15px; width: 100%; font-size: 1.1rem; font-weight: bold; border-radius: 6px; cursor: pointer; text-transform: uppercase; transition: 0.2s; }
        button:hover { background: var(--council-gold); color: var(--council-blue); }
        
        table { width: 100%; border-collapse: collapse; text-align: left; margin-top: 10px; }
        th { background: var(--bg-light); color: var(--council-blue); padding: 15px; font-weight: 600; text-transform: uppercase; font-size: 0.85rem; border-bottom: 2px solid var(--border); }
        td { padding: 15px; border-bottom: 1px solid var(--border); vertical-align: middle; }
        tr:hover { background-color: #f8fafc; }
        
        .role-badge { padding: 6px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; display: inline-block; }
        .role-Super { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .role-Librarian { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
        
        .delete-btn { color: #dc2626; text-decoration: none; font-weight: bold; font-size: 0.9rem; padding: 5px 10px; border-radius: 4px; transition: 0.2s; }
        .delete-btn:hover { background: #fee2e2; }
        
        .alert { padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: bold; grid-column: span 2; }
        .alert.success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert.error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        @media (max-width: 900px) { .container { grid-template-columns: 1fr; } .header-nav, .alert { grid-column: span 1; } }
    </style>
</head>
<body>

<div class="container">
    <div class="header-nav">
        <h2>System Administration: Staff Accounts</h2>
        <a href="dashboard.php" class="back-btn">&larr; Return to Dashboard</a>
    </div>

    <?php if ($message) echo "<div class='alert $msg_type'>$message</div>"; ?>

    <div class="card">
        <h3>Provision New Account</h3>
        <form method="POST" action="manage_staff.php">
            <div class="form-group">
                <label>System Username</label>
                <input type="text" name="new_username" required autocomplete="off" placeholder="e.g. jndlovu">
            </div>
            <div class="form-group">
                <label>Temporary Password</label>
                <input type="password" name="new_password" required placeholder="Minimum 6 characters">
            </div>
            <div class="form-group">
                <label>Authorization Level</label>
                <select name="user_role" required>
                    <option value="Librarian">Front Desk Librarian</option>
                    <option value="Super Admin">Super Administrator</option>
                </select>
            </div>
            <button type="submit">Deploy Account</button>
        </form>
    </div>

    <div class="card">
        <h3>Active System Personnel</h3>
        <table>
            <tr>
                <th>Username</th>
                <th>Access Level</th>
                <th>Date Added</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($staff_list as $staff): ?>
            <tr>
                <td style="font-weight: 600;"><?= htmlspecialchars($staff['username']) ?></td>
                <td>
                    <span class="role-badge role-<?= explode(' ', $staff['role'])[0] ?>">
                        <?= $staff['role'] ?>
                    </span>
                </td>
                <td style="color: #64748b; font-size: 0.9rem;">
                    <?= date('M d, Y', strtotime($staff['created_at'])) ?>
                </td>
                <td>
                    <?php if ($staff['admin_id'] != $_SESSION['admin_id']): ?>
                        <a href="manage_staff.php?delete_id=<?= $staff['admin_id'] ?>" class="delete-btn" onclick="return confirm('WARNING: Revoke access for <?= htmlspecialchars($staff['username']) ?>? This cannot be undone.');">Revoke Access</a>
                    <?php else: ?>
                        <span style="color: #94a3b8; font-size: 0.85rem; font-style: italic;">Active Session</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

</body>
</html>