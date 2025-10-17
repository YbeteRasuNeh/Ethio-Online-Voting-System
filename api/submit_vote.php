<?php
session_start();
require_once 'db_connect.php'; // Make sure this path is correct

// TEMPORARILY ENABLE ERROR DISPLAY FOR DEBUGGING
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

// 1. Check if user is authenticated
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Authentication required. Please log in.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$candidate_id = $_POST['candidate_id'] ?? null;

// 2. Validate input
if (empty($candidate_id)) {
    echo json_encode(['success' => false, 'message' => 'No candidate selected.']);
    exit;
}

// 3. Generate a unique receipt code (e.g., a simple hash or UUID)
//    This is needed because your 'votes' table has a 'receipt_code' column that is NOT NULL.
$receipt_code = uniqid('VOTE_', true); // Generates something like VOTE_65c5d070b3e647.78123456

try {
    // Start a transaction for atomicity
    $conn->beginTransaction();

    // 4. Check if the user has already voted using the 'users' table
    $check_user_voted_stmt = $conn->prepare("SELECT has_voted FROM users WHERE id = ?");
    $check_user_voted_stmt->execute([$user_id]);
    $user_data = $check_user_voted_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user_data) {
        $conn->rollBack();
        echo json_encode(['success' => false, 'message' => 'Logged in user data not found.']);
        exit;
    }
    
    if ($user_data['has_voted']) {
        $conn->rollBack();
        echo json_encode(['success' => false, 'message' => 'You have already voted in this election.']);
        exit;
    }
    
    // 5. IMPORTANT: Check if there's already a vote for this user_id in the 'votes' table
    //    This provides a secondary check, especially if 'has_voted' in 'users' somehow got out of sync.
    //    And will allow us to add a UNIQUE constraint to 'user_id' in the 'votes' table later.
    $check_vote_exists_stmt = $conn->prepare("SELECT COUNT(*) FROM votes WHERE user_id = ?");
    $check_vote_exists_stmt->execute([$user_id]);
    if ($check_vote_exists_stmt->fetchColumn() > 0) {
        $conn->rollBack();
        echo json_encode(['success' => false, 'message' => 'Your vote has already been recorded.']);
        exit;
    }

    // 6. Record the vote in the 'votes' table, using 'user_id' and including 'receipt_code'
    $insert_vote_stmt = $conn->prepare("INSERT INTO votes (user_id, candidate_id, receipt_code, voted_at) VALUES (?, ?, ?, NOW())");
    $insert_vote_stmt->execute([$user_id, $candidate_id, $receipt_code]);

    // 7. Mark the user as having voted in the 'users' table
    $update_user_stmt = $conn->prepare("UPDATE users SET has_voted = 1 WHERE id = ?");
    $update_user_stmt->execute([$user_id]);
    
    // 8. Commit the transaction if all operations were successful
    $conn->commit();
    
    echo json_encode(['success' => true, 'message' => 'Vote recorded successfully. Your receipt code is: ' . $receipt_code]);

} catch (PDOException $e) {
    // 9. Rollback the transaction if any error occurred
    $conn->rollBack();
    error_log("Vote submission PDO error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>