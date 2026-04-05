<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit;
}

require __DIR__ . '/../config/db_connect.php';

$teacher_id = $_SESSION['user_id'];
$teacher_name = $_SESSION['full_name'] ?? 'Teacher';

/* ==============================
   FETCH DASHBOARD DATA
   ============================== */

// Check for active session
$activeSessionSQL = "
    SELECT cs.session_id, cs.started_at, c.class_name, c.class_id
    FROM class_sessions cs
    JOIN classes c ON cs.class_id = c.class_id
    WHERE cs.teacher_id = ? AND cs.status = 'ACTIVE'
    LIMIT 1
";
$stmt = $conn->prepare($activeSessionSQL);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$activeSession = $stmt->get_result()->fetch_assoc();

// Get teacher's classes
$classesSQL = "SELECT class_id, class_name, class_code, created_at FROM classes WHERE teacher_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($classesSQL);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$classes = $stmt->get_result();

// Get total students across all classes
$totalStudentsSQL = "
    SELECT COUNT(DISTINCT cp.user_id) as total
    FROM class_participants cp
    JOIN classes c ON c.class_id = cp.class_id
    WHERE c.teacher_id = ?
";
$stmt = $conn->prepare($totalStudentsSQL);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$totalStudents = $stmt->get_result()->fetch_assoc()['total'];

// Get total questions
$totalQuestionsSQL = "SELECT COUNT(*) as total FROM mcq_questions WHERE created_by = ?";
$stmt = $conn->prepare($totalQuestionsSQL);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$totalQuestions = $stmt->get_result()->fetch_assoc()['total'];

// Get total sessions
$totalSessionsSQL = "SELECT COUNT(*) as total FROM class_sessions WHERE teacher_id = ?";
$stmt = $conn->prepare($totalSessionsSQL);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$totalSessions = $stmt->get_result()->fetch_assoc()['total'];

// Get average attention score
$avgAttentionSQL = "
    SELECT COALESCE(AVG(score), 0) as avg_score
    FROM attention_scores ats
    JOIN classes c ON c.class_id = ats.class_id
    WHERE c.teacher_id = ?
";
$stmt = $conn->prepare($avgAttentionSQL);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$avgAttention = round($stmt->get_result()->fetch_assoc()['avg_score'], 1);

// Get recent students with their performance
$recentStudentsSQL = "
    SELECT 
        u.user_id,
        u.full_name,
        c.class_name,
        COALESCE(AVG(ats.score), 0) as avg_score,
        COUNT(DISTINCT ats.session_id) as sessions_attended,
        MAX(ats.computed_at) as last_active
    FROM class_participants cp
    JOIN users u ON u.user_id = cp.user_id
    JOIN classes c ON c.class_id = cp.class_id
    LEFT JOIN attention_scores ats ON ats.user_id = u.user_id AND ats.class_id = c.class_id
    WHERE c.teacher_id = ?
    GROUP BY u.user_id, u.full_name, c.class_name
    ORDER BY last_active DESC
    LIMIT 10
";
$stmt = $conn->prepare($recentStudentsSQL);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$recentStudents = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - ATOMIC</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom Styles -->
    <style>
        :root {
            --primary: #667eea;
            --primary-dark: #5a67d8;
            --secondary: #764ba2;
            --success: #48bb78;
            --warning: #ed8936;
            --danger: #f56565;
            --light: #f7fafc;
            --dark: #2d3748;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        .dashboard-container {
            padding: 2rem 0;
        }

        .navbar-custom {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            border: none;
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 1rem;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 0;
            line-height: 1;
        }

        .stat-label {
            color: #718096;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }

        .session-control {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .session-active {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
        }

        .session-active h5 {
            margin: 0 0 0.5rem 0;
            font-weight: 600;
        }

        .btn-custom {
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            border: none;
            transition: all 0.3s;
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-success-custom {
            background: linear-gradient(135deg, #48bb78, #38a169);
            color: white;
        }

        .btn-danger-custom {
            background: linear-gradient(135deg, #f56565, #e53e3e);
            color: white;
        }

        .quick-action-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
            border: 2px solid transparent;
            height: 100%;
        }

        .quick-action-card:hover {
            border-color: var(--primary);
            transform: translateY(-3px);
            box-shadow: 0 6px 25px rgba(102, 126, 234, 0.15);
        }

        .quick-action-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .table-custom {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .table-custom thead {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        .table-custom thead th {
            border: none;
            padding: 1rem;
            font-weight: 600;
        }

        .table-custom tbody td {
            padding: 1rem;
            vertical-align: middle;
        }

        .badge-custom {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .badge-success {
            background: #48bb78;
            color: white;
        }

        .badge-warning {
            background: #ed8936;
            color: white;
        }

        .badge-danger {
            background: #f56565;
            color: white;
        }

        .section-title {
            color: white;
            font-weight: 700;
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
        }

        .card-white {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: #718096;
        }

        .empty-state-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-light navbar-custom sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="#">
            📊 ATOMIC
        </a>
        <div class="d-flex align-items-center">
            <span class="me-3 text-muted">Welcome, <strong><?= htmlspecialchars($teacher_name) ?></strong></span>
            <a href="../logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid dashboard-container">
    <div class="container">

        <!-- FLASH MESSAGES -->
        <?php if (!empty($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- SESSION CONTROL -->
        <div class="session-control mb-4">
            <?php if ($activeSession): ?>
                <div class="session-active">
                    <h5>🔴 Live Session Running</h5>
                    <p class="mb-2">
                        <strong>Class:</strong> <?= htmlspecialchars($activeSession['class_name']) ?><br>
                        <strong>Started:</strong> <?= date('h:i A', strtotime($activeSession['started_at'])) ?>
                    </p>
                </div>
                <form method="POST" action="end_session_process.php" 
                      onsubmit="return confirm('End this session and calculate attention scores?');">
                    <button type="submit" class="btn btn-danger-custom btn-custom">
                        ⏹ End Session
                    </button>
                </form>
            <?php else: ?>
                <h5 class="mb-3">▶ Start New Session</h5>
                <form method="POST" action="start_session_process.php">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <select name="class_id" class="form-select form-select-lg" required>
                                <option value="">-- Select Class --</option>
                                <?php 
                                $classes->data_seek(0);
                                while ($class = $classes->fetch_assoc()): 
                                ?>
                                    <option value="<?= $class['class_id'] ?>">
                                        <?= htmlspecialchars($class['class_name']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-success-custom btn-custom w-100">
                                ▶ Start Session
                            </button>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <!-- STATS OVERVIEW -->
        <h2 class="section-title">📊 Overview</h2>
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white;">
                        👥
                    </div>
                    <h2 class="stat-value"><?= $totalStudents ?></h2>
                    <p class="stat-label">Total Students</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #48bb78, #38a169); color: white;">
                        📝
                    </div>
                    <h2 class="stat-value"><?= $totalQuestions ?></h2>
                    <p class="stat-label">Questions Created</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #ed8936, #dd6b20); color: white;">
                        🎯
                    </div>
                    <h2 class="stat-value"><?= $totalSessions ?></h2>
                    <p class="stat-label">Sessions Conducted</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #9f7aea, #805ad5); color: white;">
                        ⭐
                    </div>
                    <h2 class="stat-value"><?= $avgAttention ?>%</h2>
                    <p class="stat-label">Avg Attention</p>
                </div>
            </div>
        </div>

        <!-- QUICK ACTIONS -->
        <h2 class="section-title">⚡ Quick Actions</h2>
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <a href="create_question.php" class="text-decoration-none">
                    <div class="quick-action-card">
                        <div class="quick-action-icon">➕</div>
                        <h6>Create Question</h6>
                        <p class="text-muted small mb-0">Add new MCQ</p>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="manage_questions.php" class="text-decoration-none">
                    <div class="quick-action-card">
                        <div class="quick-action-icon">📚</div>
                        <h6>Question Bank</h6>
                        <p class="text-muted small mb-0">View all questions</p>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="create_class.php" class="text-decoration-none">
                    <div class="quick-action-card">
                        <div class="quick-action-icon">🏫</div>
                        <h6>Create Class</h6>
                        <p class="text-muted small mb-0">New class setup</p>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <div class="quick-action-card" data-bs-toggle="modal" data-bs-target="#classCodesModal">
                    <div class="quick-action-icon">🔑</div>
                    <h6>View Codes</h6>
                    <p class="text-muted small mb-0">Class join codes</p>
                </div>
            </div>
        </div>

        <!-- RECENT STUDENTS -->
        <h2 class="section-title">👥 Recent Student Activity</h2>
        <div class="table-custom">
            <?php if ($recentStudents->num_rows > 0): ?>
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Class</th>
                            <th>Sessions</th>
                            <th>Avg Score</th>
                            <th>Last Active</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($student = $recentStudents->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($student['full_name']) ?></strong>
                                </td>
                                <td>
                                    <small class="text-muted"><?= htmlspecialchars($student['class_name']) ?></small>
                                </td>
                                <td><?= $student['sessions_attended'] ?></td>
                                <td>
                                    <?php 
                                    $score = round($student['avg_score'], 1);
                                    $badgeClass = $score >= 70 ? 'success' : ($score >= 50 ? 'warning' : 'danger');
                                    ?>
                                    <span class="badge-custom badge-<?= $badgeClass ?>">
                                        <?= $score ?>%
                                    </span>
                                </td>
                                <td>
                                    <small><?= $student['last_active'] ? date('M d, Y', strtotime($student['last_active'])) : 'Never' ?></small>
                                </td>
                                <td>
                                    <a href="student_report.php?student_id=<?= $student['user_id'] ?>" 
                                       class="btn btn-sm btn-primary-custom">
                                        View Report
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">👥</div>
                    <h5>No Students Yet</h5>
                    <p>Students will appear here once they join your classes</p>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- Class Codes Modal -->
<div class="modal fade" id="classCodesModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">🔑 Class Join Codes</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Class Name</th>
                            <th>Join Code</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $classes->data_seek(0);
                        while ($class = $classes->fetch_assoc()): 
                        ?>
                            <tr>
                                <td><?= htmlspecialchars($class['class_name']) ?></td>
                                <td>
                                    <code class="fs-5"><?= htmlspecialchars($class['class_code']) ?></code>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" 
                                            onclick="copyCode('<?= $class['class_code'] ?>')">
                                        Copy
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
function copyCode(code) {
    navigator.clipboard.writeText(code).then(() => {
        alert('Code copied: ' + code);
    });
}
</script>

</body>
</html>
