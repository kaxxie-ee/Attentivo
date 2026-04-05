<?php
// ==================================
// get_random.php
// Fetches a random unanswered question
// ==================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'learner') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;
$class_id = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;

if (!$session_id || !$class_id) {
    echo json_encode(['success' => false, 'error' => 'Missing parameters']);
    exit;
}

require __DIR__ . '/../../config/db_connect.php';

/* ==============================
   GET UNANSWERED QUESTION
   ============================== */
$sql = "
    SELECT q.question_id, q.question_text, 
           q.option_a, q.option_b, q.option_c, q.option_d
    FROM mcq_questions q
    WHERE q.class_id = ?
      AND q.question_id NOT IN (
          SELECT question_id 
          FROM mcq_responses 
          WHERE session_id = ? AND user_id = ?
      )
    ORDER BY RAND()
    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $class_id, $session_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $question = $result->fetch_assoc();
    echo json_encode([
        'success' => true,
        'question' => $question
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error' => 'No questions available'
    ]);
}
