<?php
ini_set('display_errors', 1); error_reporting(E_ALL);
require_once 'db_connect.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$response = ['success' => false, 'message' => 'Invalid request.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $candidate_id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
    if (!$candidate_id) {
        $response['message'] = 'Invalid Candidate ID.';
        echo json_encode($response);
        exit;
    }

    try {
        $conn->beginTransaction();

        $stmt_select = $conn->prepare("SELECT photo_path, party_logo_path FROM candidates WHERE id = :id");
        $stmt_select->bindParam(':id', $candidate_id, PDO::PARAM_INT);
        $stmt_select->execute();
        $paths = $stmt_select->fetch(PDO::FETCH_ASSOC);

        $stmt_delete = $conn->prepare("DELETE FROM candidates WHERE id = :id");
        $stmt_delete->bindParam(':id', $candidate_id, PDO::PARAM_INT);
        $stmt_delete->execute();

        if ($stmt_delete->rowCount() > 0) {
            if ($paths) {
                $project_root = dirname(__DIR__);
                if (file_exists($project_root . '/' . $paths['photo_path'])) {
                    unlink($project_root . '/' . $paths['photo_path']);
                }
                if (file_exists($project_root . '/' . $paths['party_logo_path'])) {
                    unlink($project_root . '/' . $paths['party_logo_path']);
                }
            }
            $conn->commit();
            $response['success'] = true;
            $response['message'] = 'Candidate deleted successfully.';
        } else {
            $conn->rollBack();
            $response['message'] = 'Candidate not found or could not be deleted.';
        }
    } catch (PDOException $e) {
        $conn->rollBack();
        http_response_code(500);
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}
echo json_encode($response);