<?php

ini_set('display_errors', 1); error_reporting(E_ALL);
require_once 'db_connect.php';


if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit;
}

$response = ['success' => false, 'message' => 'Failed to fetch stats.'];
try {
    
    $stmt1 = $conn->query("SELECT COUNT(*) as total FROM users WHERE status = 'verified'");
    $verifiedVoters = (int)$stmt1->fetch(PDO::FETCH_ASSOC)['total'];

    
    $stmt2 = $conn->query("SELECT COUNT(*) as pending FROM users WHERE status = 'pending'");
    $pendingVoters = (int)$stmt2->fetch(PDO::FETCH_ASSOC)['pending'];

    
    $stmt3 = $conn->query("SELECT COUNT(*) as total_votes FROM votes");
    $totalVotes = (int)$stmt3->fetch(PDO::FETCH_ASSOC)['total_votes'];
    
    
    $stmt4 = $conn->query("SELECT gender, COUNT(*) as count FROM users WHERE gender IN ('male', 'female') GROUP BY gender");
    $genderData = $stmt4->fetchAll(PDO::FETCH_ASSOC);

    $response['success'] = true;
    $response['stats'] = [
        
        'totalRegistered' => $verifiedVoters + $pendingVoters,
        'pendingVoters' => $pendingVoters,
        'totalVotes' => $totalVotes,
        'turnout' => ($verifiedVoters > 0) ? round(($totalVotes / $verifiedVoters) * 100) : 0,
        'genderData' => $genderData
    ];

} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);