<?php
// ==============================
// sessions/start.php
// Starts a new class session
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

if (!isset($data['class_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Class ID required']);
    exit;
}

$class_id = (int) $data['class_id'];

/* ==============================
   1. VALIDATE CLASS OWNERSHIP
   ============================== */
$stmt = $conn->prepare("
    SELECT class_id
    FROM classes
    WHERE class_id = ? AND teacher_id = ?
");
$stmt->bind_param("ii", $class_id, $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'Class not found']);
    exit;
}

/* ==============================
   2. CHECK FOR ACTIVE SESSION
   ============================== */
$check = $conn->prepare("
    SELECT session_id
    FROM class_sessions
    WHERE class_id = ? AND status = 'active'
");
$check->bind_param("i", $class_id);
$check->execute();
$active = $check->get_result();

if ($active->num_rows > 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Active session already exists']);
    exit;
}

/* ==============================
   3. CREATE NEW SESSION
   ============================== */
$insert = $conn->prepare("
    INSERT INTO class_sessions (
        class_id,
        teacher_id,
        status,
        started_at
    ) VALUES (?, ?, 'active', NOW())
");
$insert->bind_param("ii", $class_id, $teacher_id);

if (!$insert->execute()) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to start session']);
    exit;
}

$session_id = $insert->insert_id;

/* ==============================
   4. SUCCESS RESPONSE
   ============================== */
echo json_encode([
    'success' => true,
    'session_id' => $session_id,
    'message' => 'Session started'
]);