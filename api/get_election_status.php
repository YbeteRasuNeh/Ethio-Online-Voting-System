<?php
require_once 'db_connect.php';
header('Content-Type: application/json');
$response = ['success' => false, 'status' => 'not_started'];
try {
    $stmt = $conn->query("SELECT setting_value FROM election_settings WHERE setting_key = 'election_status'");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $response['status'] = $row ? $row['setting_value'] : 'not_started';
    $response['success'] = true;
} catch (PDOException $e) {
    http_response_code(500);
    $response['message'] = 'Database error: ' . $e->getMessage();
}
echo json_encode($response);
?>