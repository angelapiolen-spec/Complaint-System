<?php
require_once __DIR__ . '/../../db_config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $pass  = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    // Basic validation
    if ($pass !== $confirm) {
        header("Location: manage_users.php?error=password_mismatch");
        exit();
    }

    $hashed = password_hash($pass, PASSWORD_DEFAULT);

    $sql = "INSERT INTO admins (full_name, email, phone, password)
            VALUES (?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $name, $email, $phone, $hashed);

    if ($stmt->execute()) {
        header("Location: manage_users.php?success=admin_added");
    } else {
        header("Location: manage_users.php?error=insert_failed");
    }

    exit();
}