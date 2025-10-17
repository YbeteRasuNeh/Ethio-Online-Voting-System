<?php
// ...
require_once 'db_connect.php'; 

// Set the header for THIS script's response
header('Content-Type: application/json');
ini_set('display_errors', 0); 
error_reporting(E_ALL);

// This file sets the correct JSON header and connects to the DB
require_once 'db_connect.php'; 

// ==========================================================
// == SECURITY CHECK: Ensure an admin is logged in         ==
// ==========================================================
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401); // Unauthorized
    // We explicitly set the content type again in case of an early exit
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.', 'voters' => []]);
    exit;
}
// ==========================================================

// Initialize a default response structure
$response = ['success' => false, 'voters' => [], 'message' => 'An error occurred while fetching voters.'];

try {
    // We are hardcoding the status to 'pending' to eliminate any
    // potential issues with the $_GET parameter. This is the most direct way
    // to ask the database for pending voters.
    $status_to_fetch = 'pending';

    // Prepare the SQL query
    // This query is simple and selects all necessary columns for users with the specified status.
    $stmt = $conn->prepare("SELECT id, first_name, last_name, phone, fan, photo_path FROM users WHERE status = :status ORDER BY created_at ASC");
    
    // Bind the status parameter to the query
    $stmt->bindParam(':status', $status_to_fetch, PDO::PARAM_STR);
    
    // Execute the query
    $stmt->execute();
    
    // Fetch all matching rows as an associative array
    $voters = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If the query was successful, update the response
    $response['success'] = true;
    $response['voters'] = $voters;
    // We can remove the generic error message if successful
    unset($response['message']); 

} catch (PDOException $e) {
    // If the database query itself fails, send a 500 error
    http_response_code(500); 
    // We explicitly set the content type again in case of an early exit
    header('Content-Type: application/json');
    $response['message'] = 'Database query failed. Please check server logs.';
    // For debugging, you can log the detailed error: error_log('Voter Fetch Error: ' . $e->getMessage());
}

// Always output the final response as a JSON string
echo json_encode($response);
?>