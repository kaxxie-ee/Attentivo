<?php
require __DIR__ . '/teacher_auth.php';
require __DIR__ . '/../config/db_connect.php';

$teacher_id = $_SESSION['user_id'];

/* ==============================
   FETCH TEACHER'S CLASSES
   ============================== */
$classSql = "SELECT class_id, class_name FROM classes WHERE teacher_id = ? ORDER BY class_name";
$classStmt = $conn->prepare($classSql);
$classStmt->bind_param("i", $teacher_id);
$classStmt->execute();
$classes = $classStmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create MCQ Question - ATOMIC</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        body {
            background: #f8f9fa;
        }
        .preview-card {
            background: white;
            border: 2px solid #0d6efd;
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
            display: none;
        }
        .preview-option {
            background: #f8f9fa;
            padding: 12px;
            margin: 8px 0;
            border-radius: 6px;
            border: 2px solid #dee2e6;
        }
        .preview-option.correct {
            background: #d4edda;
            border-color: #28a745;
        }
        .option-input-group {
            margin-bottom: 15px;
        }
        .correct-marker {
            display: inline-block;
            width: 30px;
            height: 30px;
            line-height: 30px;
            text-align: center;
            border-radius: 50%;
            background: #28a745;
            color: white;
            font-weight: bold;
            margin-left: 10px;
        }
        .form-label {
            font-weight: 600;
            color: #495057;
        }
        .required {
            color: #dc3545;
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-dark bg-primary mb-4">
    <div class="container-fluid">
        <a href="dashboard.php" class="navbar-brand">📊 ATOMIC</a>
        <div>
            <a href="manage_questions.php" class="btn btn-outline-light btn-sm me-2">Manage Questions</a>
            <a href="dashboard.php" class="btn btn-outline-light btn-sm me-2">Dashboard</a>
            <a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            
            <!-- HEADER -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="mb-0">📝 Create MCQ Question</h2>
                    <p class="text-muted mb-0 mt-2">Add a new multiple choice question to your class</p>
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

            <!-- MAIN FORM -->
            <div class="card shadow-sm">
                <div class="card-body">
                    <form method="POST" action="create_question_process.php" id="questionForm">
                        
                        <!-- CLASS SELECTION -->
                        <div class="mb-4">
                            <label class="form-label">
                                Select Class <span class="required">*</span>
                            </label>
                            <select name="class_id" id="class_id" class="form-select" required>
                                <option value="">-- Choose a class --</option>
                                <?php while ($class = $classes->fetch_assoc()): ?>
                                    <option value="<?= $class['class_id'] ?>">
                                        <?= htmlspecialchars($class['class_name']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <!-- QUESTION TEXT -->
                        <div class="mb-4">
                            <label class="form-label">
                                Question <span class="required">*</span>
                            </label>
                            <textarea 
                                name="question_text" 
                                id="question_text" 
                                class="form-control" 
                                rows="3" 
                                placeholder="Enter your question here..."
                                required
                                minlength="10"
                                maxlength="500"></textarea>
                            <small class="text-muted">10-500 characters</small>
                        </div>

                        <!-- OPTIONS -->
                        <div class="mb-4">
                            <label class="form-label">Answer Options <span class="required">*</span></label>
                            
                            <!-- Option A -->
                            <div class="option-input-group">
                                <div class="input-group">
                                    <span class="input-group-text bg-primary text-white fw-bold">A</span>
                                    <input 
                                        type="text" 
                                        name="option_a" 
                                        id="option_a" 
                                        class="form-control" 
                                        placeholder="Enter option A"
                                        required
                                        maxlength="255">
                                    <div class="input-group-text">
                                        <input 
                                            type="radio" 
                                            name="correct_option" 
                                            value="A" 
                                            id="correct_a"
                                            required>
                                        <label for="correct_a" class="ms-2 mb-0">Correct</label>
                                    </div>
                                </div>
                            </div>

                            <!-- Option B -->
                            <div class="option-input-group">
                                <div class="input-group">
                                    <span class="input-group-text bg-primary text-white fw-bold">B</span>
                                    <input 
                                        type="text" 
                                        name="option_b" 
                                        id="option_b" 
                                        class="form-control" 
                                        placeholder="Enter option B"
                                        required
                                        maxlength="255">
                                    <div class="input-group-text">
                                        <input 
                                            type="radio" 
                                            name="correct_option" 
                                            value="B" 
                                            id="correct_b"
                                            required>
                                        <label for="correct_b" class="ms-2 mb-0">Correct</label>
                                    </div>
                                </div>
                            </div>

                            <!-- Option C -->
                            <div class="option-input-group">
                                <div class="input-group">
                                    <span class="input-group-text bg-primary text-white fw-bold">C</span>
                                    <input 
                                        type="text" 
                                        name="option_c" 
                                        id="option_c" 
                                        class="form-control" 
                                        placeholder="Enter option C"
                                        required
                                        maxlength="255">
                                    <div class="input-group-text">
                                        <input 
                                            type="radio" 
                                            name="correct_option" 
                                            value="C" 
                                            id="correct_c"
                                            required>
                                        <label for="correct_c" class="ms-2 mb-0">Correct</label>
                                    </div>
                                </div>
                            </div>

                            <!-- Option D -->
                            <div class="option-input-group">
                                <div class="input-group">
                                    <span class="input-group-text bg-primary text-white fw-bold">D</span>
                                    <input 
                                        type="text" 
                                        name="option_d" 
                                        id="option_d" 
                                        class="form-control" 
                                        placeholder="Enter option D"
                                        required
                                        maxlength="255">
                                    <div class="input-group-text">
                                        <input 
                                            type="radio" 
                                            name="correct_option" 
                                            value="D" 
                                            id="correct_d"
                                            required>
                                        <label for="correct_d" class="ms-2 mb-0">Correct</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- BUTTONS -->
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-primary" id="previewBtn">
                                👁️ Preview Question
                            </button>
                            <button type="submit" class="btn btn-success">
                                ✅ Save Question
                            </button>
                            <a href="dashboard.php" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- PREVIEW CARD -->
            <div id="previewCard" class="preview-card">
                <h5 class="mb-3">📋 Question Preview</h5>
                <div id="previewContent">
                    <!-- Preview will be inserted here -->
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary mt-3" id="closePreview">
                    Close Preview
                </button>
            </div>

        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Preview Script -->
<script>
document.getElementById('previewBtn').addEventListener('click', function() {
    const questionText = document.getElementById('question_text').value;
    const optionA = document.getElementById('option_a').value;
    const optionB = document.getElementById('option_b').value;
    const optionC = document.getElementById('option_c').value;
    const optionD = document.getElementById('option_d').value;
    const correctOption = document.querySelector('input[name="correct_option"]:checked')?.value;

    if (!questionText || !optionA || !optionB || !optionC || !optionD || !correctOption) {
        alert('Please fill in all fields and select the correct answer before previewing.');
        return;
    }

    const previewHTML = `
        <p class="fw-bold fs-5 mb-3">${questionText}</p>
        <div class="preview-option ${correctOption === 'A' ? 'correct' : ''}">
            <strong>A.</strong> ${optionA}
            ${correctOption === 'A' ? '<span class="correct-marker">✓</span>' : ''}
        </div>
        <div class="preview-option ${correctOption === 'B' ? 'correct' : ''}">
            <strong>B.</strong> ${optionB}
            ${correctOption === 'B' ? '<span class="correct-marker">✓</span>' : ''}
        </div>
        <div class="preview-option ${correctOption === 'C' ? 'correct' : ''}">
            <strong>C.</strong> ${optionC}
            ${correctOption === 'C' ? '<span class="correct-marker">✓</span>' : ''}
        </div>
        <div class="preview-option ${correctOption === 'D' ? 'correct' : ''}">
            <strong>D.</strong> ${optionD}
            ${correctOption === 'D' ? '<span class="correct-marker">✓</span>' : ''}
        </div>
    `;

    document.getElementById('previewContent').innerHTML = previewHTML;
    document.getElementById('previewCard').style.display = 'block';
    
    // Scroll to preview
    document.getElementById('previewCard').scrollIntoView({ behavior: 'smooth' });
});

document.getElementById('closePreview').addEventListener('click', function() {
    document.getElementById('previewCard').style.display = 'none';
});

// Form validation feedback
document.getElementById('questionForm').addEventListener('submit', function(e) {
    const questionText = document.getElementById('question_text').value.trim();
    
    if (questionText.length < 10) {
        e.preventDefault();
        alert('Question must be at least 10 characters long.');
        return false;
    }

    const options = [
        document.getElementById('option_a').value.trim(),
        document.getElementById('option_b').value.trim(),
        document.getElementById('option_c').value.trim(),
        document.getElementById('option_d').value.trim()
    ];

    // Check for duplicate options
    const uniqueOptions = new Set(options.map(o => o.toLowerCase()));
    if (uniqueOptions.size !== 4) {
        e.preventDefault();
        alert('All options must be different!');
        return false;
    }

    return true;
});
</script>

</body>
</html>
