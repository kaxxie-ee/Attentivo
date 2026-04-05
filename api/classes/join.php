<?php
// ==================================
// api/classes/join.php
// Student joins class via class code
// ==================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only students allowed
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$student_id = $_SESSION['user_id'];

require __DIR__ . '/../../config/db_connect.php';

// Read JSON input
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['class_code'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Class code required']);
    exit;
}

$class_code = strtoupper(trim($data['class_code']));

/* ==============================
   1. FIND CLASS
   ============================== */
$stmt = $conn->prepare("
    SELECT class_id
    FROM classes
    WHERE class_code = ?
");
$stmt->bind_param("s", $class_code);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'Invalid class code']);
    exit;
}

$class = $result->fetch_assoc();
$class_id = $class['class_id'];

/* ==============================
   2. PREVENT DUPLICATE ENROLLMENT
   ============================== */
$check = $conn->prepare("
    SELECT 1
    FROM class_participants
    WHERE class_id = ? AND student_id = ?
");
$check->bind_param("ii", $class_id, $student_id);
$check->execute();

if ($check->get_result()->num_rows > 0) {
    http_response_code(409);
    echo json_encode(['error' => 'Already enrolled in this class']);
    exit;
}

/* ==============================
   3. ENROLL STUDENT
   ============================== */
$insert = $conn->prepare("
    INSERT INTO class_participants (
        class_id,
        student_id,
        joined_at
    ) VALUES (?, ?, NOW())
");
$insert->bind_param("ii", $class_id, $student_id);

if (!$insert->execute()) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to join class']);
    exit;
}

/* ==============================
   4. SUCCESS
   ============================== */
echo json_encode([
    'success' => true,
    'message' => 'Joined class successfully'
]);