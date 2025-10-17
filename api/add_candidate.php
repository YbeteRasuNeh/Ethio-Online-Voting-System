<?php
// /api/add_candidate.php
ini_set('display_errors', 1); 
error_reporting(E_ALL);

// By including this file, the session is automatically started.
require_once 'db_connect.php'; 

// Set the JSON header for the response.
header('Content-Type: application/json');

// THE SECURITY GUARD
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$response = ['success' => false, 'message' => 'An error occurred.'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit;
}

// ... (The rest of your file upload and database insertion code is here) ...
// The existing code for handling the upload and inserting into the DB is likely fine.
// The problem was the session not being available to the security check.

// --- Function to handle file uploads ---
function handle_upload($file_key, $upload_subdir) {
    if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] == 0) {
        $upload_dir = dirname(__DIR__) . '/image/' . $upload_subdir . '/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $file_name = uniqid() . '-' . basename($_FILES[$file_key]['name']);
        $target_file = $upload_dir . $file_name;
        if (move_uploaded_file($_FILES[$file_key]['tmp_name'], $target_file)) {
            return 'image/' . $upload_subdir . '/' . $file_name;
        }
    }
    return null;
}

// --- Upload candidate photo and party logo ---
$photo_path = handle_upload('photo', 'candidates-photos');
$party_logo_path = handle_upload('party_logo', 'party-logos');

if (!$photo_path || !$party_logo_path) {
    $response['message'] = 'Both candidate photo and party logo are required.';
    echo json_encode($response);
    exit;
}

// --- Database Insertion ---
try {
    $sql = "INSERT INTO candidates (name, party, photo_path, party_logo_path, constituency) 
            VALUES (:name, :party, :photo_path, :party_logo_path, :constituency)";
    
    $stmt = $conn->prepare($sql);
    
    $stmt->bindParam(':name', $_POST['name']);
    $stmt->bindParam(':party', $_POST['party']);
    $stmt->bindParam(':photo_path', $photo_path);
    $stmt->bindParam(':party_logo_path', $party_logo_path);
    $stmt->bindParam(':constituency', $_POST['constituency']);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Candidate added successfully!';
    } else {
        $response['message'] = 'Failed to add candidate to the database.';
    }
} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);
?>