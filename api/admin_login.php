<?php
// /api/admin_login.php
ini_set('display_errors', 0); // Turn off errors being displayed in the output
error_reporting(E_ALL);

// This file already sets the Content-Type header to application/json
require_once 'db_connect.php';

$response = ['success' => false, 'message' => 'Invalid username or password.'];

// Check if the required POST variables are set
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'], $_POST['password'])) {
    try {
        $stmt = $conn->prepare("SELECT id, username, password FROM admins WHERE username = :username");
        $stmt->bindParam(':username', $_POST['username']);
        $stmt->execute();

        if ($stmt->rowCount() == 1) {
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verify the hashed password
            if (password_verify($_POST['password'], $admin['password'])) {
                // SUCCESS! Set the session variables
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin['id'];
                
                $response['success'] = true;
                $response['message'] = 'Login successful! Redirecting...';
            }
            // If password_verify fails, the default 'Invalid username or password' message is used.
        }
    } catch (PDOException $e) {
        // In case of a database query error
        http_response_code(500);
        $response['message'] = 'Database query error. Please check server logs.';
        // For debugging, you can use: $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

// Always output the response as a JSON string
echo json_encode($response);
?>