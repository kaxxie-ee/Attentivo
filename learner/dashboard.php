<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'learner') {
    header("Location: ../auth/login.php");
    exit;
}

require __DIR__ . '/../config/db_connect.php';

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['full_name'] ?? 'Student';

/* ==============================
   FETCH LEARNER DATA
   ============================== */

// Get enrolled classes
$classesSQL = "
    SELECT 
        c.class_id,
        c.class_name,
        c.class_code,
        cp.joined_at,
        u.full_name as teacher_name
    FROM class_participants cp
    JOIN classes c ON c.class_id = cp.class_id
    JOIN users u ON u.user_id = c.teacher_id
    WHERE cp.user_id = ?
    ORDER BY cp.joined_at DESC
";
$stmt = $conn->prepare($classesSQL);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$classes = $stmt->get_result();

// Get overall stats
$statsSQL = "
    SELECT 
        COUNT(DISTINCT session_id) as total_sessions,
        COALESCE(AVG(score), 0) as avg_score,
        MAX(score) as best_score,
        COUNT(CASE WHEN level = 'High' THEN 1 END) as high_scores
    FROM attention_scores
    WHERE user_id = ?
";
$stmt = $conn->prepare($statsSQL);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Get recent session history
$historySQL = "
    SELECT 
        ats.score,
        ats.level,
        ats.computed_at,
        c.class_name,
        cs.started_at
    FROM attention_scores ats
    JOIN class_sessions cs ON cs.session_id = ats.session_id
    JOIN classes c ON c.class_id = ats.class_id
    WHERE ats.user_id = ?
    ORDER BY ats.computed_at DESC
    LIMIT 10
";
$stmt = $conn->prepare($historySQL);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$history = $stmt->get_result();

// Calculate achievements
$achievements = [];
if ($stats['total_sessions'] >= 1) $achievements[] = ['icon' => '🎯', 'title' => 'First Session', 'desc' => 'Completed your first session'];
if ($stats['total_sessions'] >= 5) $achievements[] = ['icon' => '🔥', 'title' => 'On Fire', 'desc' => '5 sessions completed'];
if ($stats['total_sessions'] >= 10) $achievements[] = ['icon' => '⭐', 'title' => 'Dedicated', 'desc' => '10 sessions completed'];
if ($stats['best_score'] >= 90) $achievements[] = ['icon' => '💯', 'title' => 'Perfect Focus', 'desc' => 'Scored 90%+ in a session'];
if ($stats['high_scores'] >= 3) $achievements[] = ['icon' => '🏆', 'title' => 'Consistent', 'desc' => '3+ high attention scores'];
if ($stats['avg_score'] >= 80) $achievements[] = ['icon' => '🌟', 'title' => 'Excellence', 'desc' => '80%+ average score'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>poPUP - My Dashboard</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --success: #48bb78;
            --info: #4299e1;
            --warning: #ed8936;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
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
        }

        .dashboard-container {
            padding: 2rem 0 3rem 0;
        }

        .welcome-card {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .welcome-card h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s;
            height: 100%;
            text-align: center;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .stat-card-value {
            font-size: 3rem;
            font-weight: 700;
            margin: 0;
        }

        .stat-card-label {
            color: #718096;
            margin-top: 0.5rem;
        }

        .class-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
            border-left: 4px solid var(--primary);
            cursor: pointer;
            margin-bottom: 1rem;
        }

        .class-card:hover {
            transform: translateX(5px);
            box-shadow: 0 6px 25px rgba(0, 0, 0, 0.12);
        }

        .achievement-badge {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
        }

        .achievement-badge:hover {
            transform: scale(1.05);
        }

        .achievement-icon {
            font-size: 3rem;
            margin-bottom: 0.5rem;
        }

        .session-history {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .history-item {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            transition: background 0.3s;
        }

        .history-item:last-child {
            border-bottom: none;
        }

        .history-item:hover {
            background: #f7fafc;
        }

        .score-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .score-high {
            background: #48bb78;
            color: white;
        }

        .score-medium {
            background: #ed8936;
            color: white;
        }

        .score-low {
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

        .progress-custom {
            height: 10px;
            border-radius: 10px;
            background: #e2e8f0;
        }

        .progress-bar-custom {
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 10px;
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-light navbar-custom sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="#">📊 poPUP</a>
        <div class="d-flex align-items-center">
            <span class="me-3 text-muted">
                Welcome, <strong><?= htmlspecialchars($user_name) ?></strong>
            </span>
            <a href="../logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid dashboard-container">
    <div class="container">

        <!-- WELCOME SECTION -->
        <div class="welcome-card">
            <h1>👋 Hi, <?= explode(' ', $user_name)[0] ?>!</h1>
            <p class="mb-0" style="font-size: 1.1rem;">
                Keep up the great focus! Your attention is being tracked to help you improve.
            </p>
        </div>

        <!-- STATS OVERVIEW -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-card-icon">📚</div>
                    <h2 class="stat-card-value"><?= $stats['total_sessions'] ?></h2>
                    <p class="stat-card-label">Sessions Attended</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-card-icon">⭐</div>
                    <h2 class="stat-card-value"><?= round($stats['avg_score'], 1) ?>%</h2>
                    <p class="stat-card-label">Average Score</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-card-icon">🏆</div>
                    <h2 class="stat-card-value"><?= $stats['best_score'] ?>%</h2>
                    <p class="stat-card-label">Best Score</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-card-icon">🎯</div>
                    <h2 class="stat-card-value"><?= $stats['high_scores'] ?></h2>
                    <p class="stat-card-label">High Scores</p>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- LEFT COLUMN -->
            <div class="col-lg-8">
                
                <!-- MY CLASSES -->
                <h2 class="section-title">📚 My Classes</h2>
                <div class="card-white mb-4">
                    <?php if ($classes->num_rows > 0): ?>
                        <?php while ($class = $classes->fetch_assoc()): ?>
                            <div class="class-card">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="mb-1"><?= htmlspecialchars($class['class_name']) ?></h5>
                                        <p class="text-muted mb-0">
                                            <small>
                                                Teacher: <?= htmlspecialchars($class['teacher_name']) ?> • 
                                                Joined: <?= date('M d, Y', strtotime($class['joined_at'])) ?>
                                            </small>
                                        </p>
                                    </div>
                                    <div>
                                        <span class="badge bg-primary"><?= htmlspecialchars($class['class_code']) ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                        
                        <div class="text-center mt-3">
                            <a href="join_class.php" class="btn btn-outline-primary">
                                + Join Another Class
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">📚</div>
                            <h5>No Classes Yet</h5>
                            <p class="mb-3">Join a class to start tracking your attention</p>
                            <a href="join_class.php" class="btn btn-primary">
                                Join Your First Class
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- SESSION HISTORY -->
                <h2 class="section-title">📊 Recent Sessions</h2>
                <div class="session-history">
                    <?php if ($history->num_rows > 0): ?>
                        <?php while ($session = $history->fetch_assoc()): ?>
                            <div class="history-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1"><?= htmlspecialchars($session['class_name']) ?></h6>
                                        <small class="text-muted">
                                            <?= date('M d, Y • h:i A', strtotime($session['started_at'])) ?>
                                        </small>
                                    </div>
                                    <div>
                                        <span class="score-badge score-<?= strtolower($session['level']) ?>">
                                            <?= $session['score'] ?>% - <?= $session['level'] ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">📊</div>
                            <h5>No Session History</h5>
                            <p>Your session history will appear here after you attend classes</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- RIGHT COLUMN -->
            <div class="col-lg-4">
                
                <!-- ACHIEVEMENTS -->
                <h2 class="section-title">🏆 Achievements</h2>
                <div class="card-white mb-4">
                    <?php if (!empty($achievements)): ?>
                        <div class="row g-3">
                            <?php foreach ($achievements as $achievement): ?>
                                <div class="col-6">
                                    <div class="achievement-badge">
                                        <div class="achievement-icon"><?= $achievement['icon'] ?></div>
                                        <h6 style="font-size: 0.85rem; margin-bottom: 0.25rem;">
                                            <?= $achievement['title'] ?>
                                        </h6>
                                        <small class="text-muted" style="font-size: 0.75rem;">
                                            <?= $achievement['desc'] ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <div style="font-size: 3rem; opacity: 0.3;">🏆</div>
                            <p class="text-muted mb-0">
                                <small>Attend sessions to unlock achievements!</small>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- PROGRESS TO NEXT ACHIEVEMENT -->
                <?php if ($stats['total_sessions'] < 10): ?>
                    <h2 class="section-title">🎯 Next Goal</h2>
                    <div class="card-white">
                        <?php 
                        $nextGoal = 10;
                        $current = $stats['total_sessions'];
                        $progress = ($current / $nextGoal) * 100;
                        ?>
                        <div class="text-center mb-3">
                            <h4>⭐ Dedicated Learner</h4>
                            <p class="text-muted mb-2">Complete 10 sessions</p>
                            <div class="progress-custom">
                                <div class="progress-bar-custom" style="width: <?= $progress ?>%"></div>
                            </div>
                            <small class="text-muted mt-2 d-block">
                                <?= $current ?> / <?= $nextGoal ?> sessions
                            </small>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>

    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
