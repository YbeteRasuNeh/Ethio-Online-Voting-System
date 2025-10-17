<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

$response = ['success' => false, 'message' => 'Invalid phone number.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['phone'])) {
    try {
        $phone = trim($_POST['phone']);
        if (empty($phone)) {
            echo json_encode(['success' => false, 'message' => 'Phone number is required.']);
            exit();
        }

        // Check if phone number exists in the users table
        $stmt = $conn->prepare("SELECT id FROM users WHERE phone = :phone");
        $stmt->bindParam(':phone', $phone);
        $stmt->execute();

        if ($stmt->rowCount() == 1) {
            // Phone number exists; generate a reset token (example)
            $reset_token = bin2hex(random_bytes(16)); // 32-char random token
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour')); // Token expires in 1 hour

            // Store the reset token in a password_resets table
            $stmt = $conn->prepare("INSERT INTO password_resets (phone, token, expires_at) VALUES (:phone, :token, :expires_at)");
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':token', $reset_token);
            $stmt->bindParam(':expires_at', $expires_at);
            $stmt->execute();

            // TODO: Send reset token via SMS or email
            // Example: Use an SMS API (e.g., Twilio) or email (e.g., PHPMailer)
            // For now, simulate success
            $response['success'] = true;
            $response['message'] = 'Password reset instructions have been sent to your phone.';
        } else {
            $response['message'] = 'No account found with this phone number.';
        }
    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
exit();
?>