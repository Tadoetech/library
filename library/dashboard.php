<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

// Database Connection
$pdo = new PDO("mysql:host=localhost;dbname=library", "root", "");

// Fetch Quick Stats
$total_members = $pdo->query("SELECT COUNT(*) FROM library_members")->fetchColumn();
$active_members = $pdo->query("SELECT COUNT(*) FROM library_members WHERE status = 'Active'")->fetchColumn();
$todays_visits = $pdo->query("SELECT COUNT(*) FROM library_visits WHERE DATE(check_in_time) = CURDATE()")->fetchColumn();

// Fetch Recent Activity (Last 5 Check-ins)
$recent_activity = $pdo->query("SELECT v.check_in_time, m.first_name, m.surname, v.branch_visited, m.card_number 
                                FROM library_visits v 
                                JOIN library_members m ON v.member_id = m.member_id 
                                ORDER BY v.check_in_time DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Enterprise Dashboard | Masvingo City Libraries</title>
    <style>
        :root { 
            --council-blue: #1e3a8a; 
            --council-blue-dark: #172554;
            --council-gold: #fbbf24; 
            --bg-light: #f1f5f9; 
            --surface: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
        }
        
        body { margin: 0; font-family: 'Segoe UI', system-ui, sans-serif; background-color: var(--bg-light); color: var(--text-main); display: flex; height: 100vh; overflow: hidden; }
        
        /* --- SIDEBAR --- */
        .sidebar { width: 280px; background: linear-gradient(180deg, var(--council-blue-dark) 0%, var(--council-blue) 100%); color: #fff; display: flex; flex-direction: column; box-shadow: 4px 0 15px rgba(0,0,0,0.1); z-index: 10; }
        .sidebar-header { padding: 30px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header img { height: 60px; margin-bottom: 10px; }
        .sidebar-header h2 { margin: 0; font-size: 1.1rem; text-transform: uppercase; letter-spacing: 1px; color: var(--council-gold); }
        
        .nav-links { padding: 20px 0; flex: 1; }
        .nav-item { display: flex; align-items: center; padding: 15px 25px; color: rgba(255,255,255,0.8); text-decoration: none; font-weight: 600; transition: 0.2s; border-left: 4px solid transparent; }
        .nav-item svg { width: 20px; height: 20px; margin-right: 15px; opacity: 0.8; }
        .nav-item:hover, .nav-item.active { background: rgba(255,255,255,0.1); color: #fff; border-left-color: var(--council-gold); }
        .nav-item.active svg { opacity: 1; color: var(--council-gold); }
        
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); font-size: 0.85rem; color: rgba(255,255,255,0.6); text-align: center; }

        /* --- MAIN CONTENT --- */
        .main-content { flex: 1; display: flex; flex-direction: column; overflow-y: auto; }
        
        /* Top Header */
        .top-header { background: var(--surface); padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .greeting h1 { margin: 0; font-size: 1.5rem; color: var(--council-blue); }
        .greeting p { margin: 5px 0 0 0; color: var(--text-muted); font-size: 0.95rem; }
        .user-profile { display: flex; align-items: center; gap: 15px; font-weight: 600; }
        .user-avatar { background: var(--council-blue); color: #fff; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; border: 2px solid var(--council-gold); }

        /* Dashboard Body */
        .dashboard-body { padding: 40px; max-width: 1400px; margin: 0 auto; width: 100%; box-sizing: border-box; }
        
        /* Stats Row */
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 25px; margin-bottom: 40px; }
        .stat-card { background: var(--surface); padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); display: flex; align-items: center; justify-content: space-between; border-left: 5px solid var(--council-blue); transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card.gold { border-left-color: var(--council-gold); }
        .stat-card.green { border-left-color: #10b981; }
        .stat-info h3 { margin: 0 0 5px 0; color: var(--text-muted); font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-info .num { margin: 0; font-size: 2.2rem; font-weight: 800; color: var(--text-main); }
        .stat-icon { background: var(--bg-light); padding: 15px; border-radius: 12px; color: var(--council-blue); }
        
        /* Split Content Area */
        .content-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; }
        .card { background: var(--surface); border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); padding: 25px; }
        .card-header { margin-top: 0; margin-bottom: 20px; color: var(--council-blue); font-size: 1.2rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--border); padding-bottom: 10px; }
        
        /* Action Buttons */
        .quick-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .action-btn { background: var(--bg-light); border: 1px solid var(--border); padding: 20px; border-radius: 8px; text-decoration: none; color: var(--council-blue); font-weight: 600; display: flex; align-items: center; gap: 15px; transition: 0.2s; }
        .action-btn svg { color: var(--council-gold); }
        .action-btn:hover { background: var(--council-blue); color: #fff; border-color: var(--council-blue); box-shadow: 0 4px 12px rgba(30,58,138,0.2); }
        .action-btn:hover svg { color: #fff; }

        /* Activity Feed */
        .activity-list { list-style: none; padding: 0; margin: 0; }
        .activity-item { display: flex; align-items: center; gap: 15px; padding: 15px 0; border-bottom: 1px solid var(--border); }
        .activity-item:last-child { border-bottom: none; }
        .activity-icon { background: #dcfce7; color: #166534; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .activity-details h4 { margin: 0 0 3px 0; font-size: 0.95rem; color: var(--text-main); }
        .activity-details p { margin: 0; font-size: 0.8rem; color: var(--text-muted); }
        .activity-time { margin-left: auto; font-size: 0.8rem; color: var(--text-muted); font-weight: 600; }
        .empty-state { text-align: center; color: var(--text-muted); padding: 20px; font-style: italic; }
    </style>
</head>
<body>

<aside class="sidebar">
        <div class="sidebar-header">
            <img src="uploads/logo.png" alt="Council Logo" onerror="this.style.display='none'">
            <h2>City of Masvingo</h2>
            <div style="font-size: 0.8rem; opacity: 0.8; margin-top: 5px;">Library System</div>
        </div>
        <div class="nav-links">
            <a href="dashboard.php" class="nav-item active">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg> Dashboard
            </a>
            <a href="directory.php" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg> Member Directory
            </a>
            <a href="check_in.php" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> Front Desk Check-In
            </a>
            <a href="register_member.php" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg> New Registration
            </a>
            <a href="payment.php" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg> Process Renewals
            </a>
            <a href="generate_card_library.php" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path></svg> Generate ID Cards
            </a>
            
            <?php if ($_SESSION['role'] === 'Super Admin'): ?>
            <a href="manage_staff.php" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg> Manage Staff
            </a>
            <?php endif; ?>
            
        </div>
        <div class="sidebar-footer">
            System v1.0 &copy; <?= date('Y') ?>
        </div>
    </aside>

    <main class="main-content">
        <header class="top-header">
            <div class="greeting">
                <h1>Welcome back, <?= htmlspecialchars(ucfirst($_SESSION['username'])) ?></h1>
                <p><?= date('l, F jS, Y') ?></p>
            </div>
            <div class="user-profile">
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)) ?></div>
                <span style="color: var(--council-blue);"><?= htmlspecialchars(ucfirst($_SESSION['role'] ?? 'Admin')) ?></span>
                <a href="login.php" style="margin-left: 15px; color: var(--text-muted); text-decoration: none; font-size: 0.9rem;">Sign Out</a>
            </div>
        </header>

        <div class="dashboard-body">
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Total Registered</h3>
                        <p class="num"><?= number_format($total_members) ?></p>
                    </div>
                    <div class="stat-icon">
                        <svg width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    </div>
                </div>
                <div class="stat-card gold">
                    <div class="stat-info">
                        <h3>Active Subscriptions</h3>
                        <p class="num"><?= number_format($active_members) ?></p>
                    </div>
                    <div class="stat-icon">
                        <svg width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path></svg>
                    </div>
                </div>
                <div class="stat-card green">
                    <div class="stat-info">
                        <h3>Today's Logged Visits</h3>
                        <p class="num"><?= number_format($todays_visits) ?></p>
                    </div>
                    <div class="stat-icon">
                        <svg width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                </div>
            </div>

            <div class="content-grid">
                
                <div class="card">
                    <h2 class="card-header">System Modules</h2>
                    <div class="quick-actions">
                        <a href="register_member.php" class="action-btn">
                            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                            Register New Member
                        </a>
                        <a href="renewals.php" class="action-btn">
                            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                            Process Renewals
                        </a>

                        
                        <a href="generate_card.php" class="action-btn">
                            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path></svg>
                            Print ID Cards
                        </a>
                        <a href="directory.php" class="action-btn">
                            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            Search Directory
                        </a>
                    </div>
                </div>

                <div class="card">
                    <h2 class="card-header">Live Check-ins</h2>
                    
                    <?php if (empty($recent_activity)): ?>
                        <div class="empty-state">No visitors logged today.</div>
                    <?php else: ?>
                        <ul class="activity-list">
                            <?php foreach ($recent_activity as $activity): ?>
                                <li class="activity-item">
                                    <div class="activity-icon">
                                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    </div>
                                    <div class="activity-details">
                                        <h4><?= htmlspecialchars($activity['first_name'] . ' ' . $activity['surname']) ?></h4>
                                        <p><?= htmlspecialchars($activity['branch_visited']) ?> Branch &bull; <?= $activity['card_number'] ?? 'No Card' ?></p>
                                    </div>
                                    <div class="activity-time">
                                        <?= date('h:i A', strtotime($activity['check_in_time'])) ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div style="text-align: center; margin-top: 15px;">
                            <a href="check_in.php" style="color: var(--council-blue); text-decoration: none; font-size: 0.9rem; font-weight: 600;">Open Front Desk &rarr;</a>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </main>

</body>
</html>