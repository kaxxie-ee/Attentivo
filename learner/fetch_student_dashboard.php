<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ==============================
   ACCESS CONTROL
   ============================== */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'learner') {
    header("Location: ../auth/login.php");
    exit;
}

require "../config/db_connect.php";

$user_id = $_SESSION['user_id'];

/* ==============================
   DEFAULT VALUES
   ============================== */
$avgAttention   = 0;
$totalSessions  = 0;

$dates          = [];
$dailyAttention = [];

/* ==============================
   AVERAGE ATTENTION (STUDENT)
   ============================== */
$sql = "
    SELECT AVG(score) AS avg_score
    FROM attention_scores
    WHERE user_id = ?
";
$stmt = $conn->prepare($sql);
if (!$stmt) die("SQL ERROR: " . $conn->error);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
$avgAttention = round($res->fetch_assoc()['avg_score'] ?? 0, 2);

/* ==============================
   TOTAL SESSIONS ATTENDED
   ============================== */
$sql = "
    SELECT COUNT(DISTINCT DATE(computed_at)) AS sessions
    FROM attention_scores
    WHERE user_id = ?
";
$stmt = $conn->prepare($sql);
if (!$stmt) die("SQL ERROR: " . $conn->error);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
$totalSessions = $res->fetch_assoc()['sessions'] ?? 0;

/* ==============================
   LINE CHART (DAILY ATTENTION)
   ============================== */
$sql = "
    SELECT DATE(computed_at) AS date, AVG(score) AS avg_score
    FROM attention_scores
    WHERE user_id = ?
    GROUP BY DATE(computed_at)
    ORDER BY date
";
$stmt = $conn->prepare($sql);
if (!$stmt) die("SQL ERROR: " . $conn->error);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();

while ($row = $res->fetch_assoc()) {
    $dates[]          = $row['date'];
    $dailyAttention[] = round($row['avg_score'], 2);
}
