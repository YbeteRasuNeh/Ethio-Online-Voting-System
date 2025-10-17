<?php
// /api/change_admin_password.php
require_once 'db_connect.php';
header('Content-Type: application/json');

// Admin Security Check: Must be logged in to change password
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || !isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$response = ['success' => false, 'message' => 'Invalid request.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adminId = $_SESSION['admin_id'];
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // --- Validation ---
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $response['message'] = 'All password fields are required.';
        echo json_encode($response);
        exit;
    }

    if ($newPassword !== $confirmPassword) {
        $response['message'] = 'New password and confirmation do not match.';
        echo json_encode($response);
        exit;
    }

    if (strlen($newPassword) < 8) {
        $response['message'] = 'New password must be at least 8 characters long.';
        echo json_encode($response);
        exit;
    }

    try {
        // 1. Fetch the current admin's hashed password from the database
        $stmt = $conn->prepare("SELECT password FROM admins WHERE id = :id");
        $stmt->bindParam(':id', $adminId);
        $stmt->execute();
        
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$admin) {
            $response['message'] = 'Admin user not found.';
            echo json_encode($response);
            exit;
        }

        // 2. Verify if the 'current_password' submitted matches the one in the DB
        if (!password_verify($currentPassword, $admin['password'])) {
            $response['message'] = 'Incorrect current password.';
            echo json_encode($response);
            exit;
        }

        // 3. Hash the new password securely
        $newHashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

        // 4. Update the database with the new hashed password
        $updateStmt = $conn->prepare("UPDATE admins SET password = :new_password WHERE id = :id");
        $updateStmt->bindParam(':new_password', $newHashedPassword);
        $updateStmt->bindParam(':id', $adminId);
        
        if ($updateStmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Password changed successfully!';
        } else {
            $response['message'] = 'Failed to update password in the database.';
        }

    } catch (PDOException $e) {
        http_response_code(500);
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>