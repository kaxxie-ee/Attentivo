<?php
// ==================================
// submit.php (FIXED VERSION)
// Handles student MCQ responses
// ==================================

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ FIXED: Changed 'student' to 'learner'
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'learner') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];  // ✅ FIXED: Changed from student_id

// Database connection
require __DIR__ . '/../../config/db_connect.php';

// Read JSON input
$data = json_decode(file_get_contents("php://input"), true);

// Required fields
if (
    !isset($data['session_id']) ||
    !isset($data['question_id']) ||
    !isset($data['selected_option'])  // ✅ FIXED: Changed from selected_answer to match schema
) {
    http_response_code(400);
    echo json_encode(['error' => 'Incomplete request']);
    exit;
}

$session_id = (int) $data['session_id'];
$question_id = (int) $data['question_id'];
$selected_option = strtoupper(trim($data['selected_option']));  // A, B, C, or D

// Validate selected_option is valid
if (!in_array($selected_option, ['A', 'B', 'C', 'D'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid option. Must be A, B, C, or D']);
    exit;
}

/* ==============================
   1. VALIDATE ACTIVE SESSION
   ============================== */
// ✅ FIXED: Changed cp.student_id to cp.user_id and cs.status to 'ACTIVE'
$stmt = $conn->prepare("
    SELECT cs.session_id, cs.class_id
    FROM class_sessions cs
    JOIN class_participants cp ON cp.class_id = cs.class_id
    WHERE cs.session_id = ?
      AND cs.status = 'ACTIVE'
      AND cp.user_id = ?
");
$stmt->bind_param("ii", $session_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(403);
    echo json_encode(['error' => 'Session inactive or access denied']);
    exit;
}

$session = $result->fetch_assoc();

/* ==============================
   2. PREVENT DUPLICATE RESPONSE
   ============================== */
// ✅ FIXED: Changed student_id to user_id
$check = $conn->prepare("
    SELECT response_id
    FROM mcq_responses
    WHERE session_id = ?
      AND question_id = ?
      AND user_id = ?
");
$check->bind_param("iii", $session_id, $question_id, $user_id);
$check->execute();

if ($check->get_result()->num_rows > 0) {
    http_response_code(409);
    echo json_encode(['error' => 'Response already submitted']);
    exit;
}

/* ==============================
   3. VALIDATE QUESTION
   ============================== */
$q = $conn->prepare("
    SELECT question_id, correct_option
    FROM mcq_questions
    WHERE question_id = ?
      AND class_id = ?
");
$q->bind_param("ii", $question_id, $session['class_id']);
$q->execute();
$questionResult = $q->get_result();

if ($questionResult->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'Question not found']);
    exit;
}

$question = $questionResult->fetch_assoc();
$is_correct = ($selected_option === $question['correct_option']) ? 1 : 0;

/* ==============================
   4. STORE RESPONSE
   ============================== */
// ✅ FIXED: Updated column names to match schema
$insert = $conn->prepare("
    INSERT INTO mcq_responses (
        question_id,
        session_id,
        user_id,
        selected_option,
        is_correct,
        answered,
        responded_at
    ) VALUES (?, ?, ?, ?, ?, 1, NOW())
");
$insert->bind_param(
    "iiisi",
    $question_id,
    $session_id,
    $user_id,
    $selected_option,
    $is_correct
);

if (!$insert->execute()) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to save response']);
    exit;
}

/* ==============================
   5. SUCCESS RESPONSE
   ============================== */
echo json_encode([
    'success' => true,
    'message' => 'Response submitted successfully',
    'is_correct' => (bool) $is_correct
]);
