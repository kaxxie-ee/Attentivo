<?php
session_start();
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'learner') {
    echo json_encode([
        'active' => false, 
        'error' => 'Not authenticated',
        'debug' => [
            'has_user_id' => isset($_SESSION['user_id']),
            'role' => $_SESSION['role'] ?? 'NOT SET'
        ]
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];

require __DIR__ . '/../../config/db_connect.php';

// Check what we're querying for
$debug_info = [
    'user_id' => $user_id,
    'query' => ''
];

$sql = "
    SELECT cs.session_id, cs.class_id, c.class_name
    FROM class_sessions cs
    JOIN class_participants cp ON cp.class_id = cs.class_id
    JOIN classes c ON c.class_id = cs.class_id
    WHERE cp.user_id = ?
      AND cs.status = 'ACTIVE'
    LIMIT 1
";

$debug_info['query'] = $sql;

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$debug_info['num_rows'] = $result->num_rows;

if ($result->num_rows > 0) {
    $session = $result->fetch_assoc();
    echo json_encode([
        'active' => true,
        'session_id' => $session['session_id'],
        'class_id' => $session['class_id'],
        'class_name' => $session['class_name'],
        'debug' => $debug_info
    ]);
} else {
    // Debug: Let's see what's in the database
    $debug_query = "
        SELECT cs.session_id, cs.class_id, cs.status, cp.user_id
        FROM class_sessions cs
        LEFT JOIN class_participants cp ON cp.class_id = cs.class_id
        WHERE cs.status = 'ACTIVE'
    ";
    $debug_result = $conn->query($debug_query);
    $all_active = [];
    while ($row = $debug_result->fetch_assoc()) {
        $all_active[] = $row;
    }
    
    echo json_encode([
        'active' => false,
        'debug' => [
            'user_id' => $user_id,
            'query_returned_rows' => $debug_info['num_rows'],
            'all_active_sessions' => $all_active
        ]
    ]);
}