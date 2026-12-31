<?php
require_once 'config/database.php';

$name = 'System Administrator';
$email = 'admin@hospital.com';
$password = 'ChangeThisPassword123!';

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("
    INSERT INTO users (name, email, password, role)
    VALUES (?, ?, ?, 'admin')
");

$stmt->execute([$name, $email, $hash]);

echo "Administrator created. Delete this setup file now.";