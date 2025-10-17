<?php
require_once 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$response = ['success' => false, 'status' => 'unknown', 'results' => []];

try {
    
    $stmt_status = $conn->query("SELECT setting_value FROM election_settings WHERE setting_key = 'election_status'");
    $status_row = $stmt_status->fetch(PDO::FETCH_ASSOC);
    $response['status'] = $status_row ? $status_row['setting_value'] : 'not_configured';

    $total_votes_stmt = $conn->query("SELECT COUNT(*) as total FROM votes");
    $total_votes = (int)$total_votes_stmt->fetch(PDO::FETCH_ASSOC)['total'];

    $sql = "SELECT 
                c.id, 
                c.name, 
                c.party,
                COUNT(v.id) as vote_count
            FROM 
                candidates c
            LEFT JOIN 
                votes v ON c.id = v.candidate_id
            GROUP BY 
                c.id, c.name, c.party
            ORDER BY 
                vote_count DESC";

    $stmt_results = $conn->query($sql);
    $results = $stmt_results->fetchAll(PDO::FETCH_ASSOC);

    foreach ($results as &$result) {
        $result['percentage'] = ($total_votes > 0) 
            ? round(($result['vote_count'] / $total_votes) * 100, 2) 
            : 0;
    }
    
    $response['success'] = true;
    $response['results'] = $results;

} catch (PDOException $e) {
    http_response_code(500);
    $response['message'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);
?>