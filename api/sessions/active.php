<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'learner') {
    echo json_encode(['active' => false, 'error' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];

require __DIR__ . '/../../config/db_connect.php';

$sql = "
    SELECT cs.session_id, cs.class_id, c.class_name
    FROM class_sessions cs
    JOIN class_participants cp ON cp.class_id = cs.class_id
    JOIN classes c ON c.class_id = cs.class_id
    WHERE cp.user_id = ?
      AND cs.status = 'ACTIVE'
    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $session = $result->fetch_assoc();
    echo json_encode([
        'active' => true,
        'session_id' => $session['session_id'],
        'class_id' => $session['class_id'],
        'class_name' => $session['class_name']
    ]);
} else {
    echo json_encode(['active' => false]);
}