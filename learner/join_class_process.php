<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'learner') {
    header("Location: ../auth/login.php");
    exit;
}

require __DIR__ . "/../config/db_connect.php";

$user_id    = $_SESSION['user_id'];
$class_code = trim($_POST['class_code'] ?? '');

if ($class_code === '') {
    $_SESSION['error'] = "Class code is required.";
    header("Location: join_class.php");
    exit;
}

/* ==============================
   FIND CLASS BY CODE
   ============================== */
$sql = "SELECT class_id FROM classes WHERE class_code = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $class_code);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "Invalid class code.";
    header("Location: join_class.php");
    exit;
}

$class = $result->fetch_assoc();
$class_id = $class['class_id'];

/* ==============================
   PREVENT DUPLICATE JOIN
   ============================== */
$sql = "
    SELECT 1 FROM class_participants
    WHERE class_id = ? AND user_id = ?
    LIMIT 1
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $class_id, $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $_SESSION['error'] = "You already joined this class.";
    header("Location: join_class.php");
    exit;
}

/* ==============================
   ENROLL LEARNER
   ============================== */
$sql = "
    INSERT INTO class_participants (class_id, user_id)
    VALUES (?, ?)
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $class_id, $user_id);

if (!$stmt->execute()) {
    $_SESSION['error'] = "Failed to join class.";
    header("Location: join_class.php");
    exit;
}

/* ==============================
   SUCCESS
   ============================== */
$_SESSION['success'] = "Successfully joined the class!";
header("Location: ../learner/dashboard.php");
exit;
