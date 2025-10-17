<?php
require 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Check if user has voted
$voted = false;
$stmt = $pdo->prepare("SELECT * FROM votes WHERE user_id = ?");
$stmt->execute([$userId]);
if ($stmt->fetch()) {
    $voted = true;
}
?>
<!-- Your dashboard HTML with PHP variables -->
<div id="status-<?= $voted ? 'voted' : ($user['status'] === 'verified' ? 'eligible' : $user['status']) ?>" class="status-card">
    <!-- Dynamic content based on user status -->
</div>