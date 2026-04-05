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
$question_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($question_id <= 0) {
    $_SESSION['error'] = "Invalid question ID.";
    header("Location: manage_questions.php");
    exit;
}

/* ==============================
   VERIFY OWNERSHIP
   ============================== */
$verify = $conn->prepare("
    SELECT question_id 
    FROM mcq_questions 
    WHERE question_id = ? AND created_by = ?
");
$verify->bind_param("ii", $question_id, $teacher_id);
$verify->execute();

if ($verify->get_result()->num_rows === 0) {
    $_SESSION['error'] = "You do not have permission to delete this question.";
    header("Location: manage_questions.php");
    exit;
}

/* ==============================
   DELETE QUESTION
   ============================== */
// Note: Responses will be deleted automatically due to foreign key constraints
$delete = $conn->prepare("DELETE FROM mcq_questions WHERE question_id = ?");
$delete->bind_param("i", $question_id);

if ($delete->execute()) {
    $_SESSION['success'] = "Question deleted successfully!";
} else {
    $_SESSION['error'] = "Failed to delete question: " . $conn->error;
}

header("Location: manage_questions.php");
exit;
