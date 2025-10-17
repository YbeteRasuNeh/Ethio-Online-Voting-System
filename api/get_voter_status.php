<?php
session_start();
require_once 'db_connect.php'; // Make sure this path is correct

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Check if user has already voted from the 'users' table
    $stmt = $conn->prepare("
        SELECT u.has_voted, u.first_name, u.last_name 
        FROM users u 
        WHERE u.id = ?
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        // Construct the full voter name for the welcome message
        $voterName = trim($result['first_name'] . ' ' . $result['last_name']);
        if (empty($voterName)) {
            $voterName = 'Voter'; // Fallback if names are empty
        }

        echo json_encode([
            'success' => true, 
            'hasVoted' => (bool)$result['has_voted'],
            'voterName' => $voterName // Send the name for the header
        ]);
    } else {
        // This case should ideally not happen if user_id is set in session
        echo json_encode(['success' => false, 'message' => 'Voter data not found.']);
    }
} catch (PDOException $e) {
    error_log("Get voter status PDO error: " . $e->getMessage()); // Log the error
    echo json_encode(['success' => false, 'message' => 'Database error while fetching voter status.']);
}
?>