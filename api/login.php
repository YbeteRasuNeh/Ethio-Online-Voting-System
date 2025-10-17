<?php
require_once 'db_connect.php';

$response = ['success' => false, 'message' => 'Invalid phone number or password.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['phone'], $_POST['password'])) {
    try {
        $stmt = $conn->prepare("SELECT id, first_name, last_name, password, status, voted FROM users WHERE phone = :phone");
        $stmt->bindParam(':phone', $_POST['phone']);
        $stmt->execute();

        if ($stmt->rowCount() == 1) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (password_verify($_POST['password'], $user['password'])) {
        
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['user_status'] = $user['status'];
                $_SESSION['user_voted'] = $user['voted'];

                $response['success'] = true;
                $response['message'] = 'Login successful!';
                $response['status'] = $user['status'];
                $response['voted'] = (bool)$user['voted'];
                $response['name'] = $_SESSION['user_name'];
            }
        }
    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>