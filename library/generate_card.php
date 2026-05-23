<?php
session_start();
// Secure the page - kick out unauthorized users
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

$host = 'localhost'; $dbname = 'library'; $username = 'root'; $password = ''; 
$card_ready = false; $member_data = []; $error_message = null;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['member_id'])) {
        $member_id = $_POST['member_id'];
        $confirmed_by = $_POST['confirmed_by'];
        
        // Fetch Active Member & Latest Receipt
        $stmt = $pdo->prepare("SELECT m.*, p.receipt_number FROM library_members m LEFT JOIN library_payments p ON m.member_id = p.member_id WHERE m.member_id = :id AND m.status = 'Active' ORDER BY p.payment_date DESC LIMIT 1");
        $stmt->execute(['id' => $member_id]);
        $member = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($member) {
            $photo_path = $member['photo_path'];
            $card_number = $member['card_number'];

            // Generate Card Number if missing
            if (empty($card_number)) {
                $year = date('Y');
                $card_number = "MAS-LIB-" . $year . "-" . str_pad($member_id, 4, '0', STR_PAD_LEFT);
                $update_card_stmt = $pdo->prepare("UPDATE library_members SET card_number = :card_no WHERE member_id = :id");
                $update_card_stmt->execute(['card_no' => $card_number, 'id' => $member_id]);
            }

            // Handle Photo Upload securely
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
                $allowed = ['jpg', 'jpeg', 'png'];
                $filename = $_FILES['photo']['name'];
                $ext = pathinfo($filename, PATHINFO_EXTENSION);
                
                if (in_array(strtolower($ext), $allowed)) {
                    $new_filename = "member_" . $member_id . "." . $ext;
                    $destination = "uploads/" . $new_filename;
                    
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $destination)) {
                        $photo_path = $destination;
                        $update_photo = $pdo->prepare("UPDATE library_members SET photo_path = :photo WHERE member_id = :id");
                        $update_photo->execute(['photo' => $photo_path, 'id' => $member_id]);
                    } else {
                        $error_message = "File System Error: Failed to save captured image.";
                    }
                } else {
                    $error_message = "Format Error: Only JPG and PNG are accepted.";
                }
            }

            // Compile Data if photo is present
            if ($photo_path) {
                $card_ready = true;
                $member_data = [
                    'name' => strtoupper($member['first_name'] . ' ' . $member['surname']),
                    'id_num' => $member['national_id'],
                    'branch' => strtoupper($member['library_branch']) . " LIBRARY",
                    'receipt' => $member['receipt_number'] ?? 'N/A',
                    'confirm_date' => date('d M Y'),
                    'expiry' => date('d M Y', strtotime($member['expiry_date'])),
                    'card_no' => $card_number,
                    'confirmed_by' => strtoupper($confirmed_by),
                    'photo' => $photo_path
                ];
            } elseif (!$error_message) {
                 $error_message = "Requirement Missing: Please upload a subject image.";
            }

        } else {
            $error_message = "Access Denied: Subject ID not found or account is not Active.";
        }
    }
} catch(PDOException $e) {
    $error_message = "System Critical Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ID Generator | Masvingo Library System</title>
    <style>
        /* --- MODERN UI THEME (Web View) --- */
        :root { --council-blue: #1e3a8a; --council-gold: #fbbf24; --bg-light: #f8fafc; }
        
        @media screen {
            body { background-color: var(--bg-light); color: #334155; font-family: 'Segoe UI', system-ui, sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
            .container { background: #ffffff; border-radius: 12px; width: 100%; max-width: 500px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); padding: 40px; border-top: 5px solid var(--council-blue); }
            .header-nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 2px solid #e2e8f0; padding-bottom: 15px;}
            h2 { color: var(--council-blue); margin: 0; font-size: 1.4rem; text-transform: uppercase; }
            .back-btn { color: #64748b; text-decoration: none; font-weight: 600; font-size: 0.9rem; }
            .back-btn:hover { color: var(--council-blue); }
            
            .form-group { margin-bottom: 20px; }
            label { font-weight: 600; display: block; margin-bottom: 8px; color: #64748b; font-size: 0.85rem; text-transform: uppercase; }
            input { width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 6px; font-size: 1rem; box-sizing: border-box; outline: none; transition: 0.2s; background: #f8fafc; }
            input[type='file'] { padding: 9px; background: #fff; cursor: pointer; }
            input:focus { border-color: var(--council-blue); background: #fff; }
            
            button { background: var(--council-blue); color: #fff; border: none; padding: 15px; width: 100%; font-size: 1.1rem; font-weight: bold; border-radius: 6px; cursor: pointer; text-transform: uppercase; transition: 0.2s; letter-spacing: 1px;}
            button:hover { background: var(--council-gold); color: var(--council-blue); }
            
            .error { color: #dc2626; background: #fee2e2; padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: bold; border: 1px solid #fecaca; font-size: 0.95rem;}
            
            .success-card { text-align: center; padding: 20px 0; }
            .success-card h3 { color: #166534; font-size: 1.5rem; margin-bottom: 10px;}
            .success-card .sys-id { font-size: 1.2rem; font-family: monospace; font-weight: bold; color: var(--council-blue); background: #f1f5f9; padding: 10px; border-radius: 6px; margin: 15px 0; display: inline-block;}
            .print-btn { background: #10b981; margin-bottom: 15px; }
            .print-btn:hover { background: #059669; color: #fff;}
            .reset-btn { background: transparent; color: var(--council-blue); border: 2px solid var(--council-blue); }
            
            .printable-card { display: none; } /* Hide print layout on screen */
        }

        /* --- CR80 ID CARD PRINT LAYOUT (Strict Print Mode) --- */
        /* --- HIGH-FIDELITY PRINT LAYOUT --- */
        /* --- ABSOLUTE FORCE PRINT LAYOUT --- */
        /* --- AUTO-ADJUSTING PRINT LAYOUT --- */
        @media print {
            /* 1. Clear default browser margins */
            @page { margin: 0; }
            
            /* 2. Reset the page canvas so it doesn't force a 2nd page */
            html, body { 
                margin: 0 !important; 
                padding: 0 !important; 
                background: #fff; 
                height: auto;
            }
            
            /* Hide ALL web UI elements */
            .container, .error, .header-nav, button, a { display: none !important; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            
            /* 3. The ID Card Container */
            .printable-card {
                display: block !important;
                width: 105mm !important;
                /* Use min-height instead of height so it doesn't chop off text */
                min-height: 68mm; 
                height: auto;
                /* Add a comfortable margin from the top-left of the paper */
                margin: 15mm 0 0 15mm;
                border: 2px dashed #94a3b8; /* Cut guide */
                background: #fff;
                padding: 5mm;
                box-sizing: border-box;
                font-family: Arial, sans-serif;
                page-break-inside: avoid;
            }
            
            /* Internal Elements */
            .header { text-align: center; border-bottom: 2px solid #1e3a8a; padding-bottom: 2mm; margin-bottom: 3mm; }
            .council-logo { height: 12mm; margin-bottom: 1px; }
            .branch-name { font-size: 9pt; text-transform: uppercase; font-weight: 900; color: #1e3a8a; letter-spacing: 0.5px;}
            
            .content-area { display: flex; gap: 4mm; margin-top: 1mm;}
            .photo-box { width: 24mm; height: 32mm; border: 1.5px solid #1e3a8a; object-fit: cover; border-radius: 3px;}
            
            .details-box { flex: 1; font-size: 7.5pt; line-height: 1.5; color: #000; }
            .details-box div { margin-bottom: 2px; }
            .details-box strong { display: inline-block; width: 26mm; color: #1e3a8a; font-weight: 900;}
            
            .card-number { text-align: center; font-weight: bold; font-size: 10pt; margin-top: 3mm; background: #f1f5f9; padding: 2mm; border: 1px solid #cbd5e1; border-radius: 3px; letter-spacing: 1px;}
            
            .footer-row { display: flex; justify-content: space-between; font-size: 7pt; margin-top: 3mm; color: #333; align-items: flex-end;}
            .sig-line { border-bottom: 1px solid #000; width: 30mm; display: inline-block; margin-left: 2px;}
        }
    </style>
</head>
<body>

<?php if (!$card_ready): ?>
<div class="container">
    <div class="header-nav">
        <h2>ID Card Gateway</h2>
        <a href="dashboard.php" class="back-btn">&larr; Dashboard</a>
    </div>
    
    <?php if ($error_message): ?>
        <div class="error"><?= $error_message ?></div>
    <?php endif; ?>

    <form action="generate_card.php" method="POST" enctype="multipart/form-data" onsubmit="document.getElementById('cBtn').disabled=true; document.getElementById('cBtn').innerText='Compiling...';">
        <div class="form-group">
            <label>System Member ID</label>
            <input type="number" name="member_id" required placeholder="Enter active ID number">
        </div>
        <div class="form-group">
            <label>Subject Photo (JPG/PNG)</label>
            <input type="file" name="photo" accept="image/png, image/jpeg" required>
        </div>
        <div class="form-group">
            <label>Authorizing Officer (Librarian)</label>
            <input type="text" name="confirmed_by" required value="<?= htmlspecialchars($_SESSION['username'] ?? '') ?>">
        </div>
        <button type="submit" id="cBtn">Compile Library ID</button>
    </form>
</div>
<?php endif; ?>

<?php if ($card_ready): ?>
    <div class="container success-card">
        <h3>ID Compilation Successful</h3>
        <p style="color: #64748b;">The ID card for <strong><?= $member_data['name'] ?></strong> is ready for physical production.</p>
        <div class="sys-id"><?= $member_data['card_no'] ?></div>
        
        <button class="print-btn" onclick="window.print()">Print Official ID Card</button>
        <button class="reset-btn" onclick="window.location.href='generate_card.php'">Process Next Subject</button>
        <div style="margin-top: 15px;"><a href="dashboard.php" class="back-btn">Return to Dashboard</a></div>
    </div>

    <div class="printable-card">
        <div class="header">
            <img src="uploads/logo.png" class="council-logo" alt="Masvingo Council">
            <div class="branch-name"><?= $member_data['branch'] ?></div>
        </div>
        
        <div class="content-area">
            <img src="<?= $member_data['photo'] ?>" class="photo-box" alt="Subject Photo">
            <div class="details-box">
                <div><strong>MEMBER NAME:</strong> <?= $member_data['name'] ?></div>
                <div><strong>NAT. ID NO:</strong> <?= $member_data['id_num'] ?></div>
                <div><strong>RECEIPT REF:</strong> <?= $member_data['receipt'] ?></div>
                <div><strong>ISSUED ON:</strong> <?= $member_data['confirm_date'] ?></div>
                <div><strong>VALID UNTIL:</strong> <span style="color: #dc2626; font-weight: bold;"><?= $member_data['expiry'] ?></span></div>
            </div>
        </div>

        <div class="card-number"><?= $member_data['card_no'] ?></div>

        <div class="footer-row">
            <div><strong>AUTH:</strong> <?= $member_data['confirmed_by'] ?></div>
            <div><strong>SIGN:</strong> <span class="sig-line"></span></div>
        </div>
    </div>
<?php endif; ?>

</body>
</html>