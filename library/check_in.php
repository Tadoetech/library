<?php
$pdo = new PDO("mysql:host=localhost;dbname=library", "root", "");
$message = ""; $msg_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['member_id'])) {
    $member_id = str_replace('MAS-LIB-', '', $_POST['member_id']);
    $member_id = (int)preg_replace('/[^0-9]/', '', $member_id);
    $branch = $_POST['branch'];

    $stmt = $pdo->prepare("SELECT first_name, surname, status, expiry_date FROM library_members WHERE member_id = ?");
    $stmt->execute([$member_id]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($member) {
        if ($member['status'] == 'Active' && strtotime($member['expiry_date']) >= strtotime('today')) {
            $insert = $pdo->prepare("INSERT INTO library_visits (member_id, branch_visited) VALUES (?, ?)");
            $insert->execute([$member_id, $branch]);
            $message = "Access Granted: " . strtoupper($member['first_name'] . " " . $member['surname']);
            $msg_type = "success";
        } else {
            $message = "Access Denied: Account " . strtoupper($member['status']) . " (Expired: " . date('M d, Y', strtotime($member['expiry_date'])) . ")";
            $msg_type = "error";
        }
    } else {
        $message = "System Error: Member ID not found.";
        $msg_type = "warning";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Front Desk Check-In | Masvingo Library</title>
    <style>
        :root { --council-blue: #1e3a8a; --council-gold: #fbbf24; }
        body { background-color: #f1f5f9; color: #334155; font-family: 'Segoe UI', system-ui, sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .kiosk-card { background: #ffffff; padding: 50px 40px; border-radius: 16px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1); width: 100%; max-width: 450px; text-align: center; border-top: 5px solid var(--council-blue); }
        
        .logo-area { margin-bottom: 20px; }
        .logo-area img { height: 60px; margin-bottom: 10px; }
        h1 { color: var(--council-blue); margin: 0 0 30px 0; font-size: 1.5rem; text-transform: uppercase; letter-spacing: 1px; }
        
        .form-group { text-align: left; margin-bottom: 25px; }
        label { font-weight: 600; display: block; margin-bottom: 8px; color: #64748b; font-size: 0.9rem; text-transform: uppercase; }
        input, select { width: 100%; padding: 15px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1.1rem; box-sizing: border-box; outline: none; transition: 0.2s; background: #f8fafc;}
        input:focus, select:focus { border-color: var(--council-blue); background: #fff;}
        
        button { background: var(--council-blue); color: #fff; border: none; padding: 18px; width: 100%; font-size: 1.1rem; font-weight: bold; border-radius: 8px; cursor: pointer; text-transform: uppercase; letter-spacing: 1px; transition: 0.2s; }
        button:hover { background: var(--council-gold); color: var(--council-blue); }
        
        .alert { margin-top: 25px; padding: 15px; border-radius: 8px; font-weight: bold; font-size: 1.1rem; }
        .alert.success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert.error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .alert.warning { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        
        .nav-link { display: inline-block; margin-top: 25px; color: #64748b; text-decoration: none; font-weight: 600; font-size: 0.9rem; }
        .nav-link:hover { color: var(--council-blue); }
    </style>
</head>
<body>

<div class="kiosk-card">
    <div class="logo-area">
        <img src="uploads/logo.png" alt="Council Logo" onerror="this.style.display='none'">
        <h1>Digital Logbook</h1>
    </div>
    
    <form method="POST" action="check_in.php">
        <div class="form-group">
            <label>Current Branch</label>
            <select name="branch" required>
                <option value="Leisure">Leisure Library</option>
                <option value="Mucheke">Mucheke Library</option>
                <option value="Rujeko">Rujeko Library</option>
            </select>
        </div>
        <div class="form-group">
            <label>Library ID Number</label>
            <input type="text" name="member_id" placeholder="Just type the number (e.g. 5) or scan card" required autofocus autocomplete="off">
            <small style="color: #64748b; font-size: 0.8rem; display: block; margin-top: 5px;">
                You don't need to type "MAS-LIB...". Just type the final digits.
            </small>
        </div>
        <button type="submit">Authorize Entry</button>
    </form>

    <?php if ($message): ?>
        <div class="alert <?php echo $msg_type; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <a href="dashboard.php" class="nav-link">&larr; Return to Dashboard</a>
</div>

</body>
</html>