<?php
require __DIR__ . '/teacher_auth.php';
require __DIR__ . '/../config/db_connect.php';

$teacher_id = $_SESSION['user_id'];

/* ==============================
   GET FILTER PARAMETERS
   ============================== */
$filter_class = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

/* ==============================
   FETCH TEACHER'S CLASSES
   ============================== */
$classSql = "SELECT class_id, class_name FROM classes WHERE teacher_id = ? ORDER BY class_name";
$classStmt = $conn->prepare($classSql);
$classStmt->bind_param("i", $teacher_id);
$classStmt->execute();
$classes = $classStmt->get_result();

/* ==============================
   FETCH QUESTIONS
   ============================== */
$questionSQL = "
    SELECT 
        q.question_id,
        q.class_id,
        q.question_text,
        q.option_a,
        q.option_b,
        q.option_c,
        q.option_d,
        q.correct_option,
        q.created_at,
        c.class_name,
        COUNT(DISTINCT r.response_id) as times_asked,
        COALESCE(
            ROUND(
                SUM(CASE WHEN r.is_correct = 1 THEN 1 ELSE 0 END) * 100.0 / 
                NULLIF(COUNT(r.response_id), 0)
            , 0), 
            0
        ) as percent_correct
    FROM mcq_questions q
    JOIN classes c ON c.class_id = q.class_id
    LEFT JOIN mcq_responses r ON r.question_id = q.question_id
    WHERE q.created_by = ?
";

$params = [$teacher_id];
$types = "i";

// Add class filter
if ($filter_class > 0) {
    $questionSQL .= " AND q.class_id = ?";
    $params[] = $filter_class;
    $types .= "i";
}

// Add search filter
if (!empty($search)) {
    $questionSQL .= " AND q.question_text LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}

$questionSQL .= " GROUP BY q.question_id ORDER BY q.created_at DESC";

$stmt = $conn->prepare($questionSQL);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$questions = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Questions - ATOMIC</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        .question-row:hover {
            background: #f8f9fa;
        }
        .correct-badge {
            background: #28a745;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 0.85em;
        }
        .stat-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.9em;
            margin: 0 2px;
        }
        .question-text {
            max-width: 400px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
    </style>
</head>

<body class="bg-light">

<!-- NAVBAR -->
<nav class="navbar navbar-dark bg-primary mb-4">
    <div class="container-fluid">
        <a href="dashboard.php" class="navbar-brand">📊 ATOMIC</a>
        <div>
            <a href="create_question.php" class="btn btn-success btn-sm me-2">+ New Question</a>
            <a href="dashboard.php" class="btn btn-outline-light btn-sm me-2">Dashboard</a>
            <a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container">

    <!-- HEADER -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-0">📚 Question Bank</h2>
                    <p class="text-muted mb-0 mt-1">Manage your MCQ questions</p>
                </div>
                <a href="create_question.php" class="btn btn-primary">
                    ➕ Create New Question
                </a>
            </div>
        </div>
    </div>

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

    <!-- FILTERS -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="manage_questions.php" class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Search Questions</label>
                    <input 
                        type="text" 
                        name="search" 
                        class="form-control" 
                        placeholder="Search by question text..."
                        value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Filter by Class</label>
                    <select name="class_id" class="form-select">
                        <option value="0">All Classes</option>
                        <?php 
                        $classes->data_seek(0);
                        while ($class = $classes->fetch_assoc()): 
                        ?>
                            <option value="<?= $class['class_id'] ?>" 
                                <?= $filter_class == $class['class_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($class['class_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        🔍 Filter
                    </button>
                    <a href="manage_questions.php" class="btn btn-outline-secondary">
                        Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- QUESTIONS TABLE -->
    <div class="card shadow-sm">
        <div class="card-body">
            <?php if ($questions->num_rows === 0): ?>
                <div class="text-center py-5">
                    <h5 class="text-muted">No questions found</h5>
                    <p class="text-muted">Create your first question to get started!</p>
                    <a href="create_question.php" class="btn btn-primary">
                        Create Question
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;">ID</th>
                                <th>Question</th>
                                <th>Class</th>
                                <th style="width: 80px;">Correct</th>
                                <th style="width: 100px;">Asked</th>
                                <th style="width: 100px;">% Correct</th>
                                <th style="width: 150px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($q = $questions->fetch_assoc()): ?>
                                <tr class="question-row">
                                    <td><?= $q['question_id'] ?></td>
                                    <td>
                                        <div class="question-text" title="<?= htmlspecialchars($q['question_text']) ?>">
                                            <?= htmlspecialchars($q['question_text']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <?= htmlspecialchars($q['class_name']) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="correct-badge">
                                            <?= htmlspecialchars($q['correct_option']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="stat-badge bg-info text-white">
                                            <?= $q['times_asked'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        $percent = $q['percent_correct'];
                                        $color = $percent >= 70 ? 'success' : ($percent >= 50 ? 'warning' : 'danger');
                                        ?>
                                        <span class="stat-badge bg-<?= $color ?> text-white">
                                            <?= $percent ?>%
                                        </span>
                                    </td>
                                    <td>
                                        <button 
                                            class="btn btn-sm btn-info" 
                                            onclick="viewQuestion(<?= $q['question_id'] ?>)"
                                            data-question='<?= htmlspecialchars(json_encode($q), ENT_QUOTES) ?>'>
                                            👁️ View
                                        </button>
                                        <button 
                                            class="btn btn-sm btn-danger" 
                                            onclick="deleteQuestion(<?= $q['question_id'] ?>, '<?= htmlspecialchars(substr($q['question_text'], 0, 50)) ?>')">
                                            🗑️
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- VIEW MODAL -->
<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Question Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="modalContent">
                <!-- Content will be inserted here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
function viewQuestion(id) {
    const btn = event.target.closest('button');
    const data = JSON.parse(btn.dataset.question);
    
    const content = `
        <div class="mb-3">
            <strong>Class:</strong> ${data.class_name}
        </div>
        <div class="mb-4">
            <strong>Question:</strong>
            <p class="mt-2 p-3 bg-light rounded">${data.question_text}</p>
        </div>
        <div class="mb-3">
            <strong>Options:</strong>
            <div class="mt-2">
                <div class="p-2 mb-2 ${data.correct_option === 'A' ? 'bg-success text-white' : 'bg-light'} rounded">
                    <strong>A.</strong> ${data.option_a} ${data.correct_option === 'A' ? '✓' : ''}
                </div>
                <div class="p-2 mb-2 ${data.correct_option === 'B' ? 'bg-success text-white' : 'bg-light'} rounded">
                    <strong>B.</strong> ${data.option_b} ${data.correct_option === 'B' ? '✓' : ''}
                </div>
                <div class="p-2 mb-2 ${data.correct_option === 'C' ? 'bg-success text-white' : 'bg-light'} rounded">
                    <strong>C.</strong> ${data.option_c} ${data.correct_option === 'C' ? '✓' : ''}
                </div>
                <div class="p-2 mb-2 ${data.correct_option === 'D' ? 'bg-success text-white' : 'bg-light'} rounded">
                    <strong>D.</strong> ${data.option_d} ${data.correct_option === 'D' ? '✓' : ''}
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <strong>Times Asked:</strong> ${data.times_asked}
            </div>
            <div class="col-md-6">
                <strong>Correct Rate:</strong> ${data.percent_correct}%
            </div>
        </div>
    `;
    
    document.getElementById('modalContent').innerHTML = content;
    new bootstrap.Modal(document.getElementById('viewModal')).show();
}

function deleteQuestion(id, questionText) {
    if (confirm(`Are you sure you want to delete this question?\n\n"${questionText}..."\n\nThis action cannot be undone!`)) {
        window.location.href = `delete_question.php?id=${id}`;
    }
}
</script>

</body>
</html>
