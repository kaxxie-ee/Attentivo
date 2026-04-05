<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require "../config/db_connect.php";

/* ==============================
   VALIDATE INPUT
   ============================== */
if (empty($_POST['email']) || empty($_POST['password'])) {
    $_SESSION['error'] = "Email and password are required.";
    header("Location: login.php");
    exit;
}

$email    = trim($_POST['email']);
$password = $_POST['password'];

/* ==============================
   FETCH USER
   ============================== */
$sql = "
    SELECT user_id, email, password, role
    FROM users
    WHERE email = ?
    LIMIT 1
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "Invalid email or password.";
    header("Location: login.php");
    exit;
}

$user = $result->fetch_assoc();

/* ==============================
   VERIFY PASSWORD
   ============================== */
if (!password_verify($password, $user['password'])) {
    $_SESSION['error'] = "Invalid email or password.";
    header("Location: login.php");
    exit;
}

/* ==============================
   LOGIN SUCCESS
   ============================== */
$_SESSION['user_id'] = $user['user_id'];
$_SESSION['role']    = $user['role'];

/* ==============================
   REDIRECT TO ROLE ROUTER
   ============================== */
header("Location: ../index.php");
exit;
