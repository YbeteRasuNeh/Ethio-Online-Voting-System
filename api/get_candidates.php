<?php
ini_set('display_errors', 1); error_reporting(E_ALL);
require_once 'db_connect.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$response = ['success' => false, 'message' => 'Failed to fetch candidates.'];

try {
    $stmt = $conn->query("SELECT id, name, party, photo_path, party_logo_path, constituency FROM candidates ORDER BY id DESC");
    $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $response['success'] = true;
    $response['candidates'] = $candidates;

} catch (PDOException $e) {
    http_response_code(500);
    $response['message'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);