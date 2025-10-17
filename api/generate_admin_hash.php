<?php

$passwordToHash = 'admin123';

$hashedPassword = password_hash($passwordToHash, PASSWORD_BCRYPT);

echo "<h1>Admin Password Hash Generator</h1>";
echo "<p>The password to be hashed is: <b>" . htmlspecialchars($passwordToHash) . "</b></p>";
echo "<p>Copy the entire string below and paste it into the 'password' field for your admin user in the database:</p>";
echo "<hr>";
echo "<p><b>" . $hashedPassword . "</b></p>";
?>