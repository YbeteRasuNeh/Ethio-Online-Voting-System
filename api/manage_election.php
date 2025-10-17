<?php
require_once 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? '';
$response = ['success' => false, 'message' => 'Invalid action.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['start', 'end', 'reset'])) {
    try {
        if ($action === 'reset') {
            
            $conn->beginTransaction();
            
            
            $conn->exec("DELETE FROM votes");

            
            $conn->exec("UPDATE users SET voted = 0");

            $stmt = $conn->prepare("UPDATE election_settings SET setting_value = 'not_started' WHERE setting_key = 'election_status'");
            $stmt->execute();
            
            $conn->commit();

            $response = ['success' => true, 'message' => 'Election data has been reset. All votes are deleted.'];

        } else {
            
            $new_status = ($action === 'start') ? 'ongoing' : 'finished';
            
            $stmt = $conn->prepare("UPDATE election_settings SET setting_value = :new_status WHERE setting_key = 'election_status'");
            $stmt->bindParam(':new_status', $new_status);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $response = ['success' => true, 'message' => "Election has been successfully set to '{$new_status}'."];
            } else {
                $response['message'] = 'Could not update election status.';
            }
        }
    } catch (PDOException $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        http_response_code(500);
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>