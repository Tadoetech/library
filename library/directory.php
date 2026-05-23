<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }
$pdo = new PDO("mysql:host=localhost;dbname=library", "root", "");
$results = [];

if (isset($_GET['search'])) {
    $searchTerm = "%" . $_GET['search'] . "%";
    $stmt = $pdo->prepare("SELECT * FROM library_members WHERE first_name LIKE ? OR surname LIKE ? OR national_id LIKE ? ORDER BY surname ASC");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Member Directory | Masvingo Library</title>
    <style>
        :root { --council-blue: #1e3a8a; --council-gold: #fbbf24; --bg-light: #f8fafc; }
        body { background-color: var(--bg-light); color: #334155; font-family: 'Segoe UI', system-ui, sans-serif; margin: 0; padding: 40px 20px; }
        .container { background: #ffffff; border-radius: 12px; max-width: 1100px; margin: 0 auto; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); padding: 30px; }
        .header-nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        h2 { color: var(--council-blue); margin: 0; font-size: 1.5rem; }
        .back-btn { color: var(--council-blue); text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 5px; }
        .back-btn:hover { color: var(--council-gold); }
        
        .search-bar { display: flex; gap: 15px; margin-bottom: 30px; }
        input[type="text"] { flex: 1; padding: 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 1rem; outline: none; transition: border-color 0.2s; }
        input[type="text"]:focus { border-color: var(--council-blue); box-shadow: 0 0 0 3px rgba(30, 58, 138, 0.1); }
        button { background: var(--council-blue); color: #fff; border: none; padding: 0 30px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: 0.2s; font-size: 1rem; }
        button:hover { background: var(--council-gold); color: var(--council-blue); }
        
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background: #f1f5f9; color: var(--council-blue); padding: 15px; font-weight: 600; text-transform: uppercase; font-size: 0.85rem; border-bottom: 2px solid #e2e8f0; }
        td { padding: 15px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; }
        tr:hover { background-color: #f8fafc; }
        
        /* Modern Status Pills */
        .status-badge { padding: 6px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; display: inline-block; }
        .status-Active { background: #dcfce7; color: #166534; }
        .status-Expired { background: #fee2e2; color: #991b1b; }
        .status-Pending { background: #fef3c7; color: #92400e; }
    </style>
</head>
<body>

<div class="container">
    <div class="header-nav">
        <h2>Member Directory</h2>
        <a href="dashboard.php" class="back-btn">&larr; Back to Dashboard</a>
    </div>
    
    <form class="search-bar" method="GET" action="directory.php">
        <input type="text" name="search" placeholder="Search by Name, Surname, or National ID..." required value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
        <button type="submit">Search Records</button>
    </form>

    <?php if (isset($_GET['search'])): ?>
        <table>
            <tr>
                <th>System ID</th><th>Name</th><th>National ID</th><th>Branch</th><th>Status</th><th>Expiry Date</th>
            </tr>
            <?php foreach ($results as $row): ?>
            <tr>
                <td style="font-family: monospace; font-weight: 600; color: var(--council-blue);">#<?php echo str_pad($row['member_id'], 5, '0', STR_PAD_LEFT); ?></td>
                <td style="font-weight: 600;"><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['surname']); ?></td>
                <td><?php echo htmlspecialchars($row['national_id']); ?></td>
                <td><?php echo htmlspecialchars($row['library_branch']); ?></td>
                <td>
                    <span class="status-badge status-<?php echo explode(' ', trim($row['status']))[0]; ?>">
                        <?php echo $row['status']; ?>
                    </span>
                </td>
                <td style="color: #64748b;"><?php echo $row['expiry_date'] ? date('M d, Y', strtotime($row['expiry_date'])) : 'N/A'; ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($results)) echo "<tr><td colspan='6' style='text-align: center; color: #64748b; padding: 30px;'>No records found matching your query.</td></tr>"; ?>
        </table>
    <?php endif; ?>
</div>

</body>
</html>