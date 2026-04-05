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
$student_id = $_GET['student_id'] ?? null;

if (!$student_id) {
    die("Student not specified.");
}

/* ==============================
   VERIFY STUDENT BELONGS TO TEACHER
   ============================== */
$sql = "
    SELECT u.full_name
    FROM users u
    JOIN attention_scores a ON u.user_id = a.learner_id
    JOIN classes c ON a.class_id = c.class_id
    WHERE u.user_id = ? AND c.teacher_id = ?
    LIMIT 1
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $student_id, $teacher_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    die("Unauthorized access.");
}

$student = $res->fetch_assoc();

/* ==============================
   OVERALL PERFORMANCE
   ============================== */
$sql = "
    SELECT 
        AVG(score) AS avg_score,
        MAX(level) AS level
    FROM attention_scores
    WHERE learner_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc();

$avgScore = round($summary['avg_score'] ?? 0, 2);
$level = $summary['level'] ?? 'N/A';

/* ==============================
   ATTENTION HISTORY
   ============================== */
$sql = "
    SELECT score, level, computed_at
    FROM attention_scores
    WHERE learner_id = ?
    ORDER BY computed_at ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$records = $stmt->get_result();

/* ==============================
   CHART DATA
   ============================== */
$dates = [];
$scores = [];

$records->data_seek(0);
while ($row = $records->fetch_assoc()) {
    $dates[] = date('Y-m-d', strtotime($row['computed_at']));
    $scores[] = $row['score'];
}

$records->data_seek(0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Report</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary mb-4">
    <div class="container-fluid">
        <span class="navbar-brand">📄 Student Report</span>
        <a href="dashboard.php" class="btn btn-outline-light btn-sm">Back</a>
    </div>
</nav>

<div class="container">

    <!-- STUDENT INFO -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <h4><?= htmlspecialchars($student['full_name']) ?></h4>
            <p class="mb-1">Average Attention: <strong><?= $avgScore ?>%</strong></p>
            <p>Attention Level: <strong><?= htmlspecialchars($level) ?></strong></p>
        </div>
    </div>

    <!-- CHART -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <h6 class="text-center">Attention Over Time</h6>
            <canvas id="attentionChart"></canvas>
        </div>
    </div>

    <!-- TABLE -->
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h6 class="mb-0">Attention History</h6>
        </div>
        <div class="card-body">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Score (%)</th>
                        <th>Level</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $records->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['computed_at'] ?></td>
                        <td><?= $row['score'] ?>%</td>
                        <td><?= htmlspecialchars($row['level']) ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
new Chart(document.getElementById('attentionChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($dates) ?>,
        datasets: [{
            label: 'Attention Score (%)',
            data: <?= json_encode($scores) ?>,
            borderColor: 'rgba(54, 162, 235, 1)',
            backgroundColor: 'rgba(54, 162, 235, 0.2)',
            fill: true,
            tension: 0.3
        }]
    },
    options: {
        scales: {
            y: { beginAtZero: true, max: 100 }
        }
    }
});
</script>

</body>
</html>