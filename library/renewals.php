<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

$host = 'localhost'; $dbname = 'library'; $username = 'root'; $password = ''; 
$transaction_success = false; $receipt_data = []; $error_message = null;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['member_id'])) {
        $member_id = $_POST['member_id'];
        $duration = $_POST['duration'];
        $receipt_number = $_POST['receipt_number'];

        $check_stmt = $pdo->prepare("SELECT first_name, surname, age FROM library_members WHERE member_id = :id");
        $check_stmt->execute(['id' => $member_id]);
        $member = $check_stmt->fetch(PDO::FETCH_ASSOC);

        if ($member) {
            $is_adult = ($member['age'] >= 18);
            $amount = 0.00; $expiry_date = "";

            switch ($duration) {
                case '1_day': $amount = 1.50; $expiry_date = date('Y-m-d', strtotime('+1 day')); $duration_text = "1 Day Access"; break;
                case '1_month': $amount = $is_adult ? 2.50 : 1.50; $expiry_date = date('Y-m-d', strtotime('+1 month')); $duration_text = "1 Month Sub"; break;
                case '6_months': $amount = $is_adult ? 5.00 : 2.50; $expiry_date = date('Y-m-d', strtotime('+6 months')); $duration_text = "6 Months Sub"; break;
                case '1_year': $amount = $is_adult ? 6.00 : 2.50; $expiry_date = date('Y-m-d', strtotime('+1 year')); $duration_text = "1 Year Sub"; break;
            }

            $pdo->prepare("INSERT INTO library_payments (member_id, amount, receipt_number) VALUES (?, ?, ?)")->execute([$member_id, $amount, $receipt_number]);
            $pdo->prepare("UPDATE library_members SET status = 'Active', expiry_date = ? WHERE member_id = ?")->execute([$expiry_date, $member_id]);

            $transaction_success = true;
            $receipt_data = [
                'name' => strtoupper($member['first_name'] . ' ' . $member['surname']),
                'id' => str_pad($member_id, 5, '0', STR_PAD_LEFT),
                'plan' => $duration_text, 'amount' => number_format($amount, 2),
                'expiry' => date('d M Y', strtotime($expiry_date)), 'receipt' => $receipt_number, 'date' => date('d M Y H:i:s')
            ];
        } else {
            $error_message = "Error: System ID not found.";
        }
    }
} catch(PDOException $e) { $error_message = "System Error: " . $e->getMessage(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Gateway | Masvingo Library</title>
    <style>
        :root { --council-blue: #1e3a8a; --council-gold: #fbbf24; --bg-light: #f8fafc; }
        body { background-color: var(--bg-light); color: #334155; font-family: 'Segoe UI', system-ui, sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .container { background: #ffffff; border-radius: 12px; width: 100%; max-width: 500px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); padding: 40px; border-top: 5px solid var(--council-blue); }
        .header-nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        h2 { color: var(--council-blue); margin: 0; font-size: 1.4rem; text-transform: uppercase; }
        .back-btn { color: #64748b; text-decoration: none; font-weight: 600; font-size: 0.9rem; }
        .form-group { margin-bottom: 20px; }
        label { font-weight: 600; display: block; margin-bottom: 8px; color: #64748b; font-size: 0.85rem; text-transform: uppercase; }
        input, select { width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 6px; font-size: 1rem; box-sizing: border-box; outline: none; transition: 0.2s; background: #f8fafc; }
        input:focus, select:focus { border-color: var(--council-blue); background: #fff; }
        button { background: var(--council-blue); color: #fff; border: none; padding: 15px; width: 100%; font-size: 1.1rem; font-weight: bold; border-radius: 6px; cursor: pointer; text-transform: uppercase; transition: 0.2s; }
        button:hover { background: var(--council-gold); color: var(--council-blue); }
        .error { color: #dc2626; background: #fee2e2; padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: bold; border: 1px solid #fecaca; }
        
        /* Receipt UI */
        .receipt-box { border: 2px dashed #cbd5e1; padding: 25px; border-radius: 8px; background: #f8fafc; margin-bottom: 20px; }
        .r-header { text-align: center; color: var(--council-blue); font-weight: bold; margin-bottom: 15px; border-bottom: 1px solid #cbd5e1; padding-bottom: 10px; }
        .r-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 0.95rem; }
        .r-val { font-weight: bold; color: var(--council-blue); }
        .badge-active { display: block; text-align: center; background: #dcfce7; color: #166534; padding: 10px; font-weight: bold; border-radius: 6px; margin-top: 15px; text-transform: uppercase; letter-spacing: 1px;}
        
        @media print { body { background: #fff; } .container { box-shadow: none; border: none; padding: 0; } .header-nav, button { display: none; } .receipt-box { border: 1px solid #000; } }
    </style>
</head>
<body>
<div class="container">
    <div class="header-nav">
        <h2>Process Payment</h2>
        <a href="dashboard.php" class="back-btn">&larr; Dashboard</a>
    </div>

    <?php if ($error_message) echo "<div class='error'>$error_message</div>"; ?>

    <?php if ($transaction_success): ?>
        <div class="receipt-box">
            <div class="r-header">OFFICIAL RECEIPT<br>City of Masvingo</div>
            <div class="r-row"><span>Member:</span> <span class="r-val"><?= $receipt_data['name'] ?></span></div>
            <div class="r-row"><span>System ID:</span> <span class="r-val">#<?= $receipt_data['id'] ?></span></div>
            <div class="r-row"><span>Plan:</span> <span class="r-val"><?= $receipt_data['plan'] ?></span></div>
            <div class="r-row"><span>Amount:</span> <span class="r-val">$<?= $receipt_data['amount'] ?></span></div>
            <div class="r-row"><span>Ref Number:</span> <span class="r-val"><?= $receipt_data['receipt'] ?></span></div>
            <div class="r-row"><span>Valid Until:</span> <span class="r-val" style="color: #ea580c;"><?= $receipt_data['expiry'] ?></span></div>
            <div class="badge-active">Account Status: Active</div>
        </div>
        <button onclick="window.print()" style="margin-bottom: 10px;">Print Receipt</button>
        <button onclick="window.location.href='payment.php'" style="background: #f1f5f9; color: var(--council-blue); border: 2px solid var(--council-blue);">Process Another</button>
    <?php else: ?>
        <form method="POST" onsubmit="document.getElementById('pBtn').disabled=true; document.getElementById('pBtn').innerText='Processing...';">
            <div class="form-group">
                <label>System Member ID</label>
                <input type="number" name="member_id" required>
            </div>
            <div class="form-group">
                <label>Subscription Plan</label>
                <select name="duration" required>
                    <option value="">-- Select Plan --</option>
                    <option value="1_day">1 Day Access</option>
                    <option value="1_month">1 Month Subscription</option>
                    <option value="6_months">6 Months Subscription</option>
                    <option value="1_year">1 Year Subscription</option>
                </select>
            </div>
            <div class="form-group">
                <label>Physical Receipt Number</label>
                <input type="text" name="receipt_number" required>
            </div>
            <button type="submit" id="pBtn">Process Payment</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>