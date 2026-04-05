<?php
// ==============================
// sessions/end.php
// Ends an active class session
// Triggers attention evaluation
// ==============================

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only teachers allowed
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$teacher_id = $_SESSION['user_id'];

// Database connection
require __DIR__ . '/../../config/db_connect.php';

// Read JSON input
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['session_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Session ID required']);
    exit;
}

$session_id = (int) $data['session_id'];

/* ==============================
   1. VALIDATE SESSION
   ============================== */
$stmt = $conn->prepare("
    SELECT session_id, class_id, status
    FROM class_sessions
    WHERE session_id = ? AND teacher_id = ?
");
$stmt->bind_param("ii", $session_id, $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'Session not found']);
    exit;
}

$session = $result->fetch_assoc();

if ($session['status'] !== 'active') {
    http_response_code(400);
    echo json_encode(['error' => 'Session already ended']);
    exit;
}

/* ==============================
   2. END SESSION
   ============================== */
$update = $conn->prepare("
    UPDATE class_sessions
    SET status = 'ended',
        ended_at = NOW()
    WHERE session_id = ?
");
$update->bind_param("i", $session_id);

if (!$update->execute()) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to end session']);
    exit;
}

/* ==============================
   3. TRIGGER ATTENTION EVALUATOR
   ============================== */
require __DIR__ . '/../../logic/attention_evaluator.php';

try {
    evaluateAttentionScores($session_id, $session['class_id'], $conn);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Evaluation failed']);
    exit;
}

/* ==============================
   4. SUCCESS RESPONSE
   ============================== */
echo json_encode([
    'success' => true,
    'message' => 'Session ended and attention scores computed'
]);