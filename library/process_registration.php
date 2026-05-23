<?php
// Database Configuration
$host = 'localhost'; 
$dbname = 'library'; 
$username = 'root'; 
$password = ''; 

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        
        // 1. THE VAULT CHECK: Does this ID already exist?
        $check_sql = "SELECT member_id FROM library_members WHERE national_id = :national_id";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->bindParam(':national_id', $_POST['national_id']);
        $check_stmt->execute();

        if ($check_stmt->rowCount() > 0) {
            // ERROR: DUPLICATE FOUND
            echo "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'><title>System Alert</title>";
            echo "<style>
                body { background-color: #050b14; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; font-family: 'Segoe UI', sans-serif; }
                .error-card { background: #0f172a; border: 1px solid #ef4444; border-left: 5px solid #ff003c; padding: 40px; border-radius: 8px; box-shadow: 0 0 30px rgba(255, 0, 60, 0.15); max-width: 500px; width: 100%; text-align: center; }
                .icon { font-size: 40px; color: #ff003c; text-shadow: 0 0 15px rgba(255, 0, 60, 0.8); margin-bottom: 20px; }
                h3 { color: #fff; text-transform: uppercase; letter-spacing: 2px; margin-top: 0; }
                p { color: #94a3b8; font-size: 0.9em; line-height: 1.5; }
                .action-btn { display: inline-block; margin-top: 20px; padding: 12px 25px; background: transparent; color: #ef4444; border: 1px solid #ef4444; text-decoration: none; text-transform: uppercase; letter-spacing: 2px; border-radius: 4px; transition: all 0.3s ease; }
                .action-btn:hover { background: rgba(239, 68, 68, 0.1); color: #fff; box-shadow: 0 0 15px rgba(239, 68, 68, 0.4); }
            </style></head><body>";
            
            echo "<div class='error-card'>";
            echo "<div class='icon'>[ ! ]</div>";
            echo "<h3>Duplicate Record Detected</h3>";
            echo "<p>A member with National ID <strong>" . htmlspecialchars($_POST['national_id']) . "</strong> is already registered in the system database.</p>";
            echo "<a href='register_member.php' class='action-btn'>Return to Form</a>";
            echo "</div></body></html>";
            
            exit(); // Stop the script here so it doesn't run the INSERT below
        }

        // 2. IF CLEAR, PROCEED WITH REGISTRATION
        $sql = "INSERT INTO library_members (first_name, surname, home_address, national_id, phone_number, email, gender, age, educational_category, library_branch) 
                VALUES (:first_name, :surname, :home_address, :national_id, :phone_number, :email, :gender, :age, :educational_category, :library_branch)";
        
        $stmt = $pdo->prepare($sql);

        $stmt->bindParam(':first_name', $_POST['first_name']);
        $stmt->bindParam(':surname', $_POST['surname']);
        $stmt->bindParam(':home_address', $_POST['home_address']);
        $stmt->bindParam(':national_id', $_POST['national_id']);
        $stmt->bindParam(':phone_number', $_POST['phone_number']);
        $stmt->bindParam(':email', $_POST['email']);
        $stmt->bindParam(':gender', $_POST['gender']);
        $stmt->bindParam(':age', $_POST['age']);
        $stmt->bindParam(':educational_category', $_POST['educational_category']);
        $stmt->bindParam(':library_branch', $_POST['library_branch']);

        $stmt->execute();
        $new_member_id = $pdo->lastInsertId();

        // THE SUCCESS INTERFACE
        echo "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'><title>System Alert</title>";
        echo "<style>
            body { background-color: #050b14; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; font-family: 'Segoe UI', sans-serif; }
            .success-card { background: #0f172a; border: 1px solid #3b82f6; border-left: 5px solid #00f3ff; padding: 40px; border-radius: 8px; box-shadow: 0 0 30px rgba(0, 243, 255, 0.15); max-width: 500px; width: 100%; text-align: center; }
            .icon { font-size: 40px; color: #00f3ff; text-shadow: 0 0 15px rgba(0, 243, 255, 0.8); margin-bottom: 20px; }
            h3 { color: #fff; text-transform: uppercase; letter-spacing: 2px; margin-top: 0; }
            .data-row { display: flex; justify-content: space-between; border-bottom: 1px solid #1e293b; padding: 12px 0; color: #94a3b8; font-size: 0.9em; text-transform: uppercase; letter-spacing: 1px; }
            .data-value { color: #00f3ff; font-weight: bold; font-family: monospace; font-size: 1.1em; }
            .action-btn { display: inline-block; margin-top: 30px; padding: 12px 25px; background: transparent; color: #3b82f6; border: 1px solid #3b82f6; text-decoration: none; text-transform: uppercase; letter-spacing: 2px; border-radius: 4px; transition: all 0.3s ease; }
            .action-btn:hover { background: rgba(59, 130, 246, 0.1); color: #fff; box-shadow: 0 0 15px rgba(59, 130, 246, 0.4); }
        </style></head><body>";
        
        echo "<div class='success-card'>";
        echo "<div class='icon'>[ ✔ ]</div>";
        echo "<h3>Registration Complete</h3>";
        
        echo "<div class='data-row'><span>Member Name</span> <span class='data-value'>" . htmlspecialchars($_POST['first_name']) . " " . htmlspecialchars($_POST['surname']) . "</span></div>";
        echo "<div class='data-row'><span>Branch Assigned</span> <span class='data-value'>" . htmlspecialchars($_POST['library_branch']) . "</span></div>";
        echo "<div class='data-row'><span>System ID</span> <span class='data-value'>#" . str_pad($new_member_id, 5, '0', STR_PAD_LEFT) . "</span></div>";
        echo "<div class='data-row'><span>Account Status</span> <span class='data-value' style='color: #fbbf24;'>PENDING PAYMENT</span></div>";
        
        echo "<a href='register_member.php' class='action-btn'>Initialize New Subject</a>";
        echo "</div></body></html>";

    }
} catch(PDOException $e) {
    echo "Database Error: " . $e->getMessage();
}
?>