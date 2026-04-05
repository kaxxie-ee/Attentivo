<?php
// ==================================
// api/classes/create.php
// Teacher creates a new class
// ==================================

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

require __DIR__ . '/../../config/db_connect.php';

// Read JSON input
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['class_name'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Class name required']);
    exit;
}

$class_name = trim($data['class_name']);
$description = $data['description'] ?? '';

/* ==============================
   1. GENERATE UNIQUE CLASS CODE
   ============================== */
function generateClassCode()
{
    return 'ATTN-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
}

// Ensure uniqueness
do {
    $class_code = generateClassCode();
    $check = $conn->prepare("
        SELECT class_id FROM classes WHERE class_code = ?
    ");
    $check->bind_param("s", $class_code);
    $check->execute();
    $exists = $check->get_result()->num_rows > 0;
} while ($exists);

/* ==============================
   2. INSERT CLASS
   ============================== */
$stmt = $conn->prepare("
    INSERT INTO classes (
        teacher_id,
        class_name,
        description,
        class_code,
        created_at
    ) VALUES (?, ?, ?, ?, NOW())
");

$stmt->bind_param(
    "isss",
    $teacher_id,
    $class_name,
    $description,
    $class_code
);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to create class']);
    exit;
}

/* ==============================
   3. SUCCESS RESPONSE
   ============================== */
echo json_encode([
    'success' => true,
    'class_code' => $class_code
]);
