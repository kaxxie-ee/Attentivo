<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit;
}

require "../config/db_connect.php";

$teacher_id = $_SESSION['user_id'];

// ✅ FIXED: Check for uppercase 'ACTIVE'
$check = $conn->prepare("
    SELECT session_id
    FROM class_sessions
    WHERE teacher_id = ?
      AND status = 'ACTIVE'
");
$check->bind_param("i", $teacher_id);
$check->execute();

if ($check->get_result()->num_rows > 0) {
    $_SESSION['error'] = "You already have an active session. End it first.";
    header("Location: dashboard.php");
    exit;
}

if (!isset($_POST['class_id'])) {
    $_SESSION['error'] = "Class not selected.";
    header("Location: dashboard.php");
    exit;
}

$class_id = (int) $_POST['class_id'];

// Verify teacher owns this class
$verify = $conn->prepare("
    SELECT class_id
    FROM classes
    WHERE class_id = ? AND teacher_id = ?
");
$verify->bind_param("ii", $class_id, $teacher_id);
$verify->execute();

if ($verify->get_result()->num_rows === 0) {
    $_SESSION['error'] = "Invalid class selection.";
    header("Location: dashboard.php");
    exit;
}

// ✅ FIXED: Insert with uppercase 'ACTIVE'
$insert = $conn->prepare("
    INSERT INTO class_sessions (
        class_id,
        teacher_id,
        status,
        started_at
    ) VALUES (?, ?, 'ACTIVE', NOW())
");
$insert->bind_param("ii", $class_id, $teacher_id);

if ($insert->execute()) {
    $_SESSION['success'] = "Session started successfully!";
} else {
    $_SESSION['error'] = "Failed to start session.";
}

header("Location: dashboard.php");
exit;
