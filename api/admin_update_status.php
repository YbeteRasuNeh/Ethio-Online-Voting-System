<?php
// api/admin_update_status.php
ini_set('display_errors', 1); error_reporting(E_ALL);
require_once 'db_connect.php';

// FIX: ADDED THE MISSING SECURITY BLOCK
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit;
}

$response = ['success' => false, 'message' => 'Invalid request.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'], $_POST['status'])) {
    $user_id = filter_var($_POST['user_id'], FILTER_VALIDATE_INT);
    $new_status = $_POST['status'];

    if (!$user_id) {
        $response['message'] = 'Invalid user ID.';
        echo json_encode($response);
        exit;
    }

    if (!in_array($new_status, ['verified', 'rejected'])) {
        $response['message'] = 'Invalid status value provided.';
        echo json_encode($response);
        exit;
    }

    try {
        $stmt = $conn->prepare("UPDATE users SET status = :status WHERE id = :id");
        $stmt->bindParam(':status', $new_status, PDO::PARAM_STR);
        $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            if ($stmt->rowCount() > 0) {
                $response['success'] = true;
                $response['message'] = "Voter status updated successfully to '{$new_status}'.";
            } else {
                $response['message'] = "Voter with ID {$user_id} not found.";
            }
        } else {
            $response['message'] = "Failed to update voter status in the database.";
        }
    } catch (PDOException $e) {
        http_response_code(500);
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}
echo json_encode($response);