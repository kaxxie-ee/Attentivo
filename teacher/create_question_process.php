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

/* ==============================
   VALIDATE INPUT
   ============================== */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = "Invalid request method.";
    header("Location: create_question.php");
    exit;
}

// Required fields
$class_id = isset($_POST['class_id']) ? (int)$_POST['class_id'] : 0;
$question_text = isset($_POST['question_text']) ? trim($_POST['question_text']) : '';
$option_a = isset($_POST['option_a']) ? trim($_POST['option_a']) : '';
$option_b = isset($_POST['option_b']) ? trim($_POST['option_b']) : '';
$option_c = isset($_POST['option_c']) ? trim($_POST['option_c']) : '';
$option_d = isset($_POST['option_d']) ? trim($_POST['option_d']) : '';
$correct_option = isset($_POST['correct_option']) ? strtoupper(trim($_POST['correct_option'])) : '';

/* ==============================
   VALIDATION CHECKS
   ============================== */
$errors = [];

// Validate class_id
if ($class_id <= 0) {
    $errors[] = "Please select a valid class.";
}

// Verify teacher owns this class
if ($class_id > 0) {
    $verifyClass = $conn->prepare("SELECT class_id FROM classes WHERE class_id = ? AND teacher_id = ?");
    $verifyClass->bind_param("ii", $class_id, $teacher_id);
    $verifyClass->execute();
    if ($verifyClass->get_result()->num_rows === 0) {
        $errors[] = "You do not have permission to add questions to this class.";
    }
}

// Validate question text
if (strlen($question_text) < 10) {
    $errors[] = "Question must be at least 10 characters long.";
}
if (strlen($question_text) > 500) {
    $errors[] = "Question must not exceed 500 characters.";
}

// Validate options
if (empty($option_a) || empty($option_b) || empty($option_c) || empty($option_d)) {
    $errors[] = "All four options are required.";
}

// Check for duplicate options
$options = [
    strtolower($option_a),
    strtolower($option_b),
    strtolower($option_c),
    strtolower($option_d)
];
if (count($options) !== count(array_unique($options))) {
    $errors[] = "All options must be different.";
}

// Validate correct option
if (!in_array($correct_option, ['A', 'B', 'C', 'D'])) {
    $errors[] = "Please select the correct answer.";
}

// Check option lengths
foreach ([$option_a, $option_b, $option_c, $option_d] as $option) {
    if (strlen($option) > 255) {
        $errors[] = "Options must not exceed 255 characters.";
        break;
    }
}

/* ==============================
   HANDLE ERRORS
   ============================== */
if (!empty($errors)) {
    $_SESSION['error'] = implode(" ", $errors);
    header("Location: create_question.php");
    exit;
}

/* ==============================
   INSERT QUESTION
   ============================== */
$insertSQL = "
    INSERT INTO mcq_questions (
        class_id,
        question_text,
        option_a,
        option_b,
        option_c,
        option_d,
        correct_option,
        created_by,
        created_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
";

$stmt = $conn->prepare($insertSQL);
$stmt->bind_param(
    "issssssi",
    $class_id,
    $question_text,
    $option_a,
    $option_b,
    $option_c,
    $option_d,
    $correct_option,
    $teacher_id
);

if ($stmt->execute()) {
    $question_id = $conn->insert_id;
    $_SESSION['success'] = "Question created successfully! (ID: $question_id)";
    
    // Redirect to manage questions or create another
    if (isset($_POST['create_another'])) {
        header("Location: create_question.php");
    } else {
        header("Location: manage_questions.php");
    }
} else {
    $_SESSION['error'] = "Failed to create question. Database error: " . $stmt->error;
    header("Location: create_question.php");
}

exit;
