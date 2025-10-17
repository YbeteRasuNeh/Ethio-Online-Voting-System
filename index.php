<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}
require_once 'api/db_connect.php';
$userId = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT first_name, status, voted FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    echo "Error: User not found.";
    exit();
}
// Check election status
$stmt_elec = $conn->query("SELECT setting_value FROM election_settings WHERE setting_key = 'election_status'");
$elec_row = $stmt_elec->fetch(PDO::FETCH_ASSOC);
$elec_status = $elec_row ? $elec_row['setting_value'] : 'not_started';

$statusToShow = $user['status'];
if ($statusToShow === 'verified') {
    if ($user['voted'] == 1) {
        $statusToShow = 'voted';
    } elseif ($elec_status !== 'ongoing') {
        $statusToShow = 'election_not_ongoing';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voter Dashboard - Ethio Online Voting</title>
    <style>
        /* Global Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            color: #333;
            line-height: 1.6;
            min-height: 100vh;
        }
        
        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        /* Header Styles */
        header {
            background: #2c4c50ff;
            color:white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: white;
            text-decoration: none;
        }
        
        .logo span {
            color: #3498db;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        #user-greeting {
            font-weight: 500;
        }
        
        /* Button Styles */
        .btn {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        /* Main Content Styles */
        main {
            padding: 2rem 0;
        }
        
        /* Status Card Styles */
        .status-card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            margin: 2rem 0;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            text-align: center;
            display: none;
            animation: fadeIn 0.5s ease;
            border-top: 5px solid #3498db;
        }
        
        .status-card.active {
            display: block;
        }
        
        .status-card h2 {
            color: #2c3e50;
            margin-bottom: 1rem;
            font-size: 1.8rem;
        }
        
        .status-card p {
            color: #7f8c8d;
            margin-bottom: 1.5rem;
            font-size: 1.1rem;
            line-height: 1.6;
        }
        
        /* Specific status card colors */
        #status-pending {
            border-top-color: #f39c12;
        }
        
        #status-rejected {
            border-top-color: #e74c3c;
        }
        
        #status-eligible {
            border-top-color: #27ae60;
        }
        
        #status-voted {
            border-top-color: #9b59b6;
        }
        
        #status-election_not_ongoing {
            border-top-color: #95a5a6;
        }
        
        /* Status icons */
        .status-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        
        #status-pending .status-icon {
            color: #f39c12;
        }
        
        #status-rejected .status-icon {
            color: #e74c3c;
        }
        
        #status-eligible .status-icon {
            color: #27ae60;
        }
        
        #status-voted .status-icon {
            color: #9b59b6;
        }
        
        #status-election_not_ongoing .status-icon {
            color: #95a5a6;
        }
        
        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            nav {
                flex-direction: column;
                gap: 15px;
            }
            
            .status-card {
                padding: 1.5rem;
            }
            
            .status-card h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <header>
        <nav class="container">
            <a href="index.php" class="logo"><span>Ethio</span> Online<span> Voting</span></a>
            <div class="user-profile">
                <span id="user-greeting">Welcome, <?php echo htmlspecialchars($user['first_name']); ?></span>
                <a href="api/logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </nav>
    </header>
    <main class="container">
        <div id="status-pending" class="status-card <?php if ($statusToShow === 'pending') echo 'active'; ?>">
            <div class="status-icon">⏳</div>
            <h2>Verification Pending</h2>
            <p>Your registration is being reviewed by our administrators. This process usually takes 24-48 hours. You'll receive a notification once your account has been verified.</p>
        </div>
        
        <div id="status-rejected" class="status-card <?php if ($statusToShow === 'rejected') echo 'active'; ?>">
            <div class="status-icon">❌</div>
            <h2>Registration Rejected</h2>
            <p>There was an issue with your registration details. Please contact our support team at support@ethiovote.org or call +251 11 123 4567 for assistance.</p>
        </div>
        
        <div id="status-eligible" class="status-card <?php if ($statusToShow === 'verified') echo 'active'; ?>">
            <div class="status-icon">✅</div>
            <h2>You are Eligible to Vote!</h2>
            <p>Your registration has been verified and you're eligible to participate in the election. You can now proceed to cast your ballot securely.</p>
            <a href="ballot.html" class="btn btn-primary">Proceed to Ballot</a>
        </div>
        
        <div id="status-voted" class="status-card <?php if ($statusToShow === 'voted') echo 'active'; ?>">
            <div class="status-icon">🗳️</div>
            <h2>Thank You for Voting!</h2>
            <p>Your vote has been securely cast and recorded. Your participation strengthens our democracy. Election results will be announced after voting concludes.</p>
        </div>
        
        <div id="status-election_not_ongoing" class="status-card <?php if ($statusToShow === 'election_not_ongoing') echo 'active'; ?>">
            <div class="status-icon">⏸️</div>
            <h2>Voting Not Currently Available</h2>
            <p>The election period is not currently active. Please check back during the official voting period. If you believe this is an error, contact our support team.</p>
        </div>
    </main>
</body>
</html>