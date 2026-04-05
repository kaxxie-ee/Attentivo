<?php
session_start();

// Show errors during development
ini_set('display_errors', 1);
error_reporting(E_ALL);

//  Correct DB path
require_once __DIR__ . '/../config/db_connect.php';

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.php');
    exit;
}

// 1 Get form data
$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$role = $_POST['role'] ?? '';
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

// 2 Basic validation
if (
    empty($full_name) ||
    empty($email) ||
    empty($role) ||
    empty($password) ||
    empty($confirm_password)
) {
    die('❌ All fields are required.');
}

// 3 Password match
if ($password !== $confirm_password) {
    die('❌ Passwords do not match.');
}

// 4️⃣ ENUM validation (VERY IMPORTANT)
if (!in_array($role, ['teacher', 'learner'])) {
    die('❌ Invalid role selected.');
}

// 5️⃣ Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// 6️⃣ Insert user
$sql = "INSERT INTO users (full_name, email, password, role)
        VALUES (?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("❌ Prepare failed: " . $conn->error);
}

$stmt->bind_param(
    "ssss",
    $full_name,
    $email,
    $hashed_password,
    $role
);

if (!$stmt->execute()) {
    die("❌ Execute failed: " . $stmt->error);
}

// 7️⃣ Save session
$_SESSION['user_id'] = $stmt->insert_id;
$_SESSION['role'] = $role;

// 8️⃣ Redirect by role
if ($role === 'teacher') {
    header('Location: ../teacher/dashboard.php');
} else {
    header('Location: ../learner/dashboard.php');
}

exit;
