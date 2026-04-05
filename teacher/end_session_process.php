<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit;
}

require "../config/db_connect.php";
require "../logic/attention_evaluator.php";

$teacher_id = $_SESSION['user_id'];

/* ==============================
   FIND ACTIVE SESSION
   ============================== */
$sql = "
    SELECT session_id, class_id
    FROM class_sessions
    WHERE teacher_id = ?
      AND status = 'ACTIVE'
    LIMIT 1
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "No active session found.";
    header("Location: dashboard.php");
    exit;
}

$session = $result->fetch_assoc();
$session_id = $session['session_id'];
$class_id = $session['class_id'];  // ✅ FIXED: Get class_id from query

/* ==============================
   END SESSION
   ============================== */
$update = $conn->prepare("
    UPDATE class_sessions
    SET status = 'ENDED',
        ended_at = NOW()
    WHERE session_id = ?
");
$update->bind_param("i", $session_id);
$update->execute();

/* ==============================
   RUN ATTENTION EVALUATION
   ============================== */
// ✅ FIXED: Pass both session_id and class_id
$result = evaluateAttentionScores($session_id, $class_id, $conn);

if ($result['success']) {
    $_SESSION['success'] = "Session ended successfully. Evaluated {$result['students_evaluated']} students.";
} else {
    $_SESSION['error'] = "Session ended but evaluation failed: {$result['error']}";
}

/* ==============================
   REDIRECT
   ============================== */
header("Location: dashboard.php");
exit;
