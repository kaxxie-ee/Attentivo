<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ==============================
   ACCESS CONTROL
   ============================== */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit;
}

require "../config/db_connect.php";

$teacher_id = $_SESSION['user_id'];

/* ==============================
   DEFAULT VALUES
   ============================== */
$totalStudents  = 0;
$avgAttention   = 0;
$totalSessions  = 0;

$studentNames      = [];
$studentAttention  = [];
$dates             = [];
$dailyAttention    = [];

/* ==============================
   TOTAL STUDENTS
   ============================== */
$sql = "
    SELECT COUNT(DISTINCT cp.user_id) AS total
    FROM class_participants cp
    JOIN classes c ON cp.class_id = c.class_id
    WHERE c.teacher_id = ?
";
$stmt = $conn->prepare($sql);
if (!$stmt) die("SQL ERROR: " . $conn->error);

$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$res = $stmt->get_result();
$totalStudents = $res->fetch_assoc()['total'] ?? 0;

/* ==============================
   AVERAGE ATTENTION
   ============================== */
$sql = "
    SELECT AVG(a.score) AS avg_score
    FROM attention_scores a
    JOIN classes c ON a.class_id = c.class_id
    WHERE c.teacher_id = ?
";
$stmt = $conn->prepare($sql);
if (!$stmt) die("SQL ERROR: " . $conn->error);

$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$res = $stmt->get_result();
$avgAttention = round($res->fetch_assoc()['avg_score'] ?? 0, 2);

/* ==============================
   TOTAL SESSIONS
   ============================== */
$sql = "
    SELECT COUNT(DISTINCT DATE(a.computed_at)) AS sessions
    FROM attention_scores a
    JOIN classes c ON a.class_id = c.class_id
    WHERE c.teacher_id = ?
";
$stmt = $conn->prepare($sql);
if (!$stmt) die("SQL ERROR: " . $conn->error);

$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$res = $stmt->get_result();
$totalSessions = $res->fetch_assoc()['sessions'] ?? 0;

/* ==============================
   STUDENT TABLE + BAR CHART
   ============================== */
$sql = "
    SELECT
        u.user_id,
        u.full_name,
        AVG(a.score) AS avg_attention,
        MAX(a.computed_at) AS last_active
    FROM users u
    JOIN attention_scores a ON u.user_id = a.user_id
    JOIN classes c ON a.class_id = c.class_id
    WHERE c.teacher_id = ?
    GROUP BY u.user_id, u.full_name
";
$stmt = $conn->prepare($sql);
if (!$stmt) die("SQL ERROR: " . $conn->error);

$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$students = $stmt->get_result();

while ($row = $students->fetch_assoc()) {
    $studentNames[]     = $row['full_name'];
    $studentAttention[] = round($row['avg_attention'], 2);
}

/* Reset pointer for table rendering */
$students->data_seek(0);

/* ==============================
   LINE CHART (DAILY AVERAGE)
   ============================== */
$sql = "
    SELECT DATE(a.computed_at) AS date, AVG(a.score) AS avg_score
    FROM attention_scores a
    JOIN classes c ON a.class_id = c.class_id
    WHERE c.teacher_id = ?
    GROUP BY DATE(a.computed_at)
    ORDER BY date
";
$stmt = $conn->prepare($sql);
if (!$stmt) die("SQL ERROR: " . $conn->error);

$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$res = $stmt->get_result();

while ($row = $res->fetch_assoc()) {
    $dates[]          = $row['date'];
    $dailyAttention[] = round($row['avg_score'], 2);
}
