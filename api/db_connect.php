<?php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$db_name = 'ethio_vote';
$username = 'root';
$password = ''; 

try {
    $conn = new PDO("mysql:host={$host};dbname={$db_name}", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    
    http_response_code(500);
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => 'Database connection failed: ' . $e->getMessage()
    ]);
    exit();
}
?>