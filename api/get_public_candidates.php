<?php

ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once 'db_connect.php'; 
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) { 
    http_response_code(401); 
    echo json_encode(['success' => false, 'message' => 'User not authenticated.']);
    exit;
}

$response = ['success' => false, 'message' => 'Failed to fetch candidates.'];

try {

    $stmt = $conn->query("SELECT id, name, party, photo_path, party_logo_path, constituency FROM candidates ORDER BY name ASC");
    
    $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $response['success'] = true;
    $response['candidates'] = $candidates;
    unset($response['message']); 

} catch (PDOException $e) {
    http_response_code(500);
    $response['message'] = 'Database query failed.';
    
}

echo json_encode($response);
?>