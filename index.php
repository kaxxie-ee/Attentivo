<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    header("Location: auth/login.php");
    exit;
}

require __DIR__ . "/config/db_connect.php";

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'];

/* ==============================
   TEACHER
   ============================== */
if ($role === 'teacher') {
    header("Location: teacher/dashboard.php");
    exit;
}

/* ==============================
   LEARNER
   ============================== */
if ($role === 'learner') {

    // Check if learner already joined a class
    $sql = "
        SELECT 1
        FROM class_participants
        WHERE user_id = ?
        LIMIT 1
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 0) {
        // ❌ Not enrolled
        header("Location: learner/join_class.php");
        exit;
    }

    // ✅ Enrolled
    header("Location: learner/dashboard.php");
    exit;
}

/* ==============================
   FALLBACK
   ============================== */
session_destroy();
header("Location: auth/login.php");
exit;
