<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

$host = 'localhost'; $dbname = 'library'; $username = 'root'; $password = ''; 
$message = ""; $msg_type = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // 1. Check for duplicate ID
        $check_stmt = $pdo->prepare("SELECT member_id FROM library_members WHERE national_id = :national_id");
        $check_stmt->execute([':national_id' => $_POST['national_id']]);

        if ($check_stmt->rowCount() > 0) {
            $message = "Duplicate Error: National ID " . htmlspecialchars($_POST['national_id']) . " is already in the system.";
            $msg_type = "error";
        } else {
            // 2. PRICING ENGINE LOGIC (Calculated from Age and Plan)
            $age = (int)$_POST['age'];
            $is_adult = ($age >= 18);
            $duration = $_POST['duration'];
            $receipt_number = $_POST['receipt_number'];
            $amount = 0.00; $expiry_date = "";

            switch ($duration) {
                case '1_day': $amount = 1.50; $expiry_date = date('Y-m-d', strtotime('+1 day')); break;
                case '1_month': $amount = $is_adult ? 2.50 : 1.50; $expiry_date = date('Y-m-d', strtotime('+1 month')); break;
                case '6_months': $amount = $is_adult ? 5.00 : 2.50; $expiry_date = date('Y-m-d', strtotime('+6 months')); break;
                case '1_year': $amount = $is_adult ? 6.00 : 2.50; $expiry_date = date('Y-m-d', strtotime('+1 year')); break;
            }

            // 3. Register the Member as ACTIVE
            $sql = "INSERT INTO library_members (first_name, surname, home_address, national_id, phone_number, email, gender, age, educational_category, library_branch, status, expiry_date) 
                    VALUES (:first_name, :surname, :home_address, :national_id, :phone_number, :email, :gender, :age, :educational_category, :library_branch, 'Active', :expiry_date)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':first_name' => $_POST['first_name'], ':surname' => $_POST['surname'], ':home_address' => $_POST['home_address'],
                ':national_id' => $_POST['national_id'], ':phone_number' => $_POST['phone_number'], ':email' => $_POST['email'],
                ':gender' => $_POST['gender'], ':age' => $age, ':educational_category' => $_POST['educational_category'],
                ':library_branch' => $_POST['library_branch'], ':expiry_date' => $expiry_date
            ]);
            
            $new_member_id = $pdo->lastInsertId();

            // 4. Log the Payment
            $pdo->prepare("INSERT INTO library_payments (member_id, amount, receipt_number) VALUES (?, ?, ?)")
                ->execute([$new_member_id, $amount, $receipt_number]);

            $formatted_id = str_pad($new_member_id, 5, '0', STR_PAD_LEFT);
            $message = "Registration & Payment Successful! <br><strong>" . htmlspecialchars($_POST['first_name']) . " " . htmlspecialchars($_POST['surname']) . "</strong> is now ACTIVE.<br>System ID: <strong>#$formatted_id</strong><br>Valid Until: <strong>" . date('d M Y', strtotime($expiry_date)) . "</strong>";
            $msg_type = "success";
        }
    }
} catch(PDOException $e) {
    $message = "System Error: " . $e->getMessage(); $msg_type = "error";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Registration | Masvingo Library</title>
    <style>
        :root { --council-blue: #1e3a8a; --council-gold: #fbbf24; --bg-light: #f8fafc; }
        body { background-color: var(--bg-light); color: #334155; font-family: 'Segoe UI', system-ui, sans-serif; margin: 0; padding: 40px 20px; display: flex; justify-content: center; }
        .container { background: #ffffff; border-radius: 12px; max-width: 900px; width: 100%; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); padding: 40px; border-top: 5px solid var(--council-blue); }
        .header-nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 2px solid #e2e8f0; padding-bottom: 15px; }
        h2 { color: var(--council-blue); margin: 0; font-size: 1.5rem; text-transform: uppercase; }
        .back-btn { color: #64748b; text-decoration: none; font-weight: 600; }
        .back-btn:hover { color: var(--council-blue); }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .full-width { grid-column: span 2; }
        .section-title { grid-column: span 2; color: var(--council-blue); border-bottom: 2px solid var(--council-gold); padding-bottom: 5px; margin-top: 20px; font-size: 1.1rem; text-transform: uppercase;}
        label { font-weight: 600; display: block; margin-bottom: 8px; color: #64748b; font-size: 0.85rem; text-transform: uppercase; }
        input, select, textarea { width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 6px; font-size: 1rem; box-sizing: border-box; outline: none; transition: 0.2s; background: #f8fafc; }
        input:focus, select:focus, textarea:focus { border-color: var(--council-blue); background: #fff; }
        button { background: var(--council-blue); color: #fff; border: none; padding: 18px; width: 100%; font-size: 1.1rem; font-weight: bold; border-radius: 6px; cursor: pointer; text-transform: uppercase; margin-top: 20px; grid-column: span 2; transition: 0.2s; }
        button:hover { background: var(--council-gold); color: var(--council-blue); }
        .alert { padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: normal; line-height: 1.5;}
        .alert.success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert.error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
    </style>
</head>
<body>
<div class="container">
    <div class="header-nav">
        <h2>Register & Activate Member</h2>
        <a href="dashboard.php" class="back-btn">&larr; Dashboard</a>
    </div>
    
    <?php if ($message) echo "<div class='alert $msg_type'>$message</div>"; ?>

    <form method="POST" class="form-grid" onsubmit="document.getElementById('subBtn').disabled=true; document.getElementById('subBtn').innerText='Processing...';">
        <div class="section-title">Personal Details</div>
        <div><label>First Name</label><input type="text" name="first_name" required></div>
        <div><label>Surname</label><input type="text" name="surname" required></div>
        <div class="full-width"><label>Physical Address</label><textarea name="home_address" rows="2" required></textarea></div>
        <div><label>National ID Number</label><input type="text" name="national_id" required></div>
        <div><label>Phone Number</label><input type="text" name="phone_number" required></div>
        <div><label>Email Address</label><input type="email" name="email"></div>
        <div>
            <label>Gender</label>
            <select name="gender" required><option value="">-- Select --</option><option value="Male">Male</option><option value="Female">Female</option></select>
        </div>
        <div><label>Age</label><input type="number" name="age" required></div>
        <div>
            <label>Educational Category</label>
            <select name="educational_category" required><option value="">-- Select --</option><option value="Primary">Primary</option><option value="Secondary">Secondary</option><option value="University/College">University/College</option><option value="Other">Other</option></select>
        </div>
        <div class="full-width">
            <label>Library Branch</label>
            <select name="library_branch" required><option value="">-- Select Branch --</option><option value="Leisure">Leisure</option><option value="Mucheke">Mucheke</option><option value="Rujeko">Rujeko</option></select>
        </div>

        <div class="section-title">Initial Payment Details</div>
        <div>
            <label>Subscription Plan Purchased</label>
            <select name="duration" required>
                <option value="">-- Select Plan --</option>
                <option value="1_day">1 Day Access</option>
                <option value="1_month">1 Month Subscription</option>
                <option value="6_months">6 Months Subscription</option>
                <option value="1_year">1 Year Subscription</option>
            </select>
        </div>
        <div><label>Council Receipt Number</label><input type="text" name="receipt_number" required></div>

        <button type="submit" id="subBtn">Execute Registration & Activation</button>
    </form>
</div>
</body>
</html>