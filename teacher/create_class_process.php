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

// Validate input
if (empty($_POST['class_name'])) {
    $_SESSION['error'] = "Class name is required.";
    header("Location: create_class.php");
    exit;
}

$class_name  = trim($_POST['class_name']);
$description = trim($_POST['description'] ?? "");

/* ==============================
   Generate Unique Class Code
   ============================== */
function generateClassCode($length = 6) {
    return strtoupper(substr(bin2hex(random_bytes(4)), 0, $length));
}

// Ensure uniqueness
do {
    $class_code = generateClassCode();
    $check = $conn->prepare("SELECT 1 FROM classes WHERE class_code = ?");
    $check->bind_param("s", $class_code);
    $check->execute();
    $check->store_result();
} while ($check->num_rows > 0);

/* ==============================
   Insert Class
   ============================== */
$sql = "
    INSERT INTO classes (teacher_id, class_name, description, class_code, created_at)
    VALUES (?, ?, ?, ?, NOW())
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("isss", $teacher_id, $class_name, $description, $class_code);

if ($stmt->execute()) {
    $_SESSION['success'] = "Class created successfully! Class Code: $class_code";
    header("Location: create_class.php");
    exit;
}

$_SESSION['error'] = "Failed to create class.";
header("Location: create_class.php");
exit;
