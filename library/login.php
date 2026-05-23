<?php
session_start();
$pdo = new PDO("mysql:host=localhost;dbname=library", "root", "");
$error = "";

// FIRST RUN SETUP: Create default admin if table is empty
$check_users = $pdo->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
if ($check_users == 0) {
    $default_hash = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->query("INSERT INTO admin_users (username, password_hash, role) VALUES ('admin', '$default_hash', 'Super Admin')");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT admin_id, password_hash, role FROM admin_users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['admin_id'] = $user['admin_id'];
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $user['role'];
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Login | Masvingo Library</title>
    <style>
        :root { --council-blue: #1e3a8a; --council-gold: #fbbf24; --bg-light: #f8fafc; }
        body { background-color: var(--bg-light); font-family: 'Segoe UI', system-ui, sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .login-card { background: #ffffff; padding: 40px; border-radius: 12px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1); width: 100%; max-width: 400px; text-align: center; border-top: 5px solid var(--council-blue); }
        .login-card img { height: 70px; margin-bottom: 15px; }
        h2 { color: var(--council-blue); margin: 0 0 5px 0; font-size: 1.5rem; text-transform: uppercase; }
        p { color: #64748b; margin-bottom: 25px; font-size: 0.9rem; }
        .form-group { text-align: left; margin-bottom: 20px; }
        label { font-weight: 600; display: block; margin-bottom: 8px; color: #334155; font-size: 0.85rem; text-transform: uppercase; }
        input { width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 6px; font-size: 1rem; box-sizing: border-box; outline: none; transition: 0.2s; background: #f8fafc;}
        input:focus { border-color: var(--council-blue); background: #fff; }
        button { background: var(--council-blue); color: #fff; border: none; padding: 15px; width: 100%; font-size: 1.1rem; font-weight: bold; border-radius: 6px; cursor: pointer; text-transform: uppercase; transition: 0.2s; }
        button:hover { background: var(--council-gold); color: var(--council-blue); }
        .error { color: #dc2626; background: #fee2e2; padding: 10px; border-radius: 6px; margin-bottom: 20px; font-weight: bold; font-size: 0.9rem; border: 1px solid #fecaca; }
    </style>
</head>
<body>
<div class="login-card">
    <img src="uploads/logo.png" alt="Masvingo Council" onerror="this.style.display='none'">
    <h2>Library System</h2>
    <p>Authorized Personnel Only</p>
    
    <?php if ($error) echo "<div class='error'>$error</div>"; ?>

    <form method="POST" action="login.php">
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" required autofocus>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit">Secure Login</button>
    </form>
</div>
</body>
</html>